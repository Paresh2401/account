<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-gavel"></i> Cheque Rules Config</h4>
        <p class="text-muted mb-0 small">Define how cheques are generated for each head detail.</p>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fa fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="<?= BASE_URL ?>/cheque-rules/create" class="btn btn-primary btn-sm shadow-sm">
            <i class="fa fa-plus-circle"></i> Add New Rule
        </a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <form method="GET" action="<?= BASE_URL ?>/cheque-rules" class="row g-2 align-items-center">
            
            <div class="col-auto fw-bold text-muted small">
                <i class="fa fa-filter"></i> Filter:
            </div>

            <div class="col-auto">
                <select name="head_id" class="form-select form-select-sm" style="width: 200px;" onchange="this.form.submit()">
                    <option value="">-- All Heads --</option>
                    <?php foreach ($heads as $h): ?>
                        <option value="<?= $h['head_id'] ?>" <?= (isset($headId) && $headId == $h['head_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-auto">
                <select name="detail_id" class="form-select form-select-sm" style="width: 200px;" onchange="this.form.submit()">
                    <option value="">-- All Details --</option>
                    <?php foreach ($details as $d): ?>
                        <option value="<?= $d['detail_id'] ?>" <?= (isset($detailId) && $detailId == $d['detail_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['detail_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if(!empty($headId) || !empty($detailId)): ?>
            <div class="col-auto">
                <a href="<?= BASE_URL ?>/cheque-rules" class="btn btn-sm btn-outline-danger" title="Clear Filters">
                    <i class="fa fa-times"></i>
                </a>
            </div>
            <?php endif; ?>

        </form>
    </div>

    <div class="card-body p-0">
        <div class="alert alert-info m-3 py-2 small border-0 bg-info bg-opacity-10 text-info-emphasis">
            <i class="fa fa-circle-info me-1"></i>
            Rules define the <b>Amount Formula</b>, <b>Payee</b>, and <b>Fund Split</b> for auto-generated cheques.
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-dark small">
                    <tr>
                        <th>Head</th>
                        <th>Detail Name</th>
                        <th>Cheque Group</th>
                        <th>Payee & Formula</th>
                        <th>Fund</th>
                        <th class="text-center">Priority</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" width="140">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rules)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">No rules found matching filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($rules as $r): ?>
                        <tr>
                            <td class="fw-semibold text-secondary small">
                                <?= htmlspecialchars($r['head_name']) ?>
                            </td>
                            <td class="fw-bold">
                                <?= htmlspecialchars($r['detail_name']) ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= $r['cheque_group'] ?></span>
                            </td>
                            <td>
                                <div class="d-flex flex-column">
                                    <?php 
                                        // Quick resolution for display (Better to optimize in Model, but acceptable for view logic here)
                                        $pIds = $r['payee_id'] ?? '';
                                        $displayPayee = $pIds;
                                        if(!empty($pIds)) {
                                            // Optional: If you want to show names here, you would need to pass payees to the view
                                            // For now, displaying IDs or fetching quickly:
                                            // Ideally, controller should have joined this data.
                                            // Given the constraint of minimal logic change, we display the IDs or a count.
                                            echo '<span class="small" title="IDs: '.$pIds.'"><i class="fa fa-users"></i> Payee IDs: ' . htmlspecialchars($pIds) . '</span>';
                                        } else {
                                            echo '<span class="text-danger small">No Payee</span>';
                                        }
                                    ?>
                                    <small class="text-muted fst-italic" style="font-size: 0.7rem;">
                                        Formula: <?= $r['amount_formula'] ?: 'MANUAL' ?>
                                    </small>
                                </div>
                            </td>
                            <td>
                                <?php if($r['fund_rule'] === 'GOVT'): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">GOVT</span>
                                <?php elseif($r['fund_rule'] === 'CORP'): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning">CORP</span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">BOTH</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-light text-dark border"><?= $r['priority'] ?></span>
                            </td>
                            <td class="text-center">
                                <?php if($r['is_active']): ?>
                                    <i class="fa fa-circle-check text-success" title="Active"></i>
                                <?php else: ?>
                                    <i class="fa fa-circle-xmark text-secondary" title="Inactive"></i>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="<?= BASE_URL ?>/cheque-rules/edit?id=<?= $r['rule_id'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="Edit Rule">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/cheque-rules/toggle?id=<?= $r['rule_id'] ?>"
                                       class="btn btn-sm <?= $r['is_active'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                       title="<?= $r['is_active'] ? 'Disable' : 'Enable' ?>">
                                        <i class="fa fa-power-off"></i>
                                    </a>
                                </div>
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