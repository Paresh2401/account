<?php
/**
 * Developer Note
 * Page Name: BillController.php
 * Folder: acc/app/controllers/
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';
require_once __DIR__ . '/../helpers/FormulaEngine.php';
require_once __DIR__ . '/../models/BillModel.php';
require_once __DIR__ . '/../models/HeadModel.php';
require_once __DIR__ . '/../models/HeadDetailModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';
require_once __DIR__ . '/../models/FinancialYearModel.php';
require_once __DIR__ . '/../services/ChequeGeneratorService.php';
require_once __DIR__ . '/../services/CpfCalculator.php';

class BillController
{
    public function index(): void 
    {
        Auth::check();
        
       $fyModel = new FinancialYearModel();
        $activeFY = $fyModel->getActive();
        $fyId = $activeFY['financial_year_id'] ?? 0;

        $filters = [
            'month'   => $_GET['month'] ?? '', // Default to empty to show whole FY if month not selected
            'head_id' => $_GET['head_id'] ?? ''
        ];

        $billModel = new BillModel();
        $bills = $billModel->getAll($filters['month'], $filters['head_id'], (int)$fyId); 
        
        $headModel = new HeadModel();
        $heads = $headModel->getActive();
        
        require __DIR__ . '/../views/bill/index.php';
    }

    public function create(): void 
    {
        Auth::check();
        $headModel = new HeadModel();
        $heads = $headModel->getActive();
        
        $fyModel = new FinancialYearModel();
        $activeFY = $fyModel->getActive();
        $nextBillNo = '1';
        
        if (!empty($activeFY)) {
            $billModel = new BillModel();
            $nextBillNo = $billModel->getNextBillNumber((int)$activeFY['financial_year_id']);
        }
        
        require __DIR__ . '/../views/bill/create.php';
    }

    public function store(): void
    {
        Auth::check();
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['error'] = 'Session expired.';
            header('Location: ' . BASE_URL . '/bills');
            exit;
        }

        try {
            $db = Database::getConnection();
            $billModel = new BillModel();
            $fyModel = new FinancialYearModel();
            $activeFY = $fyModel->getActive();

            if (empty($activeFY)) throw new Exception("No Active Financial Year found.");

            $billDate = $_POST['bill_date'];
            if ($billDate < $activeFY['start_date'] || $billDate > $activeFY['end_date']) {
                $_SESSION['error'] = "Date is out of financial range.";
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }

            $saveMode = $_POST['save_mode'] ?? 'draft'; 
            $billId   = !empty($_POST['bill_id']) ? (int)$_POST['bill_id'] : null;
            $expenseMonth = !empty($_POST['expense_month']) ? $_POST['expense_month'] . '-01' : date('Y-m-01');

            $billData = [
                'head_id'            => (int)($_POST['head_id'] ?? 0),
                'financial_year_id'  => (int)$activeFY['financial_year_id'],
                'bill_date'          => $billDate,
                'expense_month'      => $expenseMonth, 
                'description'        => trim($_POST['description'] ?? ''),
                'bill_number'        => trim($_POST['bill_number'] ?? ''),
                'status'             => strtoupper($saveMode),
                'created_by'         => $_SESSION['user_id']
            ];

            // --- MATRIX LOGIC START ---
            $subBills = $_POST['sub_bills'] ?? []; // Array of [name, amounts => [detail_id => amt]]
            
            // INTEGRATION: Secure Backend Dynamic Math Evaluation (Req #2)
            // Pre-fetch calculation rules to safely calculate dynamic fields (e.g., Grand Totals, Subtractions) server-side
            $stmt = $db->query("SELECT detail_id, calculation_rule FROM head_details WHERE calculation_rule IS NOT NULL AND calculation_rule != ''");
            $calcRules = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $calcRules[$row['detail_id']] = json_decode($row['calculation_rule'], true);
            }

            // Init CPF Service for Interceptor Logic
            $cpfService = new CpfCalculator();

            foreach ($subBills as &$sb) {
                if (!empty($sb['amounts'])) {
                    // Evaluate rules and override tampered values
                    // 1. Iterate through rules to ensure backend values match formulas (anti-tamper)
                    foreach ($calcRules as $targetId => $rule) {
                        
                        // A) Standard Formula (Expression)
                        if (isset($rule['expression'])) {
                            // Evaluate formula based on the current row's amounts. 
                            // The expression now uses {ID} tokens which FormulaEngine handles.
                            $calculatedValue = FormulaEngine::evaluate($rule['expression'], $sb['amounts']);
                            
                            // Enforce calculated total into the target field (the key of calcRules)
                            $sb['amounts'][$targetId] = $calculatedValue; 
                        }

                        // B) CPF Government Calculation (Hybrid: Manual or Auto)
                        if (isset($rule['type']) && $rule['type'] === 'CPF_GOVT') {
                            $currentVal = (float)($sb['amounts'][$targetId] ?? 0);
                            
                            // Only auto-calculate if the user LEFT IT EMPTY (0.00)
                            // If user typed 500, we keep 500. If 0, we calculate.
                            if ($currentVal == 0) {
                                $sourceId = (int)($rule['source_detail_id'] ?? 0);
                                $empAmount = (float)($sb['amounts'][$sourceId] ?? 0);
                                
                                if ($empAmount > 0) {
                                    $result = $cpfService->calculateGovtShare($empAmount, $billDate);
                                    $sb['amounts'][$targetId] = $result['govt_amount'];
                                }
                            }
                        }

                    }
                }
            }
            unset($sb); // break reference to prevent accidental modification later

            // Calculate Totals per Head Detail (This is the "Total Column")
            $calculatedTotals = [];
            foreach ($subBills as $sb) {
                if (!empty($sb['amounts'])) {
                    foreach ($sb['amounts'] as $dId => $amt) {
                        if (!isset($calculatedTotals[$dId])) $calculatedTotals[$dId] = 0.00;
                        $calculatedTotals[$dId] += (float)$amt;
                    }
                }
            }
            // -------------------------

            $db->beginTransaction();

            if ($billId) {
                $billModel->updateBill($billId, $billData);
            } else {
                if (!$billData['head_id']) throw new Exception("Head is required");
                $billId = $billModel->createBill($billData);
            }

            // 1. Save the Breakdown (For UI/Excel view)
            $billModel->saveSubInvoices($billId, $subBills);

            // 2. Save the Calculated Totals (For Cheques/Reports)
            $billModel->saveBillAmounts($billId, $calculatedTotals);

            // 3. Generate Cheques (Using Totals)
            $billModel->deleteAutoCheques($billId);
            $generator = new ChequeGeneratorService();
            $generator->generate($billId);

            $db->commit();

            // Always Final/Active status, but allow edits.
            $_SESSION['success'] = 'Bill saved successfully.';
            
            // Redirect to Bills Index (or you can keep them on Edit page)
            header('Location: ' . BASE_URL . '/bills');
            exit;

        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }
    }

    public function edit(int $billId): void
    {
        Auth::check();
        $billModel = new BillModel();
        $bill = $billModel->getBillById($billId);

        if (!$bill) {
            $_SESSION['error'] = 'Bill not found';
            header('Location: ' . BASE_URL . '/bills');
            exit;
        }

        // Fetch Data for Matrix
        $subBills    = $billModel->getSubInvoices($billId);
        $totalAmounts = $billModel->getBillAmounts($billId); // Used for verification/display

        require __DIR__ . '/../views/bill/edit.php';
    }

    public function getDetailsByHead(): void 
    {
        Auth::check();
        $headId = isset($_GET['head_id']) ? (int)$_GET['head_id'] : 0;
        if (!$headId) { 
            echo json_encode([]); 
            exit; 
        }
        
        $model = new HeadDetailModel(Database::getConnection());
        // Use getActiveByHead from existing logic (ensure method exists in HeadDetailModel)
        $details = clone $model; 
        
        // Explicitly ensuring compatibility with new SQL logic if the method was upgraded
        if(method_exists($model, 'getActiveByHead')) {
             $data = $model->getActiveByHead($headId);
        } else {
             // Fallback to our new strict order logic
             $data = $model->getDetailsByHead($headId);
        }
        
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public function delete(): void 
    {
        Auth::check();
        if (!verify_csrf($_POST['csrf_token'] ?? null)) { 
            $_SESSION['error'] = 'Invalid token.'; 
            header('Location: ' . BASE_URL . '/bills'); 
            exit; 
        }
        
        $billId = (int)$_POST['bill_id'];
        $code   = $_POST['secret_code'] ?? '';
        
        if ($code !== '12345678') { 
            $_SESSION['error'] = 'Incorrect Secret Code.'; 
            header('Location: ' . BASE_URL . '/bills'); 
            exit; 
        }
        
        try {
            $db = Database::getConnection();
            $db->beginTransaction();
            $billModel = new BillModel();
            $billModel->delete($billId);
            $db->commit();
            $_SESSION['success'] = 'Bill deleted.';
        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            $_SESSION['error'] = 'Failed: ' . $e->getMessage();
        }
        
        header('Location: ' . BASE_URL . '/bills');
        exit;
    }
}