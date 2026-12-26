<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DeviceToken extends Model
{
    protected $fillable = ['token_hash', 'token', 'platform', 'user_id', 'access_token_id'];

    protected $hidden = ['token'];

    /**
     * أجهزة مستخدمين ما زالت جلسة دخولهم قائمة. تسجيل الخروج أو تغيير كلمة
     * المرور أو حذف الحساب يحذف رمز الجلسة، فيتوقف الإرسال الشخصي للجهاز.
     */
    public function scopeSignedIn(Builder $query): Builder
    {
        return $query->whereNotNull('user_id')->whereExists(function ($q) {
            $q->select(DB::raw(1))
                ->from('personal_access_tokens')
                ->whereColumn('personal_access_tokens.id', 'device_tokens.access_token_id');
        });
    }
}
