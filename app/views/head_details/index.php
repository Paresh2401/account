<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-list-check"></i> Head Details Config</h4>
        <p class="text-muted mb-0 small">Configure Income and Deduction details for each Head.</p>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa fa-arrow-left"></i> Back to Dashboard
        </a>
		<a href="/head_details/reorder" class="btn btn-sm btn-info"> <i class="fa fa-list"></i> Reorder Details</a>
        <a href="<?= BASE_URL ?>/head-details/create" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa fa-plus-circle"></i> Add New Detail
        </a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    
    <div class="card-header bg-white py-3">
        <div class="d-flex justify-content-end">
            <form method="GET" action="<?= BASE_URL ?>/head-details" class="d-flex gap-2">
                <select name="head_id" class="form-select form-select-sm" style="width: 250px;" onchange="this.form.submit()">
                    <option value="">-- Filter by Head --</option>
                    <?php foreach ($heads as $h): ?>
                        <option value="<?= $h['head_id'] ?>" <?= (isset($headId) && $headId == $h['head_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if(!empty($headId)): ?>
                    <a href="<?= BASE_URL ?>/head-details" class="btn btn-sm btn-outline-danger" title="Clear Filter">
                        <i class="fa fa-times"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-dark small">
                    <tr>
                        <th>Head Name</th>
                        <th>Detail Name</th>
                        <th>Type</th>
                        <th>Cheque Group</th>
                        <th>Calculation</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" width="150">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($details)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No details found.</td></tr>
                <?php else: ?>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="fw-semibold text-secondary">
                                <?= htmlspecialchars($d['head_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($d['detail_name']) ?>
                            </td>
                            <td>
                                <?php if($d['detail_type'] === 'INCOME'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">INCOME</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger">DEDUCTION</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= htmlspecialchars($d['cheque_group']) ?></span>
                            </td>
                            <td>
                                <small class="text-muted font-monospace"><?= $d['calculation_type'] ?></small>
                            </td>
                            <td class="text-center">
                                <?php if($d['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= BASE_URL ?>/head-details/edit/<?= $d['detail_id'] ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                   <i class="fa fa-edit"></i>
                                </a>
                                <a href="<?= BASE_URL ?>/head-details/toggle?id=<?= $d['detail_id'] ?>"
                                   class="btn btn-sm <?= $d['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" 
                                   title="<?= $d['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                   <i class="fa fa-power-off"></i>
                                </a>
								<a href="<?= BASE_URL ?>/head_details/formula/<?= $d['detail_id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-solid fa-calculator"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>