<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCard;
use App\Models\InventoryCardAssignment;
use App\Models\InventoryCardUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryCardController extends Controller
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

        return view('admin.inventory.cards.index', compact('inventory'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'color' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z][A-Za-z\\s-]*$/'],
            'total_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $color = strtolower(trim($validated['color']));
                $newTotal = (int) $validated['total_quantity'];

                $existingCard = InventoryCard::query()
                    ->where('color', $color)
                    ->lockForUpdate()
                    ->first();

                if (! $existingCard) {
                    InventoryCard::create([
                        'color' => $color,
                        'total_quantity' => $newTotal,
                    ]);

                    return;
                }

                $minAllowed = $this->currentAssignedOutstandingForCard((int) $existingCard->id);
                if ($newTotal < $minAllowed) {
                    throw ValidationException::withMessages([
                        'total_quantity' => "Total quantity cannot be below currently assigned unsold cards ({$minAllowed}).",
                    ]);
                }

                $existingCard->update(['total_quantity' => $newTotal]);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.inventory.cards.index')
            ->with('success', 'Inventory updated successfully.');
    }

    public function update(Request $request, InventoryCard $card)
    {
        $validated = $request->validate([
            'color' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z][A-Za-z\\s-]*$/',
                Rule::unique('inventory_cards', 'color')->ignore($card->id),
            ],
            'total_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        try {
            DB::transaction(function () use ($validated, $card) {
                $lockedCard = InventoryCard::query()
                    ->whereKey($card->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $newTotal = (int) $validated['total_quantity'];
                $minAllowed = $this->currentAssignedOutstandingForCard((int) $lockedCard->id);
                if ($newTotal < $minAllowed) {
                    throw ValidationException::withMessages([
                        'total_quantity' => "Total quantity cannot be below currently assigned unsold cards ({$minAllowed}).",
                    ]);
                }

                $card->update([
                    'color' => strtolower(trim($validated['color'])),
                    'total_quantity' => $newTotal,
                ]);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.inventory.cards.index')
            ->with('success', 'Inventory item updated successfully.');
    }

    private function currentAssignedOutstandingForCard(int $inventoryCardId): int
    {
        $assignedTotal = (int) InventoryCardAssignment::query()
            ->where('inventory_card_id', $inventoryCardId)
            ->lockForUpdate()
            ->sum('quantity');

        $usedTotal = (int) InventoryCardUsage::query()
            ->where('inventory_card_id', $inventoryCardId)
            ->lockForUpdate()
            ->sum('quantity');

        return max(0, $assignedTotal - $usedTotal);
    }
}

