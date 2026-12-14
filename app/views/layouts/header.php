<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
// Fetch Active FY for Header Display
require_once __DIR__ . '/../../models/FinancialYearModel.php';
$activeFY = (new FinancialYearModel())->getActive();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary shadow-sm sticky-top">
    <div class="container-fluid">

        <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= BASE_URL ?>/dashboard">
            <i class="fa fa-building-columns me-2"></i>
            <?= APP_NAME ?>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/dashboard">
                        <i class="fa fa-gauge"></i> Dashboard
                    </a>
                </li>
                
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/financial-years">
                        <i class="fa fa-calendar-days"></i> Fin. Years
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/users">
                        <i class="fa fa-users"></i> Users
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                
                <?php if(!empty($activeFY)): ?>
                    <span class="badge bg-warning text-dark shadow-sm d-flex align-items-center px-3 py-2">
                        <i class="fa fa-calendar-check me-2"></i> 
                        Session: <?= htmlspecialchars($activeFY['year_name']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-danger shadow-sm px-3 py-2">
                        <i class="fa fa-exclamation-triangle me-1"></i> No Active Session
                    </span>
                <?php endif; ?>

                <div class="text-white small ms-2 d-none d-lg-block">
                    <i class="fa fa-user-shield me-1"></i>
                    <?= strtoupper($_SESSION['role']) ?>
                </div>

                <a href="<?= BASE_URL ?>/logout" class="btn btn-sm btn-outline-light">
                    <i class="fa fa-right-from-bracket"></i> Logout
                </a>
            </div>

        </div>
    </div>
</nav>

<div class="container-fluid mt-4 mb-5">