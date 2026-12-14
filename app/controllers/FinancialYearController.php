<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/FinancialYearModel.php';

class FinancialYearController
{
    public function index(): void
    {
        Auth::check();
        
        // Only Admin should access this
        if ($_SESSION['role'] !== 'admin') {
            $_SESSION['error'] = 'Access Denied';
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }

        $fyModel = new FinancialYearModel();
        $years = $fyModel->getAll();

        require __DIR__ . '/../views/financial_years/index.php';
    }

    public function toggle(): void
    {
        Auth::check();
        
        // Only Admin
        if ($_SESSION['role'] !== 'admin') {
            die('Access Denied');
        }

        $id = (int)$_GET['id'];
        (new FinancialYearModel())->toggle($id);

        $_SESSION['success'] = 'Financial Year status updated';
        header('Location: ' . BASE_URL . '/financial-years');
        exit;
    }
}