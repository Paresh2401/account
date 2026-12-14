<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="text-primary fw-bold mb-0"><i class="fa fa-layer-group"></i> Classification Documents</h4>
        <small class="text-muted">Manage custom groupings for reports</small>
    </div>
    <a href="<?= BASE_URL ?>/classifications/create" class="btn btn-primary shadow-sm">
        <i class="fa fa-plus"></i> Create Document
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Document Name</th>
                    <th>Description</th>
                    <th>Created At</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($documents)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No classification documents found.</td></tr>
                <?php endif; ?>
                
                <?php foreach($documents as $doc): ?>
                <tr>
                    <td class="ps-4 text-muted">#<?= $doc['id'] ?></td>
                    <td class="fw-bold text-dark"><?= htmlspecialchars($doc['name']) ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($doc['description']) ?></td>
                    <td><?= date('d M Y', strtotime($doc['created_at'])) ?></td>
                    <td class="text-end pe-4">
                        <a href="<?= BASE_URL ?>/classifications/manage/<?= $doc['id'] ?>" class="btn btn-sm btn-info text-white shadow-sm">
                            <i class="fa fa-sitemap"></i> Map Heads
                        </a>
                        <a href="<?= BASE_URL ?>/classification/report?doc_id=<?= $doc['id'] ?>" class="btn btn-sm btn-secondary shadow-sm" title="View Report">
                            <i class="fa fa-chart-line"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>