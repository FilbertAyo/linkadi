<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventExpense;
use App\Models\User;
use App\Support\EventWorkspace;
use Illuminate\Http\Request;

class EventFinanceController extends Controller
{
    public function index(Event $event)
    {
        $this->authorize('viewReports', $event);

        $event->loadMissing('owner');

        $totalIncome = (float) $event->activeContributions()->sum('amount');

        $expenses = $event->expenses()
            ->with(['creator', 'staff'])
            ->orderByDesc('expense_date')
            ->get();

        $totalExpenses = (float) $expenses->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        $expensesByCategory = $expenses->groupBy('category')->map(fn ($group) => $group->sum('amount'));

        $staffExpenses = $expenses->whereNotNull('staff_id')
            ->groupBy('staff_id')
            ->map(function ($group) {
                return [
                    'staff' => $group->first()->staff,
                    'total' => $group->sum('amount'),
                    'items' => $group,
                ];
            });

        return view('admin.events.finance.index', compact(
            'event', 'totalIncome', 'totalExpenses', 'netProfit',
            'expenses', 'expensesByCategory', 'staffExpenses'
        ));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageSettings', $event);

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

        return EventWorkspace::redirect('finance.index', $event)
            ->with('success', 'Expense recorded successfully.');
    }

    public function destroy(Event $event, EventExpense $expense)
    {
        $this->authorize('manageSettings', $event);

        abort_unless($expense->event_id === $event->id, 404);

        $expense->delete();

        return EventWorkspace::redirect('finance.index', $event)
            ->with('success', 'Expense deleted.');
    }
}
