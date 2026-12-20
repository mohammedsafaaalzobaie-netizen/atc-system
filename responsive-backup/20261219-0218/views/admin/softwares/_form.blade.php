@php
    /** @var \App\Models\Software|null $software */
    $software = $software ?? null;
    $platforms = ['Windows', 'macOS', 'Linux', 'Android', 'iOS', 'متعدد الأنظمة'];
    $categories = ['برامج الحاسبة', 'برامج الإنترنت', 'الحماية', 'أدوات الصيانة', 'ضغط الملفات', 'التعريفات', 'النسخ الاحتياطي', 'الوسائط', 'برامج التصميم', 'أخرى'];
    // keep a category saved earlier even if it is no longer in the list
    if ($software?->category && ! in_array($software->category, $categories, true)) {
        $categories[] = $software->category;
    }
@endphp

<div class="form-grid form-grid--2">
    <div class="field">
        <label for="name">{{ __('اسم البرنامج *') }}</label>
        <input id="name" type="text" name="name" value="{{ old('name', $software?->name) }}" placeholder="{{ __('مثال: Google Chrome') }}" required>
        @error('name') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="version">{{ __('الإصدار') }}</label>
        <input id="version" type="text" name="version" value="{{ old('version', $software?->version) }}" placeholder="{{ __('مثال: 120.0') }}" dir="ltr">
        @error('version') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="platform">{{ __('نظام التشغيل *') }}</label>
        <select id="platform" name="platform" required>
            <option value="">{{ __('اختر النظام') }}</option>
            @foreach ($platforms as $platform)
                <option value="{{ $platform }}" @selected(old('platform', $software?->platform) == $platform)>{{ __($platform) }}</option>
            @endforeach
        </select>
        @error('platform') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="category">{{ __('التصنيف *') }}</label>
        <select id="category" name="category" required>
            <option value="">{{ __('اختر التصنيف') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $software?->category) == $category)>{{ __($category) }}</option>
            @endforeach
        </select>
        @error('category') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="size">{{ __('حجم البرنامج') }}</label>
        <input id="size" type="text" name="size" value="{{ old('size', $software?->size) }}" placeholder="{{ __('مثال: 150 MB') }}">
        @error('size') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="download_url">{{ __('رابط التحميل الخارجي') }}</label>
        <input id="download_url" type="url" name="download_url" value="{{ old('download_url', $software?->download_url) }}" placeholder="https://example.com/download" dir="ltr">
        @error('download_url') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field wide">
        <label for="short_description">{{ __('وصف مختصر') }}</label>
        <textarea id="short_description" name="short_description" rows="3" placeholder="{{ __('اكتب نبذة مختصرة عن البرنامج...') }}">{{ old('short_description', $software?->short_description) }}</textarea>
        @error('short_description') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field wide">
        <label for="description">{{ __('التفاصيل الكاملة للبرنامج') }}</label>
        <textarea id="description" name="description" rows="6" placeholder="{{ __('اكتب تفاصيل البرنامج ومميزاته وطريقة استخدامه...') }}">{{ old('description', $software?->description) }}</textarea>
        @error('description') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="iconInput">{{ $software?->icon ? __('تغيير أيقونة البرنامج') : __('أيقونة البرنامج') }}</label>
        <div class="cell-media">
            <img id="iconPreview" class="current-image" @if ($software?->icon) src="{{ asset('storage/' . $software->icon) }}" @else hidden @endif alt="{{ __('معاينة الأيقونة') }}">
            <input id="iconInput" type="file" name="icon" accept="image/*">
        </div>
        <span class="hint">{{ __('الصيغ المدعومة: JPG, PNG, WEBP — الحد الأقصى 5MB.') }}</span>
        @error('icon') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="fileInput">{{ $software ? __('رفع ملف جديد (اختياري)') : __('ملف البرنامج') }}</label>
        <input id="fileInput" type="file" name="file">
        <span class="hint">
            @if ($software)
                {{ $software->file_path ? __('يوجد ملف مرفوع حالياً') . ': ' . basename($software->file_path) : __('لا يوجد ملف مرفوع.') }}
            @else
                {{ __('يمكنك رفع ملف البرنامج أو إدخال رابط تحميل خارجي أعلاه.') }}
            @endif
            <br>{{ __('كل الامتدادات مقبولة (exe, msi, zip, rar, apk, iso ...) — الحد الأقصى 10GB.') }}
        </span>
        <span id="uploadStatus" class="hint" hidden></span>
        @error('file') <span class="error-text">{{ $message }}</span> @enderror
    </div>

    <div class="field wide">
        <span class="label">{{ __('إعدادات النشر') }}</span>
        <div class="checks checks-box">
            <label class="check">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $software?->is_featured))>
                {{ __('برنامج مميز') }}
            </label>
            <label class="check">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $software ? $software->is_published : true))>
                {{ __('نشر البرنامج') }}
            </label>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // رسالة أثناء رفع الملفات الكبيرة حتى لا يظن المستخدم أن الصفحة توقفت
    (() => {
        const fileInput = document.getElementById('fileInput');
        const status = document.getElementById('uploadStatus');
        const form = fileInput?.form;
        form?.addEventListener('submit', () => {
            if (!fileInput.files.length) return;
            const mb = (fileInput.files[0].size / 1024 / 1024).toFixed(1);
            status.textContent = '{{ __('جاري رفع الملف') }} (' + mb + ' MB)... {{ __('لا تغلق الصفحة حتى ينتهي الرفع.') }}';
            status.hidden = false;
            form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; });
        });
    })();

    document.getElementById('iconInput')?.addEventListener('change', (event) => {
        const file = event.target.files[0];
        const preview = document.getElementById('iconPreview');
        if (file && preview) {
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        }
    });
</script>
@endpush
