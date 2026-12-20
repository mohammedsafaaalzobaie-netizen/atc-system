<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Company;
use App\Models\Room;
use App\Models\Wifi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Routers (Wi-Fi networks) of a block, shown as a table on the block page.
 * The form takes the room name as text: the room is found in the block or
 * created on the fly, so there is no separate "add room" step.
 * Camp-wide external networks are handled by ExternalWifiController.
 */
class BlockWifiController extends Controller
{
    public function create(Request $request)
    {
        $block = Block::findOrFail($request->integer('block_id'));

        return view('wifis.create', $this->formData($block) + [
            'wifi' => new Wifi(['block_id' => $block->id, 'type' => Wifi::INTERNAL]),
        ]);
    }

    public function store(Request $request)
    {
        $wifi = DB::transaction(fn () => Wifi::create($this->validated($request)));

        return $this->backToBlock($wifi, __('تمت إضافة الراوتر بنجاح'));
    }

    public function edit(Wifi $wifi)
    {
        if ($wifi->isExternal()) {
            return redirect()->route('external-wifis.edit', $wifi);
        }

        $wifi->load(['block', 'room']);

        return view('wifis.edit', $this->formData($wifi->block) + compact('wifi'));
    }

    public function update(Request $request, Wifi $wifi)
    {
        abort_if($wifi->isExternal(), 404);

        DB::transaction(fn () => $wifi->update($this->validated($request)));

        return $this->backToBlock($wifi, __('تم تعديل الراوتر بنجاح'));
    }

    public function destroy(Wifi $wifi)
    {
        abort_if($wifi->isExternal(), 404);

        $wifi->delete();

        return $this->backToBlock($wifi, __('تم حذف الراوتر بنجاح'));
    }

    private function formData(?Block $block): array
    {
        return [
            'block'     => $block,
            // Suggestions for the room field (existing rooms of this block).
            'rooms'     => $block ? Room::where('block_id', $block->id)->pluck('room_number')->sort(SORT_NATURAL)->values() : collect(),
            'companies' => Company::orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $request->merge(['room_number' => trim((string) $request->input('room_number'))]);

        $data = $request->validate([
            'block_id'    => ['required', Rule::exists('blocks', 'id')],
            'room_number' => ['required', 'string', 'max:50'],
            'name'        => ['required', 'string', 'max:255'],
            'password'    => ['required', 'string', 'max:255'],
            'company_id'  => ['nullable', 'exists:companies,id'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'room_number.required' => __('أدخل اسم أو رقم الغرفة.'),
        ], [
            'block_id'    => __('البلوك'),
            'room_number' => __('الغرفة'),
            'name'        => __('اسم الشبكة'),
            'password'    => __('كلمة المرور'),
            'company_id'  => __('شركة الإنترنت'),
            'description' => __('الملاحظات'),
        ]);

        // Find the room in this block by its name, or create it.
        $room = Room::firstOrCreate([
            'block_id'    => $data['block_id'],
            'room_number' => $data['room_number'],
        ]);

        unset($data['room_number']);

        return $data + ['room_id' => $room->id, 'type' => Wifi::INTERNAL];
    }

    private function backToBlock(Wifi $wifi, string $message)
    {
        return redirect()
            ->to(route('blocks.show', $wifi->block_id) . '#wifi-' . $wifi->id)
            ->with('success', $message);
    }
}
