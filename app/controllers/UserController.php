<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';

class UserController
{
    private UserModel $model;

    public function __construct()
    {
        Auth::check();
        RoleMiddleware::allow(['admin']);
        $this->model = new UserModel();
    }

    public function index(): void
    {
        $users = $this->model->getAll();
        require __DIR__ . '/../views/users/index.php';
    }

    public function store(): void
    {
        Auth::check(); // Ensure only logged-in users access
        
        // Security Check
        if ($_SESSION['role'] !== 'admin') {
            die("Access Denied");
        }

        // CSRF Check
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = "Security Token Expired. Please try again.";
            header('Location: ' . BASE_URL . '/users');
            exit;
        }

        try {
            // Validation
            if (empty($_POST['username']) || empty($_POST['password'])) {
                throw new Exception("Username and Password are required.");
            }

            // Attempt Create
            $this->model->create(
                trim($_POST['username']),
                $_POST['password'],
                $_POST['role']
            );

            $_SESSION['success'] = "User created successfully!";

        } catch (PDOException $e) {
            // MySQL Error 1062 = Duplicate Entry (Unique Constraint)
            if ($e->errorInfo[1] == 1062) {
                $_SESSION['error'] = "Error: This username is already taken.";
            } else {
                $_SESSION['error'] = "Database Error: " . $e->getMessage();
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/users');
        exit;
    }

    public function toggle(): void
    {
        // 1. Auth Check
        Auth::check();
        if ($_SESSION['role'] !== 'admin') {
            die("Access Denied");
        }

        // 2. Perform Action
        $this->model->toggleStatus((int)$_GET['id']);

        // 3. Set SweetAlert Message
        $_SESSION['success'] = "User status updated successfully.";

        // 4. Redirect
        header('Location: ' . BASE_URL . '/users');
        exit;
    }

    // Show the "Change Password" Form
    public function changePassword(int $id): void {
        Auth::check();
        
        // Security: Only Admin can change passwords
        if ($_SESSION['role'] !== 'admin') {
            die("Access Denied");
        }

        // Fetch user to confirm they exist
        $user = (new UserModel())->getById($id);
        if (!$user) {
            $_SESSION['error'] = "User not found.";
            header("Location: " . BASE_URL . "/users");
            exit;
        }

        require __DIR__ . '/../views/users/change_password.php';
    }

    // Process the Password Update
    public function updatePassword(int $id): void {
        Auth::check();

        // Security Check
        if ($_SESSION['role'] !== 'admin') {
            die("Access Denied");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            // 1. Validation: Length
            if (strlen($newPass) < 6) {
                $_SESSION['error'] = "Password must be at least 6 characters.";
                header("Location: " . BASE_URL . "/users/change-password/$id");
                exit;
            }

            // 2. Validation: Matching
            if ($newPass !== $confirmPass) {
                $_SESSION['error'] = "Passwords do not match.";
                header("Location: " . BASE_URL . "/users/change-password/$id");
                exit;
            }

            // 3. Update (Pass PLAIN TEXT -> Model handles hashing)
            (new UserModel())->updatePassword($id, $newPass);

            // 4. Success & Redirect
            $_SESSION['success'] = "Password changed successfully.";
            header("Location: " . BASE_URL . "/users");
            exit;
        }
    }
}
