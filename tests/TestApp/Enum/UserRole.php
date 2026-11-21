<?php
declare(strict_types=1);

namespace TestApp\Enum;

/**
 * Application user roles.
 */
enum UserRole: string
{
    case ADMIN = 'admin';
    case MODERATOR = 'moderator';
    case USER = 'user';
    case GUEST = 'guest';
    case EDITOR = 'editor';
    case VIEWER = 'viewer';
}
