<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Services\Tenant\MonthlyPatientReportService;
use App\Support\FinancialYear;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use HandlesAjax;

    public function __construct(
        protected MonthlyPatientReportService $reports,
    ) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->reports->build($filters);

        return $this->indexResponse(
            $request,
            'tenant.reports.index',
            'tenant.reports._results',
            $report
        );
    }

    public function pdf(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->reports->build($filters);

        $clinicName = null;
        if (app()->bound('currentTenant') && app('currentTenant')) {
            $clinicName = app('currentTenant')->clinic_name ?? null;
        }

        $pdf = Pdf::loadView('tenant.reports.pdf', array_merge($report, [
            'clinicName' => $clinicName ?: 'Sehat Healthcare',
            'generatedAt' => now(),
        ]))->setPaper('a4', 'portrait');

        $filename = 'monthly-report-'.$report['year'].'-'.str_pad((string) $report['month'], 2, '0', STR_PAD_LEFT).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @return array{q: ?string, month: int, year: int, financial_year: int, company_id: ?int, contractor_id: ?int, payment: ?string}
     */
    protected function filters(Request $request): array
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'company_id' => ['nullable', 'exists:tenant.companies,id'],
            'contractor_id' => ['nullable', 'exists:tenant.contractors,id'],
            'payment' => ['nullable', 'in:received,due'],
        ]);

        $financialYear = FinancialYear::selected();
        $month = (int) $request->get('month', now()->month);
        $month = max(1, min(12, $month));
        $q = trim((string) $request->get('q', ''));
        $payment = $request->get('payment');

        return [
            'q' => $q !== '' ? $q : null,
            'month' => $month,
            'year' => FinancialYear::calendarYearForMonth($financialYear, $month),
            'financial_year' => $financialYear,
            'company_id' => $request->filled('company_id') ? (int) $request->get('company_id') : null,
            'contractor_id' => $request->filled('contractor_id') ? (int) $request->get('contractor_id') : null,
            'payment' => in_array($payment, ['received', 'due'], true) ? $payment : null,
        ];
    }
}
