<?php
declare(strict_types=1);

class RoleMiddleware
{
    public static function allow(array $roles): void
    {
        if (empty($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
            http_response_code(403);
            die('Access Denied');
        }
    }
}
