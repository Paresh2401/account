<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-user-tag"></i> Payee Management</h4>
        <p class="text-muted mb-0 small">Manage beneficiaries for cheques.</p>
    </div>
    <a href="<?= BASE_URL ?>/payees/create" class="btn btn-primary btn-sm shadow-sm">
        <i class="fa fa-plus-circle"></i> Add New Payee
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0 datatable">
                <thead class="table-dark small">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Bank Details</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($payees as $p): ?>
                    <tr>
                        <td><?= $p['payee_id'] ?></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($p['name']) ?></td>
                        <td>
                            <?php if($p['bank_name']): ?>
                                <small class="d-block text-dark"><strong><?= htmlspecialchars($p['bank_name']) ?></strong></small>
                                <small class="text-muted">A/c: <?= htmlspecialchars($p['account_number']) ?></small>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($p['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/payees/edit/<?= $p['payee_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa fa-edit"></i></a>
                            <a href="<?= BASE_URL ?>/payees/toggle?id=<?= $p['payee_id'] ?>" class="btn btn-sm <?= $p['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                <i class="fa fa-power-off"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>