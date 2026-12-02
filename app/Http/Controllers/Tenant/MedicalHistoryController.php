<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\MedicalHistory;
use App\Models\Tenant\Patient;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicalHistoryController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = MedicalHistory::with(['patient'])->latest('visit_date');
        if ($q = $request->get('q')) {
            $query->whereHas('patient', fn ($p) => $p->where('name', 'like', "%{$q}%"))
                ->orWhere('diagnosis', 'like', "%{$q}%");
        }
        $histories = $query->paginate(15)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.medical-histories.index',
            'tenant.medical-histories._table',
            compact('histories')
        );
    }

    public function create(Request $request)
    {
        $patients = Patient::where('status', 'active')->orderBy('name')->get();
        $selectedPatient = $request->get('patient_id');

        return view('tenant.medical-histories.create', compact('patients', 'selectedPatient'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('tenant.patients', 'id')->where('financial_year', FinancialYear::selected())],
            'visit_date' => ['required', 'date'],
            'diagnosis' => ['nullable', 'string'],
            'treatment_details' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'document' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
            'document_title' => ['nullable', 'string', 'max:255'],
        ]);

        $history = MedicalHistory::create(collect($data)->except(['document', 'document_title'])->all());

        if ($request->hasFile('document')) {
            $tenantId = session('tenant_customer_id');
            $path = $request->file('document')->store("tenants/{$tenantId}/documents", 'public');
            $history->documents()->create([
                'patient_id' => $history->patient_id,
                'title' => $data['document_title'] ?? 'Medical Report',
                'file_path' => $path,
                'file_type' => $request->file('document')->getClientMimeType(),
            ]);
        }

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Medical history saved.');
        }

        return redirect()->route('tenant.medical-histories.index')->with('success', 'Medical history saved.');
    }

    public function edit(MedicalHistory $medical_history)
    {
        $patients = Patient::where('status', 'active')->orderBy('name')->get();

        return view('tenant.medical-histories.edit', [
            'history' => $medical_history,
            'patients' => $patients,
        ]);
    }

    public function update(Request $request, MedicalHistory $medical_history)
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('tenant.patients', 'id')->where('financial_year', FinancialYear::selected())],
            'visit_date' => ['required', 'date'],
            'diagnosis' => ['nullable', 'string'],
            'treatment_details' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $medical_history->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Medical history updated.');
        }

        return redirect()->route('tenant.medical-histories.index')->with('success', 'Medical history updated.');
    }

    public function destroy(Request $request, MedicalHistory $medical_history)
    {
        $medical_history->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Record deleted.');
        }

        return redirect()->route('tenant.medical-histories.index')->with('success', 'Record deleted.');
    }
}
