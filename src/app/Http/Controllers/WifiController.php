<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Company;
use App\Models\Wifi;
use Illuminate\Http\Request;

/**
 * Read-only "Wi-Fi info" pages: a quick way to find a network's password.
 * They read the same tables the block and company pages manage.
 */
class WifiController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        // Quick search for the front desk: network name, room number or block name.
        $results = $search === '' ? collect() : Wifi::with(['block', 'room', 'company'])
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$search}%"))
                  ->orWhereHas('block', fn ($b) => $b->where('name', 'like', "%{$search}%"))
                  ->orWhere(fn ($c) => $c->ofCompany()->whereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")));
            })
            ->orderBy('name')
            ->limit(60)
            ->get();

        $blocks = Block::withCount(['rooms', 'wifis' => fn ($q) => $q->internal()])->orderBy('name')->get();

        $companies = Company::withCount(['wifis as routers_count' => fn ($q) => $q->ofCompany()])->orderBy('name')->get();

        $outdoor = Wifi::external()->orderBy('name')->get();

        return view('wifi.index', compact('search', 'results', 'blocks', 'companies', 'outdoor'));
    }

    public function block(Block $block)
    {
        $wifis = $block->wifis()->with(['room', 'company'])->get()
            ->sortBy([
                fn (Wifi $a, Wifi $b) => ($a->room ? 0 : 1) <=> ($b->room ? 0 : 1),
                fn (Wifi $a, Wifi $b) => strnatcmp((string) $a->room?->room_number, (string) $b->room?->room_number),
                fn (Wifi $a, Wifi $b) => strnatcmp((string) $a->name, (string) $b->name),
            ])
            ->values();

        return view('wifi.block', compact('block', 'wifis'));
    }

    public function company(Company $company)
    {
        $wifis = $company->wifis()->with(['block', 'room'])->orderBy('name')->get();

        return view('wifi.company', compact('company', 'wifis'));
    }
}
