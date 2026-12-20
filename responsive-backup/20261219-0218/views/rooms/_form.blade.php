{{-- Shared by rooms/create and rooms/edit. Needs $room and $blocks. --}}
@if ($errors->any())
    <div class="alert alert--error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="form-grid form-grid--2">
    <div class="field">
        <label for="block_id">{{ __('البلوك') }}</label>
        <select id="block_id" name="block_id" required>
            <option value="">{{ __('اختر البلوك') }}</option>
            @foreach ($blocks as $block)
                <option value="{{ $block->id }}" @selected((string) old('block_id', $room->block_id) === (string) $block->id)>{{ $block->name }}</option>
            @endforeach
        </select>
        @error('block_id') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="room_number">{{ __('رقم الغرفة') }}</label>
        <input id="room_number" type="text" name="room_number" value="{{ old('room_number', $room->room_number) }}" dir="auto" maxlength="50" required autofocus>
        @error('room_number') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field wide">
        <label for="description">{{ __('الوصف') }}</label>
        <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $room->description) }}</textarea>
        @error('description') <span class="error-text">{{ $message }}</span> @enderror
    </div>
</div>
