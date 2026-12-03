<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\Finance\FinanceDashboardService;
use Illuminate\Http\Request;

class FinanceDashboardController extends Controller
{
    public function index(Request $request, FinanceDashboardService $finance)
    {
        $summary = $finance->summary(
            $request->get('from'),
            $request->get('to')
        );

        return view('tenant.finance.dashboard', compact('summary'));
    }
}
