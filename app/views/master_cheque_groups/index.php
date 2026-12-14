<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="text-primary fw-bold">Master Cheque Groups</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGroupModal">
        <i class="fa fa-plus"></i> Add New Group
    </button>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Group Name</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($groups as $g): ?>
                <tr>
                    <td><?= $g['group_id'] ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($g['group_name']) ?></td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/master-cheque-groups/edit/<?= $g['group_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa fa-edit"></i></a>
                        <a href="<?= BASE_URL ?>/master-cheque-groups/delete/<?= $g['group_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this group?')"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= BASE_URL ?>/master-cheque-groups/store" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Cheque Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Group Name (e.g. TAX, SALARY)</label>
                        <input type="text" name="group_name" class="form-control" required style="text-transform: uppercase;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>