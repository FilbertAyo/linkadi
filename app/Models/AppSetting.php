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

    public static function valueFor(string $key): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * Store a value, or remove the setting when the value is null.
     */
    public static function store(string $key, ?string $value, ?int $updatedBy = null): void
    {
        if ($value === null) {
            static::query()->where('key', $key)->delete();

            return;
        }

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $updatedBy]
        );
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
