<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Support\FinancialYear;
use Illuminate\Http\Request;

class FinancialYearController extends Controller
{
    use HandlesAjax;

    public function edit()
    {
        $selected = FinancialYear::selected();

        return view('tenant.settings.financial-year', [
            'selected' => $selected,
            'options' => FinancialYear::options(),
            'periodLabel' => FinancialYear::periodText($selected),
        ]);
    }

    public function update(Request $request)
    {
        $current = FinancialYear::currentStartYear();
        $data = $request->validate([
            'financial_year' => ['required', 'integer', 'min:'.FinancialYear::EARLIEST, 'max:'.$current],
        ], [
            'financial_year.max' => 'A future financial year cannot be selected.',
            'financial_year.min' => 'Select a financial year from '.FinancialYear::EARLIEST.' onward.',
        ]);

        $year = (int) $data['financial_year'];
        FinancialYear::set($year);

        $message = 'Financial year updated to '.FinancialYear::label($year).'.';

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess($message, [
                'redirect' => route('tenant.financial-year.edit'),
            ]);
        }

        return back()->with('success', $message);
    }
}