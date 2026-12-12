<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Role - the three roles that exist in users.role (spelling kept as in the database).
 */
final class Role
{
    public const ADMINISTRATOR = 'Administrator';
    public const STAFF         = 'Staff';
    public const TEACHER       = 'Teacher';

    public const ALL = [self::ADMINISTRATOR, self::STAFF, self::TEACHER];
}
