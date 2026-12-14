<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/FinancialYearModel.php';
require_once __DIR__ . '/../models/DashboardModel.php'; // Load the new model

class DashboardController
{
    public function index(): void
    {
        Auth::check();

        // 1. Get Active Year
        $fyModel = new FinancialYearModel();
        $activeFY = $fyModel->getActive();
        
        // If no active year, use 0 (Model handles empty queries gracefully)
        $fyId = $activeFY['financial_year_id'] ?? 0;

        // 2. Get Stats & Chart Data from DashboardModel
        $dashboardModel = new DashboardModel();
        
        // This returns the nested array structure required by the new View
        // $stats['bills']['total'], $stats['bills']['month'], etc.
        $stats = $dashboardModel->getStats($fyId);
        
        $monthlyData = $dashboardModel->getMonthlyExpense($fyId);
        $headData = $dashboardModel->getHeadWiseExpense($fyId);

        require __DIR__ . '/../views/dashboard/index.php';
    }
}