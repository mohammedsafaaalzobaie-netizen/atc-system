<?php

namespace App\Http\Controllers;

use App\Models\Block;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlockController extends Controller
{
    public function index()
    {
        $blocks = Block::withCount(['rooms', 'wifis' => fn ($q) => $q->internal()])
            ->orderBy('name')
            ->paginate(12);

        return view('blocks.index', compact('blocks'));
    }

    public function create()
    {
        return view('blocks.create');
    }

    public function store(Request $request)
    {
        Block::create($this->validated($request));

        return redirect()
            ->route('blocks.index')
            ->with('success', __('تمت إضافة البلوك بنجاح'));
    }

    public function show(Request $request, Block $block)
    {
        // One table row per router: room, network name, password, QR code.
        $wifis = $block->wifis()->internal()->with(['room', 'company'])->get()
            ->sort(fn ($a, $b) => (($a->room ? 0 : 1) <=> ($b->room ? 0 : 1))
                ?: strnatcasecmp((string) $a->room?->room_number, (string) $b->room?->room_number)
                ?: strnatcasecmp((string) $a->name, (string) $b->name))
            ->values();

        // Devices (status, IP) are for staff with devices.view only; the front desk
        // sees just the network name, password and QR code.
        $devices = $request->user()->can('devices.view')
            ? $block->devices()->with('room')->get()
                ->sort(fn ($a, $b) => strnatcasecmp((string) $a->room?->room_number, (string) $b->room?->room_number)
                    ?: strnatcasecmp((string) $a->name, (string) $b->name))
                ->values()
            : null;

        return view('blocks.show', compact('block', 'wifis', 'devices'));
    }

    public function edit(Block $block)
    {
        return view('blocks.edit', compact('block'));
    }

    public function update(Request $request, Block $block)
    {
        $block->update($this->validated($request, $block));

        return redirect()
            ->route('blocks.index')
            ->with('success', __('تم تعديل البلوك بنجاح'));
    }

    public function destroy(Block $block)
    {
        $block->delete();

        return redirect()
            ->route('blocks.index')
            ->with('success', __('تم حذف البلوك بنجاح'));
    }

    /** @return array{name:string, description:?string} */
    private function validated(Request $request, ?Block $block = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('blocks', 'name')->ignore($block?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'name.required' => __('أدخل اسم البلوك.'),
            'name.unique' => __('يوجد بلوك بهذا الاسم مسبقاً.'),
        ]);
    }
}
