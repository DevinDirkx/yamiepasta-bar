<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;

class MenuController extends Controller
{
    public function index()
    {
        $categories = MenuCategory::with(['menuItems' => function ($query) {
            $query->where('is_available', true)->orderBy('name');
        }])->orderBy('name')->get();

        return view('menu', compact('categories'));
    }
}
