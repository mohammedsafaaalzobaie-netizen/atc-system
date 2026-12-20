<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Company;
use App\Models\DailyReport;
use App\Models\Device;
use App\Models\Software;
use App\Models\User;
use App\Models\Wifi;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    /**
     * لوحة التحكم: عدد السجلات في كل قسم يظهر داخل مربعه.
     */
    public function __invoke()
    {
        $counts = [
            'devices'   => Device::count(),
            'reports'   => DailyReport::count(),
            'wifis'     => Wifi::count(),
            'blocks'    => Block::count(),
            'companies' => Company::count(),
            'users'     => User::count(),
            'roles'     => Role::count(),
            'softwares' => Software::count(),
        ];

        return view('dashboard', compact('counts'));
    }
}
