<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-primary"><i class="fa fa-money-check"></i> Cheque Register Report</h4>

    <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="card shadow-sm col-md-6 mx-auto">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold">Select Month</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/reports/cheque-register/preview">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            
            <div class="mb-3">
                <label class="form-label fw-bold">Month & Year</label>
                <input type="month" name="month" class="form-control" value="<?= date('Y-m') ?>" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="fa fa-print"></i> Generate Report
            </button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>