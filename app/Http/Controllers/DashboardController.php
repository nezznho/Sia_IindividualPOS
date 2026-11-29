<?php

namespace App\Http\Controllers;

use App\Support\DailySummary;
use Illuminate\Http\Request;
use Modules\Sale\Entities\Sale;

/**
 * POS dashboard: daily sales summary (AS-IS Process 9) and low-stock
 * alerts (Process 7). Uses the same numbers as GET /api/v1/summary.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date']);

        $summary = DailySummary::for($request->query('date'));
        $sales   = Sale::whereDate('date', $summary['date'])->latest('id')->get();

        return view('dashboard', compact('summary', 'sales'));
    }
}
