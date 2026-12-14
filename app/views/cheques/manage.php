<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-money-check-dollar"></i> Cheque Manager</h4>
        <p class="text-muted mb-0 small">Manage, Edit and Clear Cheques</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/cheques/bulk-assign" class="btn btn-warning btn-sm shadow-sm fw-bold">
            <i class="fa fa-list-ol"></i> Bulk Assign
        </a>
        
        <button onclick="window.print()" class="btn btn-dark btn-sm shadow-sm">
            <i class="fa fa-print"></i> Print List
        </button>
        
        <a href="<?= BASE_URL ?>/cheques/manage" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa fa-rotate-left"></i> Reset
        </a>
    </div>
</div>

<div class="card shadow-sm border-0">
    
    <div class="card-header bg-light py-3 no-print">
        <form method="GET" action="<?= BASE_URL ?>/cheques/manage" class="row g-2 align-items-center justify-content-end">
            
            <div class="col-auto">
                <?php 
                    $currY = date('Y');
                    $currM = date('n');
                    if ($currM >= 4) {
                        $minDate = "$currY-04";      
                        $maxDate = ($currY + 1) . "-03";
                    } else {
                        $minDate = ($currY - 1) . "-04";
                        $maxDate = "$currY-03";       
                    }
                ?>
                <label class="visually-hidden">Select Month</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fa fa-calendar-alt"></i></span>
                    <input type="month" 
                           name="month_year" 
                           class="form-control" 
                           value="<?= $_GET['month_year'] ?? '' ?>" 
                           min="<?= $minDate ?>" 
                           max="<?= $maxDate ?>"
                           title="Filter by Month">
                </div>
            </div>

            <div class="col-auto">
                <select name="bill_id" class="form-select form-select-sm">
                    <option value="">-- All Bills --</option>
                    <?php 
                    // Use $billId safely with null coalesce
                    $currentBillId = $billId ?? null; 
                    foreach ($bills as $b): ?>
                        <option value="<?= $b['bill_id'] ?>" 
                            <?= ((int)$currentBillId === (int)$b['bill_id']) ? 'selected' : '' ?>>
                            #<?= $b['bill_id'] ?> - <?= htmlspecialchars($b['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-auto">
                <select name="status" class="form-select form-select-sm">
                    <?php $currentStatus = $status ?? 'ACTIVE'; ?>
                    <option value="ACTIVE" <?= ($currentStatus === 'ACTIVE') ? 'selected' : '' ?>>Active (Pending)</option>
                    <option value="CLEARED" <?= ($currentStatus === 'CLEARED') ? 'selected' : '' ?>>Cleared</option>
                    <option value="CANCELLED" <?= ($currentStatus === 'CANCELLED') ? 'selected' : '' ?>>Cancelled</option>
                    <option value="ALL" <?= ($currentStatus === 'ALL') ? 'selected' : '' ?>>Show All</option>
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa fa-filter"></i> Go
                </button>
            </div>

        </form>
    </div>

    <div class="card-body p-0">
        <?php if (empty($cheques)): ?>
            <div class="text-center py-5">
                <i class="fa fa-folder-open fa-3x text-muted mb-3 opacity-25"></i>
                <h6 class="text-muted">No cheques found matching your filters.</h6>
            </div>
        <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-dark small text-uppercase">
                    <tr>
                        <th width="40" class="text-center">#</th>
                        <th width="100">Date</th>
                        <th>Cheque No</th>
                        <th>Payee</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center">Status</th>
                        <th width="80" class="text-center no-print">Edit</th>
                        <th width="80" class="text-center no-print">Print</th>
                    </tr>
                </thead>
                <tbody>

                <?php 
                $totalAmount = 0; 
                foreach ($cheques as $i => $c): 
                    $totalAmount += (float)$c['amount'];
                    $rowClass = ($c['status'] === 'CLEARED') ? 'bg-light text-muted' : 'bg-white';
                    
                    $badgeClass = match($c['status']) {
                        'PENDING' => 'bg-danger',
                        'UNCLEARED' => 'bg-warning text-dark',
                        'CLEARED' => 'bg-success',
                        default => 'bg-secondary'
                    };
                ?>
                    <tr class="<?= $rowClass ?>">
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><?= $c['cheque_date'] ? date('d-m-Y', strtotime($c['cheque_date'])) : '-' ?></td>
                        
                        <td class="fw-bold font-monospace">
                            <?php if($c['cheque_number']): ?>
                                <span class="text-primary"><?= htmlspecialchars($c['cheque_number']) ?></span>
                            <?php else: ?>
                                <span class="text-danger small fst-italic">Draft</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="fw-bold"><?= htmlspecialchars($c['payee_name']) ?></div>
                            <div class="small text-muted">
                                <span class="fw-bold text-dark"><?= $c['head_name'] ?? '' ?></span>
                                <?= $c['bill_id'] ? "<span class='text-muted'>(Bill #{$c['bill_id']})</span>" : '' ?>
                            </div>
                            
                            <?php if(!empty($c['detail_names'])): ?>
                                <div class="small text-success fw-bold mt-1">
                                    <i class="fa fa-tag"></i> <?= htmlspecialchars($c['detail_names']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if(!empty($c['cheque_description'])): ?>
                                <div class="small text-primary fst-italic mt-1">
                                    <i class="fa fa-info-circle"></i> <?= htmlspecialchars($c['cheque_description']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <td class="text-end fw-bold">
                            <?= number_format((float)$c['amount'], 2) ?>
                        </td>
                        
                        <td class="text-center">
                            <button class="btn badge <?= $badgeClass ?> border-0 no-print"
                                    data-bs-toggle="modal"
                                    data-bs-target="#statusModal"
                                    data-id="<?= $c['cheque_id'] ?>"
                                    data-status="<?= $c['status'] ?>"
                                    data-cleardate="<?= $c['clearance_date'] ?>">
                                <?= $c['status'] ?>
                            </button>
                            <span class="d-none d-print-inline fw-bold small"><?= $c['status'] ?></span>
                        </td>

                        <td class="text-center no-print">
                            <button class="btn btn-sm btn-outline-primary border-0"
                                data-bs-toggle="modal"
                                data-bs-target="#editChequeModal"
                                data-cheque='<?= htmlspecialchars(json_encode($c, JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_APOS | JSON_HEX_QUOT) ?: "{}", ENT_QUOTES, 'UTF-8') ?>'
                                title="Edit Details">
                                <i class="fa fa-pen-to-square"></i>
                            </button>
                        </td>

                        <td class="text-center no-print">
                            <a href="<?= BASE_URL ?>/cheques/print/<?= $c['cheque_id'] ?>" 
                            class="btn btn-sm btn-outline-dark border-0" 
                            title="Print Cheque">
                            <i class="fa fa-print"></i>
                            </a>
                        </td>    
                    </tr>
                <?php endforeach; ?>
                
                <tr class="fw-bold fs-6 bg-light border-top border-dark">
                    <td colspan="4" class="text-end text-uppercase">Total Amount:</td>
                    <td class="text-end text-primary"><?= number_format($totalAmount, 2) ?></td>
                    <td colspan="3"></td>
                </tr>

                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    .no-print, .btn, form { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
    .card-header { display: none !important; }
    .d-print-inline { display: inline !important; }
    body { background: white; font-size: 11px; }
    table { width: 100% !important; border-collapse: collapse; }
    th, td { border: 1px solid #000 !important; padding: 4px !important; }
    th:nth-last-child(1), td:nth-last-child(1),
    th:nth-last-child(2), td:nth-last-child(2) { display: none !important; }
}
</style>

<?php
require __DIR__ . '/modal_edit.php';
require __DIR__ . '/modal_status.php';
?>

<script>
    const ALL_PAYEES = <?= json_encode($payees ?? [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '[]' ?>;
    const CHEQUE_RULES = <?= json_encode($chequeRules ?? [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '[]' ?>;
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>