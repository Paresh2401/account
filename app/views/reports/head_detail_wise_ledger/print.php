<?php 
require __DIR__ . '/../../layouts/header.php'; 

// Helper for formatting
function fmt($num) {
    if($num == 0) return '-';
    return number_format((float)$num, 2);
}

$totalAmount = 0;
// Get Head Name from first transaction or fallback (since detail object might not have it depending on getById implementation)
$headNameDisplay = !empty($transactions) ? $transactions[0]['head_name'] : 'N/A';
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-success fw-bold"><i class="fa fa-print"></i> Head Detail Ledger</h4>
        <p class="text-muted mb-0 small"><?= htmlspecialchars($detail['detail_name']) ?> | <?= htmlspecialchars($fy['year_name']) ?></p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/reports/detail-wise-ledger" class="btn btn-outline-secondary shadow-sm me-2">Back</a>
        <button onclick="window.print()" class="btn btn-success shadow-sm px-4">Print</button>
    </div>
</div>

<div class="report-wrapper">
    <div class="sheet">
        
        <div class="text-center mb-3">
            <div class="report-org">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
            <div class="report-title">પેટા શીર્ષક વાઈઝ ખાતાવહી (Head Detail Ledger)</div>
        </div>
        
        <div class="row mb-3 border-bottom pb-2">
            <div class="col-8">
                <div><strong>મુખ્ય સદર:</strong> <?= htmlspecialchars($headNameDisplay) ?></div>
                <div class="mt-1" style="font-size: 1.1em;">
                    <strong>વિગત (Detail):</strong> <span class="text-success fw-bold"><?= htmlspecialchars($detail['detail_name']) ?></span>
                </div>
            </div>
            <div class="col-4 text-end">
                <strong>નાણાકીય વર્ષ:</strong> <?= htmlspecialchars($fy['year_name']) ?>
            </div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th width="40">ક્રમ</th>
                    <th width="90">તારીખ</th>
                    <th width="90">ચેક નં.</th>
                    <th width="200">લાભાર્થીનું નામ (Payee Name)</th>
                    <th>વિગત (Description)</th>
                    <th width="110" class="text-end">રકમ (Amount)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-center p-3">કોઈ વ્યવહાર મળેલ નથી (No transactions found)</td>
                    </tr>
                <?php else: 
                    foreach($transactions as $t): 
                        $totalAmount += $t['amount'];
                ?>
                <tr>
                    <td class="text-center"><?= $i++ ?></td>
                    <td class="text-center"><?= date('d-m-Y', strtotime($t['cheque_date'])) ?></td>
                    <td class="text-center fw-bold"><?= htmlspecialchars($t['cheque_number']) ?></td>
                    
                    <td class="wrap-text">
                        <span class="fw-bold"><?= htmlspecialchars($t['payee_name']) ?></span>
                    </td>

                    <td class="wrap-text text-muted small-font">
                        <?= htmlspecialchars($t['cheque_description'] ?: '-') ?>
                        <?= !empty($t['voucher_number']) ? "<br>Voucher: {$t['voucher_number']}" : '' ?>
                    </td>
                    
                    <td class="text-end fw-bold"><?= fmt($t['amount']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="5" class="text-end px-3">કુલ સરવાળો (Total) :</td>
                    <td class="text-end fw-bold"><?= fmt($totalAmount) ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="signature-section mt-5 pt-4">
            <div>હિસાબી ક્લાર્ક</div>
            <div>હિસાબનીશ</div>
            <div>શાસનાધિકારી</div>
        </div>

    </div>
</div>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Gujarati:wght@400;600;700&display=swap');

    /* --- SCREEN CSS --- */
    .report-wrapper {
        background-color: #525659;
        padding: 30px;
        display: flex;
        justify-content: center;
        min-height: 100vh;
    }
    .sheet {
        background: white;
        width: 210mm; /* A4 Portrait */
        min-height: 297mm;
        padding: 10mm;
        box-shadow: 0 0 15px rgba(0,0,0,0.3);
        font-family: 'Noto Sans Gujarati', sans-serif;
        color: #000;
        box-sizing: border-box;
    }

    .report-org { font-size: 18px; font-weight: 700; margin-bottom: 5px; }
    .report-title { font-size: 16px; font-weight: 600; text-decoration: underline; margin-bottom: 10px; }

    /* --- TABLE CSS --- */
    .report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .report-table th, .report-table td {
        border: 1px solid #000;
        padding: 5px 6px;
        vertical-align: middle;
    }
    .report-table th { 
        background-color: #f2f2f2; 
        text-align: center; 
        font-weight: bold; 
    }
    .total-row { background-color: #eee; font-weight: bold; font-size: 13px; }
    
    .wrap-text { white-space: normal; word-wrap: break-word; }
    .small-font { font-size: 10px; }
    
    .signature-section {
        display: flex;
        justify-content: space-between;
        padding: 0 20px;
        font-weight: bold;
        font-size: 14px;
    }

    /* --- PRINT CSS --- */
    @media print {
        @page { 
            size: A4 portrait;
            margin: 10mm; 
        }
        
        html, body { margin: 0 !important; padding: 0 !important; background: white; }
        .no-print, header, footer, .navbar { display: none !important; }
        
        .report-wrapper { 
            background: white; 
            padding: 0; 
            margin: 0; 
            display: block; 
            width: 100%;
        }
        .sheet {
            width: 100%; 
            height: auto;
            margin: 0; 
            padding: 0; 
            box-shadow: none;
        }
        .report-table th, .report-table td { border: 1px solid #000 !important; }
    }
</style>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>