<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="fa fa-file-invoice-dollar"></i> Payee Balance Sheet
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>/reports/payee-balance-sheet/generate" method="POST" target="_blank">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Financial Year</label>
                        <select name="financial_year_id" class="form-select" required>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['financial_year_id'] ?>" <?= $y['status'] === 'ACTIVE' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($y['year_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Select Payee</label>
                        <select id="payee_select" name="payee_id" class="form-select" placeholder="Search payee..." required>
                            <option value="">Select Payee...</option>
                            <?php foreach ($payees as $p): ?>
                                <option value="<?= $p['payee_id'] ?>">
                                    <?= htmlspecialchars($p['name']) ?> 
                                    <?= $p['bank_name'] ? " - " . $p['bank_name'] : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-print"></i> Generate & Print Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize TomSelect
    new TomSelect('#payee_select', {
        create: false,
        sortField: { field: "text", direction: "asc" }
    });
</script>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>