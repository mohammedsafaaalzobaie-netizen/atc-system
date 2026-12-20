<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Room;
use App\Models\Wifi;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rooms belong to a block and are listed on the block's page,
 * so there is no separate rooms list or room page.
 */
class RoomController extends Controller
{
    public function create(Request $request)
    {
        $blocks = Block::orderBy('name')->get();
        $room = new Room(['block_id' => $request->integer('block_id') ?: null]);

        return view('rooms.create', compact('blocks', 'room'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Optional router typed on the same form: name and password go together.
        $wifi = $request->validate([
            'wifi_name'        => ['nullable', 'required_with:wifi_password', 'string', 'max:255'],
            'wifi_password'    => ['nullable', 'required_with:wifi_name', 'string', 'max:255'],
            'wifi_description' => ['nullable', 'string', 'max:5000'],
        ], [
            'wifi_name.required_with'     => __('أدخل اسم الشبكة مع كلمة المرور.'),
            'wifi_password.required_with' => __('أدخل كلمة مرور الشبكة مع اسمها.'),
        ]);

        $room = DB::transaction(function () use ($data, $wifi) {
            $room = Room::create($data);

            if (filled($wifi['wifi_name'] ?? null)) {
                Wifi::create([
                    'name'        => $wifi['wifi_name'],
                    'password'    => $wifi['wifi_password'],
                    'description' => $wifi['wifi_description'] ?? null,
                    'room_id'     => $room->id,
                    'block_id'    => $room->block_id,
                    'type'        => Wifi::INTERNAL,
                ]);
            }

            return $room;
        });

        return redirect()
            ->to(route('blocks.show', $room->block_id) . '#room-' . $room->id)
            ->with('success', __('تمت إضافة الغرفة بنجاح'));
    }

    public function edit(Room $room)
    {
        $blocks = Block::orderBy('name')->get();

        return view('rooms.edit', compact('room', 'blocks'));
    }

    public function update(Request $request, Room $room)
    {
        $room->update($this->validated($request, $room));

        return redirect()
            ->route('blocks.show', $room->block_id)
            ->with('success', __('تم تعديل الغرفة بنجاح'));
    }

    public function destroy(Room $room)
    {
        $blockId = $room->block_id;

        // The room's Wi-Fi networks stay on the block (room_id becomes empty).
        $room->delete();

        return redirect()
            ->route('blocks.show', $blockId)
            ->with('success', __('تم حذف الغرفة بنجاح'));
    }

    /** @return array{block_id:int, room_number:string, description:?string} */
    private function validated(Request $request, ?Room $room = null): array
    {
        $request->merge(['room_number' => trim((string) $request->input('room_number'))]);

        return $request->validate([
            'block_id' => ['required', 'integer', Rule::exists('blocks', 'id')],
            'room_number' => [
                'required', 'string', 'max:50',
                // The same number twice in one block is a mistake.
                Rule::unique('rooms', 'room_number')
                    ->where('block_id', $request->input('block_id'))
                    ->ignore($room?->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'block_id.required' => __('اختر البلوك.'),
            'block_id.exists' => __('البلوك المختار غير موجود.'),
            'room_number.required' => __('أدخل رقم الغرفة.'),
            'room_number.max' => __('رقم الغرفة طويل جداً.'),
            'room_number.unique' => __('توجد غرفة بهذا الرقم في هذا البلوك مسبقاً.'),
        ]);
    }
}
