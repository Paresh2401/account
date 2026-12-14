<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/ChequeModel.php';
require_once __DIR__ . '/../models/BankModel.php';
require_once __DIR__ . '/../models/ChequeBookModel.php';
require_once __DIR__ . '/../models/VoucherModel.php';
require_once __DIR__ . '/../models/BillModel.php';
require_once __DIR__ . '/../models/PayeeModel.php';
require_once __DIR__ . '/../models/ChequeRuleModel.php';

class ChequeController
{
    /**
     * MAIN CHEQUE MANAGER PAGE
     */
    public function manage(): void
    {
        Auth::check();

        $chequeModel = new ChequeModel();
        $bankModel   = new BankModel();
        $bookModel   = new ChequeBookModel();
        $billModel   = new BillModel();
		$payeeModel  = new PayeeModel();
        $ruleModel   = new ChequeRuleModel();

        // 1. CAPTURE FILTERS
        // Date Filter (YYYY-MM from input type="month")
        $monthYear = $_GET['month_year'] ?? '';
        $selectedMonth = '';
        $selectedYear  = '';

        if (!empty($monthYear)) {
            $parts = explode('-', $monthYear);
            if (count($parts) === 2) {
                $selectedYear  = $parts[0];
                $selectedMonth = $parts[1];
            }
        }

        // Status & Bill Filters
        $billId = !empty($_GET['bill_id']) ? (int)$_GET['bill_id'] : null;
        $status = !empty($_GET['status']) ? $_GET['status'] : 'ACTIVE'; // Default to ACTIVE

        // Fetch Active FY
        require_once __DIR__ . '/../models/FinancialYearModel.php';
        $fyModel = new FinancialYearModel();
        $activeFY = $fyModel->getActive();
        $fyId = $activeFY['financial_year_id'] ?? 0;

        // 2. FETCH DATA (Pass all filters to Model)
        $cheques = $chequeModel->getAll($selectedMonth, $selectedYear, $billId, $status, (int)$fyId);

        // 3. DROPDOWNS
        $banks        = $bankModel->getAll();
        $chequeBooks  = $bookModel->getActive();
        $bills        = $billModel->getAll();
		
		// 4. DATA FOR JS LOGIC (Payees & Rules)
        $payees       = $payeeModel->getActive(); 
        $chequeRules  = $ruleModel->getAllWithFilters();

        require __DIR__ . '/../views/cheques/manage.php';
    }

    /**
     * FULL UPDATE: Cheque + Voucher Details
     */
    public function update(): void
    {
        Auth::check();

        // --- DEBUGGING: Log raw POST data ---
        error_log("======= CHEQUE UPDATE: START =======");
        error_log("RAW POST DATA: " . print_r($_POST, true));

        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['error'] = 'Invalid token';
            error_log("ERROR: Invalid CSRF Token");
            $this->redirectBack();
            return;
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            // Logic for Clearance Date
            $status = $_POST['status'] ?? 'PENDING';
            $clearanceDate = null;
            
            if ($status === 'CLEARED') {
                $clearanceDate = !empty($_POST['clearance_date']) ? $_POST['clearance_date'] : date('Y-m-d');
            }

            // 1. Update Cheque
            $chequeModel = new ChequeModel();
            $chequeData = [
                'cheque_id'      => (int)$_POST['cheque_id'],
                'bank_id'        => (int)$_POST['bank_id'],
                'cheque_book_id' => (int)$_POST['cheque_book_id'],
                'cheque_number'  => trim($_POST['cheque_number'] ?? ''),
                'cheque_date'    => !empty($_POST['cheque_date']) ? $_POST['cheque_date'] : null,
                'payee_name'     => trim($_POST['payee_name'] ?? ''),
                'status'         => $status,
                'clearance_date' => $clearanceDate,
                'description'    => trim($_POST['cheque_description'] ?? '') 
            ];
            
            error_log("CHEQUE MODEL DATA: " . print_r($chequeData, true));
            $chequeModel->updateEditable($chequeData);

            // 2. Update Voucher (If exists)
            if (!empty($_POST['voucher_id'])) {
                $voucherModel = new VoucherModel();
                $voucherData = [
                    'voucher_id'      => (int)$_POST['voucher_id'],
                    'voucher_number'  => trim($_POST['voucher_number'] ?? ''),
                    'voucher_date'    => !empty($_POST['voucher_date']) ? $_POST['voucher_date'] : null,
                    'voucher_details' => trim($_POST['voucher_details'] ?? '')
                ];
                
                error_log("VOUCHER MODEL DATA: " . print_r($voucherData, true));
                $voucherModel->updateManual($voucherData);
            } else {
                error_log("WARNING: No voucher_id received in POST.");
            }

            $db->commit();
            $_SESSION['success'] = 'Cheque & Voucher updated successfully';
            error_log("======= CHEQUE UPDATE: SUCCESS =======");
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error'] = 'Update failed: ' . $e->getMessage();
            error_log("======= CHEQUE UPDATE: FATAL SQL ERROR =======");
            error_log($e->getMessage());
            error_log("TRACE: " . $e->getTraceAsString());
        }
        
