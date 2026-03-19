<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCard;
use App\Models\InventoryCardAssignment;
use App\Models\InventoryCardUsage;
use App\Models\InventoryDeliveryExpense;
use App\Models\InventoryUsageTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CardAssignmentController extends Controller
{
    public function index()
    {
        $inventory = InventoryCard::query()
            ->orderBy('color')
            ->get();

        $assignedByCard = InventoryCardAssignment::query()
            ->selectRaw('inventory_card_id, SUM(quantity) as assigned_qty')
            ->groupBy('inventory_card_id')
            ->pluck('assigned_qty', 'inventory_card_id');

        $usedByCard = InventoryCardUsage::query()
            ->selectRaw('inventory_card_id, SUM(quantity) as used_qty')
            ->groupBy('inventory_card_id')
            ->pluck('used_qty', 'inventory_card_id');

        $inventory = $inventory->map(function (InventoryCard $card) use ($assignedByCard, $usedByCard) {
            $assignedTotal = (int) ($assignedByCard[$card->id] ?? 0);
            $usedTotal = (int) ($usedByCard[$card->id] ?? 0);
            $assignedOutstanding = max(0, $assignedTotal - $usedTotal);
            $unassigned = max(0, (int) $card->total_quantity - $assignedOutstanding);

            $card->setAttribute('assigned_quantity', $assignedOutstanding);
            $card->setAttribute('unassigned_quantity', $unassigned);

            return $card;
        });

        $assignees = User::query()
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', ['admin', 'moderator']);
            })
            ->orderBy('name')
            ->get();

        $assignments = InventoryCardAssignment::query()
            ->with(['staff', 'inventoryCard'])
            ->latest()
            ->paginate(20);

        $assignedAgg = InventoryCardAssignment::query()
            ->selectRaw('staff_id, inventory_card_id, SUM(quantity) as assigned_qty')
            ->groupBy('staff_id', 'inventory_card_id')
            ->get()
            ->keyBy(fn ($r) => $r->staff_id . ':' . $r->inventory_card_id);

        $usedAgg = InventoryCardUsage::query()
            ->selectRaw('staff_id, inventory_card_id, SUM(quantity) as used_qty')
            ->groupBy('staff_id', 'inventory_card_id')
            ->get()
            ->keyBy(fn ($r) => $r->staff_id . ':' . $r->inventory_card_id);

        $balances = [];
        foreach ($assignees as $u) {
            foreach ($inventory as $inv) {
                $key = $u->id . ':' . $inv->id;
                $assignedQty = (int) ($assignedAgg[$key]->assigned_qty ?? 0);
                $usedQty = (int) ($usedAgg[$key]->used_qty ?? 0);
                $balances[$u->id][$inv->id] = max(0, $assignedQty - $usedQty);
            }
        }

        $recentUsages = InventoryCardUsage::query()
            ->with(['staff', 'inventoryCard', 'profile', 'order'])
            ->latest()
            ->take(15)
            ->get();

        $recentExpenses = InventoryDeliveryExpense::query()
            ->with(['staff', 'profile', 'order'])
            ->latest()
            ->take(15)
            ->get();

        $pendingTasks = InventoryUsageTask::query()
            ->where('status', 'pending')
            ->with(['staff', 'inventoryCard', 'profile', 'order'])
            ->latest()
            ->take(30)
            ->get();

        return view('admin.inventory.assignments.index', compact(
            'inventory',
            'assignees',
            'assignments',
            'balances',
            'recentUsages',
            'recentExpenses',
            'pendingTasks'
        ));
    }

    public function create()
    {
        return redirect()->route('admin.inventory.assignments.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'inventory_card_id' => ['required', 'integer', 'exists:inventory_cards,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $assignee = User::query()->with('roles')->findOrFail((int) $validated['staff_id']);
                if (! $assignee->hasAnyRole(['admin', 'moderator'])) {
                    throw ValidationException::withMessages([
                        'staff_id' => 'Only admin or staff can be assigned inventory.',
                    ]);
                }

                $card = InventoryCard::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $validated['inventory_card_id']);

                $qty = (int) $validated['quantity'];
                $assignedTotal = (int) InventoryCardAssignment::query()
                    ->where('inventory_card_id', $card->id)
                    ->lockForUpdate()
                    ->sum('quantity');

                $usedTotal = (int) InventoryCardUsage::query()
                    ->where('inventory_card_id', $card->id)
                    ->lockForUpdate()
                    ->sum('quantity');

                $currentlyAssigned = max(0, $assignedTotal - $usedTotal);
                $unassigned = max(0, (int) $card->total_quantity - $currentlyAssigned);

                if ($unassigned < $qty) {
                    throw ValidationException::withMessages([
                        'quantity' => "Not enough unassigned inventory available. Available: {$unassigned}.",
                    ]);
                }

                InventoryCardAssignment::create([
                    'staff_id' => (int) $validated['staff_id'],
                    'inventory_card_id' => (int) $validated['inventory_card_id'],
                    'quantity' => $qty,
                ]);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('admin.inventory.assignments.index')->with('success', 'Cards assigned successfully.');
    }

    public function storeUsage(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'inventory_card_id' => ['required', 'integer', 'exists:inventory_cards,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'profile_id' => ['nullable', 'integer', 'exists:profiles,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'transport_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'transport_description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $assignee = User::query()->with('roles')->findOrFail((int) $validated['staff_id']);
                if (! $assignee->hasAnyRole(['admin', 'moderator'])) {
                    throw ValidationException::withMessages([
                        'staff_id' => 'Only admin or staff can record inventory usage.',
                    ]);
                }

                $qty = (int) $validated['quantity'];

                // Lock rows that contribute to the assignee's balance for this color
                $assignmentSum = (int) InventoryCardAssignment::query()
                    ->where('staff_id', $assignee->id)
                    ->where('inventory_card_id', (int) $validated['inventory_card_id'])
                    ->lockForUpdate()
                    ->sum('quantity');

                $usageSum = (int) InventoryCardUsage::query()
                    ->where('staff_id', $assignee->id)
                    ->where('inventory_card_id', (int) $validated['inventory_card_id'])
                    ->lockForUpdate()
                    ->sum('quantity');

                $remaining = $assignmentSum - $usageSum;
                if ($remaining < $qty) {
                    throw ValidationException::withMessages([
                        'quantity' => "Not enough assigned stock for this user/color. Remaining: {$remaining}.",
                    ]);
                }

                $card = InventoryCard::query()
                    ->whereKey((int) $validated['inventory_card_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $card->total_quantity < $qty) {
                    throw ValidationException::withMessages([
                        'quantity' => "Not enough total inventory for this color. Remaining total: {$card->total_quantity}.",
                    ]);
                }

                InventoryCardUsage::create([
                    'staff_id' => $assignee->id,
                    'inventory_card_id' => (int) $validated['inventory_card_id'],
                    'quantity' => $qty,
                    'profile_id' => $validated['profile_id'] ?? null,
                    'order_id' => $validated['order_id'] ?? null,
                    'used_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                $card->total_quantity = max(0, (int) $card->total_quantity - $qty);
                $card->save();

                if (isset($validated['transport_amount']) && $validated['transport_amount'] !== null && (float) $validated['transport_amount'] > 0) {
                    InventoryDeliveryExpense::create([
                        'staff_id' => $assignee->id,
                        'profile_id' => $validated['profile_id'] ?? null,
                        'order_id' => $validated['order_id'] ?? null,
                        'amount' => (float) $validated['transport_amount'],
                        'currency' => 'TZS',
                        'category' => 'transport',
                        'description' => $validated['transport_description'] ?? null,
                        'incurred_at' => now(),
                    ]);
                }
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('admin.inventory.assignments.index')->with('success', 'Usage recorded successfully.');
    }

    public function storeUsageTask(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'inventory_card_id' => ['required', 'integer', 'exists:inventory_cards,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'profile_id' => ['nullable', 'integer', 'exists:profiles,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'transport_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'transport_description' => ['nullable', 'string', 'max:2000'],
        ]);

        $assignee = User::query()->with('roles')->findOrFail((int) $validated['staff_id']);
        if (! $assignee->hasAnyRole(['admin', 'moderator'])) {
            return back()->withErrors(['staff_id' => 'Only admin or staff can be assigned.'])->withInput();
        }

        // Soft-check remaining balance now to avoid creating "impossible" pending tasks
        $assignmentSum = (int) InventoryCardAssignment::query()
            ->where('staff_id', (int) $validated['staff_id'])
            ->where('inventory_card_id', (int) $validated['inventory_card_id'])
            ->sum('quantity');
        $usageSum = (int) InventoryCardUsage::query()
            ->where('staff_id', (int) $validated['staff_id'])
            ->where('inventory_card_id', (int) $validated['inventory_card_id'])
            ->sum('quantity');
        $remaining = $assignmentSum - $usageSum;
        if ($remaining < (int) $validated['quantity']) {
            return back()
                ->withErrors(['quantity' => "Not enough assigned stock for this user/color. Remaining: {$remaining}."])
                ->withInput();
        }

        InventoryUsageTask::create([
            'staff_id' => (int) $validated['staff_id'],
            'inventory_card_id' => (int) $validated['inventory_card_id'],
            'quantity' => (int) $validated['quantity'],
            'profile_id' => $validated['profile_id'] ?? null,
            'order_id' => $validated['order_id'] ?? null,
            'transport_amount' => $validated['transport_amount'] ?? null,
            'transport_description' => $validated['transport_description'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('admin.inventory.assignments.index')->with('success', 'Pending usage added.');
    }

    public function completeUsageTask(InventoryUsageTask $task)
    {
        if ($task->status !== 'pending') {
            return back()->with('error', 'Task is not pending.');
        }

        try {
            DB::transaction(function () use ($task) {
                $task->refresh();
                if ($task->status !== 'pending') {
                    throw ValidationException::withMessages(['task' => 'Task already processed.']);
                }

                $assignee = User::query()->with('roles')->findOrFail((int) $task->staff_id);
                if (! $assignee->hasAnyRole(['admin', 'moderator'])) {
                    throw ValidationException::withMessages(['task' => 'Only admin or staff can record inventory usage.']);
                }

                $qty = (int) $task->quantity;

                $assignmentSum = (int) InventoryCardAssignment::query()
                    ->where('staff_id', $assignee->id)
                    ->where('inventory_card_id', (int) $task->inventory_card_id)
                    ->lockForUpdate()
                    ->sum('quantity');

                $usageSum = (int) InventoryCardUsage::query()
                    ->where('staff_id', $assignee->id)
                    ->where('inventory_card_id', (int) $task->inventory_card_id)
                    ->lockForUpdate()
                    ->sum('quantity');

                $remaining = $assignmentSum - $usageSum;
                if ($remaining < $qty) {
                    throw ValidationException::withMessages(['task' => "Not enough assigned stock. Remaining: {$remaining}."]);
                }

                $card = InventoryCard::query()
                    ->whereKey((int) $task->inventory_card_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $card->total_quantity < $qty) {
                    throw ValidationException::withMessages(['task' => "Not enough total inventory. Remaining total: {$card->total_quantity}."]);
                }

                InventoryCardUsage::create([
                    'staff_id' => $assignee->id,
                    'inventory_card_id' => (int) $task->inventory_card_id,
                    'quantity' => $qty,
                    'profile_id' => $task->profile_id,
                    'order_id' => $task->order_id,
                    'used_at' => now(),
                    'notes' => $task->notes,
                ]);

                $card->total_quantity = max(0, (int) $card->total_quantity - $qty);
                $card->save();

                if ($task->transport_amount !== null && (float) $task->transport_amount > 0) {
                    InventoryDeliveryExpense::create([
                        'staff_id' => $assignee->id,
                        'profile_id' => $task->profile_id,
                        'order_id' => $task->order_id,
                        'amount' => (float) $task->transport_amount,
                        'currency' => 'TZS',
                        'category' => 'transport',
                        'description' => $task->transport_description,
                        'incurred_at' => now(),
                    ]);
                }

                $task->status = 'completed';
                $task->completed_at = now();
                $task->save();
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Validation error.');
        }

        return redirect()->route('admin.inventory.assignments.index')->with('success', 'Pending usage completed.');
    }

    public function cancelUsageTask(InventoryUsageTask $task)
    {
        if ($task->status !== 'pending') {
            return back()->with('error', 'Task is not pending.');
        }

        $task->status = 'cancelled';
        $task->cancelled_at = now();
        $task->save();

        return redirect()->route('admin.inventory.assignments.index')->with('success', 'Pending usage cancelled.');
    }
}

