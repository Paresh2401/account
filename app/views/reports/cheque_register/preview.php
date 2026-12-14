<?php 
require __DIR__ . '/../../layouts/header.php'; 

// SMART FORMATTING HELPER
function fmt($num) {
    if($num == 0) return '-';
    $val = (float)$num;
    // If it's a whole number (e.g. 500.00), show 500
    if (floor($val) == $val) {
        return number_format($val, 0);
    }
    // Otherwise show decimals (e.g. 500.20)
    return number_format($val, 2);
}

$gt = [
    'amount' => 0, 'g80' => 0, 'c20' => 0, 'g100' => 0, 'c100' => 0, 
    'gTotal' => 0, 'cTotal' => 0, 'other' => 0
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-print"></i> Cheque Register Preview</h4>
        <p class="text-muted mb-0 small">Month: <?= date('F Y', strtotime($month)) ?></p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/reports/cheque-register" class="btn btn-outline-secondary shadow-sm me-2">Back</a>
        <a href="<?= BASE_URL ?>/reports/cheque-register/export?month=<?= urlencode($month) ?>" class="btn btn-success shadow-sm px-4 me-2"><i class="fa fa-file-excel"></i> Export</a>
        <button onclick="window.print()" class="btn btn-primary shadow-sm px-4">Print</button>
    </div>
</div>

<div class="report-wrapper">
    <div class="sheet">
        
        <div class="text-center mb-2">
            <div class="report-org">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
            <div class="report-title">ચેક રજીસ્ટર</div>
        </div>
        
        <div class="d-flex justify-content-between mb-2 small fw-bold">
            <div>માસ/વર્ષ : <?= date('m/Y', strtotime($month)) ?></div>
            <div>પેઈડ ઈન : <?= !empty($cheques) ? date('F-Y', strtotime($cheques[0]['expense_month'])) : '-' ?></div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" width="25">ક્રમ</th>
                    <th rowspan="2" width="45">ચેક નં</th>
                    <th rowspan="2" width="40">વાઉચર</th>
                    <th rowspan="2" width="55">તારીખ</th>
                    <th rowspan="2" width="120">ચેક મેળવનારનું નામ</th>
                    <th rowspan="2" width="100">ચેકની વિગત</th>
                    <th rowspan="2" width="55">રકમ</th>
                    <th colspan="2">માન્ય ખર્ચ</th>
                    <th colspan="2">100% ખર્ચ</th>
                    <th rowspan="2" width="45">LIC</th> <th colspan="2">કુલ ખર્ચ</th>
                    <th rowspan="2" width="60">સદર (Head)</th>
                    <th rowspan="2" width="45">અન્ય</th>
                    <th rowspan="2" width="40">સહી</th>
                </tr>
                <tr>
                    <th width="45">G-80%</th>
                    <th width="45">C-20%</th>
                    <th width="45">G-100%</th>
                    <th width="45">C-100%</th>
                    <th width="50">Govt</th>
                    <th width="50">Corp</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                foreach($cheques as $c): 
                    $licAmt = $c['lic_amount'] ?? 0; // Capture LIC Amount
                    $tGovt = $c['gov_80'] + $c['gov_100'];
                    $tCorp = $c['corp_20'] + $c['corp_100'];
                    
                    $gt['amount'] += $c['amount'];
                    $gt['g80'] += $c['gov_80'];
                    $gt['c20'] += $c['corp_20'];
                    $gt['g100'] += $c['gov_100'];
                    $gt['c100'] += $c['corp_100'];
                    $gt['lic'] = ($gt['lic'] ?? 0) + $licAmt; // Total LIC
                    $gt['gTotal'] += $tGovt;
                    $gt['cTotal'] += $tCorp;
                    $gt['other'] += $c['other'];
                ?>
                <tr>
                    <td class="text-center"><?= $i++ ?></td>
                    <td class="text-center"><?= $c['cheque_number'] ?></td>
                    <td class="text-center"><?= $c['voucher_number'] ?? '-' ?></td>
                    <td class="text-center no-wrap"><?= date('d-m-Y', strtotime($c['cheque_date'])) ?></td>
                    
                    <td class="text-start wrap-text"><?= htmlspecialchars($c['payee_name']) ?></td>
                    <td class="text-start wrap-text small-font"><?= htmlspecialchars($c['cheque_description'] ?: $c['bill_desc']) ?></td>
                    
                    <td class="text-end fw-bold no-wrap"><?= fmt($c['amount']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($c['gov_80']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($c['corp_20']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($c['gov_100']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($c['corp_100']) ?></td>
                    <td class="text-end no-wrap fw-bold text-primary"><?= fmt($licAmt) ?></td> 
					<td class="text-end bg-light fw-bold no-wrap"><?= fmt($tGovt) ?></td>
                    <td class="text-end bg-light fw-bold no-wrap"><?= fmt($tCorp) ?></td>
                    
                    <td class="text-center small-font wrap-text"><?= htmlspecialchars($c['head_name']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($c['other']) ?></td>
                    <td></td>
                </tr>
                <?php endforeach; ?>
                
                <!-- Moved inside tbody so it only prints once at the end -->
                <tr class="total-row">
                    <td colspan="6" class="text-end px-2"> </td>
                    <td class="text-end no-wrap"><?= fmt($gt['amount']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['g80']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['c20']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['g100']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['c100']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['lic'] ?? 0) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['gTotal']) ?></td>
                    <td class="text-end no-wrap"><?= fmt($gt['cTotal']) ?></td>
                    <td></td>
                    <td class="text-end no-wrap"><?= fmt($gt['other']) ?></td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <?php 
        // 1. Build summary data head-wise
        $headSummaryRaw = [];
        foreach($cheques as $c) {
            // જો સદરનું નામ ખાલી હોય તો તેને 'Unknown Head' માં ગણવું જેથી ગાયબ ના થાય
            $head = trim($c['head_name'] ?? '');
            if ($head === '') {
                $head = 'Unknown Head';
            }

            if(!isset($headSummaryRaw[$head])) {
                $headSummaryRaw[$head] = ['govt' => 0, 'corp' => 0, 'lic' => 0, 'other' => 0, 'total' => 0];
            }
            $licAmt = $c['lic_amount'] ?? 0;
            $otherAmt = $c['other'] ?? 0; 
            $tGovt = $c['gov_80'] + $c['gov_100'];
            $tCorp = $c['corp_20'] + $c['corp_100'];
            
            $headSummaryRaw[$head]['govt'] += $tGovt;
            $headSummaryRaw[$head]['corp'] += $tCorp;
            $headSummaryRaw[$head]['lic'] += $licAmt;
            $headSummaryRaw[$head]['other'] += $otherAmt; 
            // રકમના પરફેક્ટ મેચિંગ માટે ચેકની મૂળ રકમ (Amount) લેવી વધુ સુરક્ષિત છે
            $headSummaryRaw[$head]['total'] += (float)$c['amount'];
        }

        // 2. RULE: સદરની રકમ ઝીરો સિવાયની કોઈ પણ હોય (પ્લસ કે માઈનસ) તો તેને દેખાડવું
        $headSummary = [];
        foreach($headSummaryRaw as $hName => $hData) {
            // abs() નો ઉપયોગ કર્યો છે જેથી નેગેટિવ (Reversal) રકમ અથવા માત્ર Other માં જ રકમ હોય તો પણ સદર ગાયબ ના થાય!
            if(abs($hData['total']) > 0.01 || abs($hData['other']) > 0.01 || abs($hData['govt']) > 0.01 || abs($hData['corp']) > 0.01 || abs($hData['lic']) > 0.01) {
                $headSummary[$hName] = $hData;
            }
        }
        
        $summaryKeys = array_keys($headSummary);
        $totalHeads = count($summaryKeys);
        
        // FIX: જો 12 થી વધારે સદર હોય તો ઓટોમેટિક ટેબલ લાંબુ થઈ જાય (કોઈ સદર ગાયબ ના થાય)
        $maxPerColumn = 6;
        if ($totalHeads > 12) {
            $maxPerColumn = ceil($totalHeads / 2);
        }
        $hasSecondColumn = $totalHeads > $maxPerColumn;
        $rowCount = $hasSecondColumn ? $maxPerColumn : $totalHeads;
        
        $sumGovt = array_sum(array_column($headSummary, 'govt'));
        $sumCorp = array_sum(array_column($headSummary, 'corp'));
        $sumLic  = array_sum(array_column($headSummary, 'lic'));
        $sumOther = array_sum(array_column($headSummary, 'other'));
        $sumTotal = array_sum(array_column($headSummary, 'total'));
        ?>
        
        <div class="mt-4">
            <div class="text-center mb-2"><span class="report-title">સદર મુજબ ખર્ચનો સારાંશ</span></div>
            <table class="report-table" style="width: <?= $hasSecondColumn ? '100%' : '49%' ?>;">
                <thead>
                    <tr>
                        <th width="25">ક્રમ</th><th>સદર</th><th>GOVT</th><th>CORP</th><th>LIC</th><th>OTHER</th><th>કુલ</th>
                        <?php if($hasSecondColumn): ?>
                        <th width="20" style="border:none; background: #fff;"></th>
                        <th width="25">ક્રમ</th><th>સદર</th><th>GOVT</th><th>CORP</th><th>LIC</th><th>OTHER</th><th>કુલ</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for($i = 0; $i < $rowCount; $i++): ?>
                    <tr>
                        <?php 
                            $k1 = $summaryKeys[$i] ?? null; 
                            if($k1 !== null): 
                                $d1 = $headSummary[$k1];
                        ?>
                            <td class="text-center"><?= $i+1 ?></td>
                            <td class="wrap-text small-font"><?= htmlspecialchars($k1) ?></td>
                            <td class="text-end"><?= fmt($d1['govt']) ?></td>
                            <td class="text-end"><?= fmt($d1['corp']) ?></td>
                            <td class="text-end"><?= fmt($d1['lic']) ?></td>
                            <td class="text-end fw-bold"><?= fmt($d1['other']) ?></td>
                            <td class="text-end fw-bold bg-light"><?= fmt($d1['total']) ?></td>
                        <?php else: ?>
                            <td colspan="7"></td>
                        <?php endif; ?>
                        
                        <?php if($hasSecondColumn): ?>
                            <td style="border:none;"></td>
                            <?php 
                                // FIX: અહી $maxPerColumn ની જગ્યાએ $rowCount વાપરવાનું છે જેથી સાચા ક્રમ દેખાય!
                                $rightIdx = $i + $rowCount;
                                $k2 = $summaryKeys[$rightIdx] ?? null; 
                                if($k2 !== null): 
                                    $d2 = $headSummary[$k2];
                            ?>
                                <td class="text-center"><?= $rightIdx+1 ?></td>
                                <td class="wrap-text small-font"><?= htmlspecialchars($k2) ?></td>
                                <td class="text-end"><?= fmt($d2['govt']) ?></td>
                                <td class="text-end"><?= fmt($d2['corp']) ?></td>
                                <td class="text-end"><?= fmt($d2['lic']) ?></td>
                                <td class="text-end fw-bold"><?= fmt($d2['other']) ?></td>
                                <td class="text-end fw-bold bg-light"><?= fmt($d2['total']) ?></td>
                            <?php else: ?>
                                <td colspan="7"></td>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tr>
                    <?php endfor; ?>
                    
                    <tr class="total-row">
                        <td colspan="2" class="text-end">  :</td>
                        <td class="text-end"><?= fmt($sumGovt) ?></td>
                        <td class="text-end"><?= fmt($sumCorp) ?></td>
                        <td class="text-end"><?= fmt($sumLic) ?></td>
                        <td class="text-end fw-bold"><?= fmt($sumOther) ?></td>
                        <td class="text-end fw-bold bg-light"><?= fmt($sumTotal) ?></td>
                        <?php if($hasSecondColumn): ?>
                        <td style="border:none;"></td>
                        <td colspan="7"></td>
                        <?php endif; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        </div>

    </div>
</div>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Gujarati:wght@400;600;700&display=swap');

    /* --- SCREEN --- */
    .report-wrapper {
        background-color: #525659;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        overflow-x: auto;
    }
    .sheet {
        background: white;
        width: 297mm;
        min-height: 210mm;
        padding: 5mm;
        box-shadow: 0 0 10px rgba(0,0,0,0.5);
        font-family: 'Noto Sans Gujarati', sans-serif;
        color: #000;
        box-sizing: border-box;
    }

    .report-org { font-size: 16px; font-weight: 700; margin-bottom: 2px; }
    .report-title { font-size: 14px; font-weight: 600; text-decoration: underline; }

    /* --- TABLE --- */
    .report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        table-layout: auto; /* Let browser flex columns for perfect fit */
    }
    .report-table th, .report-table td {
        border: 1px solid #000;
        padding: 4px;
        vertical-align: middle;
        word-wrap: break-word;
    }
    .report-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; font-size: 11px; }
    .total-row { background-color: #eee; font-weight: bold; }
    
    /* Formatting Classes */
    .no-wrap { white-space: nowrap; } 
    .wrap-text { white-space: normal; word-wrap: break-word; line-height: 1.3; } 
    
    .small-font { font-size: 11px; }

    /* --- PRINT CSS --- */
    /* --- PRINT CSS --- */
    @media print {
        @page { 
             size: A4 landscape; 
             margin: 5mm; 
         }
         
        html, body {
            height: auto;
            margin: 0 !important; 
            padding: 0 !important;
            overflow: visible;
            zoom: 0.85; /* Forces the browser to scale to 85% for printing */
        }
        .no-print, header, footer, .navbar { display: none !important; }
        
        .report-wrapper {
             background: white;
             padding: 0;
             margin: 0;
             display: block;
             width: 100%;
            height: auto;
        }
        
        .sheet {
            width: 100%;
             height: auto;
            min-height: 0;
            margin: 0;
             padding: 0;
             box-shadow: none;
            page-break-after: avoid;
            page-break-inside: auto;
            transform: none;
        }
        
        .report-table th, .report-table td { border: 1px solid #000 !important; }
    }
</style>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>