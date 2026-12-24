<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class InventoryMenuController extends Controller
{
    public function index()
    {
        $menuItems = MenuItem::with(['ingredients', 'menuCategory'])->orderBy('name')->get();
        $ingredients = Ingredient::orderBy('name')->get();

        return view('owner.inventory-menu', compact('menuItems', 'ingredients'));
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'ingredients.*.selected' => ['nullable', 'boolean'],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'ingredients.*.out_of_stock_behavior' => ['required', 'in:whole_dish,ingredient_only'],
        ]);

        $pivotData = [];

        foreach ($data['ingredients'] ?? [] as $row) {
            if (! isset($row['selected']) || ! (bool) $row['selected']) {
                continue;
            }

            $pivotData[$row['ingredient_id']] = [
                'quantity' => $row['quantity'],
                'out_of_stock_behavior' => $row['out_of_stock_behavior'],
            ];
        }

        $menuItem->ingredients()->sync($pivotData);

        return redirect()->route('owner.inventory-menu')->with('success', 'Ingrediënten voor het gerecht opgeslagen.');
    }
}
