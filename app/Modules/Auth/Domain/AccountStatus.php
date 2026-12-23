<?php

namespace App\Modules\Auth\Domain;

/**
 * Account lifecycle state for SafeClick users.
 */
enum AccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
