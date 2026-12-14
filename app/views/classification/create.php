<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="text-primary fw-bold mb-0"><i class="fa fa-plus-circle"></i> Create Classification Document</h4>
    <a href="<?= BASE_URL ?>/classifications" class="btn btn-outline-secondary btn-sm shadow-sm">Back to List</a>
</div>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <form action="<?= BASE_URL ?>/classifications/store" method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Document Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Budget 2026 grouping">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">Description (Optional)</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Explain the purpose of this classification..."></textarea>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fa fa-save"></i> Save Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>