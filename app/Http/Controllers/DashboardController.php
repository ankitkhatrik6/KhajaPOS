<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function index()
    {
        // Only Admin, Cashier, and Stock Manager can access dashboard
        if (!Auth::user()->isAdmin() && !Auth::user()->isCashier() && !Auth::user()->isStockManager()) {
            if (Auth::user()->isWaiter()) {
                return redirect()->route('orders.index')->with('info', 'Welcome to Waiter Orders');
            }
            if (Auth::user()->isKitchenStaff()) {
                return redirect()->route('kitchen.index')->with('info', 'Welcome to Kitchen Display');
            }
            return redirect()->route('pos.index')->with('error', 'Access restricted.');
        }

        $data = $this->dashboardService->getDashboardData();
        return view('dashboard.index', $data);
    }
}
