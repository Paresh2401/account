<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white fw-semibold">
        <i class="fa fa-receipt"></i> Voucher Details
    </div>

    <form method="POST" action="<?= BASE_URL ?>/vouchers/update">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="voucher_id" value="<?= $voucher['voucher_id'] ?>">

        <div class="card-body row g-3">

            <div class="col-md-4">
                <label class="fw-semibold">Voucher Number</label>
                <input type="text"
                       name="voucher_number"
                       class="form-control"
                       value="<?= htmlspecialchars($voucher['voucher_number']) ?>"
                       required>
            </div>

            <div class="col-md-4">
                <label class="fw-semibold">Voucher Date</label>
                <input type="date"
                       name="voucher_date"
                       class="form-control"
                       value="<?= htmlspecialchars($voucher['voucher_date']) ?>"
                       required>
            </div>

            <div class="col-md-4">
                <label class="fw-semibold">Voucher Amount</label>
                <input type="text"
                       class="form-control"
                       value="<?= number_format((float)$voucher['voucher_amount'], 2) ?>"
                       readonly>
            </div>

            <div class="col-md-12">
                <label class="fw-semibold">Voucher Details</label>
                <textarea name="voucher_details"
                          rows="6"
                          class="form-control"><?= htmlspecialchars($voucher['voucher_details']) ?></textarea>
            </div>

        </div>

        <div class="card-footer text-end">
            <button class="btn btn-success">
                <i class="fa fa-save"></i> Save Voucher
            </button>
            <a href="<?= BASE_URL ?>/cheques/pending" class="btn btn-secondary">
                Back
            </a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
