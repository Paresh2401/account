<?php
/**
 * Developer Note
 * Page Name: BudgetController.php
 * Folder: app/controllers/
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';
require_once __DIR__ . '/../models/BudgetModel.php';
require_once __DIR__ . '/../models/ClassificationModel.php';

class BudgetController
{
    private $budgetModel;
    private $classificationModel;

    public function __construct() {
        Auth::check();
        $this->budgetModel = new BudgetModel();
        $this->classificationModel = new ClassificationModel();
    }

    public function index(): void {
        $budgets = $this->budgetModel->getAll();
        require __DIR__ . '/../views/budget/index.php';
    }

    public function create(): void {
        require __DIR__ . '/../views/budget/create.php';
    }

    public function store(): void {
        $title = trim($_POST['title'] ?? '');
        $targetYear = trim($_POST['target_year'] ?? '');
        $currYear = trim($_POST['curr_year'] ?? '');
        $prevYear = trim($_POST['prev_year'] ?? '');

        if ($title && $targetYear && $currYear && $prevYear) {
            $budgetId = $this->budgetModel->create($title, $targetYear, $currYear, $prevYear);
            $_SESSION['success'] = "Budget created. Now add Heads.";
            header('Location: ' . BASE_URL . '/budgets/manage/' . $budgetId);
        } else {
            $_SESSION['error'] = "All fields are required.";
            header('Location: ' . BASE_URL . '/budgets/create');
        }
        exit;
    }

// Manage Heads and Rows
    public function manage(int $id): void {
        $budget = $this->budgetModel->getById($id);
        if (!$budget) die("Budget not found");

        $heads = $this->budgetModel->getHeads($id);
        
        // Fetch raw Heads and Details for direct mapping
        $db = Database::getConnection();
        $stmt = $db->query("SELECT head_id, head_name FROM heads WHERE is_active = 1 ORDER BY head_name ASC");
        $masterHeads = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $db->query("SELECT d.detail_id, d.head_id, d.detail_name, h.head_name FROM head_details d JOIN heads h ON d.head_id = h.head_id WHERE d.is_active = 1 ORDER BY h.head_name ASC, d.detail_name ASC");
        $allDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/../views/budget/manage.php';
    }

    // Create Head
    public function storeHead(): void {
        $budgetId = (int)$_POST['budget_id'];
        $headName = trim($_POST['head_name'] ?? '');
        $d1 = trim($_POST['detail_1'] ?? '');
        $d2 = trim($_POST['detail_2'] ?? '');
        $d3 = trim($_POST['detail_3'] ?? '');
        $order = (int)($_POST['order_no'] ?? 0);

        if ($budgetId && $headName) {
            $this->budgetModel->addHead($budgetId, $headName, $d1, $d2, $d3, $order);
            $_SESSION['success'] = "Head added successfully.";
        } else {
            $_SESSION['error'] = "Head name is required.";
        }
        header('Location: ' . BASE_URL . '/budgets/manage/' . $budgetId);
        exit;
    }

    // Create Row inside Head (with direct head/detail mapping)
    public function storeItem(): void {
        $budgetId = (int)$_POST['budget_id'];
        $headId = (int)$_POST['head_id'];
        $itemName = trim($_POST['item_name'] ?? '');
        $detailIds = $_POST['detail_ids'] ?? [];
        $order = (int)($_POST['order_no'] ?? 0);

        if ($headId && $itemName) {
            $itemId = $this->budgetModel->addItem($headId, $itemName, $order);
            
            // Allow row creation without mapping if skipped
            if (!empty($detailIds)) {
                foreach ($detailIds as $val) {
                    $parts = explode('_', $val);
                    $mappingHeadId = (int)$parts[0];
                    $mappingDetailId = (isset($parts[1]) && $parts[1] !== '') ? (int)$parts[1] : null;
                    $this->budgetModel->addItemMapping($itemId, $mappingHeadId, $mappingDetailId);
                }
            }
            $_SESSION['success'] = "Row added successfully.";
        } else {
            $_SESSION['error'] = "Row Name is required.";
        }
        header('Location: ' . BASE_URL . '/budgets/manage/' . $budgetId);
        exit;
    }

    public function worksheet(int $id): void {
        $budget = $this->budgetModel->getById($id);
        if (!$budget) die("Budget not found");

        $heads = $this->budgetModel->getHeads($id);
        $prevDates = $this->budgetModel->getYearDates($budget['prev_year']);
        $currFourMonths = $this->budgetModel->getYearDates($budget['curr_year'], true);

        $budgetData = [];
        foreach ($heads as $head) {
            $items = $this->budgetModel->getItems($head['id']);
            
            foreach ($items as &$item) {
                $liveC1 = $this->budgetModel->getActualAmount($item['id'], $prevDates['start'], $prevDates['end']);
                $liveC3 = $this->budgetModel->getActualAmount($item['id'], $currFourMonths['start'], $currFourMonths['end']);
                
                // Prioritize saved manual input over live DB numbers
                $item['col1_actual'] = ($item['col1_amount'] !== null) ? (float)$item['col1_amount'] : $liveC1;
                $item['col3_actual'] = ($item['col3_amount'] !== null) ? (float)$item['col3_amount'] : $liveC3;
                $item['col2_actual'] = ($item['col2_amount'] !== null) ? (float)$item['col2_amount'] : ($item['col3_actual'] + (float)$item['col4_amount']);
            }
            unset($item);

            $budgetData[] = [
                'head' => $head,
                'items' => $items
            ];
        }

        require __DIR__ . '/../views/budget/worksheet.php';
    }

    public function updateItems(): void {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);

        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $this->budgetModel->updateItem(
                    (int)$item['id'], 
                    (float)$item['col1_amount'], 
                    (float)$item['col2_amount'], 
                    (float)$item['col3_amount'], 
                    (float)$item['col4_percent'], 
                    (float)$item['col4_amount'], 
                    (float)$item['col5_percent'], 
                    (float)$item['col5_amount']
                );
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    // Export Excel
    public function export(int $id): void {
        require_once __DIR__ . '/../libraries/vendor/autoload.php';

        $budget = $this->budgetModel->getById($id);
        if (!$budget) die("Budget not found");

        $heads = $this->budgetModel->getHeads($id);
        $prevDates = $this->budgetModel->getYearDates($budget['prev_year']);
        $currFourMonths = $this->budgetModel->getYearDates($budget['curr_year'], true);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheetIndex = 0;

        foreach ($heads as $head) {
            if ($sheetIndex === 0) {
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $sheet = $spreadsheet->createSheet($sheetIndex);
            }
            $spreadsheet->setActiveSheetIndex($sheetIndex);

            // Set Page Size A4 & Landscape
            $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
            $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

            // Create safe sheet title
            $safeTitle = preg_replace('/[\*\:\/\\\\\?\[\]]/', '', $head['head_name']);
            $safeTitle = mb_substr(trim($safeTitle), 0, 31);
            if (empty($safeTitle)) {
                $safeTitle = 'Sheet ' . ($sheetIndex + 1);
            }
            $sheet->setTitle($safeTitle);

            // 1. Set Main Headers (Rows 1 & 2)
            $sheet->mergeCells('A1:G1');
            $sheet->setCellValue('A1', 'નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર.');
            $sheet->mergeCells('A2:G2');
            $sheet->setCellValue('A2', 'સને ' . $budget['target_year'] . ' ના નાણાકિય વર્ષનું અંદાજપત્રક');

            $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A1:A2')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(25);
            $sheet->getRowDimension(2)->setRowHeight(25);

            // 2. Set Column Headers (Moved up to Row 3, no blank line)
            $sheet->setCellValue('A3', 'ક્રમ');
            $sheet->setCellValue('B3', 'હેડનું નામ');
            $sheet->setCellValue('C3', 'સને ' . $budget['prev_year'] . ' ની ખરેખર ખર્ચ');
            $sheet->setCellValue('D3', 'સને ' . $budget['curr_year'] . ' ની અંદાજીત ખર્ચ');
            $sheet->setCellValue('E3', 'સને ' . $budget['curr_year'] . ' ની પ્રથમ ચાર માસની ખરેખર ખર્ચ');
            $sheet->setCellValue('F3', 'સને ' . $budget['curr_year'] . ' ની આઠ માસની અંદાજીત ખર્ચ');
            $sheet->setCellValue('G3', 'સને ' . $budget['target_year'] . ' ની અંદાજીત ખર્ચ');

            $sheet->getStyle('A3:G3')->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle('A3:G3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A3:G3')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->getStyle('A3:G3')->getAlignment()->setWrapText(true);
            $sheet->getRowDimension(3)->setRowHeight(55);

            // Fixed Column Widths mapping
            $sheet->getColumnDimension('A')->setWidth(6);
            $sheet->getColumnDimension('B')->setWidth(30);
            $sheet->getColumnDimension('C')->setWidth(18);
            $sheet->getColumnDimension('D')->setWidth(18);
            $sheet->getColumnDimension('E')->setWidth(18);
            $sheet->getColumnDimension('F')->setWidth(18);
            $sheet->getColumnDimension('G')->setWidth(18);
            
            $rowNum = 4;
            
            // Head Title & Details Row
            $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", $head['head_name']);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8F9FA');
            $sheet->getRowDimension($rowNum)->setRowHeight(25);
            $rowNum++;

            if (!empty($head['detail_1'])) {
                $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
                $sheet->setCellValue("A{$rowNum}", $head['detail_1']);
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($rowNum)->setRowHeight(25);
                $rowNum++;
            }
            if (!empty($head['detail_2'])) {
                $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
                $sheet->setCellValue("A{$rowNum}", $head['detail_2']);
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($rowNum)->setRowHeight(25);
                $rowNum++;
            }
            if (!empty($head['detail_3'])) {
                $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
                $sheet->setCellValue("A{$rowNum}", $head['detail_3']);
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($rowNum)->setRowHeight(25);
                $rowNum++;
            }

            // Items (Data Rows)
            $startDataRow = $rowNum;
            $sr = 1;
            $items = $this->budgetModel->getItems($head['id']);
            
            foreach ($items as $item) {
                $liveC1 = $this->budgetModel->getActualAmount($item['id'], $prevDates['start'], $prevDates['end']);
                $liveC3 = $this->budgetModel->getActualAmount($item['id'], $currFourMonths['start'], $currFourMonths['end']);
                
                // Honor saved overrides in Excel export
                $c1 = ($item['col1_amount'] !== null) ? (float)$item['col1_amount'] : $liveC1;
                $c3 = ($item['col3_amount'] !== null) ? (float)$item['col3_amount'] : $liveC3;
                $c4 = (float)$item['col4_amount'];
                $c5 = (float)$item['col5_amount'];
                $c2 = ($item['col2_amount'] !== null) ? (float)$item['col2_amount'] : ($c3 + $c4);

                $sheet->setCellValue("A{$rowNum}", $sr++);
                $sheet->setCellValue("B{$rowNum}", $item['item_name']);
                $sheet->setCellValue("C{$rowNum}", round($c1));
                $sheet->setCellValue("D{$rowNum}", round($c2));
                $sheet->setCellValue("E{$rowNum}", round($c3));
                $sheet->setCellValue("F{$rowNum}", round($c4));
                $sheet->setCellValue("G{$rowNum}", round($c5));
                
                $sheet->getStyle("C{$rowNum}:G{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
                
                // Allow word wrap and auto-fit row height for data
                $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
                $sheet->getStyle("B{$rowNum}")->getAlignment()->setWrapText(true);
                $sheet->getRowDimension($rowNum)->setRowHeight(-1);
                
                $rowNum++;
            }

            // 4. Footer Totals using Native Excel =SUM() Formulas
            $endDataRow = ($rowNum > $startDataRow) ? $rowNum - 1 : $startDataRow;
            $sheet->mergeCells("A{$rowNum}:B{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'કુલ (TOTAL)');
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
            $sheet->setCellValue("C{$rowNum}", "=SUM(C{$startDataRow}:C{$endDataRow})");
            $sheet->setCellValue("D{$rowNum}", "=SUM(D{$startDataRow}:D{$endDataRow})");
            $sheet->setCellValue("E{$rowNum}", "=SUM(E{$startDataRow}:E{$endDataRow})");
            $sheet->setCellValue("F{$rowNum}", "=SUM(F{$startDataRow}:F{$endDataRow})");
            $sheet->setCellValue("G{$rowNum}", "=SUM(G{$startDataRow}:G{$endDataRow})");

            $sheet->getStyle("C{$rowNum}:G{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("C{$rowNum}:G{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($rowNum)->setRowHeight(25);
            $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

            // 5. Apply Borders
            $styleArray = [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['argb' => '00000000'],
                    ],
                ],
            ];
            $sheet->getStyle("A3:G{$rowNum}")->applyFromArray($styleArray);
            
            $sheetIndex++;
        }

        // Set focus back to first sheet
        $spreadsheet->setActiveSheetIndex(0);

        // 6. Force Download
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'Budget_' . $budget['target_year'] . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'. urlencode($filename).'"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    // --- Edit Controller Methods ---
    public function updateHead(): void {
        $budgetId = (int)$_POST['budget_id'];
        $headId = (int)$_POST['head_id'];
        $headName = trim($_POST['head_name'] ?? '');
        $d1 = trim($_POST['detail_1'] ?? '');
        $d2 = trim($_POST['detail_2'] ?? '');
        $d3 = trim($_POST['detail_3'] ?? '');
        $order = (int)($_POST['order_no'] ?? 0);

        if ($headId && $headName) {
            $this->budgetModel->updateHead($headId, $headName, $d1, $d2, $d3, $order);
            $_SESSION['success'] = "Head updated successfully.";
        } else {
            $_SESSION['error'] = "Head name is required.";
        }
        header('Location: ' . BASE_URL . '/budgets/manage/' . $budgetId);
        exit;
    }

    public function updateItem(): void {
        $budgetId = (int)$_POST['budget_id'];
        $itemId = (int)$_POST['item_id'];
        $itemName = trim($_POST['item_name'] ?? '');
        $detailIds = $_POST['detail_ids'] ?? [];
        $order = (int)($_POST['order_no'] ?? 0);

        if ($itemId && $itemName) {
            $this->budgetModel->updateItemName($itemId, $itemName, $order);
            
            // Re-map items only if new mappings provided
            $this->budgetModel->clearItemMappings($itemId);
            if (!empty($detailIds)) {
                foreach ($detailIds as $val) {
                    $parts = explode('_', $val);
                    $mappingHeadId = (int)$parts[0];
                    $mappingDetailId = (isset($parts[1]) && $parts[1] !== '') ? (int)$parts[1] : null;
                    $this->budgetModel->addItemMapping($itemId, $mappingHeadId, $mappingDetailId);
                }
            }
            $_SESSION['success'] = "Row updated successfully.";
        } else {
            $_SESSION['error'] = "Row Name is required.";
        }
        header('Location: ' . BASE_URL . '/budgets/manage/' . $budgetId);
        exit;
    }

    public function getItemData(): void {
        $itemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
        $mappings = $this->budgetModel->getItemMappings($itemId);
        header('Content-Type: application/json');
        echo json_encode($mappings);
        exit;
    }
}