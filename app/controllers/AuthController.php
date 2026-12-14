<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';

class AuthController
{
   public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL);
            exit;
        }

        // CSRF CHECK
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['error'] = 'Invalid security token. Please refresh page.';
            header('Location: ' . BASE_URL);
            exit;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $_SESSION['error'] = 'Username and password required';
            header('Location: ' . BASE_URL);
            exit;
        }

        $db = Database::getConnection();

        $stmt = $db->prepare(
            "SELECT user_id, password_hash, role 
            FROM users 
            WHERE username = :username AND is_active = 1"
        );
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $_SESSION['error'] = 'Invalid username or password';
            header('Location: ' . BASE_URL);
            exit;
        }

        // LOGIN SUCCESS
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['LAST_ACTIVITY'] = time();

        // Optional: regenerate session ID for security
        session_regenerate_id(true);

        header('Location: ' . BASE_URL . '/dashboard');
        exit;
    }


    private function logLogin(PDO $db, ?int $userId, string $status): void
    {
        if (!$userId) return;

        $stmt = $db->prepare(
            "INSERT INTO login_logs (user_id, ip_address, user_agent, status)
             VALUES (:uid, :ip, :ua, :status)"
        );
        $stmt->execute([
            ':uid' => $userId,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            ':status' => $status
        ]);
    }
}
