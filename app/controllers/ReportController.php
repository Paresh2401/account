<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../models/HeadModel.php';
require_once __DIR__ . '/../helpers/NumberToGujarati.php';

class ReportController {
    
    public function billRegister(): void {
        Auth::check();
        
        $filters = [
            'month' => $_GET['month'] ?? date('Y-m'),
            'head_id' => $_GET['head_id'] ?? ''
        ];

        $reportModel = new ReportModel();
        $bills = $reportModel->getBillsForRegister($filters);
        $heads = (new HeadModel())->getAll();

        require __DIR__ . '/../views/reports/bill_register/index.php';
    }

    public function previewBillRegister(): void {
        Auth::check();
        
        if (empty($_POST['bill_ids'])) {
            $_SESSION['error'] = "Please select at least one bill.";
            header('Location: ' . BASE_URL . '/reports/bill-register');
            exit;
        }

        $reportModel = new ReportModel();
        $printData = $reportModel->getPrintData($_POST['bill_ids']);

        // VALIDATION: If user selected only drafts, $printData will be empty due to Model filter
        if (empty($printData)) {
            $_SESSION['error'] = "Draft bills cannot be printed. Please select Finalized bills.";
            header('Location: ' . BASE_URL . '/reports/bill-register');
            exit;
        }

        require __DIR__ . '/../views/reports/bill_register/preview.php';
    }

    //cheque resgister part start

    public function chequeRegister(): void {
        Auth::check();
        // Just show the filter page
        require __DIR__ . '/../views/reports/cheque_register/index.php';
    }

    public function previewChequeRegister(): void {
        Auth::check();

        $month = $_POST['month'] ?? date('Y-m');
        
        $reportModel = new ReportModel();
        $cheques = $reportModel->getChequeRegisterData($month);

        if (empty($cheques)) {
            $_SESSION['error'] = "No cheques found for this month.";
            header('Location: ' . BASE_URL . '/reports/cheque_register');
            exit;
        }

        require __DIR__ . '/../views/reports/cheque_register/preview.php';
    }

    //voucher report
    public function voucherRegister(): void {
        Auth::check();
        
        $filters = [
            'month'   => $_GET['month'] ?? date('Y-m'),
            'head_id' => $_GET['head_id'] ?? '',
            'search'  => $_GET['search'] ?? ''
        ];

        $reportModel = new ReportModel();
        $vouchers = $reportModel->getVouchers($filters);
        
        // Fetch heads for filter dropdown
        $heads = (new HeadModel())->getAll();

        require __DIR__ . '/../views/reports/voucher/index.php';
    }

    public function previewVoucher(int $voucherId): void {
        Auth::check();

        $reportModel = new ReportModel();
        // Uses the Smart Logic we fixed earlier (Exact Match + Ratio Fallback)
        $voucher = $reportModel->getVoucherPrintData($voucherId);

        if (!$voucher) {
            die("Voucher not found.");
        }

        require __DIR__ . '/../views/reports/voucher/preview.php';
    }

    public function batchPrintVouchersByNumber(): void {
        Auth::check();
        
        $input = $_POST['voucher_numbers'] ?? '';
        $month = $_POST['month'] ?? date('Y-m');

        if (empty($input)) {
            die("No voucher numbers provided.");
        }

        // Parse input string: "1-10, 15, 16"
        $numbers = [];
        $parts = explode(',', $input);
        foreach ($parts as $part) {
            $part = trim($part);
            if (strpos($part, '-') !== false) {
                $range = explode('-', $part);
                if (count($range) == 2) {
                    $start = (int)$range[0];
                    $end = (int)$range[1];
                    for ($i = $start; $i <= $end; $i++) {
                        $numbers[] = (string)$i;
                    }
                }
            } else {
                if ($part !== '') $numbers[] = $part;
            }
        }
        
        $numbers = array_unique($numbers);
        if (empty($numbers)) {
            die("No valid voucher numbers found.");
        }

        $reportModel = new ReportModel();
        $db = Database::getConnection();
        
        $inQuery = implode(',', array_fill(0, count($numbers), '?'));
        
        // Find corresponding voucher IDs
        $sql = "SELECT voucher_id FROM vouchers WHERE voucher_number IN ($inQuery) AND DATE_FORMAT(voucher_date, '%Y-%m') = ? ORDER BY CAST(voucher_number AS UNSIGNED) ASC";
        $stmt = $db->prepare($sql);
        $params = array_merge($numbers, [$month]);
        $stmt->execute($params);
        $voucherIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($voucherIds)) {
            die("No vouchers found matching those numbers in " . date('F Y', strtotime($month)));
        }

