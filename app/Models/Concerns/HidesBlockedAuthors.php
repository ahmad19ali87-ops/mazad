<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * يخفي محتوى الحسابات الموقوفة، ومحتوى من حظرهم المشاهد. المدير يرى كل شيء.
 */
trait HidesBlockedAuthors
{
    protected static function bootHidesBlockedAuthors(): void
    {
        static::addGlobalScope('visibleAuthors', function (Builder $query) {
            // الجلسة للموقع، والتوكن للتطبيق
            $viewer = auth()->user() ?? auth('sanctum')->user();

            if ($viewer?->isAdmin()) {
                return;
            }

            $column = $query->getModel()->getTable() . '.user_id';
            $query->whereNotIn($column, DB::table('users')->whereNotNull('banned_at')->select('id'));

            if ($viewer) {
                $query->whereNotIn($column, DB::table('user_blocks')->where('user_id', $viewer->id)->select('blocked_id'));
            }
        });
    }
}
