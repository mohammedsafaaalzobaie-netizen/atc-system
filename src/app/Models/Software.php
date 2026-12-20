<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Software extends Model
{
    // ترتيب التصنيفات في الصفحة الرئيسية ونموذج الإضافة. أي تصنيف آخر يظهر قبل "أخرى".
    public const CATEGORIES = ['برامج الحاسبة', 'برامج الإنترنت', 'الحماية', 'أدوات الصيانة', 'ضغط الملفات', 'التعريفات', 'النسخ الاحتياطي', 'الوسائط', 'برامج التصميم', 'أخرى'];

     protected $fillable = [
        'name', 'slug',
        'short_description',
        'description',
        'version',
        'size',
        'platform',
        'category',
        'icon',
        'file_path',
        'download_url',
        'is_featured',
        'is_published',
        'downloads',
    ];

   protected $casts = [
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'downloads' => 'integer',
    ];
}
