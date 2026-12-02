<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Prescription;
use App\Support\FinancialYear;

class DashboardController extends Controller
{
    public function index()
    {
        [$yearStart, $yearEnd] = FinancialYear::period(FinancialYear::selected());
        $monthFrom = now()->copy()->startOfMonth();
        $monthTo = now()->copy()->endOfMonth();
        $from = $monthFrom->greaterThan($yearStart) ? $monthFrom : $yearStart->copy();
        $to = $monthTo->lessThan($yearEnd) ? $monthTo : $yearEnd->copy();
        $monthInYear = $from->lte($to);

        $stats = [
            'total_patients' => Patient::count(),
            'total_prescriptions' => Prescription::count(),
            'month_prescriptions' => $monthInYear
                ? Prescription::whereBetween('prescribed_date', [$from->toDateString(), $to->toDateString()])->count()
                : 0,
            'month_label' => $monthInYear ? $from->format('M Y') : null,
        ];

        $recentPatients = Patient::latest()->take(8)->get();

        return view('tenant.dashboard.index', compact('stats', 'recentPatients'));
    }
}