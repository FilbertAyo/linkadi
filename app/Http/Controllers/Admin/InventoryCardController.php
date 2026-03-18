<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryCardController extends Controller
{
    public function index()
    {
        $inventory = InventoryCard::query()
            ->orderBy('color')
            ->get();

        return view('admin.inventory.cards.index', compact('inventory'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'color' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z][A-Za-z\\s-]*$/'],
            'total_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        DB::transaction(function () use ($validated) {
            $color = strtolower(trim($validated['color']));
            InventoryCard::updateOrCreate(
                ['color' => $color],
                ['total_quantity' => (int) $validated['total_quantity']]
            );
        });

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

        DB::transaction(function () use ($validated, $card) {
            $card->update([
                'color' => strtolower(trim($validated['color'])),
                'total_quantity' => (int) $validated['total_quantity'],
            ]);
        });

        return redirect()
            ->route('admin.inventory.cards.index')
            ->with('success', 'Inventory item updated successfully.');
    }
}