        // Load multiple vouchers
        $vouchersToPrint = [];
        foreach ($voucherIds as $vId) {
            $vData = $reportModel->getVoucherPrintData((int)$vId);
            if ($vData) {
                $vouchersToPrint[] = $vData;
            }
        }

        require __DIR__ . '/../views/reports/voucher/batch_preview.php';
    }

    // Export Cheque Register to Excel
    public function exportChequeRegister(): void {
        Auth::check();
        require_once __DIR__ . '/../libraries/vendor/autoload.php';

        $month = $_GET['month'] ?? date('Y-m');
        
        $reportModel = new ReportModel();
        $cheques = $reportModel->getChequeRegisterData($month);

        if (empty($cheques)) {
            $_SESSION['error'] = "No cheques found for export.";
            header('Location: ' . BASE_URL . '/reports/cheque-register');
            exit;
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->setTitle('Cheque Register');

        // Titles
        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', 'નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A2', 'ચેક રજીસ્ટર');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $paidIn = date('F-Y', strtotime($cheques[0]['expense_month']));
        $sheet->setCellValue('A3', 'માસ/વર્ષ : ' . date('m/Y', strtotime($month)));
        $sheet->mergeCells('O3:Q3');
        $sheet->setCellValue('O3', 'પેઈડ ઈન : ' . $paidIn);
        $sheet->getStyle('A3:Q3')->getFont()->setBold(true);

        // Header Row 1
        $sheet->setCellValue('A4', 'ક્રમ');
        $sheet->setCellValue('B4', 'ચેક નં');
        $sheet->setCellValue('C4', 'વાઉચર');
        $sheet->setCellValue('D4', 'તારીખ');
        $sheet->setCellValue('E4', 'ચેક મેળવનારનું નામ');
        $sheet->setCellValue('F4', 'ચેકની વિગત');
        $sheet->setCellValue('G4', 'રકમ');
        
        $sheet->mergeCells('H4:I4');
        $sheet->setCellValue('H4', 'માન્ય ખર્ચ');
        
        $sheet->mergeCells('J4:K4');
        $sheet->setCellValue('J4', '100% ખર્ચ');
        
        $sheet->setCellValue('L4', 'LIC');
        
        $sheet->mergeCells('M4:N4');
        $sheet->setCellValue('M4', 'કુલ ખર્ચ');
        
        $sheet->setCellValue('O4', 'સદર (Head)');
        $sheet->setCellValue('P4', 'અન્ય');
        $sheet->setCellValue('Q4', 'સહી');

        // Header Row 2
        $sheet->setCellValue('H5', 'G-80%');
        $sheet->setCellValue('I5', 'C-20%');
        $sheet->setCellValue('J5', 'G-100%');
        $sheet->setCellValue('K5', 'C-100%');
        $sheet->setCellValue('M5', 'Govt');
        $sheet->setCellValue('N5', 'Corp');

        // Merge vertically for columns that don't have sub-headers
        $colsToMerge = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'L', 'O', 'P', 'Q'];
        foreach ($colsToMerge as $col) {
            $sheet->mergeCells("{$col}4:{$col}5");
        }

        $sheet->getStyle('A4:Q5')->getFont()->setBold(true);
        $sheet->getStyle('A4:Q5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A4:Q5')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $rowNum = 6;
        $sr = 1;
        
        $gt = ['amount'=>0, 'g80'=>0, 'c20'=>0, 'g100'=>0, 'c100'=>0, 'lic'=>0, 'gTotal'=>0, 'cTotal'=>0, 'other'=>0];
        $headSummaryRaw = [];

        foreach ($cheques as $c) {
            $licAmt = (float)($c['lic_amount'] ?? 0);
            $tGovt = (float)$c['gov_80'] + (float)$c['gov_100'];
            $tCorp = (float)$c['corp_20'] + (float)$c['corp_100'];
            $amt = (float)$c['amount'];
            $otherAmt = (float)$c['other'];
            
            $gt['amount'] += $amt;
            $gt['g80'] += (float)$c['gov_80'];
            $gt['c20'] += (float)$c['corp_20'];
            $gt['g100'] += (float)$c['gov_100'];
            $gt['c100'] += (float)$c['corp_100'];
            $gt['lic'] += $licAmt;
            $gt['gTotal'] += $tGovt;
            $gt['cTotal'] += $tCorp;
            $gt['other'] += $otherAmt;

            // Prepare Summary
            $hName = trim($c['head_name'] ?? '');
            if ($hName === '') $hName = 'Unknown Head';
            if (!isset($headSummaryRaw[$hName])) {
                $headSummaryRaw[$hName] = ['govt'=>0, 'corp'=>0, 'lic'=>0, 'other'=>0, 'total'=>0];
            }
            $headSummaryRaw[$hName]['govt'] += $tGovt;
            $headSummaryRaw[$hName]['corp'] += $tCorp;
            $headSummaryRaw[$hName]['lic'] += $licAmt;
            $headSummaryRaw[$hName]['other'] += $otherAmt;
            $headSummaryRaw[$hName]['total'] += $amt;

            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->setCellValue("B{$rowNum}", $c['cheque_number']);
            $sheet->setCellValue("C{$rowNum}", $c['voucher_number'] ?? '-');
            $sheet->setCellValue("D{$rowNum}", date('d-m-Y', strtotime($c['cheque_date'])));
            $sheet->setCellValue("E{$rowNum}", $c['payee_name']);
            $sheet->setCellValue("F{$rowNum}", $c['cheque_description'] ?: $c['bill_desc']);
            $sheet->setCellValue("G{$rowNum}", round($amt));
            $sheet->setCellValue("H{$rowNum}", round($c['gov_80']));
            $sheet->setCellValue("I{$rowNum}", round($c['corp_20']));
            $sheet->setCellValue("J{$rowNum}", round($c['gov_100']));
            $sheet->setCellValue("K{$rowNum}", round($c['corp_100']));
            $sheet->setCellValue("L{$rowNum}", round($licAmt));
            $sheet->setCellValue("M{$rowNum}", round($tGovt));
            $sheet->setCellValue("N{$rowNum}", round($tCorp));
            $sheet->setCellValue("O{$rowNum}", $c['head_name']);
            $sheet->setCellValue("P{$rowNum}", round($otherAmt));
            $sheet->setCellValue("Q{$rowNum}", '');
            
            // Format numbers natively
            $sheet->getStyle("G{$rowNum}:P{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("G{$rowNum}:P{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowNum}:D{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowNum}:F{$rowNum}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("O{$rowNum}")->getAlignment()->setWrapText(true);
            
            $rowNum++;
        }

        // Totals Row
        $sheet->mergeCells("A{$rowNum}:F{$rowNum}");
        $sheet->setCellValue("A{$rowNum}", 'કુલ (TOTAL)');
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        
        $sheet->setCellValue("G{$rowNum}", round($gt['amount']));
        $sheet->setCellValue("H{$rowNum}", round($gt['g80']));
        $sheet->setCellValue("I{$rowNum}", round($gt['c20']));
        $sheet->setCellValue("J{$rowNum}", round($gt['g100']));
        $sheet->setCellValue("K{$rowNum}", round($gt['c100']));
        $sheet->setCellValue("L{$rowNum}", round($gt['lic']));
        $sheet->setCellValue("M{$rowNum}", round($gt['gTotal']));
        $sheet->setCellValue("N{$rowNum}", round($gt['cTotal']));
        $sheet->setCellValue("P{$rowNum}", round($gt['other']));
        
        $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("G{$rowNum}:P{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
        
        // Apply borders main table
        $styleArray = [
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['argb' => '00000000'],],],
        ];
        $sheet->getStyle("A4:Q{$rowNum}")->applyFromArray($styleArray);

        // Column Widths
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(30);
        $sheet->getColumnDimension('F')->setWidth(30);
        $sheet->getColumnDimension('G')->setWidth(12);
        $sheet->getColumnDimension('H')->setWidth(10);
        $sheet->getColumnDimension('I')->setWidth(10);
        $sheet->getColumnDimension('J')->setWidth(10);
        $sheet->getColumnDimension('K')->setWidth(10);
        $sheet->getColumnDimension('L')->setWidth(10);
        $sheet->getColumnDimension('M')->setWidth(12);
        $sheet->getColumnDimension('N')->setWidth(12);
        $sheet->getColumnDimension('O')->setWidth(25);
        $sheet->getColumnDimension('P')->setWidth(10);
        $sheet->getColumnDimension('Q')->setWidth(10);

        // --- Head Summary Table ---
        // 1. Filter out completely blank rows just like the HTML view
        $validHeads = [];
        foreach ($headSummaryRaw as $hName => $hData) {
            if(abs($hData['total']) > 0.01 || abs($hData['other']) > 0.01 || abs($hData['govt']) > 0.01 || abs($hData['corp']) > 0.01 || abs($hData['lic']) > 0.01) {
                $validHeads[$hName] = $hData;
            }
        }
        
        $summaryKeys = array_keys($validHeads);
        $totalHeads = count($summaryKeys);
        
        // 2. Logic to Split Columns if more than 12 heads
        $maxPerColumn = 6;
        if ($totalHeads > 12) {
            $maxPerColumn = ceil($totalHeads / 2);
        }
        $hasSecondColumn = $totalHeads > $maxPerColumn;
        $rowCount = $hasSecondColumn ? $maxPerColumn : $totalHeads;
        
        $sGovt = array_sum(array_column($validHeads, 'govt'));
        $sCorp = array_sum(array_column($validHeads, 'corp'));
        $sLic  = array_sum(array_column($validHeads, 'lic'));
        $sOther = array_sum(array_column($validHeads, 'other'));
        $sTot  = array_sum(array_column($validHeads, 'total'));

        $rowNum += 3;
        $titleEndCol = $hasSecondColumn ? 'Q' : 'H';
        
        // Title
        $sheet->mergeCells("A{$rowNum}:{$titleEndCol}{$rowNum}");
        $sheet->setCellValue("A{$rowNum}", 'સદર મુજબ ખર્ચનો સારાંશ');
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        $rowNum++;
        $sumStartRow = $rowNum;
        
        // Left Column Headers (A to H)
        $sheet->setCellValue("A{$rowNum}", 'ક્રમ');
        $sheet->mergeCells("B{$rowNum}:C{$rowNum}");
        $sheet->setCellValue("B{$rowNum}", 'સદર');
        $sheet->setCellValue("D{$rowNum}", 'GOVT');
        $sheet->setCellValue("E{$rowNum}", 'CORP');
        $sheet->setCellValue("F{$rowNum}", 'LIC');
        $sheet->setCellValue("G{$rowNum}", 'OTHER');
        $sheet->setCellValue("H{$rowNum}", 'કુલ');
        
        // Right Column Headers (J to Q) - Column I is kept empty as a visual gap
        if ($hasSecondColumn) {
            $sheet->setCellValue("J{$rowNum}", 'ક્રમ');
            $sheet->mergeCells("K{$rowNum}:L{$rowNum}");
            $sheet->setCellValue("K{$rowNum}", 'સદર');
            $sheet->setCellValue("M{$rowNum}", 'GOVT');
            $sheet->setCellValue("N{$rowNum}", 'CORP');
            $sheet->setCellValue("O{$rowNum}", 'LIC');
            $sheet->setCellValue("P{$rowNum}", 'OTHER');
            $sheet->setCellValue("Q{$rowNum}", 'કુલ');
        }
        
        $headerRange = $hasSecondColumn ? "A{$rowNum}:Q{$rowNum}" : "A{$rowNum}:H{$rowNum}";
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $rowNum++;

        // Render Data Rows
        for ($i = 0; $i < $rowCount; $i++) {
            // Left Side Render
            $k1 = $summaryKeys[$i] ?? null;
            if ($k1 !== null) {
                $d1 = $validHeads[$k1];
                $sheet->setCellValue("A{$rowNum}", $i + 1);
                $sheet->mergeCells("B{$rowNum}:C{$rowNum}");
                $sheet->setCellValue("B{$rowNum}", $k1);
                $sheet->setCellValue("D{$rowNum}", round($d1['govt']));
                $sheet->setCellValue("E{$rowNum}", round($d1['corp']));
                $sheet->setCellValue("F{$rowNum}", round($d1['lic']));
                $sheet->setCellValue("G{$rowNum}", round($d1['other']));
                $sheet->setCellValue("H{$rowNum}", round($d1['total']));
                
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$rowNum}:H{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("D{$rowNum}:H{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("B{$rowNum}")->getAlignment()->setWrapText(true);
            }

            // Right Side Render
            if ($hasSecondColumn) {
                $rightIdx = $i + $rowCount;
                $k2 = $summaryKeys[$rightIdx] ?? null;
                if ($k2 !== null) {
                    $d2 = $validHeads[$k2];
                    $sheet->setCellValue("J{$rowNum}", $rightIdx + 1);
                    $sheet->mergeCells("K{$rowNum}:L{$rowNum}");
                    $sheet->setCellValue("K{$rowNum}", $k2);
                    $sheet->setCellValue("M{$rowNum}", round($d2['govt']));
                    $sheet->setCellValue("N{$rowNum}", round($d2['corp']));
                    $sheet->setCellValue("O{$rowNum}", round($d2['lic']));
                    $sheet->setCellValue("P{$rowNum}", round($d2['other']));
                    $sheet->setCellValue("Q{$rowNum}", round($d2['total']));
                    
                    $sheet->getStyle("J{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("M{$rowNum}:Q{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("M{$rowNum}:Q{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("K{$rowNum}")->getAlignment()->setWrapText(true);
                }
            }
            $rowNum++;
        }

        // Summary Totals Row
        $sheet->mergeCells("A{$rowNum}:C{$rowNum}");
        $sheet->setCellValue("A{$rowNum}", 'કુલ :');
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue("D{$rowNum}", round($sGovt));
        $sheet->setCellValue("E{$rowNum}", round($sCorp));
        $sheet->setCellValue("F{$rowNum}", round($sLic));
        $sheet->setCellValue("G{$rowNum}", round($sOther));
        $sheet->setCellValue("H{$rowNum}", round($sTot));
        
        $sheet->getStyle("A{$rowNum}:H{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("D{$rowNum}:H{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$rowNum}:H{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        
        // Apply borders 
        $sheet->getStyle("A{$sumStartRow}:H{$rowNum}")->applyFromArray($styleArray);
        
        if ($hasSecondColumn) {
            $rightEndRow = $rowNum - 1; 
            if ($rightEndRow >= $sumStartRow) {
                $sheet->getStyle("J{$sumStartRow}:Q{$rightEndRow}")->applyFromArray($styleArray);
            }
        }

        // Download Response
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'Cheque_Register_' . date('M_Y', strtotime($month)) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'. urlencode($filename).'"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }
}