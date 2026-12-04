<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicineCategory;
use App\Rules\IntegerAmount;
use App\Support\Amount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Medicine::with('category')->latest();
        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('composition', 'like', "%{$q}%")
                    ->orWhere('manufacturer', 'like', "%{$q}%");
            });
        }
        $medicines = $query->paginate(15)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.medicines.index',
            'tenant.medicines._table',
            compact('medicines')
        );
    }

    public function create()
    {
        $categories = MedicineCategory::orderBy('name')->get();

        return view('tenant.medicines.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! empty($data['category_name'])) {
            $cat = MedicineCategory::firstOrCreate(['name' => $data['category_name']]);
            $data['medicine_category_id'] = $cat->id;
        }
        unset($data['category_name']);
        Medicine::create($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Medicine added.');
        }

        return redirect()->route('tenant.medicines.index')->with('success', 'Medicine added.');
    }

    public function edit(Medicine $medicine)
    {
        $categories = MedicineCategory::orderBy('name')->get();

        return view('tenant.medicines.edit', compact('medicine', 'categories'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $data = $this->validated($request);
        if (! empty($data['category_name'])) {
            $cat = MedicineCategory::firstOrCreate(['name' => $data['category_name']]);
            $data['medicine_category_id'] = $cat->id;
        }
        unset($data['category_name']);
        $medicine->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Medicine updated.');
        }

        return redirect()->route('tenant.medicines.index')->with('success', 'Medicine updated.');
    }

    public function destroy(Request $request, Medicine $medicine)
    {
        $medicine->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Medicine deleted.');
        }

        return redirect()->route('tenant.medicines.index')->with('success', 'Medicine deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'medicine_category_id' => ['nullable', 'exists:tenant.medicine_categories,id'],
            'category_name' => ['nullable', 'string', 'max:255'],
            'composition' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'hsn_code' => ['nullable', 'string', 'max:32'],
            'pack_size' => ['nullable', 'string', 'max:64'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', IntegerAmount::optional(0)],
            'mrp' => ['nullable', IntegerAmount::optional(0)],
            'purchase_rate' => ['nullable', IntegerAmount::optional(0)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        foreach (['price', 'mrp', 'purchase_rate'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                $data[$key] = Amount::cast($data[$key]);
            }
        }

        return $data;
    }
}
