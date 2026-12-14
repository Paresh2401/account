<?php 
require __DIR__ . '/../../layouts/header.php'; 

function smartFormat($num) {
    $val = (float)$num;
    if (floor($val) == $val) {
        return number_format($val, 0);
    }
    return number_format($val, 2);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-print"></i> Print Preview</h4>
        <p class="text-muted mb-0 small">Layout corrected. Blank pages removed.</p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/reports/bill-register" class="btn btn-outline-secondary shadow-sm me-2">
            <i class="fa fa-arrow-left"></i> Back
        </a>
        <button onclick="window.print()" class="btn btn-primary shadow-sm px-4">
            <i class="fa fa-print"></i> Print
        </button>
    </div>
</div>

<div class="report-wrapper">
    
    <?php foreach($printData as $index => $data): 
        $bill = $data['bill'];
        $cheques = $data['cheques'];
        $cols = $data['columns'];
        $subBills = $data['sub_bills'];
        $matrix = $data['matrix'];
        $totals = $data['totals'];
        
        $grandTotal = array_sum($totals);
        $totalDetailCols = count($cols);
        $pageClass = ($index < count($printData) - 1) ? 'page-break' : '';
        
        // Dynamic Zoom Level for large tables
        $zoomLevel = 100;
        if ($totalDetailCols > 8) $zoomLevel = 90;
        if ($totalDetailCols > 12) $zoomLevel = 80;
        if ($totalDetailCols > 16) $zoomLevel = 70;
        if ($totalDetailCols > 20) $zoomLevel = 60;
    ?>

    <div class="sheet <?= $pageClass ?>" style="zoom: <?= $zoomLevel ?>%;">
        
        <div class="text-center mb-2">
            <div class="report-org">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
            <div class="report-title">બીલ રજીસ્ટર</div>
            <div class="sadar-badge">સદર : <?= htmlspecialchars($bill['head_name']) ?></div>
        </div>

        <div class="cheque-section">
            <?php foreach($cheques as $chk): ?>
            <div class="cheque-row">
                <div class="chk-box">
                    <span class="chk-lbl">ચેક નં:</span> <span class="chk-val"><?= $chk['cheque_number'] ?></span>
                </div>
                <div class="chk-box">
                    <span class="chk-lbl">રકમ:</span> <span class="chk-val"><?= smartFormat($chk['amount']) ?></span>
                </div>
                <div class="chk-box" style="flex: 1.5;"> <span class="chk-lbl">વિગત:</span> <span class="chk-val"><?= htmlspecialchars($chk['payee_name']) ?></span>
                </div>
                <div class="chk-box">
                    <span class="chk-lbl">વાઉચર:</span> <span class="chk-val"><?= $chk['voucher_number'] ?? '-' ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <table class="report-table">
            <tr>
                <td colspan="<?= min(4, $totalDetailCols + 1) ?>" class="text-start fw-bold ps-2" style="white-space: nowrap;">
                    તારીખ : <?= date('d-m-Y', strtotime($bill['bill_date'])) ?>
                </td>
                <td colspan="<?= max(1, ($totalDetailCols + 2) - min(4, $totalDetailCols + 1)) ?>" class="text-end fw-bold pe-2" style="white-space: nowrap;">
                    બેંક : <?= !empty($cheques) ? htmlspecialchars($cheques[0]['bank_name']) : '-' ?>
                </td>
            </tr>
            
            <tr class="bg-light">
                <th width="30"> </th>
                <th class="text-start" width="120"> </th>
                <?php foreach($cols as $col): ?>
                    <th class="col-header"><?= $col['detail_name'] ?></th>
                <?php endforeach; ?>
            </tr>

            <?php if(!empty($subBills)): ?>
                <?php $i=1; foreach($subBills as $sb): 
                    $rowTotal = 0; 
                ?>
                <tr>
                    <td class="text-center"><?= $i++ ?></td>
                    <td class="text-start"><?= htmlspecialchars($sb['name']) ?></td>
                    <?php foreach($cols as $col):
                         $val = $matrix[$sb['sub_id']][$col['detail_id']] ?? 0;
                         if ($val < 0) $val = 0; // Hide negative values
                    ?>
                        <td class="text-end"><?= $val != 0 ? smartFormat($val) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: 
                 $rowTotal = 0;
            ?>
                <tr>
                    <td class="text-center">1</td>
                    <td class="text-start"><?= htmlspecialchars($bill['description'] ?: 'General Bill') ?></td>
                    <?php foreach($cols as $col):
                         $val = $matrix['main'][$col['detail_id']] ?? 0;
                         if ($val < 0) $val = 0; // Hide negative values
                    ?>
                        <td class="text-end"><?= $val != 0 ? smartFormat($val) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>

            <tr class="total-row">
                <td colspan="2" class="text-end pe-2"> </td>
                <?php 
                 $finalCheckTotal = 0;
                 foreach($cols as $col): 
                     $val = $totals[$col['detail_id']] ?? 0;
                     if ($val < 0) $val = 0; // Hide negative values
                     $finalCheckTotal += $val;
                 ?>
                    <td class="text-end"><?= $val != 0 ? smartFormat($val) : '-' ?></td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <td colspan="<?= $totalDetailCols + 2 ?>" class="text-start py-1 ps-2 word-cell">
                    <strong>શબ્દોમાં :</strong> <?= NumberToGujarati::convert($finalCheckTotal) ?>
                </td>
            </tr>
        </table>

        <div class="signatures">
            <div>હિસાબી ક્લાર્ક</div>
            <div>હિસાબનીશ</div>
            <div>શાસનાધિકારી</div>
        </div>

    </div>
    <?php endforeach; ?>
</div>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Gujarati:wght@400;600;700&display=swap');

    /* --- SCREEN STYLES --- */
    .report-wrapper {
        background-color: #525659;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        overflow-x: auto;
    }

    .sheet {
        background: white;
        width: 297mm; /* A4 Landscape width */
        min-height: 210mm;
        padding: 5mm;
        box-shadow: 0 0 10px rgba(0,0,0,0.5);
        font-family: 'Noto Sans Gujarati', sans-serif;
        color: #000;
        box-sizing: border-box;
    }

    /* --- TYPOGRAPHY --- */
    .report-org { font-size: 16px; font-weight: 700; margin-bottom: 2px; }
    .report-title { font-size: 14px; font-weight: 600; text-decoration: underline; margin-bottom: 5px; }
    .sadar-badge { 
        font-size: 12px; font-weight: 600; 
        border: 1px solid #000; display: inline-block; 
        padding: 1px 10px; border-radius: 4px; margin-bottom: 5px;
    }

    /* --- CHEQUE SECTION --- */
    .cheque-section { margin-bottom: 5px; width: 100%; }
    .cheque-row {
        display: flex;
        justify-content: space-between;
        gap: 5px;
        margin-bottom: 3px;
    }
    .chk-box {
        flex: 1;
        border: 1px solid #000;
        padding: 2px 4px;
        display: flex;
        align-items: center;
        gap: 3px;
        font-size: 10px;
        word-wrap: break-word;
    }
    .chk-lbl { font-weight: bold; }
    .text-truncate {
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px;
    }

    /* --- TABLE STYLES --- */
    .report-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 5px;
        font-size: 9px;
        table-layout: auto;
    }
    .report-table th, .report-table td {
        border: 1px solid #000;
        padding: 2px 3px;
        vertical-align: middle;
    }
    .report-table th.col-header {
        white-space: normal; 
        vertical-align: bottom;
        line-height: 1.1;
        word-wrap: break-word;
        max-width: 80px;
    }
    .text-truncate-cell {
        max-width: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .word-cell { white-space: normal; line-height: 1.2; }
    .report-table th { background-color: #f2f2f2; text-align: center; }
    .total-row { background-color: #f9f9f9; font-weight: bold; }

    /* --- SIGNATURES --- */
    .signatures {
        display: flex;
        justify-content: space-between;
        margin-top: 25px;
        padding: 0 30px;
        font-weight: bold;
        font-size: 11px;
    }

    /* --- PRINT CSS (Fixing Blank Page) --- */
    @media print {
        @page { 
            size: A4 landscape; 
            margin: 5mm; 
        }
        
        body { margin: 0; padding: 0; }
        
        /* KEY FIX: Use height: auto instead of 100% 
           This prevents the browser from forcing a full page if content is short.
        */
        .sheet {
            width: 100%;
            height: auto; 
            min-height: 0; /* Override any screen min-height */
            box-shadow: none;
            margin: 0;
            padding: 0; 
            page-break-after: avoid; /* Only break if we explicitly say so */
        }
        
        /* Apply page break only to the specific class */
        .page-break { 
            page-break-after: always !important; 
            height: 0; /* Ensure the break itself doesn't take space */
            margin: 0;
        }

        .no-print, header, footer, .navbar { display: none !important; }
        .report-wrapper { background: white; padding: 0; display: block; }
        .chk-box, .report-table th, .report-table td { border-color: #000 !important; }
    }
</style>

<script>
    window.onafterprint = function() {
        window.location.href = '<?= BASE_URL ?>/reports/bill-register';
    };
</script>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>