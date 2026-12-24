<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return match ($user->role) {
            'owner' => redirect()->route('owner.roster'),
            'kitchen' => redirect()->route('kitchen.orders'),
            'delivery' => redirect()->route('delivery.orders'),
            default => redirect()->route('menu'),
        };
    }
}
