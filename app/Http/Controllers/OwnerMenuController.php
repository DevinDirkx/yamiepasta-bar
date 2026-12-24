<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Http\Request;

class OwnerMenuController extends Controller
{
    public function index()
    {
        $categories = MenuCategory::with(['menuItems' => function ($query) {
            $query->orderBy('name');
        }])->orderBy('name')->get();

        return view('owner.menu', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'menu_category_id' => ['required', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'string', 'max:2048'],
        ]);

        MenuItem::create($data + ['is_available' => true]);

        return redirect()->route('owner.menu')->with('success', 'Gerecht toegevoegd.');
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'string', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $data['is_available'] = $request->boolean('is_available');
        $menuItem->update($data);

        return redirect()->route('owner.menu')->with('success', 'Gerecht aangepast.');
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:kitchen,delivery'],
        ]);

        User::create($data);

        return redirect()->route('owner.menu')->with('success', 'Medewerkeraccount aangemaakt.');
    }
}
