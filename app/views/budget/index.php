<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 text-primary fw-bold"><i class="fa fa-chart-pie"></i> Budget Management</h4>
        <p class="text-muted mb-0 small">Create and manage yearly financial budgets</p>
    </div>
    <a href="<?= BASE_URL ?>/budgets/create" class="btn btn-primary shadow-sm">
        <i class="fa fa-plus-circle"></i> Create New Budget
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Budget Title</th>
                    <th>Target Year</th>
                    <th>Current / Prev Year</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($budgets)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No budgets found.</td></tr>
                <?php endif; ?>
                <?php foreach($budgets as $b): ?>
                <tr>
                    <td class="ps-4 text-muted">#<?= $b['id'] ?></td>
                    <td class="fw-bold text-dark"><?= htmlspecialchars($b['title']) ?></td>
                    <td><span class="badge bg-success shadow-sm"><?= htmlspecialchars($b['target_year']) ?></span></td>
                    <td>
                        <small class="text-muted">Curr: <?= htmlspecialchars($b['curr_year']) ?> | Prev: <?= htmlspecialchars($b['prev_year']) ?></small>
                    </td>
                    <td class="text-end pe-4">
                        <a href="<?= BASE_URL ?>/budgets/manage/<?= $b['id'] ?>" class="btn btn-sm btn-info text-white shadow-sm">
                            <i class="fa fa-sitemap"></i> Manage Heads
                        </a>
                        <a href="<?= BASE_URL ?>/budgets/worksheet/<?= $b['id'] ?>" class="btn btn-sm btn-dark shadow-sm ms-1">
                            <i class="fa fa-table"></i> Worksheet
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>