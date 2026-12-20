<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Wifi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Routers that belong to a company (wifis.type = 'company', no block or room).
 * Shown as a table on the company page, like a block's routers.
 */
class CompanyWifiController extends Controller
{
    public function create(Request $request)
    {
        $company = Company::findOrFail($request->integer('company_id'));

        return view('company-wifis.create', [
            'company' => $company,
            'wifi' => new Wifi(['company_id' => $company->id, 'type' => Wifi::COMPANY]),
        ]);
    }

    public function store(Request $request)
    {
        $wifi = Wifi::create($this->validated($request));

        return $this->backToCompany($wifi, __('تمت إضافة الراوتر بنجاح'));
    }

    public function edit(Wifi $company_wifi)
    {
        abort_unless($company_wifi->isCompany(), 404);

        return view('company-wifis.edit', [
            'company' => $company_wifi->company,
            'wifi' => $company_wifi,
        ]);
    }

    public function update(Request $request, Wifi $company_wifi)
    {
        abort_unless($company_wifi->isCompany(), 404);

        $company_wifi->update($this->validated($request));

        return $this->backToCompany($company_wifi, __('تم تعديل الراوتر بنجاح'));
    }

    public function destroy(Wifi $company_wifi)
    {
        abort_unless($company_wifi->isCompany(), 404);

        $company_wifi->delete();

        return $this->backToCompany($company_wifi, __('تم حذف الراوتر بنجاح'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'company_id'  => ['required', Rule::exists('companies', 'id')],
            'name'        => ['required', 'string', 'max:255'],
            'password'    => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'company_id'  => __('الشركة'),
            'name'        => __('اسم الشبكة'),
            'password'    => __('كلمة المرور'),
            'description' => __('الملاحظات'),
        ]);

        return $data + ['type' => Wifi::COMPANY, 'block_id' => null, 'room_id' => null];
    }

    private function backToCompany(Wifi $wifi, string $message)
    {
        return redirect()
            ->to(route('companies.show', $wifi->company_id) . '#wifi-' . $wifi->id)
            ->with('success', $message);
    }
}