        $this->redirectBack();
    }

    /**
     * QUICK STATUS UPDATE (From Manage Page Badge)
     */
    public function updateStatus(): void
    {
        Auth::check();
        
        $chequeId = (int)$_POST['cheque_id'];
        $status   = $_POST['status'];
        
        // Use user input for clearance date
        $date = null;
        if ($status === 'CLEARED') {
            $date = !empty($_POST['clearance_date']) ? $_POST['clearance_date'] : date('Y-m-d');
        }

        (new ChequeModel())->updateStatus($chequeId, $status, $date);

        $_SESSION['success'] = 'Status updated successfully';
        $this->redirectBack();
    }

    /**
     * PRINT PREVIEW & DESIGNER
     */
   public function print(int $id): void {
        Auth::check();
        
        $chequeModel = new ChequeModel();
        $cheque = $chequeModel->getById($id);
        if (!$cheque) { die("Cheque not found"); }
        
        // Fetch the smart "Next" and "Prev" Cheque IDs
        $nextChequeId = $chequeModel->getNextChequeId($cheque);
        $prevChequeId = $chequeModel->getPrevChequeId($cheque);
        
        require_once __DIR__ . '/../helpers/NumberToGujarati.php';
        // 1. Amount to Words
        $amountInWords = NumberToGujarati::convert((float)$cheque['amount']);
        
        // --- NEW: LOAD THE SAVED LAYOUT ---
        $layoutPath = __DIR__ . '/../../storage/cheque_layout.json';
        $layout = [];
        if (file_exists($layoutPath)) {
            $layout = json_decode(file_get_contents($layoutPath), true);
        }

        require __DIR__ . '/../views/cheques/print_template.php';
    }

    /**
     * SAVE LAYOUT ACTION (Called via AJAX)
     */
    public function saveLayout() {
        Auth::check(); // Ensure user is logged in
        
        // Ensure it's a POST request
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        // Get the JSON payload from the frontend
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if ($data) {
            // Define where to save the file (we use a storage folder outside public)
            $storagePath = __DIR__ . '/../../storage';
            
            // Create the folder if it doesn't exist yet
            if (!is_dir($storagePath)) {
                mkdir($storagePath, 0777, true);
            }
            
            $filePath = $storagePath . '/cheque_layout.json';
            
            // Write the data to the file
            $result = file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));

            if ($result !== false) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to write to storage file. Check folder permissions.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON data received']);
        }
    }

    /**
     * Helper: Redirect Back
     */
    private function redirectBack(): void {
        // Force save session data before redirect (Ensures alerts show)
        session_write_close();

        // Keeps the filters active in the URL
        $redirect = BASE_URL . '/cheques/manage';
        if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'cheques/manage') !== false) {
             $redirect = $_SERVER['HTTP_REFERER'];
        }
        header('Location: ' . $redirect);
        exit;
    }

     public function batchPrint(): void {
        Auth::check();
        require_once __DIR__ . '/../helpers/NumberToGujarati.php';
        
        $chequeModel = new ChequeModel();
        $cheques = [];

        // Logic 1: Print by selected IDs
        if (isset($_GET['ids'])) {
            $ids = explode(',', $_GET['ids']);
            foreach ($ids as $id) {
                $chk = $chequeModel->getById((int)$id);
                if ($chk && $chk['status'] !== 'CANCELLED') {
                    $cheques[] = $chk;
                }
            }
        } 
        // Logic 2: Print all cheques for a specific Bill
        elseif (isset($_GET['bill_id'])) {
            $billId = (int)$_GET['bill_id'];
            $allCheques = $chequeModel->getAll(); // Or a custom method getByBillId
            foreach ($allCheques as $chk) {
                if ($chk['bill_id'] == $billId && $chk['status'] !== 'CANCELLED') {
                    $cheques[] = $chk;
                }
            }
        }

        if (empty($cheques)) {
            die("No valid cheques found for printing.");
        }

        // Fetch Layout JSON
        $layoutPath = __DIR__ . '/../../storage/cheque_layout.json';
        $layout = [];
        if (file_exists($layoutPath)) {
            $layout = json_decode(file_get_contents($layoutPath), true);
        }

        require __DIR__ . '/../views/cheques/batch_print.php';
    }

    public function batchSelect(): void {
        Auth::check();
        $chequeModel = new ChequeModel();
        
        // Default to current month if no month is selected
        $selectedMonth = $_GET['month'] ?? date('Y-m');
        
        // Use the model method instead of accessing private $db
        $cheques = $chequeModel->getChequesByMonth($selectedMonth);
        
        require __DIR__ . '/../views/cheques/batch_select.php';
    }

    /**
     * Helper: Number to Words (Indian Style)
     */
    private function numberToWords(int $number): string {
        $no = floor($number);
        $digits_length = strlen((string)$no);
        $i = 0;
        $str = array();
        $words = array(0 => '', 1 => 'One', 2 => 'Two',
            3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six',
            7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve',
            13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
            16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
            19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty',
            40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty',
            70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety');
        $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');
        while ($i < $digits_length) {
            $divider = ($i == 2) ? 10 : 100;
            $number = floor($no % $divider);
            $no = floor($no / $divider);
            $i += $divider == 10 ? 1 : 2;
            if ($number) {
                $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
                $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
                $str [] = ($number < 21) ? $words[$number] . ' ' . $digits[$counter] . $plural . ' ' . $hundred
                    : $words[floor($number / 10) * 10] . ' ' . $words[$number % 10] . ' ' . $digits[$counter] . $plural . ' ' . $hundred;
            } else $str[] = null;
        }
       $str = array_reverse($str);
        return implode('', $str);
    }

    /**
     * BULK ASSIGNMENT MODULE - VIEW
     */
    public function bulkAssign(): void
    {
        Auth::check();

        $monthYear = $_GET['month_year'] ?? date('Y-m');
        $parts = explode('-', $monthYear);
        $selectedYear  = $parts[0] ?? date('Y');
        $selectedMonth = $parts[1] ?? date('m');

        $chequeModel = new ChequeModel();
        // Fetch all ACTIVE cheques for the selected month
        $cheques = $chequeModel->getAll($selectedMonth, $selectedYear, null, 'ACTIVE');

        // Fetch Dropdown data for advanced editing
        $bankModel   = new BankModel();
        $banks       = $bankModel->getAll();

        // Calculate FY Boundaries
        $fyStartYear = ($selectedMonth >= 4) ? $selectedYear : $selectedYear - 1;
        $fyStartDate = $fyStartYear . '-04-01';
        $fyEndDate   = ($fyStartYear + 1) . '-03-31';

        // Fetch smart autofill data (Books, Next Cheque, Next Voucher)
        $autoFill = $chequeModel->getAutoFillData($fyStartDate, $fyEndDate);

        require __DIR__ . '/../views/cheques/bulk_assign.php';
    }

    /**
     * BULK ASSIGNMENT MODULE - SAVE (AJAX)
     */
    public function bulkAssignSave(): void
    {
        Auth::check();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if (!$data || !isset($data['items']) || empty($data['items'])) {
            echo json_encode(['success' => false, 'message' => 'No data received']);
            return;
        }

        try {
            $chequeModel = new ChequeModel();
            $chequeModel->updateBulkChequesAndVouchers($data['items']);
            echo json_encode(['success' => true, 'message' => 'Sequence saved successfully!']);
        } catch (Exception $e) {
            error_log("BULK SAVE ERROR: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}