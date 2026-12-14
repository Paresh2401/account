<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/ChequeRuleModel.php';
require_once __DIR__ . '/../models/HeadModel.php';
require_once __DIR__ . '/../models/HeadDetailModel.php';
require_once __DIR__ . '/../models/MasterChequeGroupModel.php';

class ChequeRuleController
{
    public function index(): void
    {
        Auth::check();

        $ruleModel   = new ChequeRuleModel();
        $headModel   = new HeadModel();
        $detailModel = new HeadDetailModel();

        // 1. Get Filter Inputs
        $headId   = !empty($_GET['head_id']) ? (int)$_GET['head_id'] : null;
        $detailId = !empty($_GET['detail_id']) ? (int)$_GET['detail_id'] : null;

        // 2. Fetch Rules with Filters
        $rules = $ruleModel->getAllWithFilters($headId, $detailId);

        // 3. Fetch Data for Dropdowns
        $heads = $headModel->getActive();
        
        // Dynamic Detail Dropdown: If Head selected, only show details for that Head
        if ($headId) {
            $details = $detailModel->getActiveByHead($headId);
        } else {
            $details = $detailModel->getAllActive();
        }

        require __DIR__ . '/../views/cheque_rules/index.php';
    }

    public function create(): void 
    {
        Auth::check();
        $heads = (new HeadModel())->getAll();
        $details = (new HeadDetailModel())->getAll(); 
        $chequeGroups = (new MasterChequeGroupModel())->getAll();
        
        // Fetch Payees for TomSelect
        require_once __DIR__ . '/../models/PayeeModel.php';
        $payees = (new PayeeModel())->getActive();

        require __DIR__ . '/../views/cheque_rules/create.php';
    }

    public function store(): void
    {
        Auth::check();

        // 1. Validate Required Fields (Fixes Undefined Array Key Warning)
        if (empty($_POST['fund_rule'])) {
            $_SESSION['error'] = 'Fund Rule (GOVT/CORP/BOTH) is required.';
            header('Location: ' . BASE_URL . '/cheque-rules/create');
            exit;
        }

        if (empty($_POST['cheque_group'])) {
            $_SESSION['error'] = 'Cheque Group is required.';
            header('Location: ' . BASE_URL . '/cheque-rules/create');
            exit;
        }

        // Process Payee IDs (Array to CSV)
        $payeeIds = isset($_POST['payee_id']) && is_array($_POST['payee_id']) 
            ? implode(',', $_POST['payee_id']) 
            : '';

        // 2. Create Rule
        (new ChequeRuleModel())->create([
            'head_id'            => (int)$_POST['head_id'],
            'detail_id'          => (int)$_POST['detail_id'],
            'cheque_group'       => $_POST['cheque_group'],
            'generate_cheque'    => isset($_POST['generate_cheque']) ? 1 : 0,
            'combine_allowed'    => isset($_POST['combine_allowed']) ? 1 : 0,
           'amount_formula'     => trim($_POST['amount_formula'] ?? ''),
            'payee_id'           => $payeeIds,
            'narration_template' => trim($_POST['narration_template'] ?? ''),
            'voucher_details'    => trim($_POST['voucher_details'] ?? ''),
            'fund_rule'          => $_POST['fund_rule'], 
            'priority'           => (int)($_POST['priority'] ?? 0),
            'is_active'          => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $_SESSION['success'] = 'Cheque Rule created successfully';
        header('Location: ' . BASE_URL . '/cheque-rules');
        exit;
    }

    public function edit(int $id): void 
    {
        Auth::check();
        $rule = (new ChequeRuleModel())->getById($id);
        
        if (!$rule) {
            $_SESSION['error'] = 'Rule not found.';
            header('Location: ' . BASE_URL . '/cheque-rules');
            exit;
        }

        $heads = (new HeadModel())->getAll();
        
        // Fix: Handle case where rule might have a detail_id that is no longer active
        $details = (new HeadDetailModel())->getActiveByHead($rule['head_id']);
        
        $chequeGroups = (new MasterChequeGroupModel())->getAll();
        
        // Fetch Payees
        require_once __DIR__ . '/../models/PayeeModel.php';
        $payees = (new PayeeModel())->getActive();

        require __DIR__ . '/../views/cheque_rules/edit.php';
    }

    public function update(): void
    {
        Auth::check();
        
        $id = (int)$_POST['rule_id'];

        // 1. Validate Required Fields (Fixes Fatal Error)
        if (empty($_POST['fund_rule'])) {
            $_SESSION['error'] = 'Fund Rule is required.';
            header('Location: ' . BASE_URL . '/cheque-rules/edit/' . $id);
            exit;
        }

        // Process Payee IDs
        $payeeIds = isset($_POST['payee_id']) && is_array($_POST['payee_id']) 
            ? implode(',', $_POST['payee_id']) 
            : '';

        // 2. Update Rule
        (new ChequeRuleModel())->update([
            'rule_id'            => $id,
            'head_id'            => (int)$_POST['head_id'],
            'detail_id'          => (int)$_POST['detail_id'],
            'cheque_group'       => $_POST['cheque_group'],
            'generate_cheque'    => isset($_POST['generate_cheque']) ? 1 : 0,
            'combine_allowed'    => isset($_POST['combine_allowed']) ? 1 : 0,
            'amount_formula'     => trim($_POST['amount_formula'] ?? ''),
            'payee_id'           => $payeeIds,
            'narration_template' => trim($_POST['narration_template'] ?? ''),
            'voucher_details'    => trim($_POST['voucher_details'] ?? ''),
            'fund_rule'          => $_POST['fund_rule'],
            'priority'           => (int)($_POST['priority'] ?? 0),
            'is_active'          => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $_SESSION['success'] = 'Cheque Rule updated successfully';
        header('Location: ' . BASE_URL . '/cheque-rules');
        exit;
    }

    public function toggle(): void
    {
        Auth::check();
        if (isset($_GET['id'])) {
            (new ChequeRuleModel())->toggle((int)$_GET['id']);
        }
        
        // Safer redirect
        $redirect = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/cheque-rules');
        header('Location: ' . $redirect);
        exit;
    }
}