<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppSetting extends Model
{
    public const ADMIN_EMAIL_OTP_ENABLED = 'admin.email_otp_enabled';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function isAdminEmailOtpEnabled(): bool
    {
        if (app()->environment('local')) {
            return false;
        }

        $value = static::query()->where('key', self::ADMIN_EMAIL_OTP_ENABLED)->value('value');

        if ($value === null) {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setAdminEmailOtpEnabled(bool $enabled, ?int $updatedBy = null): self
    {
        return static::updateOrCreate(
            ['key' => self::ADMIN_EMAIL_OTP_ENABLED],
            [
                'value' => $enabled ? '1' : '0',
                'updated_by' => $updatedBy,
            ]
        );
    }
}
