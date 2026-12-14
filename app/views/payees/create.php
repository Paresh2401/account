<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="card shadow-sm col-md-8 mx-auto">
    <div class="card-header bg-primary text-white fw-bold">
        <i class="fa fa-user-plus"></i> Add New Payee
    </div>
    <div class="card-body">
        <form action="<?= BASE_URL ?>/payees/store" method="POST">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-bold">Payee Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Full Name">
                </div>
                <div class="col-12">
                    <label class="form-label">Description / Note</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
                
                <div class="col-12"><hr></div>
                <h6 class="text-primary fw-bold">Bank Details (Optional)</h6>

                <div class="col-md-6">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Branch</label>
                    <input type="text" name="branch" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="account_number" class="form-control font-monospace">
                </div>
                <div class="col-md-6">
                    <label class="form-label">IFSC Code</label>
                    <input type="text" name="ifsc_code" class="form-control text-uppercase font-monospace">
                </div>

                <div class="col-12 mt-4 text-end">
                    <a href="<?= BASE_URL ?>/payees" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success px-4">Save Payee</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>