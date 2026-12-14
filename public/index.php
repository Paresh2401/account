<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| FRONT CONTROLLER
|--------------------------------------------------------------------------
| All requests are handled from here
*/

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/helpers/csrf_helper.php';
require_once __DIR__ . '/../app/helpers/currency_helper.php';

/*
|--------------------------------------------------------------------------
| NORMALIZE REQUEST PATH
|--------------------------------------------------------------------------
| BASE_URL = /public/index.php
*/
$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(BASE_URL, '/'); // public/index.php

$path = trim(str_replace($base, '', $uri), '/');

/*
|--------------------------------------------------------------------------
| ROUTES : AUTH (LOGIN)
|--------------------------------------------------------------------------
*/
if ($path === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/AuthController.php';
    (new AuthController())->login();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : LOGOUT
|--------------------------------------------------------------------------
*/
if ($path === 'logout') {
    require_once __DIR__ . '/../app/helpers/session_helper.php';
    logout();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : DASHBOARD
|--------------------------------------------------------------------------
*/
if ($path === 'dashboard') {
    require_once __DIR__ . '/../app/controllers/DashboardController.php';
    (new DashboardController())->index();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : USER MANAGEMENT
|--------------------------------------------------------------------------
*/
if ($path === 'users') {
    require_once __DIR__ . '/../app/controllers/UserController.php';
    (new UserController())->index();
    exit;
}

if ($path === 'users/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/UserController.php';
    (new UserController())->store();
    exit;
}

if ($path === 'users/toggle') {
    require_once __DIR__ . '/../app/controllers/UserController.php';
    (new UserController())->toggle();
    exit;
}

if (preg_match('#^users/change-password/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/UserController.php';
    (new UserController())->changePassword((int)$matches[1]);
    exit;
}
if (preg_match('#^users/update-password/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/UserController.php';
    (new UserController())->updatePassword((int)$matches[1]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : BILLS
|--------------------------------------------------------------------------
*/
if ($path === 'bills') {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->index();
    exit;
}

if ($path === 'bills/create') {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->create();
    exit;
}

if ($path === 'bills/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->store();
    exit;
}

if ($path === 'bills/details-by-head') {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->getDetailsByHead();
    exit;
}

if (preg_match('#^bills/edit/(\d+)$#', $path, $m)) {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->edit((int)$m[1]);
    exit;
}

if ($path === 'bills/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BillController.php';
    (new BillController())->delete();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : CHEQUES
|--------------------------------------------------------------------------
*/
if ($path === 'cheques/manage') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->manage();
    exit;
}

if ($path === 'bills/cheques' && isset($_GET['bill_id'])) {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->index((int)$_GET['bill_id']);
    exit;
}

if ($path === 'bills/cheques/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->update();
    exit;
}

if ($path === 'cheques/updateStatus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->updateStatus();
    exit;
}

if (preg_match('#^cheques/print/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->print((int)$matches[1]);
    exit;
}

// Batch Select Route
if (preg_match('#^cheques/batchSelect$#', $path)) {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->batchSelect();
    exit;
}

// Batch Print Route (Query params like ?ids=1,2,3 are automatically handled by $_GET)
if (preg_match('#^cheques/batchPrint$#', $path)) {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->batchPrint();
    exit;
}

// Bulk Assign Routes (Drag and Drop sequence generator)
if ($path === 'cheques/bulk-assign') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->bulkAssign();
    exit;
}

if ($path === 'cheques/bulk-assign-save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->bulkAssignSave();
    exit;
}

if ($path === 'cheques/save-layout') {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->saveLayout();
    exit;
}

// Save Cheque Layout Route
if (preg_match('#^cheque-layout/save$#', $path)) {
    require_once __DIR__ . '/../app/controllers/ChequeController.php';
    (new ChequeController())->saveLayout();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : VOUCHERS
|--------------------------------------------------------------------------
*/
if ($path === 'vouchers/edit' && isset($_GET['cheque_id'])) {
    require_once __DIR__ . '/../app/controllers/VoucherController.php';
    (new VoucherController())->edit();
    exit;
}

if ($path === 'vouchers/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/VoucherController.php';
    (new VoucherController())->update();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : HEAD DETAILS (ADMIN CONFIG)
|--------------------------------------------------------------------------
*/
if ($path === 'head-details') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->index();
    exit;
}

if ($path === 'head-details/create') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->create();
    exit;
}

if ($path === 'head-details/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->store();
    exit;
}

if (preg_match('#^head-details/edit/(\d+)$#', $path, $m)) {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->edit((int)$m[1]);
    exit;
}

if ($path === 'head-details/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->update();
    exit;
}

if ($path === 'head-details/toggle' && isset($_GET['id'])) {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->toggle();
    exit;
}
// ==========================================
// PAYEE MANAGEMENT ROUTES (NEW)
// ==========================================

if ($path === 'payees') {
    require_once __DIR__ . '/../app/controllers/PayeeController.php';
    (new PayeeController())->index();
    exit;
}

if ($path === 'payees/create') {
    require_once __DIR__ . '/../app/controllers/PayeeController.php';
    (new PayeeController())->create();
    exit;
}

if ($path === 'payees/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/PayeeController.php';
    (new PayeeController())->store();
    exit;
}

// Route for: payees/edit/{id}
if (strpos($path, 'payees/edit/') === 0) {
    $parts = explode('/', $path);
    // Check if ID exists and is numeric (e.g., payees/edit/14)
    if (isset($parts[2]) && is_numeric($parts[2])) {
        require_once __DIR__ . '/../app/controllers/PayeeController.php';
        (new PayeeController())->edit((int)$parts[2]);
        exit;
    }
}

if ($path === 'payees/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/PayeeController.php';
    (new PayeeController())->update();
    exit;
}

// Route for: payees/toggle?id={id}
if ($path === 'payees/toggle') {
    require_once __DIR__ . '/../app/controllers/PayeeController.php';
    (new PayeeController())->toggle();
    exit;
}

// ==========================================
// PAYEE REPORT ROUTES
// ==========================================

if ($path === 'reports/payee-balance-sheet') {
    require_once __DIR__ . '/../app/controllers/PayeeReportController.php';
    (new PayeeReportController())->index();
    exit;
}

if ($path === 'reports/payee-balance-sheet/generate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/PayeeReportController.php';
    (new PayeeReportController())->generate();
    exit;
}


/*
|--------------------------------------------------------------------------
| ROUTES : CHEQUE RULES (ADMIN CONFIG)
|--------------------------------------------------------------------------
*/
if ($path === 'cheque-rules') {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->index();
    exit;
}

if ($path === 'cheque-rules/create') {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->create();
    exit;
}

if ($path === 'cheque-rules/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->store();
    exit;
}

if ($path === 'cheque-rules/edit' && isset($_GET['id'])) {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->edit((int)$_GET['id']);
    exit;
}

if ($path === 'cheque-rules/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->update();
    exit;
}

if ($path === 'cheque-rules/toggle' && isset($_GET['id'])) {
    require_once __DIR__ . '/../app/controllers/ChequeRuleController.php';
    (new ChequeRuleController())->toggle();
    exit;
}

if ($path === 'banks') {
    require_once __DIR__ . '/../app/controllers/BankController.php';
    (new BankController())->index();
    exit;
}

if ($path === 'banks/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BankController.php';
    (new BankController())->saveBank();
    exit;
}

if ($path === 'banks/cheque-book/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BankController.php';
    (new BankController())->saveChequeBook();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : FINANCIAL YEARS
|--------------------------------------------------------------------------
*/
if ($path === 'financial-years') {
    require_once __DIR__ . '/../app/controllers/FinancialYearController.php';
    (new FinancialYearController())->index();
    exit;
}

if ($path === 'financial-years/toggle') {
    require_once __DIR__ . '/../app/controllers/FinancialYearController.php';
    (new FinancialYearController())->toggle();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : REPORTS
|--------------------------------------------------------------------------
*/
if ($path === 'reports/bill-register') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->billRegister();
    exit;
}

if ($path === 'reports/bill-register/print' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->previewBillRegister(); // Changed function name
    exit;
}

if ($path === 'reports/cheque-register') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->chequeRegister();
    exit;
}

if ($path === 'reports/cheque-register/preview' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->previewChequeRegister();
    exit;
}

if ($path === 'reports/cheque-register/export') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->exportChequeRegister();
    exit;
}

if ($path === 'reports/voucher-register') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->voucherRegister();
    exit;
}

// matches: /reports/voucher/print/123
if (preg_match('#^reports/voucher/print/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->previewVoucher((int)$matches[1]);
    exit;
}

// Quick Batch Print for Vouchers (e.g. 1-10 or 1,5,7)
if ($path === 'reports/voucher/batch-print' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ReportController.php';
    (new ReportController())->batchPrintVouchersByNumber();
    exit;
}

// ==========================================
// HEAD DETAIL WISE LEDGER ROUTES
// ==========================================

if ($path === 'reports/detail-wise-ledger') {
    require_once __DIR__ . '/../app/controllers/HeadDetailReportController.php';
    (new HeadDetailReportController())->index();
    exit;
}

if ($path === 'reports/detail-wise-ledger/generate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/HeadDetailReportController.php';
    (new HeadDetailReportController())->generate();
    exit;
}


// Master Cheque Groups Routes
if ($path === 'master-cheque-groups') {
    require_once __DIR__ . '/../app/controllers/MasterChequeGroupController.php';
    (new MasterChequeGroupController())->index();
    exit;
}
if ($path === 'master-cheque-groups/store') {
    require_once __DIR__ . '/../app/controllers/MasterChequeGroupController.php';
    (new MasterChequeGroupController())->store();
    exit;
}
if (preg_match('#^master-cheque-groups/edit/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/MasterChequeGroupController.php';
    (new MasterChequeGroupController())->edit((int)$matches[1]);
    exit;
}
if (preg_match('#^master-cheque-groups/update/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/MasterChequeGroupController.php';
    (new MasterChequeGroupController())->update((int)$matches[1]);
    exit;
}
if (preg_match('#^master-cheque-groups/delete/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/MasterChequeGroupController.php';
    (new MasterChequeGroupController())->delete((int)$matches[1]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : HEAD DETAILS (ADMIN CONFIG)
|--------------------------------------------------------------------------
*/
if ($path === 'head-details') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->index();
    exit;
}

// ---> ADD NEW ROUTES BELOW THIS LINE <---

/*
|--------------------------------------------------------------------------
| ROUTES : HEAD DETAILS AJAX REORDERING
|--------------------------------------------------------------------------
*/
if ($path === 'head_details/updateOrder' || $path === 'head-details/updateOrder') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->updateOrder();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : CLASSIFICATION REPORTS & ACCOUNTANT HIERARCHY
|--------------------------------------------------------------------------
*/

if ($path === 'hierarchy/index') {
    require_once __DIR__ . '/../app/controllers/HierarchyController.php';
    (new HierarchyController())->index();
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : CLASSIFICATION DOCUMENTS & MAPPING
|--------------------------------------------------------------------------
*/
if ($path === 'classifications') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->index();
    exit;
}

if ($path === 'classifications/create') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->create();
    exit;
}

if ($path === 'classification/report') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->report();
    exit;
}

if ($path === 'classifications/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->store();
    exit;
}

if (preg_match('#^classifications/manage/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->manage((int)$matches[1]);
    exit;
}

if ($path === 'classifications/get-head-details') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->getHeadDetails();
    exit;
}

if ($path === 'classifications/add-item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->addItem();
    exit;
}

if ($path === 'classifications/add-combined-item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->addCombinedItem();
    exit;
}

if (preg_match('#^classifications/remove-item/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->removeItem((int)$matches[1]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ROUTES : HEAD DETAILS (ADMIN CONFIG)
|--------------------------------------------------------------------------
*/
if ($path === 'head-details') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->index();
    exit;
}

// ---> ADD THESE NEW ROUTES FOR REORDER AND FORMULA SETUP <---

if ($path === 'head-details/reorder' || $path === 'head_details/reorder') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->reorder();
    exit;
}

if ($path === 'head-details/updateOrder' || $path === 'head_details/updateOrder') {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->updateOrder();
    exit;
}

if (preg_match('#^head-details/saveFormula/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    (new HeadDetailController())->saveFormula((int)$matches[1]);
    exit;
}

if (preg_match('#^head-details/formula/(\d+)$#', $path, $matches) || preg_match('#^head_details/formula/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/HeadDetailController.php';
    $controller = new HeadDetailController();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $controller->saveFormula((int)$matches[1]);
    } else {
        $controller->formula((int)$matches[1]);
    }
    exit;
}

if ($path === 'classifications/update-order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/ClassificationController.php';
    (new ClassificationController())->updateOrder();
    exit;
}

if ($path === 'budgets') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->index();
    exit;
}
if ($path === 'budgets/store_item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->storeItem();
    exit;
}
if ($path === 'budgets/create') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->create();
    exit;
}
if ($path === 'budgets/store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->store();
    exit;
}
if (preg_match('#^budgets/manage/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->manage((int)$matches[1]);
    exit;
}
if ($path === 'budgets/store_head' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->storeHead();
    exit;
}
if (preg_match('#^budgets/worksheet/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->worksheet((int)$matches[1]);
    exit;
}
if ($path === 'budgets/get_classification_items') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->getClassificationItems();
    exit;
}
if ($path === 'budgets/update_items' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->updateItems();
    exit;
}
if (preg_match('#^budgets/export/(\d+)$#', $path, $matches)) {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->export((int)$matches[1]);
    exit;
}
if ($path === 'budgets/update_head' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->updateHead();
    exit;
}
if ($path === 'budgets/update_item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->updateItem();
    exit;
}
if ($path === 'budgets/get_item_data') {
    require_once __DIR__ . '/../app/controllers/BudgetController.php';
    (new BudgetController())->getItemData();
    exit;
}
/*
|--------------------------------------------------------------------------
| DEFAULT : LOGIN PAGE VIEW (If not logged in)
|--------------------------------------------------------------------------
*/

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | <?= APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <link href="/public/assets/css/style.css" rel="stylesheet">
</head>

<body>

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-header">
            <div class="login-icon-box">
                <i class="fa fa-building-columns"></i>
            </div>
            
            <h3><?= APP_NAME ?></h3>
            <p>Government Accounting System</p>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/login" autocomplete="off">

            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="form-floating mb-3">
                <input type="text" 
                       name="username" 
                       class="form-control" 
                       id="username" 
                       placeholder="Username" 
                       required 
                       autofocus>
                <label for="username">Username</label>
            </div>

            <div class="form-floating mb-4">
                <input type="password" 
                       name="password" 
                       class="form-control" 
                       id="password" 
                       placeholder="Password" 
                       required>
                <label for="password">Password</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 login-btn shadow-sm">
                Secure Login
            </button>

        </form>

        <div class="login-footer">
            Authorized Personnel Only &bull; &copy; <?= date('Y') ?>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if (!empty($_SESSION['error'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'error',
        title: 'Login Failed',
        text: '<?= htmlspecialchars($_SESSION['error'], ENT_QUOTES) ?>',
        confirmButtonColor: '#2F4F4F', /* DarkSlateGray to match theme */
        confirmButtonText: 'Try Again'
    });
});
</script>
<?php unset($_SESSION['error']); endif; ?>

</body>
</html>