<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <title>Bill Register Print</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Gujarati:wght@400;600;700&display=swap');
        
        /* 1. Page Setup: Landscape, Narrow Margins */
        @page {
            size: A4 landscape;
            margin: 5mm;
        }
        body {
            font-family: 'Noto Sans Gujarati', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
            background: white;
            color: black;
        }
        /* 2. Container */
        .page-container {
            width: 100%;
            height: auto; 
            padding: 10px;
            box-sizing: border-box;
            page-break-after: always;
            position: relative;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: bold; }
        
        /* Header */
        .header-title { font-size: 20px; font-weight: 700; margin-bottom: 2px; }
        .report-name { font-size: 16px; font-weight: 600; text-decoration: underline; margin-bottom: 5px; }
        .sadar-name { 
             font-size: 14px; 
             font-weight: 600; 
             border: 1px solid #000; 
             display: inline-block; 
             padding: 3px 20px; 
             border-radius: 4px; 
             margin-bottom: 15px;
        }
        
        /* 3. Cheque Section */
        .cheque-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            width: 100%;
            margin-bottom: 15px;
        }
        .cheque-box {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 11px;
            line-height: 1.4;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .chk-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chk-val { font-weight: bold; margin-left: 2px; }
        
        /* 4. Table */
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: center;
            font-size: 11px;
            vertical-align: middle;
        }
        th { background-color: #f0f0f0; }
        
        /* Signatures */
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding: 0 40px;
            font-weight: bold;
            font-size: 14px;
        }
        
        @media print {
            .no-print { display: none !important; }
        }
        
        .back-btn {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
            padding: 10px 20px; background: #333; color: #fff; text-decoration: none;
            border-radius: 5px; font-family: sans-serif; box-shadow: 0 2px 10px rgba(0,0,0,0.2); z-index: 1000;
        }
    </style>
</head>
<body>

<a href="<?= BASE_URL ?>/reports/bill-register" class="back-btn no-print">Back to Register</a>

<?php foreach($printData as $data): 
    $bill = $data['bill'];
    $cheques = $data['cheques'];
    $cols = $data['columns'];
    
    // Dynamic Zoom Level for large tables
    $colCount = count($cols);
    $zoomLevel = 100;
    if ($colCount > 8) $zoomLevel = 90;
    if ($colCount > 12) $zoomLevel = 80;
    if ($colCount > 16) $zoomLevel = 70;
    if ($colCount > 20) $zoomLevel = 60;
    
    $subBills = $data['sub_bills'];
    $matrix = $data['matrix'];
    $totals = $data['totals'];
    
    // Calculate Grand Total for Footer (Floor negative values)
    $grandTotal = 0;
    foreach($totals as $t) {
        $val = (float)$t;
        if ($val > 0) $grandTotal += $val;
    }
    
    $totalDetailCols = count($cols);
?>

<div class="page-container" style="zoom: <?= $zoomLevel ?>%;">
    
    <div class="text-center">
        <div class="header-title">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
        <div class="report-name">બીલ રજીસ્ટર</div>
        <div class="sadar-name">સદર : <?= htmlspecialchars($bill['head_name']) ?></div>
    </div>

    <div class="cheque-grid">
        <?php foreach($cheques as $chk): ?>
        <div class="cheque-box">
            <div class="chk-row">
                <span>ચેક નં:<span class="chk-val"><?= $chk['cheque_number'] ?></span></span>
                <span>રકમ:<span class="chk-val"><?= number_format($chk['amount'], 2) ?></span></span>
            </div>
            <div class="chk-row" style="margin-top:2px;">
                <span>વાઉચર:<span class="chk-val"><?= $chk['voucher_number'] ?? '-' ?></span></span>
            </div>
            <div style="font-size: 11px; margin-top:2px; word-wrap: break-word;">
             વિગત: <span class="fw-bold"><?= htmlspecialchars($chk['payee_name']) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <table>
        <tr>
            <td colspan="<?= min(3, $totalDetailCols) ?>" class="text-left fw-bold" style="padding-left: 10px; border-right: none;">
                  તારીખ : <?= date('d-m-Y', strtotime($bill['bill_date'])) ?>
            </td>
            <td colspan="<?= max(1, ($totalDetailCols + 2) - min(3, $totalDetailCols)) ?>" class="text-right fw-bold" style="padding-right: 10px; border-left: none;">
                  બેંક : <?= !empty($cheques) ? htmlspecialchars($cheques[0]['bank_name']) : '-' ?>
            </td>
        </tr>
        
        <tr>
            <th width="80">Bill No.</th>
            <th class="text-left" width="200">વિગત</th>
            <?php foreach($cols as $col): ?>
                <th><?= $col['detail_name'] ?></th>
            <?php endforeach; ?>
        </tr>

        <?php if(!empty($subBills)): ?>
            <?php foreach($subBills as $sb): ?>
            <tr>
                <td class="fw-bold"><?= htmlspecialchars($bill['bill_number'] ?? '-') ?></td>
                <td class="text-left"><?= htmlspecialchars($sb['name']) ?></td>
                <?php foreach($cols as $col): 
                     $val = $matrix[$sb['sub_id']][$col['detail_id']] ?? 0;
                     if ($val < 0) $val = 0; // Hide negative values
                ?>
                    <td class="text-right"><?= $val != 0 ? number_format((float)$val, 2) : '-' ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr>
                <td class="fw-bold"><?= htmlspecialchars($bill['bill_number'] ?? '-') ?></td>
                <td class="text-left"><?= htmlspecialchars($bill['description'] ?: 'General Bill') ?></td>
                <?php foreach($cols as $col): 
                     $val = $matrix['main'][$col['detail_id']] ?? 0;
                     if ($val < 0) $val = 0; // Hide negative values
                ?>
                    <td class="text-right"><?= $val != 0 ? number_format((float)$val, 2) : '-' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endif; ?>

        <tr style="background-color: #f9f9f9; font-weight: bold;">
            <td colspan="2" class="text-right">કુલ ટોટલ</td>
            <?php foreach($cols as $col): 
                 $val = $totals[$col['detail_id']] ?? 0;
                 if ($val < 0) $val = 0; // Hide negative values
             ?>
                <td class="text-right"><?= $val != 0 ? number_format((float)$val, 2) : '-' ?></td>
            <?php endforeach; ?>
        </tr>
        
        <tr>
            <td colspan="<?= count($cols) + 2 ?>" class="text-left" style="padding: 10px 15px; font-size: 13px;">
                <strong>શબ્દોમાં :</strong> <?= NumberToGujarati::convert($grandTotal) ?>
            </td>
        </tr>
    </table>

    <div class="signature-section">
        <div>હિસાબી કલાર્ક</div>
        <div>હિસાબનીશ</div>
        <div>શાસનાધિકારી</div>
    </div>

</div>
<?php endforeach; ?>

<script>
    window.onload = function() {
        // Trigger print immediately
        window.print();
    };
    
    // This event fires when the print dialog is closed (Printed or Cancelled)
    window.onafterprint = function() {
        window.location.href = '<?= BASE_URL ?>/reports/bill-register';
    };
</script>

</body>
</html>