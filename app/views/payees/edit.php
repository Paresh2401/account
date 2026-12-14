<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="card shadow-sm col-md-8 mx-auto">
    <div class="card-header bg-white fw-bold">
        <i class="fa fa-edit"></i> Edit Payee
    </div>
    <div class="card-body">
        <form action="<?= BASE_URL ?>/payees/update" method="POST">
            <input type="hidden" name="payee_id" value="<?= $payee['payee_id'] ?>">
            
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-bold">Payee Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($payee['name']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($payee['description']) ?></textarea>
                </div>
                
                <div class="col-12"><hr></div>
                <h6 class="text-primary fw-bold">Bank Details</h6>

                <div class="col-md-6">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($payee['bank_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Branch</label>
                    <input type="text" name="branch" class="form-control" value="<?= htmlspecialchars($payee['branch']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="account_number" class="form-control font-monospace" value="<?= htmlspecialchars($payee['account_number']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">IFSC Code</label>
                    <input type="text" name="ifsc_code" class="form-control text-uppercase font-monospace" value="<?= htmlspecialchars($payee['ifsc_code']) ?>">
                </div>

                <div class="col-md-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= $payee['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="isActive">Active Status</label>
                    </div>
                </div>

                <div class="col-12 mt-4 text-end">
                    <a href="<?= BASE_URL ?>/payees" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">Update Payee</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>