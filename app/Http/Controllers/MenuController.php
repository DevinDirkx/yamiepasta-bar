<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Services\OpeningStatusService;

class MenuController extends Controller
{
    public function index(OpeningStatusService $openingStatus)
    {
        $categories = MenuCategory::with(['menuItems' => function ($query) {
            $query->where('is_available', true)->with('ingredients')->orderBy('name');
        }])->orderBy('name')->get();

        $openingStatusLabel = $openingStatus->statusAt()['label'];

        return view('menu', compact('categories', 'openingStatusLabel'));
    }
}
