<?php
declare(strict_types=1);

function checkSessionTimeout(): void
{
    if (!isset($_SESSION['LAST_ACTIVITY'])) {
        $_SESSION['LAST_ACTIVITY'] = time();
        return;
    }

    if (time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: /');
        exit;
    }

    $_SESSION['LAST_ACTIVITY'] = time();
}

function logout(): void
{
    session_unset();
    session_destroy();
    header('Location: /');
    exit;
}
