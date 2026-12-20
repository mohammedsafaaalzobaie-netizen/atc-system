<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Wifi;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Companies. Each company has its own routers (network name + password),
 * managed from the company page like a block's routers.
 */
class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $companies = Company::withCount(['wifis as routers_count' => fn ($q) => $q->ofCompany()])
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('companies.index', compact('companies', 'search'));
    }

    public function create()
    {
        return view('companies.create', ['company' => new Company()]);
    }

    public function store(Request $request)
    {
        $company = Company::create($this->validated($request));

        // Came from the Wi-Fi form? Go back there with the new company selected.
        if ($request->filled('return_to')) {
            return redirect()
                ->to($this->safeReturnUrl($request->input('return_to'), $company))
                ->with('success', __('تمت إضافة الشركة بنجاح'));
        }

        return redirect()
            ->route('companies.index')
            ->with('success', __('تمت إضافة الشركة بنجاح'));
    }

    public function show(Company $company)
    {
        $wifis = $company->wifis()->ofCompany()->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        // Block / external routers linked to this company back when companies were internet providers.
        $linked = $company->wifis()->where('type', '!=', Wifi::COMPANY)->with(['block', 'room'])->orderBy('name')->get();

        return view('companies.show', compact('company', 'wifis', 'linked'));
    }

    public function edit(Company $company)
    {
        return view('companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $company->update($this->validated($request, $company));

        return redirect()
            ->route('companies.show', $company)
            ->with('success', __('تم تعديل الشركة بنجاح'));
    }

    public function destroy(Company $company)
    {
        // The company's own routers go with it; block routers that were only
        // linked to it stay, with no company (nullOnDelete).
        DB::transaction(function () use ($company) {
            $company->wifis()->ofCompany()->delete();
            $company->delete();
        });

        return redirect()
            ->route('companies.index')
            ->with('success', __('تم حذف الشركة بنجاح'));
    }

    private function validated(Request $request, ?Company $company = null): array
    {
        return $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($company?->id)],
            'phone'       => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'name.required' => __('اسم الشركة مطلوب.'),
            'name.unique'   => __('توجد شركة بهذا الاسم مسبقاً.'),
        ], [
            'name'        => __('اسم الشركة'),
            'phone'       => __('رقم الهاتف'),
            'description' => __('الملاحظات'),
        ]);
    }

    /** Only allow returning to a page on this site, and pre-select the new company. */
    private function safeReturnUrl(string $url, Company $company): string
    {
        $base = url('/');
        if (! str_starts_with($url, $base . '/')) {
            return route('companies.index');
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'company_id=' . $company->id;
    }
}
