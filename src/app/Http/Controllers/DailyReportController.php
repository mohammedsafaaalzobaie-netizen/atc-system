<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DailyReportController extends Controller
{
    /** أقصى عدد صفوف في ملف PDF واحد. */
    private const PDF_LIMIT = 3000;

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $reports = $this->filteredQuery($filters)
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(31)
            ->withQueryString();

        return view('reports.index', [
            'reports' => $reports,
            'types'   => DailyReport::TYPES,
            'filters' => $filters,
            'years'   => $this->availableYears(),
            'months'  => DailyReport::MONTHS,
            'period'  => $this->periodLabel($filters),
        ]);
    }

    /**
     * تصدير التقارير (بنفس الفلتر الحالي) كملف PDF يدعم العربية.
     * يتطلب الحزمة mpdf/mpdf، وإن لم تكن مثبتة تُعرض نسخة للطباعة.
     */
    public function pdf(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters);
        $total = (clone $query)->count();

        $data = [
            'reports'     => $query->orderBy('report_date')->orderBy('id')->limit(self::PDF_LIMIT)->get(),
            'total'       => $total,
            'limit'       => self::PDF_LIMIT,
            'types'       => DailyReport::TYPES,
            'colors'      => DailyReport::COLORS,
            'period'      => $this->periodLabel($filters),
            'typeLabel'   => $filters['type'] ? DailyReport::TYPES[$filters['type']]['label'] : null,
            'search'      => $filters['q'],
            'generatedBy' => $request->user()->name,
            'generatedAt' => now(),
            'rtl'         => app()->getLocale() === 'ar',
            'appName'     => \App\Support\Settings::appName(),
            'logoPath'    => \App\Support\Settings::pdfLogoPath(),
        ];

        if (! class_exists(\Mpdf\Mpdf::class)) {
            return view('reports.pdf', $data + ['printMode' => true]);
        }

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => 'A4-L',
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
        $mpdf->SetTitle(__('التقارير اليومية') . ' — ' . $data['period']);
        $mpdf->SetFooter('{PAGENO} / {nbpg}');
        $mpdf->WriteHTML(view('reports.pdf', $data + ['printMode' => false])->render());

        $name = 'daily-reports-' . $this->fileSuffix($filters) . '.pdf';

        return response($mpdf->Output($name, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());

        // اسم الموظف يؤخذ تلقائياً من المستخدم المسجّل دخوله
        $validated['user_id'] = $request->user()->id;
        $validated['employee_name'] = $request->user()->name;

        DailyReport::create($validated);

        return redirect()
            ->route('reports.index', $this->filterParams($request))
            ->with('success', __('تمت إضافة التقرير'));
    }

    public function update(Request $request, DailyReport $report)
    {
        // اسم الموظف لا يتغير عند التعديل
        $report->update($request->validate($this->rules(), $this->messages()));

        return redirect()
            ->route('reports.index', $this->filterParams($request) + ['page' => $request->input('page')])
            ->with('success', __('تم حفظ التقرير'));
    }

    public function destroy(Request $request, DailyReport $report)
    {
        $report->delete();

        return redirect()
            ->route('reports.index', $this->filterParams($request))
            ->with('success', __('تم حذف التقرير'));
    }

    /** قيم الفلتر من الرابط، بعد تنظيفها. */
    private function filters(Request $request): array
    {
        $int = function (string $key, int $min, int $max) use ($request): ?int {
            $value = filter_var($request->query($key), FILTER_VALIDATE_INT);

            return ($value !== false && $value >= $min && $value <= $max) ? $value : null;
        };

        $type = $request->query('type');

        return [
            'year'  => $int('year', 2000, 2100),
            'month' => $int('month', 1, 12),
            'day'   => $int('day', 1, 31),
            'type'  => is_string($type) && isset(DailyReport::TYPES[$type]) ? $type : null,
            'q'     => trim(mb_substr((string) $request->query('q', ''), 0, 100)),
        ];
    }

    private function filteredQuery(array $f): Builder
    {
        return DailyReport::query()
            ->when($f['year'], fn ($q, $v) => $q->whereYear('report_date', $v))
            ->when($f['month'], fn ($q, $v) => $q->whereMonth('report_date', $v))
            ->when($f['day'], fn ($q, $v) => $q->whereDay('report_date', $v))
            ->when($f['type'], fn ($q, $v) => $q->where('type', $v))
            ->when($f['q'] !== '', function ($q) use ($f) {
                $like = '%' . addcslashes($f['q'], '\\%_') . '%';
                $q->where(fn ($w) => $w
                    ->where('client_name', 'like', $like)
                    ->orWhere('problem', 'like', $like)
                    ->orWhere('solution', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhere('employee_name', 'like', $like));
            });
    }

    /** الفلتر الحالي (من الحقل المخفي في النماذج) للرجوع لنفس النتائج بعد الحفظ. */
    private function filterParams(Request $request): array
    {
        parse_str((string) $request->input('return_query', ''), $params);

        return array_filter(
            array_intersect_key($params, array_flip(['year', 'month', 'day', 'type', 'q'])),
            fn ($v) => is_string($v) && $v !== ''
        );
    }

    private function availableYears(): array
    {
        return DailyReport::query()
            ->selectRaw('DISTINCT YEAR(report_date) AS y')
            ->pluck('y')
            ->map(fn ($y) => (int) $y)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /** وصف الفترة المختارة، مثل: "15 ديسمبر 2026" أو "كل التواريخ". */
    private function periodLabel(array $f): string
    {
        $parts = [];
        if ($f['day']) {
            $parts[] = $f['day'];
        }
        if ($f['month']) {
            $parts[] = __(DailyReport::MONTHS[$f['month']]);
        }
        if ($f['year']) {
            $parts[] = $f['year'];
        }

        return $parts ? implode(' ', $parts) : __('كل التواريخ');
    }

    private function fileSuffix(array $f): string
    {
        $parts = array_filter([
            $f['year'],
            $f['month'] ? sprintf('%02d', $f['month']) : null,
            $f['day'] ? sprintf('%02d', $f['day']) : null,
        ]);

        return $parts ? implode('-', $parts) : 'all';
    }

    private function messages(): array
    {
        return [
            'problem.required' => __('حقل المشكلة مطلوب لأحداث Complain و Maintenance.'),
        ];
    }

    private function rules(): array
    {
        return [
            'report_date' => ['required', 'date'],
            'type'        => ['required', Rule::in(array_keys(DailyReport::TYPES))],
            'client_name' => ['nullable', 'string', 'max:255'],
            'problem'     => [Rule::requiredIf(fn () => in_array(request('type'), DailyReport::PROBLEM_REQUIRED, true)), 'nullable', 'string', 'max:5000'],
            'solution'    => ['nullable', 'string', 'max:5000'],
            'notes'       => ['nullable', 'string', 'max:5000'],
        ];
    }
}
