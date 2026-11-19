<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class AdminConfig
{
    private const ALERT_EMAIL_KEY = 'admin_alert_email';

    public static function getAlertEmail(): ?string
    {
        return Cache::remember('config_' . self::ALERT_EMAIL_KEY, 300, function () {
            return Setting::get(self::ALERT_EMAIL_KEY, config('mail.from.address'));
        });
    }

    public static function setAlertEmail(string $email): void
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Setting::set(self::ALERT_EMAIL_KEY, $email);
            Cache::forget('config_' . self::ALERT_EMAIL_KEY);
        } else {
            throw new \InvalidArgumentException("Invalid email format provided for admin alert.");
        }
    }
}
