<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/session_helper.php';

class Auth
{
    public static function check(): void
    {
        checkSessionTimeout();

        if (empty($_SESSION['user_id'])) {
            header('Location: /');
            exit;
        }
    }
}
