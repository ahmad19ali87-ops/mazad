<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {email : بريد المدير} {--name=مدير النظام : اسم المدير}';

    protected $description = 'إنشاء مدير (أو ترقية مستخدم موجود وتعيين كلمة مرور جديدة له) بكلمة مرور تُدخل بشكل مخفي';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('البريد الإلكتروني غير صالح.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('كلمة المرور');
        $confirm = (string) $this->secret('تأكيد كلمة المرور');

        if ($password !== $confirm) {
            $this->error('كلمتا المرور غير متطابقتين.');
            return self::FAILURE;
        }

        if (mb_strlen($password) < 12) {
            $this->error('كلمة المرور يجب ألا تقل عن 12 حرفاً.');
            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        $attributes = [
            'password' => $password, // يُشفَّر تلقائياً عبر cast المسمى hashed
            'role' => 'admin',
            'is_verified' => true,
            'email_verified_at' => now(),
        ];

        if ($existing) {
            $existing->forceFill($attributes)->save();
            $this->info("تمت ترقية الحساب {$email} إلى مدير وتعيين كلمة المرور الجديدة.");
        } else {
            User::create(['name' => (string) $this->option('name'), 'email' => $email] + $attributes);
            $this->info("تم إنشاء المدير {$email}.");
        }

        return self::SUCCESS;
    }
}
