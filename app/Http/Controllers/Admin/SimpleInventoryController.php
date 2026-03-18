<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SimpleInventoryController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.inventory.cards.index');
    }

    public function updateQuantity(Request $request)
    {
        return redirect()
            ->route('admin.inventory.cards.index')
            ->with('success', 'Please use the Inventory page to update quantities.');
    }

    public function assignForm()
    {
        return redirect()->route('admin.inventory.assignments.create');
    }

    public function assignStore(Request $request)
    {
        return redirect()
            ->route('admin.inventory.assignments.index')
            ->with('success', 'Assignment feature coming next.');
    }
}

