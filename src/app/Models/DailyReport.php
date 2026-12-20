<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'report_date',
    'type',
    'client_name',
    'problem',
    'solution',
    'notes',
    'user_id',
    'employee_name',
])]
class DailyReport extends Model
{
    /**
     * اختيار الحدث: المفتاح يُخزَّن في قاعدة البيانات،
     * والعنوان واللون يُعرضان في القائمة المنسدلة (بنفس ترتيب الجدول الأصلي).
     */
    public const TYPES = [
        'complain'                 => ['label' => 'Complain',                 'color' => 'dark-red'],
        'maintenance'              => ['label' => 'Maintenance',              'color' => 'gray'],
        'order_request'            => ['label' => 'Order / Request',          'color' => 'red'],
        'setup_supply_service'     => ['label' => 'Setup / Supply / Service', 'color' => 'light-green'],
        'income_transaction'       => ['label' => 'Income Transaction',       'color' => 'light-green'],
        'receive_from_atc_baghdad' => ['label' => 'Receive from ATC Baghdad', 'color' => 'purple'],
        'handover_delivery_note'   => ['label' => 'Handover/Delivery Note',   'color' => 'light-green'],
        'forward_to_atc_rumila'    => ['label' => 'Forward to ATC Rumila',    'color' => 'purple'],
        'todo'                     => ['label' => 'ToDo:',                    'color' => 'dark-red'],
        'inform'                   => ['label' => 'Inform:',                  'color' => 'gray'],
        'receive_from'             => ['label' => 'Receive from:',            'color' => 'purple'],
        'activation'               => ['label' => 'Activation',               'color' => 'dark-green'],
        'upgrade'                  => ['label' => 'Upgread',                  'color' => 'green'],
        'downgrade'                => ['label' => 'Downgrade',                'color' => 'pink'],
        'deactivate'               => ['label' => 'Deactivate',               'color' => 'dark-red'],
        'bandwidth_transfer'       => ['label' => 'Bandwidth transfer',       'color' => 'blue'],
    ];

    /** الأحداث التي يجب أن يُكتب فيها وصف المشكلة. */
    public const PROBLEM_REQUIRED = ['complain', 'maintenance'];

    /** أسماء الأيام حسب Carbon::dayOfWeek (0 = الأحد). */
    public const WEEKDAYS = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    /** أسماء الأشهر (1 = كانون الثاني / يناير). */
    public const MONTHS = [
        1 => 'كانون الثاني', 2 => 'شباط', 3 => 'آذار', 4 => 'نيسان',
        5 => 'أيار', 6 => 'حزيران', 7 => 'تموز', 8 => 'آب',
        9 => 'أيلول', 10 => 'تشرين الأول', 11 => 'تشرين الثاني', 12 => 'كانون الأول',
    ];

    /** ألوان الأحداث (نفس قيم .c-* في app.css) لملف PDF: [الخلفية, النص]. */
    public const COLORS = [
        'dark-red'    => ['#9b1c1c', '#ffffff'],
        'red'         => ['#ff3b30', '#ffffff'],
        'gray'        => ['#d1d1d6', '#1d1d1f'],
        'light-green' => ['#c8f0d0', '#14532d'],
        'dark-green'  => ['#1e7a3a', '#ffffff'],
        'green'       => ['#34c759', '#062b0c'],
        'purple'      => ['#e3d4f7', '#3b1d6e'],
        'pink'        => ['#f8c4cc', '#7a1022'],
        'blue'        => ['#c9d3f5', '#1f2a6b'],
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
        ];
    }

    public function getWeekdayNameAttribute(): string
    {
        return __(self::WEEKDAYS[$this->report_date->dayOfWeek]);
    }
}
