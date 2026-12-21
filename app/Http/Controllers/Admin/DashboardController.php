<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parts;
use App\Models\Stok;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $readyParts = Parts::whereHas('stok', function ($query) {
            $query->where('jumlah', '>', 0);
        })->count();

        $registeredUsers = User::count();
        $lowStockParts = Stok::where('jumlah', '<=', 5)->count();

        return view('admin.dashboard', compact(
            'readyParts',
            'registeredUsers',
            'lowStockParts'
        ));
    }
}
