<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/BankModel.php';
require_once __DIR__ . '/../models/ChequeBookModel.php';

class BankController
{
    public function index(): void
    {
        Auth::check();

        $bankModel = new BankModel();
        $banks = $bankModel->getAll();

        require __DIR__ . '/../views/bank/index.php';
    }

    public function saveBank(): void
    {
        Auth::check();

        $bankModel = new BankModel();

        if (!empty($_POST['bank_id'])) {
            $bankModel->update($_POST);
            $_SESSION['success'] = 'Bank updated successfully';
        } else {
            $bankModel->create($_POST);
            $_SESSION['success'] = 'Bank added successfully';
        }

        header('Location: ' . BASE_URL . '/banks');
        exit;
    }

    public function saveChequeBook(): void
    {
        Auth::check();

        $bookModel = new ChequeBookModel();
        $bookModel->create($_POST);

        $_SESSION['success'] = 'Cheque book activated successfully';
        header('Location: ' . BASE_URL . '/banks');
        exit;
    }
}
