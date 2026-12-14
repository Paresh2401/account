<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-primary"><i class="fa fa-file-invoice"></i> Voucher Register</h4>
    
    <div>
        <button type="button" class="btn btn-warning btn-sm shadow-sm me-2 fw-bold" data-bs-toggle="modal" data-bs-target="#batchPrintModal">
            <i class="fa fa-print"></i> Quick Batch Print
        </button>
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/reports/voucher-register" class="row g-3">
            
            <div class="col-md-3">
                <label class="form-label small fw-bold">Select Month</label>
                <input type="month" name="month" class="form-control" value="<?= htmlspecialchars($filters['month']) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold">Select Head</label>
                <select name="head_id" class="form-select">
                    <option value="">-- All Heads --</option>
                    <?php foreach ($heads as $h): ?>
                        <option value="<?= $h['head_id'] ?>" <?= ($filters['head_id'] == $h['head_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search Voucher No or Payee Name..." value="<?= htmlspecialchars($filters['search']) ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa fa-filter"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th width="50">#</th>
                    <th width="150">Voucher No</th>
                    <th width="120">Date</th>
                    <th>Payee / Details</th>
                    <th>Head</th>
                    <th class="text-end">Amount</th>
                    <th width="100" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($vouchers)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">No vouchers found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php $i=1; foreach($vouchers as $v): ?>
                    <tr>
                        <td class="text-muted"><?= $i++ ?></td>
                        <td class="fw-bold text-primary"><?= $v['voucher_number'] ?></td>
                        <td><?= date('d-m-Y', strtotime($v['voucher_date'])) ?></td>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($v['payee_name']) ?></div>
                            <small class="text-muted d-block text-truncate" style="max-width: 250px;">
                                <?= htmlspecialchars(strip_tags($v['voucher_details'])) ?>
                            </small>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($v['head_name']) ?></span></td>
                        <td class="text-end fw-bold"><?= number_format($v['voucher_amount'], 2) ?></td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>/reports/voucher/print/<?= $v['voucher_id'] ?>" 
                               target="_blank" 
                               class="btn btn-sm btn-dark shadow-sm"
                               title="Print Voucher">
                                <i class="fa fa-print"></i> Print
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="batchPrintModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="<?= BASE_URL ?>/reports/voucher/batch-print" method="POST" target="_blank">
        <div class="modal-header bg-warning text-dark">
          <h5 class="modal-title fw-bold"><i class="fa fa-print"></i> Quick Batch Print</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
              <label class="form-label fw-bold">Select Month</label>
              <input type="month" name="month" class="form-control" value="<?= htmlspecialchars($filters['month']) ?>" required>
          </div>
          <div class="mb-3">
              <label class="form-label fw-bold">Voucher Numbers</label>
              <input type="text" name="voucher_numbers" class="form-control" placeholder="e.g. 1-10 or 1,5,6,8" required>
              <div class="form-text">Enter comma-separated numbers or ranges (e.g. <code>1-5, 8, 12-15</code>).</div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-print"></i> Generate Print</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>