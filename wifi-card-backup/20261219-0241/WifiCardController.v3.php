<?php

namespace App\Http\Controllers;

use App\Models\Wifi;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Printable Wi-Fi card (PDF): a bilingual "scan to connect" line, the QR code,
 * and the network name and password under it.
 */
class WifiCardController extends Controller
{
    public function show(Request $request, Wifi $wifi)
    {
        // Same people who can see the router's QR on screen can download its card.
        $user = $request->user();
        $area = $wifi->isCompany() ? 'companies.view' : ($wifi->isExternal() ? null : 'blocks.view');
        abort_unless($user->can('wifi.view') || ($area && $user->can($area)), 403);

        $wifi->loadMissing(['block', 'room', 'company']);

        $esc = fn (?string $v) => preg_replace('/([\\\\;,:"])/', '\\\\$1', (string) $v);
        $qrText = $wifi->password !== null && $wifi->password !== ''
            ? 'WIFI:T:WPA;S:' . $esc($wifi->name) . ';P:' . $esc($wifi->password) . ';;'
            : 'WIFI:T:nopass;S:' . $esc($wifi->name) . ';;';

        $place = match (true) {
            $wifi->isCompany()  => $wifi->company?->name,
            $wifi->isExternal() => null,
            default             => trim(($wifi->block?->name ?? '') . ($wifi->room ? ' · ' . $wifi->room->room_number : ''), ' ·'),
        };

        $data = compact('wifi', 'qrText', 'place');
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => [100, 200],
            'default_font'     => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'margin_top'       => 12,
            'margin_bottom'    => 8,
            'margin_left'      => 8,
            'margin_right'     => 8,
            'tempDir'          => $tempDir,
        ]);
        $mpdf->SetTitle('Wi-Fi — ' . $wifi->name);
        $mpdf->WriteHTML(view('wifi.card-pdf', $data)->render());

        $slug = Str::slug($wifi->name) ?: 'network';
        $name = 'wifi-' . $slug . '-' . $wifi->id . '.pdf';

        return response($mpdf->Output($name, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }
}
