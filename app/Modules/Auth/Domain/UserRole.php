<?php

namespace App\Modules\Auth\Domain;

/**
 * Authoritative RBAC roles supported by SafeClick.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::Admin => '/admin/dashboard',
            self::Teacher => '/teacher/dashboard',
            self::Student => '/student/dashboard',
        };
    }
}
