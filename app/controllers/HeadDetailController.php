<?php
/**
 * Developer Note
 * Page Name: HeadDetailController.php
 * Folder: acc/app/controllers/
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/HeadDetailModel.php';
require_once __DIR__ . '/../models/HeadModel.php';
require_once __DIR__ . '/../models/MasterChequeGroupModel.php';

class HeadDetailController
{
    private $db;

    public function __construct()
    {
        // Initialize database connection for models that require it
        if (class_exists('Database')) {
            $this->db = Database::getConnection();
        } else {
            global $db;
            $this->db = $db;
        }
    }

    public function index(): void
    {
        Auth::check();

        $detailModel = new HeadDetailModel($this->db);
        $headModel   = new HeadModel($this->db);

        // Filter Logic
        $headId = !empty($_GET['head_id']) ? (int)$_GET['head_id'] : null;

        // Fetch Data safely ensuring head_name is ALWAYS included for the view (Fixes blank head name)
        if (method_exists($detailModel, 'getAllWithHead')) {
            $details = $detailModel->getAllWithHead($headId);
        } else {
            // Fallback robust query with JOIN to ensure 'head_name' is never blank
            $sql = "SELECT d.*, h.head_name 
                    FROM head_details d 
                    LEFT JOIN heads h ON d.head_id = h.head_id";
            
            if ($headId) {
                $sql .= " WHERE d.head_id = :head_id";
            }
            
            $sql .= " ORDER BY d.order_no ASC, d.detail_id ASC";
            
            $stmt = $this->db->prepare($sql);
            
            if ($headId) {
                $stmt->execute(['head_id' => $headId]);
            } else {
                $stmt->execute();
            }
            
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        $heads   = $headModel->getAll(); // For filter dropdown

        require __DIR__ . '/../views/head_details/index.php';
    }

    public function create(): void {
        Auth::check();
        $heads = (new HeadModel($this->db))->getAll();
        
        // NEW: Fetch Groups
        $chequeGroups = (new MasterChequeGroupModel())->getAll();
        
        // Fetch all details for CPF linking dropdown
        $allDetails = (new HeadDetailModel($this->db))->getAll();

        require __DIR__ . '/../views/head_details/create.php';
    }

    public function store(): void
    {
        Auth::check();

        // --- CPF CONFIGURATION LOGIC ---
        $calcRule = null;
        if (!empty($_POST['is_cpf_govt']) && !empty($_POST['cpf_source_id'])) {
            $calcRule = json_encode([
                "type" => "CPF_GOVT",
                "source_detail_id" => (int)$_POST['cpf_source_id']
            ]);
        }
        // -------------------------------

        (new HeadDetailModel($this->db))->createFull([
            'head_id'          => (int)$_POST['head_id'],
            'detail_name'      => trim($_POST['detail_name']),
            'detail_type'      => $_POST['detail_type'],
            'cheque_group'     => $_POST['cheque_group'],
            'calculation_type' => $_POST['calculation_type'],
            'calculation_rule' => $calcRule,
            'is_active'        => isset($_POST['is_active']) ? 1 : 0,
            'show_in_bill_register' => isset($_POST['show_in_bill_register']) ? 1 : 0
        ]);

        $_SESSION['success'] = 'Detail added successfully';
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/head-details');
        exit;
    }

    public function edit(int $id): void {
        Auth::check();
        $model = new HeadDetailModel($this->db);
        $detail = $model->getById($id);
        $heads = (new HeadModel($this->db))->getAll();
        
        // NEW: Fetch Groups
        $chequeGroups = (new MasterChequeGroupModel())->getAll();
        
        // Fetch details for CPF linking (Siblings)
        $siblings = [];
        if (method_exists($model, 'getAllWithHead')) {
            $siblings = $model->getAllWithHead($detail['head_id']);
        } else {
             // Fallback
             $stmt = $this->db->prepare("SELECT * FROM head_details WHERE head_id = ?");
             $stmt->execute([$detail['head_id']]);
             $siblings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (!$detail) { die("Detail not found"); }
        require __DIR__ . '/../views/head_details/edit.php';
    }

    public function update(): void
    {
        Auth::check();
        
        $detailId = (int)$_POST['detail_id'];
        // --- CPF CONFIGURATION LOGIC ---
        $calcRule = trim($_POST['calculation_rule'] ?? ''); // Preserve existing if passed
        if (!empty($_POST['is_cpf_govt']) && !empty($_POST['cpf_source_id'])) {
            $calcRule = json_encode([
                "type" => "CPF_GOVT",
                "source_detail_id" => (int)$_POST['cpf_source_id']
            ]);
        }
        // -------------------------------

        $data = [
            'detail_id'        => $detailId, 
            'head_id'          => (int)$_POST['head_id'],
            'detail_name'      => trim($_POST['detail_name']),
            'detail_type'      => $_POST['detail_type'],
            'cheque_group'     => $_POST['cheque_group'],
            'calculation_type' => $_POST['calculation_type'],
            'calculation_rule' => $calcRule,
            'is_active'        => isset($_POST['is_active']) ? 1 : 0,
            'show_in_bill_register' => isset($_POST['show_in_bill_register']) ? 1 : 0
        ];

        // Safely pass EXACTLY 2 arguments as expected by the HeadDetailModel->update()
        (new HeadDetailModel($this->db))->update($detailId, $data);

        $_SESSION['success'] = 'Detail updated successfully';
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/head-details');
        exit;
    }

    public function toggle(): void
    {
        Auth::check();
        (new HeadDetailModel($this->db))->toggle((int)$_GET['id']);
        header('Location: ' . $_SERVER['HTTP_REFERER']); // Stay on filtered page
        exit;
    }

    // ---------------------------------------------------------
    // NEW FEATURES: DRAG & DROP REORDERING AND DYNAMIC FORMULA
    // ---------------------------------------------------------

    public function updateOrder(): void {
        Auth::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method Not Allowed']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['orders']) || !is_array($input['orders'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid payload']);
            return;
        }
        
        if ((new HeadDetailModel($this->db))->updateBulkOrder($input['orders'])) {
            echo json_encode(['success' => true, 'message' => 'Order updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to update database']);
        }
    }

    public function reorder(): void {
        Auth::check();
        $heads = (new HeadModel($this->db))->getAll();
        
        $selectedHeadId = isset($_GET['head_id']) ? (int)$_GET['head_id'] : null;
        $details = [];
        if ($selectedHeadId) {
            $model = new HeadDetailModel($this->db);
            if (method_exists($model, 'getDetailsByHead')) {
                $details = $model->getDetailsByHead($selectedHeadId);
            } else {
                $stmt = $this->db->prepare("SELECT * FROM head_details WHERE head_id = :head_id ORDER BY order_no ASC, detail_id ASC");
                $stmt->execute(['head_id' => $selectedHeadId]);
                $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        
        require __DIR__ . '/../views/head_details/reorder.php';
    }

    public function formula(int $id): void {
        Auth::check();
        $model = new HeadDetailModel($this->db);
        $detail = $model->getById($id);
        
        if (!$detail) {
            $_SESSION['error'] = 'Detail not found.';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/head-details');
            exit;
        }

        // Fetch sibling details (variables) for the formula builder
        // We only want details from the SAME head, excluding the current one (prevent self-reference loop)
        $siblings = $model->getDetailsByHead($detail['head_id']);
        $variables = array_filter($siblings, function($sib) use ($id) {
            return $sib['detail_id'] != $id;
        });

        require __DIR__ . '/../views/head_details/formula.php';
    }

    public function saveFormula(int $id): void {
        Auth::check();
        
        // Debug Log
        error_log("--- SaveFormula Called for ID: $id ---");
        error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $expression = trim($_POST['expression'] ?? '');
            
            error_log("Expression Received: " . $expression);

            $rule = null;
            if (!empty($expression)) {
                $rule = json_encode([
                    'expression' => $expression
                ]);
            }

            try {
                $stmt = $this->db->prepare("UPDATE head_details SET calculation_rule = :rule WHERE detail_id = :id");
                $result = $stmt->execute(['rule' => $rule, 'id' => $id]);
                
                error_log("SQL Execution Result: " . ($result ? 'Success' : 'Failure'));
                
                if($result) {
                    $_SESSION['success'] = 'Formula rule updated successfully.';
                    // Success Redirect: Head Details List
                    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/head-details'); 
                } else {
                    throw new Exception("Database execute returned false");
                }

            } catch (Exception $e) {
                error_log("Exception in SaveFormula: " . $e->getMessage());
                $_SESSION['error'] = 'Failed to update formula rule.';
                // Error Redirect: Back to Formula Page
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/head-details/formula/' . $id);
            }
            exit;
        } else {
            error_log("SaveFormula called via non-POST method.");
        }
    }
}