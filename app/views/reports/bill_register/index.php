<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-primary"><i class="fa fa-print"></i> Bill Register Report</h4>
    
    <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/reports/bill-register" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Select Month</label>
                <input type="month" name="month" class="form-control" value="<?= $_GET['month'] ?? date('Y-m') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Select Head</label>
                <select name="head_id" class="form-select">
                    <option value="">-- All Heads --</option>
                    <?php foreach ($heads as $h): ?>
                        <option value="<?= $h['head_id'] ?>" <?= (isset($_GET['head_id']) && $_GET['head_id'] == $h['head_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa fa-filter"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/reports/bill-register/print" target="_blank" id="bulkForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="selectAll">
                <label class="form-check-label fw-bold" for="selectAll">Select All Finalized</label>
            </div>
            <button type="submit" class="btn btn-dark btn-sm">
                <i class="fa fa-print"></i> Print Selected
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="50">#</th>
                            <th>Bill No.</th>
                            <th>Status</th>
                            <th>Head</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end" width="100">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($bills)): ?>
                            <tr><td colspan="7" class="text-center py-4">No bills found for this filter.</td></tr>
                        <?php else: ?>
                            <?php foreach($bills as $b): 
                                $isDraft = ($b['status'] !== 'FINAL');
                            ?>
                            <tr class="<?= $isDraft ? 'bg-light text-muted' : '' ?>">
                                <td>
                                    <input class="form-check-input bill-check"
                                            type="checkbox"
                                            name="bill_ids[]"
                                            value="<?= $b['bill_id'] ?>"
                                           <?= $isDraft ? 'disabled' : '' ?>>
                                 </td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($b['bill_number'] ?? '#'.$b['bill_id']) ?></td>
                                <td>
                                    <?php if($isDraft): ?>
                                        <span class="badge bg-secondary">DRAFT</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">FINAL</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $b['head_name'] ?></td>
                               <td><?= date('d-m-Y', strtotime($b['bill_date'])) ?></td>
                                <td><?= htmlspecialchars($b['description']) ?></td>
                                <td class="text-end fw-bold"><?= number_format($b['total_amount'] ?? $b['amount'] ?? 0, 2) ?></td>
                                <td class="text-end">
                                    <?php if(!$isDraft): ?>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-dark" 
                                                onclick="printSingle(<?= $b['bill_id'] ?>)"
                                                title="Print This Bill">
                                            <i class="fa fa-print"></i> Print
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">Draft</span>
                                    <?php endif; ?>
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<form id="singlePrintForm" method="POST" action="<?= BASE_URL ?>/reports/bill-register/print" target="_blank" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="bill_ids[]" id="single_bill_input">
</form>

<script>
// 1. Bulk Select Logic
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.bill-check:not(:disabled)');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

// 2. Single Print Logic
function printSingle(billId) {
    // Set the ID in the hidden form
    document.getElementById('single_bill_input').value = billId;
    // Submit the hidden form
    document.getElementById('singlePrintForm').submit();
}
</script>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>