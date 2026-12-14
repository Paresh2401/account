<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Batch Print Cheques</title>
    <style>
        body { margin: 0; padding: 0; background: #fff; }
        
        .cheque-canvas {
            position: relative;
            width: 204mm;
            height: 93mm;
            overflow: visible !important;
            page-break-after: always; /* CRITICAL: Forces next cheque to a new page */
            margin-bottom: 20px;
        }

        .box {
            position: absolute;
            white-space: nowrap;
            color: #000;
            font-weight: bold;
            font-family: Arial, sans-serif;
            padding: 2px;
        }

        @media print {
            @page { size: custom; margin: 0; }
            .cheque-canvas { margin: 0; }
            .no-print { display: none !important; }
        }
        
        .back-btn {
            position: fixed; top: 10px; right: 10px;
            padding: 10px 15px; background: #333; color: white;
            text-decoration: none; border-radius: 5px; font-family: sans-serif; z-index: 1000;
        }
    </style>
</head>
<body>

<a href="javascript:history.back()" class="back-btn no-print">Back</a>
<button onclick="window.print()" class="back-btn no-print" style="right: 80px; background: #198754;">Print All</button>

<?php foreach($cheques as $cheque): 
    $amountInWords = NumberToGujarati::convert((float)$cheque['amount']);
?>
    <div class="cheque-canvas">
        <!-- 1. PAYEE NAME -->
        <div class="box" style="left:<?= $layout['payee_name']['left'] ?? '20mm' ?>; top:<?= $layout['payee_name']['top'] ?? '22mm' ?>; font-size:<?= $layout['payee_name']['font_size'] ?? '16px' ?>;">
            ** <?= htmlspecialchars($cheque['payee_name']) ?> **
        </div>

        <!-- 2. AMOUNT IN WORDS -->
        <div class="box" style="left:<?= $layout['amount_words']['left'] ?? '25mm' ?>; top:<?= $layout['amount_words']['top'] ?? '32mm' ?>; font-size:<?= $layout['amount_words']['font_size'] ?? '14px' ?>; width: 110mm; white-space: normal; line-height: 1.8;">
            <?= $amountInWords ?>
        </div>

        <!-- 3. AMOUNT IN NUMBERS -->
        <div class="box" style="left:<?= $layout['amount_numbers']['left'] ?? '160mm' ?>; top:<?= $layout['amount_numbers']['top'] ?? '42mm' ?>; font-size:<?= $layout['amount_numbers']['font_size'] ?? '16px' ?>;">
            ** <?= number_format($cheque['amount'], 2) ?> /-
        </div>

        <!-- 4. DATE GROUP -->
        <div class="box" style="left:<?= $layout['date_group']['left'] ?? '155mm' ?>; top:<?= $layout['date_group']['top'] ?? '8mm' ?>; font-size:<?= $layout['date_group']['font_size'] ?? '16px' ?>; display: flex;">
            <?php
            $dateStr = date('dmY', strtotime($cheque['cheque_date']));
            for($i = 0; $i < 8; $i++) {
                echo '<span style="width: 5mm; display: inline-flex; justify-content: center; align-items: center;">' . $dateStr[$i] . '</span>';
            }
            ?>
        </div>

        <!-- 5. A/C PAYEE CROSSING -->
        <div class="box" style="left:<?= $layout['ac_payee']['left'] ?? '10mm' ?>; top:<?= $layout['ac_payee']['top'] ?? '5mm' ?>; font-size:<?= $layout['ac_payee']['font_size'] ?? '14px' ?>; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 2px 10px;">
            A/C PAYEE ONLY
        </div>
    </div>
<?php endforeach; ?>

<script>
    window.onload = function() {
        window.print();
    };
</script>
</body>
</html>