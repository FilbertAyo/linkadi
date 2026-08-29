<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Registration = 'registration';
    case PasswordReset = 'password_reset';
    case PhoneVerify = 'phone_verify';
    case PhoneChange = 'phone_change';
    case AdminLogin = 'admin_login';
}
