<?php
/**
 * Developer Note
 * Page Name: ClassificationController.php
 * Folder: app/controllers/
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';
require_once __DIR__ . '/../models/ClassificationModel.php';
require_once __DIR__ . '/../models/HeadModel.php';
require_once __DIR__ . '/../models/HeadDetailModel.php';

class ClassificationController
{
    private $classificationModel;

    public function __construct()
    {
        Auth::check();
        $this->classificationModel = new ClassificationModel();
    }

    public function index(): void
    {
        $documents = $this->classificationModel->getAll();
        require __DIR__ . '/../views/classification/index.php';
    }

    public function create(): void
    {
        require __DIR__ . '/../views/classification/create.php';
    }

    public function store(): void
    {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name) {
            $this->classificationModel->create($name, $description);
            $_SESSION['success'] = "Classification Document created successfully.";
        } else {
            $_SESSION['error'] = "Name is required.";
        }
        header('Location: ' . BASE_URL . '/classifications');
        exit;
    }

    public function manage(int $id): void
    {
        $classification = $this->classificationModel->getById($id);
        if (!$classification) { 
            die("Classification Document not found"); 
        }

        $mappedItems = $this->classificationModel->getMappedItems($id);
        
        $db = Database::getConnection();
        $headModel = new HeadModel($db);
        $heads = $headModel->getAll();
        
        $detailModel = new HeadDetailModel($db);
        $allDetails = $detailModel->getAll();

        require __DIR__ . '/../views/classification/manage.php';
    }

    public function getHeadDetails(): void
    {
        $headId = isset($_GET['head_id']) ? (int)$_GET['head_id'] : 0;
        
        $db = Database::getConnection();
        $detailModel = new HeadDetailModel($db);
        $details = $detailModel->getDetailsByHead($headId); 
        
        header('Content-Type: application/json');
        echo json_encode($details);
        exit;
    }
	
	public function addCombinedItem(): void
    {
        $docId = (int)$_POST['classification_document_id'];
        $detailIds = $_POST['detail_ids'] ?? [];
        $customName = trim($_POST['custom_name'] ?? '');

        if (!empty($detailIds) && $customName) {
            $headDetailIdStr = implode('+', $detailIds);
            // Insert with head_id 0 to denote cross-head combination
            $insSql = "INSERT INTO classification_document_heads (classification_document_id, head_id, head_detail_id, custom_name) VALUES (:doc_id, 0, :did, :cname)";
            $db = Database::getConnection();
            $stmt = $db->prepare($insSql);
            $stmt->execute(['doc_id' => $docId, 'did' => $headDetailIdStr, 'cname' => $customName]);
            $_SESSION['success'] = "Combined mapping mapped successfully.";
        } else {
            $_SESSION['error'] = "Select at least one detail and provide a custom name.";
        }
        
        header("Location: " . BASE_URL . "/classifications/manage/" . $docId);
        exit;
    }

    public function addItem(): void
    {
        $docId = (int)$_POST['classification_document_id'];
        $headId = (int)$_POST['head_id'];
        $detailId = !empty($_POST['head_detail_id']) ? (int)$_POST['head_detail_id'] : null;

        if ($this->classificationModel->addMapping($docId, $headId, $detailId)) {
            $_SESSION['success'] = "Item mapped successfully.";
        } else {
            $_SESSION['error'] = "Item mapping already exists or failed to add.";
        }
        
        header("Location: " . BASE_URL . "/classifications/manage/" . $docId);
        exit;
    }

    public function removeItem(int $itemId): void
    {
        $this->classificationModel->removeMapping($itemId);
        $_SESSION['success'] = "Mapped item removed.";
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    /**
     * Requirement: Generate Classification Output Report
     * Fetches the dynamic matrix for Monthly or Yearly Data
     */
    public function report(): void
    {
        $db = Database::getConnection();

        // Parameter Setup
        $documentId = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 1; 
        $reportType = $_GET['report_type'] ?? 'monthly';
        
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $fyId = isset($_GET['fy_id']) ? (int)$_GET['fy_id'] : 0;
        
        // Custom Report Parameters
        $currentYear = (int)date('Y');
        $fromMonth = isset($_GET['from_month']) ? (int)$_GET['from_month'] : 8; // Default August
        $fromYear = isset($_GET['from_year']) ? (int)$_GET['from_year'] : $currentYear - 1; // Default Last year
        $toMonth = isset($_GET['to_month']) ? (int)$_GET['to_month'] : 3; // Default March
        $toYear = isset($_GET['to_year']) ? (int)$_GET['to_year'] : $currentYear; // Default Current year

        $documents = $this->classificationModel->getAll();

        // Fetch Financial Years for the dropdown
        $stmt = $db->query("SELECT * FROM financial_years ORDER BY financial_year_id DESC");
        $financialYears = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($fyId === 0 && !empty($financialYears)) {
            $fyId = $financialYears[0]['financial_year_id'];
        }

       // Generate Target Data
        try {
            // --- FIX 1 & 2: ENFORCE EXACT COLUMN ORDER AND INCLUDE ZERO/NULL VALUES ---
            // 1. Fetch exact mapped items to guarantee column presence and the exact sorting
            $mappedItems = $this->classificationModel->getMappedItems($documentId);
            $orderedColumns = [];
            foreach ($mappedItems as $item) {
                if (!empty($item['custom_name'])) {
                    $orderedColumns[] = $item['custom_name'];
                } else {
                    $orderedColumns[] = !empty($item['detail_name']) ? $item['detail_name'] : $item['head_name'];
                }
            }

            // Helper function to format and standardize zero-value columns for any report array
            $formatReport = function($dataArray, $rType, $m, $y) use ($orderedColumns) {
                $dataArray['columns'] = $orderedColumns;
                if (empty($dataArray['data'])) {
                    $blankRow = ['row_total' => 0];
                    if ($rType === 'yearly' || $rType === 'custom') {
                        $blankRow['display_month'] = 'No Data';
                    } else {
                        $blankRow['date'] = date('Y-m-d', mktime(0, 0, 0, $m, 1, $y));
                        $blankRow['voucher_no'] = '-';
                    }
                    foreach ($orderedColumns as $col) {
                        $blankRow[$col] = 0;
                    }
                    $dataArray['data'][] = $blankRow;
                } else {
                    foreach ($dataArray['data'] as &$row) {
                        $rowTotal = 0;
                        foreach ($orderedColumns as $col) {
                            if (!isset($row[$col])) {
                                $row[$col] = 0.00;
                            }
                            $rowTotal += (float)$row[$col];
                        }
                        $row['row_total'] = $rowTotal;
                    }
                    unset($row);
                }
                return $dataArray;
            };

            // Loop to handle Bulk, or single array for standard reports
            $bulkReports = [];

            if ($reportType === 'yearly') {
                $raw = $this->classificationModel->getYearlyClassificationReport($documentId, $fyId);
                $bulkReports[] = ['meta' => 'yearly', 'data' => $formatReport($raw, 'yearly', $month, $year)];
            } elseif ($reportType === 'custom') {
                $raw = $this->classificationModel->getCustomClassificationReport($documentId, $fromMonth, $fromYear, $toMonth, $toYear);
                $bulkReports[] = ['meta' => 'custom', 'data' => $formatReport($raw, 'custom', $month, $year)];
            } elseif ($reportType === 'bulk_monthly') {
                $start = mktime(0, 0, 0, $fromMonth, 1, $fromYear);
                $end = mktime(0, 0, 0, $toMonth, 1, $toYear);
                
                $current = $start;
                while ($current <= $end) {
                    $m = (int)date('m', $current);
                    $y = (int)date('Y', $current);
                    $raw = $this->classificationModel->getMonthlyClassificationReport($documentId, $m, $y);
                    $bulkReports[] = [
                        'meta' => date('F', mktime(0, 0, 0, $m, 1)) . ' - ' . $y,
                        'data' => $formatReport($raw, 'monthly', $m, $y)
                    ];
                    // Add 1 month to loop
                    $current = strtotime('+1 month', $current);
                }
            } else {
                $raw = $this->classificationModel->getMonthlyClassificationReport($documentId, $month, $year);
                $bulkReports[] = ['meta' => 'monthly', 'data' => $formatReport($raw, 'monthly', $month, $year)];
            }

        } catch (Exception $e) {
            $_SESSION['error'] = 'Failed to generate report: ' . $e->getMessage();
            $bulkReports = [];
        }

       require __DIR__ . '/../views/classification/report.php';
    }

    public function updateOrder(): void
    {
        // 1. Wipe any accidental HTML, whitespace, or warnings output before this point
        if (ob_get_length()) {
            ob_clean();
        }
        
        // 2. Force the server to return strict JSON headers
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Not a POST request.']);
            exit;
        }

        if (!isset($_POST['order']) || empty($_POST['order'])) {
            echo json_encode(['success' => false, 'message' => 'No order data was received.']);
            exit;
        }

        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("UPDATE classification_document_heads SET display_order = :display_order WHERE id = :id");
            
            foreach ($_POST['order'] as $index => $id) {
                $stmt->execute([
                    'display_order' => (int)$index, 
                    'id' => (int)$id
                ]);
            }
            
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
}