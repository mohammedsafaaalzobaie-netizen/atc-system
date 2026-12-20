<?php

namespace App\Http\Controllers;

use App\Models\Software;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SoftwareController extends Controller
{
    // ملفات البرامج تُحفظ على القرص الخاص (storage/app/private) حتى لا يصل إليها
    // Apache مباشرة ولا يُنفَّذ أي ملف مرفوع. التحميل يمر دائماً عبر download().
    private const FILES_DISK = 'local';
    private const FILES_DIR = 'software/files';

    // الحد الأقصى لحجم ملف البرنامج بالكيلوبايت (10GB)
    private const MAX_FILE_KB = 10 * 1024 * 1024;

    // الصفحة الرئيسية (/ و /home): كل البرامج المنشورة مقسمة حسب التصنيف
    public function home()
    {
        $order = array_flip(Software::CATEGORIES);
        $otherPosition = ($order['أخرى'] ?? count($order)) - 0.5;

        $groups = Software::where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Software $software) => $software->category ?: 'أخرى')
            ->sortBy(fn ($items, string $category) => $order[$category] ?? $otherPosition);

        return view('welcome', compact('groups'));
    }

    // صفحة كل البرامج
    public function index()
    {
        $featured = Software::where('is_published', true)
            ->where('is_featured', true)
            ->latest()
            ->take(6)
            ->get();

        $softwares = Software::where('is_published', true)
            ->latest()
            ->paginate(12);

        return view('softwares.index', compact('featured', 'softwares'));
    }

    // تفاصيل البرنامج
    public function show(Software $software)
    {
        abort_unless($software->is_published, 404);

        return view('softwares.show', compact('software'));
    }

    // قائمة البرامج في لوحة الإدارة
    public function adminIndex()
    {
        $softwares = Software::latest()->paginate(15);

        return view('admin.softwares.index', compact('softwares'));
    }

    // صفحة إضافة برنامج
    public function create()
    {
        return view('admin.softwares.create');
    }

    // حفظ برنامج جديد
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        if (!$request->hasFile('file') && !$request->filled('download_url')) {
            return back()
                ->withErrors(['file' => __('يجب رفع ملف البرنامج أو إدخال رابط تحميل.')])
                ->withInput();
        }

        $iconPath = null;
        $filePath = null;
        $size = $validated['size'] ?? null;

        if ($request->hasFile('icon')) {
            $iconPath = $request->file('icon')
                ->store('software/icons', 'public');
        }

        if ($request->hasFile('file')) {
            $filePath = $this->storeProgramFile($request->file('file'));
            $size = $size ?: $this->humanSize($request->file('file')->getSize());
        }

        $slug = Str::slug($validated['name']);

        if (!$slug) {
            $slug = 'software';
        }

        $baseSlug = $slug;
        $counter = 1;

        while (Software::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        Software::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'version' => $validated['version'] ?? null,
            'size' => $size,
            'platform' => $validated['platform'],
            'category' => $validated['category'],
            'icon' => $iconPath,
            'file_path' => $filePath,
            'download_url' => $validated['download_url'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()
            ->route('admin.softwares.index')
            ->with('success', __('تمت إضافة البرنامج بنجاح.'));
    }

    // صفحة تعديل برنامج
    public function edit(Software $software)
    {
        return view('admin.softwares.edit', compact('software'));
    }

    // تحديث البرنامج
    public function update(Request $request, Software $software)
    {
        $validated = $request->validate($this->rules());

        if (!$request->hasFile('file') &&
            !$request->filled('download_url') &&
            !$software->file_path &&
            !$software->download_url) {
            return back()
                ->withErrors(['file' => __('يجب رفع ملف البرنامج أو إدخال رابط تحميل.')])
                ->withInput();
        }

        $slug = Str::slug($validated['name']) ?: 'software';
        $baseSlug = $slug;
        $counter = 1;

        while (
            Software::where('slug', $slug)
                ->where('id', '!=', $software->id)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $size = $validated['size'] ?? null;

        if ($request->hasFile('icon')) {
            if ($software->icon) {
                Storage::disk('public')->delete($software->icon);
            }

            $software->icon = $request->file('icon')
                ->store('software/icons', 'public');
        }

        if ($request->hasFile('file')) {
            $this->deleteProgramFile($software->file_path);

            $software->file_path = $this->storeProgramFile($request->file('file'));

            // ملف جديد: الحجم يُحسب من الملف نفسه
            $size = $this->humanSize($request->file('file')->getSize());
        }

        $software->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'version' => $validated['version'] ?? null,
            'size' => $size,
            'platform' => $validated['platform'],
            'category' => $validated['category'],
            'download_url' => $validated['download_url'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.softwares.index')
            ->with('success', __('تم تحديث البرنامج بنجاح.'));
    }

    // حذف البرنامج
    public function destroy(Software $software)
    {
        if ($software->icon) {
            Storage::disk('public')->delete($software->icon);
        }

        $this->deleteProgramFile($software->file_path);

        $software->delete();

        return redirect()
            ->route('admin.softwares.index')
            ->with('success', __('تم حذف البرنامج بنجاح.'));
    }

    // تحميل البرنامج
    public function download(Software $software)
    {
        abort_unless($software->is_published, 404);

        $absolute = $this->programFileAbsolutePath($software->file_path);

        if ($absolute) {
            $software->increment('downloads');

            // BinaryFileResponse: يرسل الملف بدون تحميله في الذاكرة ويدعم استكمال التحميل (Range)
            return response()->download($absolute, basename($software->file_path), [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if ($software->download_url) {
            $software->increment('downloads');

            return redirect()->away($software->download_url);
        }

        abort(404, __('ملف التحميل غير متوفر.'));
    }

    // قواعد التحقق المشتركة بين الإضافة والتعديل.
    // ملف البرنامج يقبل أي امتداد (exe, msi, zip, rar, apk, iso ...).
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'version' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:100',
            'platform' => 'required|string|max:100',
            'category' => 'required|string|max:100',
            'icon' => 'nullable|image|max:5120',
            'file' => 'nullable|file|max:' . self::MAX_FILE_KB,
            'download_url' => 'nullable|url|max:2048',
            'is_featured' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ];
    }

    // يحفظ الملف باسمه وامتداده الأصليين داخل مجلد عشوائي:
    // software/files/{uuid}/{original-name.exe}
    private function storeProgramFile(UploadedFile $file): string
    {
        $name = $this->safeFileName($file->getClientOriginalName());
        $dir = self::FILES_DIR . '/' . Str::uuid();

        $path = Storage::disk(self::FILES_DISK)->putFileAs($dir, $file, $name);

        abort_unless($path, 500, __('تعذّر حفظ ملف البرنامج على السيرفر.'));

        return $path;
    }

    // يحذف ملف البرنامج من القرص الخاص، أو من القرص العام للملفات القديمة
    private function deleteProgramFile(?string $path): void
    {
        if (!$path) {
            return;
        }

        $private = Storage::disk(self::FILES_DISK);

        if ($private->exists($path)) {
            $private->delete($path);

            $dir = dirname($path);
            if ($dir !== self::FILES_DIR && Str::startsWith($dir, self::FILES_DIR . '/') && empty($private->allFiles($dir))) {
                $private->deleteDirectory($dir);
            }

            return;
        }

        Storage::disk('public')->delete($path);
    }

    // المسار الكامل للملف: القرص الخاص أولاً، ثم القرص العام للبرامج التي رُفعت قبل هذا التعديل
    private function programFileAbsolutePath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        foreach ([self::FILES_DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->path($path);
            }
        }

        return null;
    }

    // اسم ملف آمن: بدون مسارات أو رموز تحكم، مع الإبقاء على الحروف العربية والامتداد
    private function safeFileName(string $original): string
    {
        $name = basename(str_replace('\\', '/', $original));
        $name = preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*]+/u', '_', $name) ?? '';
        $name = trim($name, " .");

        if ($name === '') {
            $name = 'program';
        }

        // حد أقصى لطول الاسم مع الحفاظ على الامتداد
        if (mb_strlen($name) > 150) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $base = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 140);
            $name = $ext !== '' ? $base . '.' . $ext : $base;
        }

        return $name;
    }

    private function humanSize(int|false $bytes): ?string
    {
        if (!$bytes) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), $i >= 2 ? 1 : 0) . ' ' . $units[$i];
    }
}
