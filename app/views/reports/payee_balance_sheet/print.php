<?php 
require __DIR__ . '/../../layouts/header.php'; 

// Helper for formatting numbers
function fmt($num) {
    if($num == 0) return '-';
    $val = (float)$num;
    return number_format($val, 2);
}

$totalAmount = 0;
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-print"></i> Payee Balance Sheet</h4>
        <p class="text-muted mb-0 small">Financial Year: <?= htmlspecialchars($fy['year_name']) ?></p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/reports/payee-balance-sheet" class="btn btn-outline-secondary shadow-sm me-2">Back</a>
        <button onclick="window.print()" class="btn btn-primary shadow-sm px-4">Print</button>
    </div>
</div>

<div class="report-wrapper">
    <div class="sheet">
        
        <div class="text-center mb-3">
            <div class="report-org">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર</div>
            <div class="report-title">ખાતાવહી (Ledger)</div>
        </div>
        
        <div class="row mb-3 border-bottom pb-2">
            <div class="col-6">
                <strong>નામ:</strong> <span class="text-primary fw-bold"><?= htmlspecialchars($payee['name']) ?></span><br>
                <small class="text-muted">
                    બેંક: <?= htmlspecialchars($payee['bank_name'] ?? '-') ?> 
                    (<?= htmlspecialchars($payee['branch'] ?? '-') ?>)
                </small>
            </div>
            <div class="col-6 text-end">
                <strong>નાણાકીય વર્ષ:</strong> <?= htmlspecialchars($fy['year_name']) ?>
            </div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th width="50">ક્રમ</th>
                    <th width="100">તારીખ</th>
                    <th width="100">Credited / Debited</th> <th>વિગત</th>
                    <th width="120" class="text-end">રૂપિયા</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                if (empty($transactions)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-3">કોઈ વ્યવહાર મળેલ નથી (No transactions found)</td>
                    </tr>
                <?php else: 
                    foreach($transactions as $t): 
                        $totalAmount += $t['amount'];
                ?>
                <tr>
                    <td class="text-center"><?= $i++ ?></td>
                    <td class="text-center"><?= date('d-m-Y', strtotime($t['cheque_date'])) ?></td>
                    <td class="text-center">Debited</td> <td class="text-start wrap-text">
                        <?= htmlspecialchars($t['cheque_description'] ?: 'Cheque Payment') ?>
                        <div class="small-font text-muted">
                            Cheque No: <?= $t['cheque_number'] ?> 
                            <?= !empty($t['voucher_number']) ? ' | Voucher: ' . $t['voucher_number'] : '' ?>
                        </div>
                    </td>
                    <td class="text-end fw-bold"><?= fmt($t['amount']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4" class="text-end px-3">કુલ ટોટલ :</td>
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
        width: 210mm; /* A4 Portrait width */
        min-height: 297mm; /* A4 Portrait height */
        padding: 10mm; /* Standard margins */
        box-shadow: 0 0 15px rgba(0,0,0,0.3);
        font-family: 'Noto Sans Gujarati', sans-serif;
        color: #000;
        box-sizing: border-box;
        position: relative;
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
        padding: 6px 8px;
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
            size: A4 portrait; /* Portrait for Ledger */
            margin: 10mm; 
        }
        
        html, body {
            height: 100%;
            margin: 0 !important; 
            padding: 0 !important;
            background: white;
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
        }
        
        .report-table th, .report-table td { border: 1px solid #000 !important; }
    }
</style>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>