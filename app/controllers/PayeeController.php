<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/PayeeModel.php';

class PayeeController
{
    private PayeeModel $model;

    public function __construct()
    {
        Auth::check();
        $this->model = new PayeeModel();
    }

    public function index(): void
    {
        $payees = $this->model->getAll();
        require __DIR__ . '/../views/payees/index.php';
    }

    public function create(): void
    {
        require __DIR__ . '/../views/payees/create.php';
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (empty($_POST['name'])) {
                $_SESSION['error'] = 'Payee Name is required';
                header('Location: ' . BASE_URL . '/payees/create');
                exit;
            }

            $this->model->create($_POST);
            $_SESSION['success'] = 'Payee added successfully';
            header('Location: ' . BASE_URL . '/payees');
            exit;
        }
    }

    public function edit(int $id): void
    {
        $payee = $this->model->getById($id);
        if (!$payee) {
            $_SESSION['error'] = 'Payee not found';
            header('Location: ' . BASE_URL . '/payees');
            exit;
        }
        require __DIR__ . '/../views/payees/edit.php';
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update($_POST);
            $_SESSION['success'] = 'Payee updated successfully';
            header('Location: ' . BASE_URL . '/payees');
            exit;
        }
    }

    public function toggle(): void
    {
        if (isset($_GET['id'])) {
            $this->model->toggle((int)$_GET['id']);
            $_SESSION['success'] = 'Payee status updated';
        }
        header('Location: ' . BASE_URL . '/payees');
        exit;
    }
}