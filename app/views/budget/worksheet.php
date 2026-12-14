<?php require __DIR__ . '/../layouts/header.php'; ?>
<style>
    .budget-table { min-width: 1200px; margin-bottom: 30px; }
    .budget-table th, .budget-table td { border: 1px solid #000; vertical-align: middle; }
    .budget-table thead th { background-color: #f8f9fa; text-align: center; font-weight: bold; font-size: 13px; padding: 6px; }
    .input-pct { width: 60px; text-align: center; border: 1px solid #0d6efd; border-radius: 4px; padding: 2px; }
    .input-amt { width: 120px; text-align: right; border: 1px solid #198754; border-radius: 4px; padding: 2px 5px; font-weight: bold; }
    .readonly-val { background-color: #e9ecef; font-weight: bold; text-align: right; padding-right: 10px; }
    
    .global-bar { position: sticky; top: 60px; z-index: 1000; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: 2px solid #0d6efd; margin-bottom: 20px; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <h4 class="mb-0 text-primary fw-bold"><i class="fa fa-table"></i> Budget Worksheet</h4>
        <small class="text-muted">Auto-saving percentage engine. Your progress is saved securely.</small>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary shadow-sm fw-bold px-4" onclick="saveWorksheet()"><i class="fa fa-save"></i> Save Work</button>
        <a href="<?= BASE_URL ?>/budgets/export/<?= $budget['id'] ?>" class="btn btn-success shadow-sm"><i class="fa fa-file-excel"></i> Export Excel</a>
        <a href="<?= BASE_URL ?>/budgets" class="btn btn-outline-secondary shadow-sm">Back</a>
    </div>
</div>

<!-- Global Apply Bar -->
<div class="global-bar d-flex justify-content-between align-items-center no-print">
    <div>
        <h6 class="mb-0 fw-bold text-dark"><i class="fa fa-bolt text-warning"></i> Global Tools</h6>
        <small class="text-muted">Apply a percentage to all rows in the entire worksheet instantly.</small>
    </div>
    <div class="d-flex gap-3">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-primary text-white fw-bold">Col 4 %</span>
            <input type="number" id="globalC4Pct" class="form-control fw-bold" placeholder="e.g. 256" style="width: 80px;">
            <button class="btn btn-dark" onclick="applyGlobalPct(4)">Apply to All</button>
        </div>
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-success text-white fw-bold">Col 5 %</span>
            <input type="number" id="globalC5Pct" class="form-control fw-bold" placeholder="e.g. 110" style="width: 80px;">
            <button class="btn btn-dark" onclick="applyGlobalPct(5)">Apply to All</button>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-5">
    <div class="card-body p-0 table-responsive" style="overflow-x: auto; padding: 20px !important;">
        
        <?php 
        $sr = 1; 
        $grandTotalC1 = $grandTotalC2 = $grandTotalC3 = $grandTotalC4 = $grandTotalC5 = 0;
        
        // LOOP ENTIRE TABLES FOR EVERY HEAD
        foreach($budgetData as $block): 
            $head = $block['head'];
        ?>
            <!-- ONE Master Table per Head for Perfect Column Alignment -->
            <table class="table budget-table table-sm mb-4 shadow-sm" style="table-layout: fixed; min-width: 1300px;">
                <!-- Repeating Headers for Each Head -->
                <thead>
                    <tr>
                        <th colspan="9" class="fs-5 pb-0 border-bottom-0 bg-light text-dark">નગર પ્રાથમિક શિક્ષણ સમિતિ - જામનગર.</th>
                    </tr>
                    <tr>
                        <th colspan="9" class="fs-6 pt-0 border-top-0 border-bottom-0 bg-light text-dark">સને <?= htmlspecialchars($budget['target_year']) ?> ના નાણાકિય વર્ષનું અંદાજપત્રક</th>
                    </tr>
                    <tr>
                    <th rowspan="2" class="bg-light text-dark border-bottom" style="width: 50px;">ક્રમ</th>
                    <th rowspan="2" class="bg-light text-dark border-bottom" style="width: 250px;">હેડનું નામ</th>
                    <th rowspan="2" class="bg-light text-dark border-bottom" style="width: 120px;">સને <?= htmlspecialchars($budget['prev_year']) ?> ની<br>ખરેખર ખર્ચ</th>
                    <th rowspan="2" class="bg-light text-dark border-bottom" style="width: 120px;">સને <?= $budget['curr_year'] ?> ની<br>અંદાજીત ખર્ચ<br><small>(Col 3 + Col 4)</small></th>
                    <th rowspan="2" class="bg-light text-dark border-bottom" style="width: 120px;">સને <?= $budget['curr_year'] ?> ની<br>પ્રથમ ચાર માસની<br>ખરેખર ખર્ચ</th>
                    <th colspan="2" class="bg-light text-dark border-bottom" style="width: 260px;">સને <?= $budget['curr_year'] ?> ની<br>આઠ માસની અંદાજીત ખર્ચ</th>
                    <th colspan="2" class="bg-light text-dark border-bottom" style="width: 260px;">સને <?= $budget['target_year'] ?> ની<br>અંદાજીત ખર્ચ</th>
                </tr>
                    <tr>
                        <th class="bg-light text-dark">Percentage (%)</th>
                        <th class="bg-light text-dark">Amount</th>
                        <th class="bg-light text-dark">Percentage (%)</th>
                        <th class="bg-light text-dark">Amount</th>
                    </tr>
                </thead>
                
                <tbody>
                    <!-- Head Titles -->
                    <tr class="bg-light">
                        <td colspan="9" class="text-center fw-bold fs-6 border-bottom-0"><?= htmlspecialchars($head['head_name']) ?></td>
                    </tr>
                    <?php if(!empty($head['detail_1'])): ?>
                        <tr class="bg-light"><td colspan="9" class="text-center fw-bold small border-top-0 border-bottom-0"><?= htmlspecialchars($head['detail_1']) ?></td></tr>
                    <?php endif; ?>
                    <?php if(!empty($head['detail_2'])): ?>
                        <tr class="bg-light"><td colspan="9" class="text-center fw-bold small border-top-0 border-bottom-0"><?= htmlspecialchars($head['detail_2']) ?></td></tr>
                    <?php endif; ?>
                    <?php if(!empty($head['detail_3'])): ?>
                        <tr class="bg-light"><td colspan="9" class="text-center fw-bold small border-top-0"><?= htmlspecialchars($head['detail_3']) ?></td></tr>
                    <?php endif; ?>

                    <!-- Item Rows -->
                <?php foreach($block['items'] as $item): 
                    $c1 = (float)$item['col1_actual'];
                    $c3 = (float)$item['col3_actual'];
                    $c2 = (float)$item['col2_actual'];
                    $c4Amt = (float)$item['col4_amount'];
                    $c5Amt = (float)$item['col5_amount'];

                    $grandTotalC1 += $c1;
                    $grandTotalC3 += $c3;
                    $grandTotalC4 += $c4Amt;
                    $grandTotalC2 += $c2;
                    $grandTotalC5 += $c5Amt;
                ?>
                <tr class="b-row" data-id="<?= $item['id'] ?>">
                    <td class="text-center"><?= $sr++ ?></td>
                    <td class="fw-bold" style="white-space: normal; word-wrap: break-word;"><?= htmlspecialchars($item['item_name']) ?></td>
                    <td class="text-center bg-light">
                        <input type="number" class="input-amt c1-amt text-end" value="<?= round($c1) ?>" style="width: 95px;">
                    </td>
                    <td class="readonly-val c2-val text-end text-primary" data-val="<?= $c2 ?>"><?= number_format($c2, 0) ?></td>
                    <td class="text-center bg-light">
                        <input type="number" class="input-amt c3-amt text-end" value="<?= round($c3) ?>" style="width: 95px;">
                    </td>
                    
                    <td class="text-center bg-primary bg-opacity-10">
                        <input type="number" class="input-pct c4-pct" value="<?= $item['col4_percent'] ?>"> %
                    </td>
                    <td class="text-center bg-primary bg-opacity-10">
                        <input type="number" class="input-amt c4-amt" value="<?= round($c4Amt) ?>">
                    </td>
                    
                    <td class="text-center bg-success bg-opacity-10">
                        <input type="number" class="input-pct c5-pct" value="<?= $item['col5_percent'] ?>"> %
                    </td>
                    <td class="text-center bg-success bg-opacity-10">
                        <input type="number" class="input-amt c5-amt" value="<?= round($c5Amt) ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endforeach; ?>

        <!-- Grand Totals Separated Table to Ensure Alignment -->
        <table class="table budget-table table-sm mt-4 shadow-sm" style="table-layout: fixed; min-width: 1300px;">
            <tfoot class="table-dark">
                <tr>
                    <td style="width: 300px;" class="text-center fw-bold fs-5">ગ્રાન્ડ કુલ (GRAND TOTAL)</td>
                    <td class="text-end fw-bold fs-5" id="gt-c1" style="width: 120px;"><?= number_format($grandTotalC1, 0) ?></td>
                    <td class="text-end fw-bold fs-5 text-warning" id="gt-c2" style="width: 120px;"><?= number_format($grandTotalC2, 0) ?></td>
                    <td class="text-end fw-bold fs-5" id="gt-c3" style="width: 120px;"><?= number_format($grandTotalC3, 0) ?></td>
                    <td style="width: 130px;"></td>
                    <td class="text-end fw-bold fs-5" id="gt-c4" style="width: 130px;"><?= number_format($grandTotalC4, 0) ?></td>
                    <td style="width: 130px;"></td>
                    <td class="text-end fw-bold fs-5" id="gt-c5" style="width: 130px;"><?= number_format($grandTotalC5, 0) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
// Format Helper
function fmt(num) {
    return Math.round(num).toLocaleString('en-IN');
}

// Live Calculation Engine
document.querySelectorAll('.b-row').forEach(row => {
    const c1Amt = row.querySelector('.c1-amt');
    const c2El = row.querySelector('.c2-val'); // Read-Only Element
    const c3Amt = row.querySelector('.c3-amt');
    
    const c4Pct = row.querySelector('.c4-pct');
    const c4Amt = row.querySelector('.c4-amt');
    const c5Pct = row.querySelector('.c5-pct');
    const c5Amt = row.querySelector('.c5-amt');

    function updateRow(triggeredBy) {
        let c1 = parseFloat(c1Amt.value) || 0;
        let c3 = parseFloat(c3Amt.value) || 0;
        let c4 = parseFloat(c4Amt.value) || 0;

        // If Col 3 or Col 4% change, update Col 4 Amount (Calculated as % of Col 3)
        if (triggeredBy === 'c3' || triggeredBy === 'c4pct') {
            let pct4 = parseFloat(c4Pct.value) || 0;
            c4 = Math.round(c3 * (pct4 / 100));
            c4Amt.value = c4;
        }

        // Auto-update Col 2 (Col 3 + Col 4 Amount)
        let c2 = c3 + c4;
        c2El.dataset.val = c2;
        c2El.innerText = fmt(c2);

        // If anything except Col 5 Amount changed, recalculate Col 5 Amount (as % of Col 2)
        if (triggeredBy !== 'c5') { 
            let pct5 = parseFloat(c5Pct.value) || 0;
            c5Amt.value = Math.round(c2 * (pct5 / 100));
        }

        updateTotals();
    }

    // Input Listeners
    c1Amt.addEventListener('input', () => updateRow('c1'));
    
    // When Col 3 changes, recalculate everything based on the percentages
    c3Amt.addEventListener('input', () => updateRow('c3'));

    c4Pct.addEventListener('input', () => updateRow('c4pct'));
    
    // Reverse calculate Col 4 % if Col 4 Amount is manually typed
    c4Amt.addEventListener('input', function() {
        let c3 = parseFloat(c3Amt.value) || 0;
        let amt = parseFloat(this.value) || 0;
        if(c3 > 0) {
            c4Pct.value = ((amt / c3) * 100).toFixed(2);
        } else {
            c4Pct.value = 0;
        }
        updateRow('c4'); // Trigger update for C2 and C5
    });

    c5Pct.addEventListener('input', () => updateRow('c5pct'));
    
    // Reverse calculate Col 5 % if Col 5 Amount is manually typed
    c5Amt.addEventListener('input', function() {
        let c2 = parseFloat(c2El.dataset.val) || 0;
        let amt = parseFloat(this.value) || 0;
        if(c2 > 0) {
            c5Pct.value = ((amt / c2) * 100).toFixed(2);
        } else {
            c5Pct.value = 0;
        }
        updateRow('c5'); // Pass 'c5' so it doesn't overwrite the typed amount
        updateTotals();
    });
});

// Update Footer Grand Totals across ALL tables
function updateTotals() {
    let gtC1 = 0, gtC2 = 0, gtC3 = 0, gtC4 = 0, gtC5 = 0;
    
    document.querySelectorAll('.b-row').forEach(row => {
        gtC1 += parseFloat(row.querySelector('.c1-amt').value) || 0;
        gtC2 += parseFloat(row.querySelector('.c2-val').dataset.val) || 0; // Fetch from Read-Only dataset
        gtC3 += parseFloat(row.querySelector('.c3-amt').value) || 0;
        gtC4 += parseFloat(row.querySelector('.c4-amt').value) || 0;
        gtC5 += parseFloat(row.querySelector('.c5-amt').value) || 0;
    });

    document.getElementById('gt-c1').innerText = fmt(gtC1);
    document.getElementById('gt-c2').innerText = fmt(gtC2);
    document.getElementById('gt-c3').innerText = fmt(gtC3);
    document.getElementById('gt-c4').innerText = fmt(gtC4);
    document.getElementById('gt-c5').innerText = fmt(gtC5);
}

// Global Apply Button Logic
function applyGlobalPct(colNum) {
    let globalVal = document.getElementById('globalC' + colNum + 'Pct').value;
    if (globalVal === '') return;
    
    document.querySelectorAll('.b-row').forEach(row => {
        let pctInput = row.querySelector('.c' + colNum + '-pct');
        pctInput.value = globalVal;
        pctInput.dispatchEvent(new Event('input')); // Trigger calculations
    });
}

// Save AJAX
function saveWorksheet() {
    Swal.fire({
        title: 'Saving Database...',
        text: 'Please wait while worksheet updates.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    const items = [];
    document.querySelectorAll('.b-row').forEach(row => {
        items.push({
            id: row.dataset.id,
            col1_amount: row.querySelector('.c1-amt').value || 0,
            col2_amount: row.querySelector('.c2-val').dataset.val || 0, // Save calculated read-only value
            col3_amount: row.querySelector('.c3-amt').value || 0,
            col4_percent: row.querySelector('.c4-pct').value || 0,
            col4_amount: row.querySelector('.c4-amt').value || 0,
            col5_percent: row.querySelector('.c5-pct').value || 0,
            col5_amount: row.querySelector('.c5-amt').value || 0
        });
    });

    fetch('<?= BASE_URL ?>/budgets/update_items', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: items })
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            Swal.fire('Saved!', 'Worksheet saved successfully.', 'success');
        } else {
            Swal.fire('Error', 'Error saving worksheet.', 'error');
        }
    });
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>