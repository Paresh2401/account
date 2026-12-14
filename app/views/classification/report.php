<?php
/**
 * Developer Note
 * Page Name: report.php
 * Folder: app/views/classification/
 */
require_once __DIR__ . '/../layouts/header.php';

$reportType = $_GET['report_type'] ?? 'monthly';

// Helper for smart Indian number formatting (removes .00)
function smartFormat($num) {
    $val = (float)$num;
    $isWhole = (floor($val) == $val);
    
    // Convert to string with 2 decimal places to handle standard string output
    $numberString = number_format($val, 2, '.', '');
    list($integer, $decimal) = explode('.', $numberString);
    
    // Indian formatting logic (first 3 digits, then every 2 digits)
    $lastThree = substr($integer, -3);
    $restUnits = substr($integer, 0, -3);
    
    if ($restUnits != '') {
        $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
        $formattedInteger = $restUnits . "," . $lastThree;
    } else {
        $formattedInteger = $lastThree;
    }
    
    // Return with or without decimal based on whether it's a whole number
    if ($isWhole) {
        return $formattedInteger;
    } else {
        return $formattedInteger . '.' . $decimal;
    }
}

$currentYear = (int)date('Y');
$fromMonth = $_GET['from_month'] ?? '08';
$fromYear = $_GET['from_year'] ?? ($currentYear - 1);
$toMonth = $_GET['to_month'] ?? '03';
$toYear = $_GET['to_year'] ?? $currentYear;
?>
<style>
    /* CSS for Professional Print Formatting */
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .table-responsive { overflow: visible !important; }
        body { background-color: #fff; font-size: 13px; color: #000; }
        .no-print, .navbar, .sidebar, footer { display: none !important; }
        .card { border: none !important; box-shadow: none !important; margin: 0 !important; }
        .card-header, .card-body { padding: 0 !important; }
        
        .table-bordered th, .table-bordered td { border: 1px solid #000 !important; color: #000 !important; padding: 6px !important;}
        .table { width: 100% !important; margin-bottom: 0 !important; border-collapse: collapse !important; }
        
        /* Thead perfectly formatted and repeating */
        thead { display: table-header-group !important; }
        tfoot { display: table-footer-group !important; }
        tr { page-break-inside: avoid; }
        
        /* Print Pagination */
        .page-break { page-break-after: always; }
        .page-break:last-child { page-break-after: avoid; }
        
        .table thead th { 
            background-color: #ffffff !important; 
            color: #000000 !important; 
            font-size: 13px !important;
            font-weight: bold !important;
            border: 1px solid #000 !important;
            -webkit-print-color-adjust: exact; 
            color-adjust: exact; 
        }
        
        /* Print Header Custom Layout */
        .print-header { display: block !important; margin-bottom: 10px; }
        .print-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
            font-size: 15px;
        }
        
        /* Override Bootstrap specific backgrounds for clean print */
        .bg-warning, .bg-primary, .bg-dark, .bg-light { background-color: transparent !important; color: #000 !important; }
        tfoot td { font-weight: bold !important; border-top: 2px solid #000 !important; }
    }
    
    .print-header { display: none; } /* Hidden on screen */
</style>

<div class="container-fluid mt-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h4 class="text-primary fw-bold mb-0"><i class="fa fa-file-contract"></i> Classification Report</h4>
            <span class="text-muted small">View specific mapped expenditures</span>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-success shadow-sm me-2">
                <i class="fa fa-print"></i> Print Report
            </button>
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/classifications" class="btn btn-outline-secondary shadow-sm">
                <i class="fa fa-times"></i> Close
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card shadow-sm mb-4 border-0 no-print">
        <div class="card-body bg-light border-start border-primary border-4">
            <form method="GET" action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/classification/report" class="row g-3 align-items-end">
                
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark">Document Mapping <span class="text-danger">*</span></label>
                    <select name="doc_id" class="form-select border-primary" required>
                        <?php 
                        $selectedDoc = $_GET['doc_id'] ?? 1;
                        if (!empty($documents)):
                            foreach($documents as $doc): 
                        ?>
                            <option value="<?= $doc['id'] ?>" <?= ($selectedDoc == $doc['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($doc['name']) ?>
                            </option>
                        <?php 
                            endforeach; 
                        else:
                        ?>
                            <option value="">-- No Documents --</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark">Report Type</label>
                    <select name="report_type" id="reportTypeSelect" class="form-select" onchange="toggleReportType()">
                        <option value="monthly" <?= ($reportType === 'monthly') ? 'selected' : '' ?>>Monthly (Dates)</option>
                        <option value="yearly" <?= ($reportType === 'yearly') ? 'selected' : '' ?>>Yearly (FY Months)</option>
                        <option value="custom" <?= ($reportType === 'custom') ? 'selected' : '' ?>>Custom Range</option>
                        <option value="bulk_monthly" <?= ($reportType === 'bulk_monthly') ? 'selected' : '' ?>>Bulk Monthly (Print Multiple)</option>
                    </select>
                </div>

                <!-- Monthly Selection Wrapper -->
                <div class="col-md-5" id="monthlyInputsWrapper" style="display: <?= ($reportType === 'monthly') ? 'flex' : 'none' ?>; gap:10px;">
                    <div style="flex: 1;">
                        <label class="form-label fw-bold text-dark">Month</label>
                        <select name="month" class="form-select">
                            <?php 
                            $selectedMonth = $_GET['month'] ?? date('m');
                            for($m=1; $m<=12; ++$m): 
                                $mStr = str_pad((string)$m, 2, '0', STR_PAD_LEFT);
                                $mName = date('F', mktime(0, 0, 0, $m, 1));
                            ?>
                                <option value="<?= $mStr ?>" <?= ($selectedMonth == $mStr) ? 'selected' : '' ?>>
                                    <?= $mName ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div style="flex: 1;">
                        <label class="form-label fw-bold text-dark">Year</label>
                        <select name="year" class="form-select">
                            <?php 
                            $selectedYear = $_GET['year'] ?? date('Y');
                            $startYear = date('Y') - 5;
                            for($y = $startYear; $y <= $startYear + 10; $y++): 
                            ?>
                                <option value="<?= $y ?>" <?= ($selectedYear == $y) ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <!-- Yearly Selection Wrapper -->
                <div class="col-md-5" id="yearlyInputsWrapper" style="display: <?= ($reportType === 'yearly') ? 'block' : 'none' ?>;">
                    <label class="form-label fw-bold text-dark">Financial Year</label>
                    <select name="fy_id" class="form-select">
                        <?php 
                        $selectedFy = $_GET['fy_id'] ?? $fyId;
                        foreach($financialYears as $fy): 
                            $fyName = $fy['year_name'] ?? ($fy['year_start'] . ' - ' . $fy['year_end']);
                        ?>
                            <option value="<?= $fy['financial_year_id'] ?>" <?= ($selectedFy == $fy['financial_year_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fyName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Custom & Bulk Selection Wrapper -->
                <div class="col-md-5" id="customInputsWrapper" style="display: <?= ($reportType === 'custom' || $reportType === 'bulk_monthly') ? 'flex' : 'none' ?>; gap:10px;">
                    <div style="flex: 1;">
                        <label class="form-label fw-bold text-dark">From</label>
                        <div class="input-group">
                            <select name="from_month" class="form-select">
                                <?php for($m=1; $m<=12; ++$m): $mStr = str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?>
                                    <option value="<?= $mStr ?>" <?= ($fromMonth == $mStr) ? 'selected' : '' ?>><?= date('M', mktime(0, 0, 0, $m, 1)) ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="from_year" class="form-select">
                                <?php for($y = $currentYear - 5; $y <= $currentYear + 5; $y++): ?>
                                    <option value="<?= $y ?>" <?= ($fromYear == $y) ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <label class="form-label fw-bold text-dark">To</label>
                        <div class="input-group">
                            <select name="to_month" class="form-select">
                                <?php for($m=1; $m<=12; ++$m): $mStr = str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?>
                                    <option value="<?= $mStr ?>" <?= ($toMonth == $mStr) ? 'selected' : '' ?>><?= date('M', mktime(0, 0, 0, $m, 1)) ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="to_year" class="form-select">
                                <?php for($y = $currentYear - 5; $y <= $currentYear + 5; $y++): ?>
                                    <option value="<?= $y ?>" <?= ($toYear == $y) ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm fw-bold">
                        <i class="fa fa-search"></i> Generate
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Matrix Table(s) Wrapper -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            
            <?php 
                // Determine Document Name for the Header
                $docName = 'Unknown Document';
                if(!empty($documents)) {
                    foreach($documents as $d) {
                        if($d['id'] == $selectedDoc) $docName = $d['name'];
                    }
                }
                
                // Determine FY Name for Print
                $selectedFyName = 'Unknown FY';
                if (!empty($financialYears)) {
                    foreach ($financialYears as $fy) {
                        if ($fy['financial_year_id'] == $selectedFy) {
                            $selectedFyName = $fy['year_name'] ?? ($fy['year_start'] . ' - ' . $fy['year_end']);
                        }
                    }
                }

                if (empty($bulkReports)):
            ?>
                <div class="text-center py-5 text-muted no-print">
                    <i class="fa fa-folder-open fs-1 mb-3 text-secondary"></i>
                    <h5>No financial records found for the selected period.</h5>
                </div>
            <?php else: ?>
                
                <?php foreach ($bulkReports as $index => $report): 
                    $reportData = $report['data'];
                ?>
                <div class="page-break <?= ($index > 0) ? 'mt-5' : '' ?>">
                    <!-- Print Only Professional Header -->
                    <div class="print-header">
                        <div class="print-header-flex">
                            <div style="flex: 1; text-align: left;"><?= htmlspecialchars($docName) ?></div>
                            <div style="flex: 1; text-align: center;">CLASSIFICATION</div>
                            <div style="flex: 1; text-align: right; text-transform: uppercase;">
                                <?php if ($reportType === 'yearly'): ?>
                                    FY: <?= htmlspecialchars($selectedFyName) ?>
                                <?php elseif ($reportType === 'custom'): ?>
                                    <?= date('M Y', mktime(0,0,0,(int)$fromMonth,1,(int)$fromYear)) ?> TO <?= date('M Y', mktime(0,0,0,(int)$toMonth,1,(int)$toYear)) ?>
                                <?php elseif ($reportType === 'bulk_monthly'): ?>
                                    <?= htmlspecialchars($report['meta']) ?>
                                <?php else: ?>
                                    <?= date('F', mktime(0,0,0,(int)$selectedMonth,1)) ?> - <?= htmlspecialchars($selectedYear) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr style="border-top: 1.5px solid #000; margin-top: 5px; margin-bottom: 10px;">
                    </div>

                    <?php if (empty($reportData['data']) || empty($reportData['columns'])): ?>
                        <div class="text-center py-5 text-muted no-print">
                            <i class="fa fa-folder-open fs-1 mb-3 text-secondary"></i>
                            <h5>No financial records found for this period.</h5>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-striped align-middle mb-0">
                                <thead class="bg-primary text-white text-center align-middle">
                                    <tr>
                                        <th style="width: 50px; font-weight: 600;">Sr.</th>
                                        <?php if ($reportType === 'yearly' || $reportType === 'custom'): ?>
                                            <th style="width: 150px; font-weight: 600;">Month - Year</th>
                                        <?php else: ?>
                                            <th style="width: 90px; font-weight: 600;">Date</th>
                                            <th style="width: 250px; font-weight: 600;">Voucher No</th>
                                        <?php endif; ?>
                                        
                                        <?php foreach ($reportData['columns'] as $col): ?>
                                            <th style="font-weight: 600;"><?= htmlspecialchars($col) ?></th>
                                        <?php endforeach; ?>
                                        <th class="bg-dark text-white" style="width: 150px; font-weight: 600;">Total</th>
                                    </tr>
                                </thead>
                                
                                <tbody>
                                    <?php 
                                        $colTotals = array_fill_keys($reportData['columns'], 0);
                                        $grandTotal = 0;
                                        $srNo = 1;

                                        foreach ($reportData['data'] as $row): 
                                            $grandTotal += $row['row_total'];
                                    ?>
                                        <tr>
                                            <td class="text-center text-secondary"><?= $srNo++ ?></td>
                                            
                                            <?php if ($reportType === 'yearly' || $reportType === 'custom'): ?>
                                                <td class="text-center fw-bold text-nowrap text-secondary">
                                                    <?= htmlspecialchars($row['display_month'] ?? '') ?>
                                                </td>
                                            <?php else: ?>
                                                <td class="text-center fw-bold text-nowrap text-secondary">
                                                    <?= date('d-m-Y', strtotime($row['date'])) ?>
                                                </td>
                                                <td class="text-center text-dark" style="white-space: normal; word-wrap: break-word; min-width: 150px; max-width: 250px;">
                                                    <?= htmlspecialchars((string)($row['voucher_no'] ?? '-')) ?>
                                                </td>
                                            <?php endif; ?>
                                            
                                            <?php foreach ($reportData['columns'] as $col):
                                                $val = $row[$col] ?? 0;
                                                $colTotals[$col] += $val;
                                            ?>
                                                <td class="text-end">
                                                    <?= $val > 0 ? smartFormat($val) : '<span class="text-muted">-</span>' ?>
                                                </td>
                                            <?php endforeach; ?>
                                            
                                            <td class="text-end fw-bold bg-light text-dark">
                                                <?= smartFormat($row['row_total']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                
                                <!-- Grand Totals Footer -->
                                <tfoot class="bg-light fw-bold border-top border-2 border-dark">
                                    <tr>
                                        <?php $colspan = ($reportType === 'yearly' || $reportType === 'custom') ? 2 : 3; ?>
                                        <td colspan="<?= $colspan ?>" class="text-center text-dark text-uppercase">GRAND TOTAL</td>
                                        <?php foreach ($reportData['columns'] as $col): ?>
                                            <td class="text-end text-success fs-6">
                                                <?= smartFormat($colTotals[$col]) ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td class="text-end bg-warning text-dark fs-6">
                                            <?= smartFormat($grandTotal) ?>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script>
function toggleReportType() {
    var type = document.getElementById('reportTypeSelect').value;
    document.getElementById('monthlyInputsWrapper').style.display = 'none';
    document.getElementById('yearlyInputsWrapper').style.display = 'none';
    document.getElementById('customInputsWrapper').style.display = 'none';
    
    if (type === 'yearly') {
        document.getElementById('yearlyInputsWrapper').style.display = 'block';
    } else if (type === 'custom' || type === 'bulk_monthly') {
        document.getElementById('customInputsWrapper').style.display = 'flex';
    } else {
        document.getElementById('monthlyInputsWrapper').style.display = 'flex';
    }
}
// Run on load in case a specific selection was active during page reload
document.addEventListener('DOMContentLoaded', toggleReportType);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>