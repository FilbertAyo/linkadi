<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCharge;
use App\Models\EventExpense;
use App\Models\User;
use Illuminate\Http\Request;

class EventBillingController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Event::class);

        $query = Event::with(['owner', 'charges', 'expenses'])
            ->withSum('charges', 'amount')
            ->withSum('expenses', 'amount')
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('bride_name', 'like', "%{$search}%")
                    ->orWhere('groom_name', 'like', "%{$search}%")
                    ->orWhere('person_name', 'like', "%{$search}%");
            });
        }

        $events = $query->paginate(20)->withQueryString();

        $totals = [
            'total_charges' => (float) EventCharge::sum('amount'),
            'total_charges_paid' => (float) EventCharge::where('payment_status', 'paid')->sum('amount'),
            'total_charges_pending' => (float) EventCharge::where('payment_status', 'pending')->sum('amount'),
            'total_expenses' => (float) EventExpense::sum('amount'),
            'net_profit' => (float) EventCharge::where('payment_status', 'paid')->sum('amount') - (float) EventExpense::sum('amount'),
        ];

        return view('admin.event-billing.index', compact('events', 'totals'));
    }

    public function show(Event $event)
    {
        $this->authorize('view', $event);

        $event->loadMissing(['owner', 'charges.creator', 'expenses.staff', 'expenses.creator']);

        $charges = $event->charges->sortByDesc('charge_date');
        $expenses = $event->expenses->sortByDesc('expense_date');

        $totalCharged = (float) $charges->sum('amount');
        $totalChargedPaid = (float) $charges->where('payment_status', 'paid')->sum('amount');
        $totalExpenses = (float) $expenses->sum('amount');
        $netProfit = $totalChargedPaid - $totalExpenses;

        $staffList = $event->staff()->with('user')->get();

        return view('admin.event-billing.show', compact(
            'event', 'charges', 'expenses',
            'totalCharged', 'totalChargedPaid', 'totalExpenses', 'netProfit',
            'staffList'
        ));
    }

    public function storeCharge(Request $request, Event $event)
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'category' => ['required', 'string', 'max:100'],
            'charge_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:pending,paid'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['event_id'] = $event->id;
        $validated['created_by'] = $request->user()->id;

        EventCharge::create($validated);

        return redirect()->route('admin.event-billing.show', $event)
            ->with('success', 'Charge recorded successfully.');
    }

    public function destroyCharge(Event $event, EventCharge $charge)
    {
        $this->authorize('update', $event);
        abort_unless($charge->event_id === $event->id, 404);

        $charge->delete();

        return redirect()->route('admin.event-billing.show', $event)
            ->with('success', 'Charge deleted.');
    }

    public function markChargePaid(Event $event, EventCharge $charge)
    {
        $this->authorize('update', $event);
        abort_unless($charge->event_id === $event->id, 404);

        $charge->update(['payment_status' => 'paid']);

        return redirect()->route('admin.event-billing.show', $event)
            ->with('success', 'Charge marked as paid.');
    }

    public function storeExpense(Request $request, Event $event)
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'category' => ['required', 'string', 'max:100'],
            'expense_date' => ['required', 'date'],
            'staff_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['event_id'] = $event->id;
        $validated['created_by'] = $request->user()->id;

        EventExpense::create($validated);

        return redirect()->route('admin.event-billing.show', $event)
            ->with('success', 'Expense recorded successfully.');
    }

    public function destroyExpense(Event $event, EventExpense $expense)
    {
        $this->authorize('update', $event);
        abort_unless($expense->event_id === $event->id, 404);

        $expense->delete();

        return redirect()->route('admin.event-billing.show', $event)
            ->with('success', 'Expense deleted.');
    }
}
