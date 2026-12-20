<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceOutage;
use App\Services\Monitoring\UptimeCalculator;
use Illuminate\Http\Request;

/** سجل التوقف: متى انقطع كل جهاز وكم بقي منقطعاً، ونسبة التشغيل. */
class DeviceOutageController extends Controller
{
    public const PERIODS = [
        '24h' => ['hours' => 24,      'label' => 'آخر 24 ساعة'],
        '7d'  => ['hours' => 24 * 7,  'label' => 'آخر 7 أيام'],
        '30d' => ['hours' => 24 * 30, 'label' => 'آخر 30 يوماً'],
    ];

    public function index(Request $request)
    {
        [$period, $from, $to, $devices, $stats] = $this->summary($request);

        $outages = DeviceOutage::query()
            ->with('device')
            ->overlapping($from, $to)
            ->when($request->integer('device'), fn ($q, $id) => $q->where('device_id', $id))
            ->latest('started_at')
            ->paginate(25)
            ->withQueryString();

        return view('devices.outages', [
            'period'   => $period,
            'periods'  => self::PERIODS,
            'devices'  => $devices,
            'stats'    => $stats,
            'outages'  => $outages,
            'deviceId' => $request->integer('device') ?: null,
        ]);
    }

    /** تقرير الأجهزة PDF: نسبة التشغيل لكل جهاز وفترات الانقطاع خلال الفترة. */
    public function pdf(Request $request)
    {
        [$period, $from, $to, $devices, $stats] = $this->summary($request);

        $outages = DeviceOutage::query()
            ->with('device')
            ->overlapping($from, $to)
            ->latest('started_at')
            ->limit(500)
            ->get();

        $monitored = $devices->filter->is_monitoring_enabled;
        $avg = $monitored->isNotEmpty()
            ? round($monitored->avg(fn ($d) => $stats[$d->id]['percent'] ?? 100), 2)
            : null;

        $data = [
            'appName'     => \App\Support\Settings::appName(),
            'logoPath'    => \App\Support\Settings::pdfLogoPath(),
            'periodLabel' => __(self::PERIODS[$period]['label']),
            'from'        => $from,
            'to'          => $to,
            'devices'     => $devices,
            'stats'       => $stats,
            'outages'     => $outages,
            'avgUptime'   => $avg,
            'counts'      => $devices->countBy('status'),
            'generatedBy' => $request->user()->name,
            'tz'          => config('monitoring.display_timezone', 'Asia/Baghdad'),
            'rtl'         => app()->getLocale() === 'ar',
        ];

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => 'A4',
            'directionality'   => $data['rtl'] ? 'rtl' : 'ltr',
            'default_font'     => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'margin_top'       => 12,
            'margin_bottom'    => 14,
            'margin_left'      => 10,
            'margin_right'     => 10,
            'tempDir'          => $tempDir,
        ]);
        $mpdf->SetTitle(__('تقرير الأجهزة') . ' — ' . $data['periodLabel']);
        $mpdf->SetFooter($data['appName'] . '|{PAGENO} / {nbpg}|' . now()->timezone($data['tz'])->format('Y-m-d H:i'));
        $mpdf->WriteHTML(view('devices.outages-pdf', $data)->render());

        $name = 'devices-report-' . $period . '-' . now()->timezone($data['tz'])->format('Ymd-Hi') . '.pdf';

        return response($mpdf->Output($name, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    private function summary(Request $request): array
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : '7d';
        $to     = now();
        $from   = $to->copy()->subHours(self::PERIODS[$period]['hours']);

        $devices = Device::query()->with(['block', 'room'])->orderBy('name')->get();
        $stats   = UptimeCalculator::forDevices($devices, $from, $to);

        // الأجهزة المراقبة أولاً، والأقل تشغيلاً في الأعلى
        $devices = $devices->sortBy(fn (Device $d) => [
            $d->is_monitoring_enabled ? 0 : 1,
            $stats[$d->id]['percent'] ?? 101,
            $d->name,
        ])->values();

        return [$period, $from, $to, $devices, $stats];
    }
}
