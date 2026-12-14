<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="text-primary fw-bold mb-0"><i class="fa fa-plus-circle"></i> Create Master Budget</h4>
    <a href="<?= BASE_URL ?>/budgets" class="btn btn-outline-secondary btn-sm shadow-sm">Back to List</a>
</div>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>/budgets/store" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Budget Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. બજેટ સને ૨૦૨૬-૨૭">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-success">Target Year</label>
                            <input type="text" name="target_year" class="form-control border-success" required placeholder="2026-27">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-primary">Current Year</label>
                            <input type="text" name="curr_year" class="form-control border-primary" required placeholder="2025-26">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-secondary">Prev Year</label>
                            <input type="text" name="prev_year" class="form-control border-secondary" required placeholder="2024-25">
                        </div>
                    </div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fa fa-arrow-right"></i> Next: Add Heads</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>