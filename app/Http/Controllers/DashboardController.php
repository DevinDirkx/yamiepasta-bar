<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return match ($user->role) {
            'owner' => redirect()->route('owner.menu'),
            'kitchen' => view('dashboards.staff', ['roleName' => 'Keuken']),
            'delivery' => view('dashboards.staff', ['roleName' => 'Bezorger']),
            default => redirect()->route('menu'),
        };
    }
}
