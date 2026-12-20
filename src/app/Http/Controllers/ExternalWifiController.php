<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Wifi;
use Illuminate\Http\Request;

/**
 * External Wi-Fi networks that cover the whole camp (no block, no room).
 * Same table as room networks (wifis, type = external).
 */
class ExternalWifiController extends Controller
{
    public function index()
    {
        $wifis = Wifi::external()->with('company')->orderBy('name')->get();

        return view('external-wifis.index', compact('wifis'));
    }

    public function create()
    {
        return view('external-wifis.create', [
            'wifi' => new Wifi(['type' => Wifi::EXTERNAL]),
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Wifi::create($this->validated($request));

        return redirect()->route('external-wifis.index')->with('success', __('تمت إضافة الشبكة الخارجية بنجاح'));
    }

    public function edit(Wifi $external_wifi)
    {
        abort_unless($external_wifi->isExternal(), 404);

        return view('external-wifis.edit', [
            'wifi' => $external_wifi,
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Wifi $external_wifi)
    {
        abort_unless($external_wifi->isExternal(), 404);

        $external_wifi->update($this->validated($request));

        return redirect()->route('external-wifis.index')->with('success', __('تم تعديل الشبكة الخارجية بنجاح'));
    }

    public function destroy(Wifi $external_wifi)
    {
        abort_unless($external_wifi->isExternal(), 404);

        $external_wifi->delete();

        return redirect()->route('external-wifis.index')->with('success', __('تم حذف الشبكة الخارجية بنجاح'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'password'    => ['required', 'string', 'max:255'],
            'company_id'  => ['nullable', 'exists:companies,id'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'name'        => __('اسم الشبكة'),
            'password'    => __('كلمة المرور'),
            'company_id'  => __('شركة الإنترنت'),
            'description' => __('الملاحظات'),
        ]);

        return $data + ['type' => Wifi::EXTERNAL, 'block_id' => null, 'room_id' => null];
    }
}
