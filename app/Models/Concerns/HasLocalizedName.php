<?php

namespace App\Models\Concerns;

trait HasLocalizedName
{
    /** الاسم بلغة الواجهة الحالية، مع الرجوع إلى العربي إن لم يوجد اسم إنجليزي. */
    public function getLocalNameAttribute(): string
    {
        if (app()->getLocale() === 'en' && !empty($this->name_en)) {
            return $this->name_en;
        }

        return (string) $this->name_ar;
    }
}
