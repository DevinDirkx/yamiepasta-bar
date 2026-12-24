<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\OpenFoodFactsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::with('stockMovements')->orderBy('name')->get();

        return view('owner.inventory', compact('ingredients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:32', 'unique:ingredients,barcode'],
            'stock' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $ingredient = Ingredient::create($data);

            if ((float) $data['stock'] > 0) {
                StockMovement::create([
                    'ingredient_id' => $ingredient->id,
                    'order_id' => null,
                    'change' => $data['stock'],
                    'stock_after' => $data['stock'],
                    'reason' => 'Levering bij aanmaken',
                ]);
            }
        });

        return redirect()->route('owner.inventory')->with('success', 'Ingrediënt toegevoegd.');
    }

    public function addStock(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.001'],
        ]);

        DB::transaction(function () use ($ingredient, $data) {
            $newStock = (float) $ingredient->stock + (float) $data['amount'];
            $ingredient->update(['stock' => $newStock]);

            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'order_id' => null,
                'change' => $data['amount'],
                'stock_after' => $newStock,
                'reason' => 'Nieuwe levering',
            ]);
        });

        return redirect()->route('owner.inventory')->with('success', 'Voorraad aangevuld.');
    }

    public function updateThreshold(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'low_stock_threshold' => ['required', 'numeric', 'min:0'],
        ]);

        $ingredient->update($data);

        return redirect()->route('owner.inventory');
    }

    public function lookupBarcode(Request $request, OpenFoodFactsService $openFoodFacts)
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:32'],
        ]);

        $name = $openFoodFacts->lookup($data['barcode']);

        if (! $name) {
            return back()->withErrors([
                'barcode' => 'Dit streepjescodenummer is niet bekend. Vul de naam zelf in.',
            ])->withInput();
        }

        return back()->with([
            'barcode_lookup_name' => $name,
            'barcode_lookup_number' => $data['barcode'],
        ]);
    }
}
