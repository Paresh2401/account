<?php require __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white fw-bold">
        <i class="fa fa-users me-2"></i> User Management
    </div>

    <div class="card-body">

        <form method="POST" action="<?= BASE_URL ?>/users/create" class="row g-3 mb-5 p-3 bg-light rounded border">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="col-12">
                <h6 class="text-primary fw-bold mb-2 small text-uppercase">Add New Staff</h6>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter Username" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Initial Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter Password" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Role</label>
                <select name="role" class="form-select" required>
                    <option value="clerk">Clerk (Entry)</option>
                    <option value="auditor">Auditor (View)</option>
                    <option value="admin">Admin (Full Access)</option>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100">
                    <i class="fa fa-plus-circle me-1"></i> Create User
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th width="50">ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th width="150" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="text-center"><?= $u['user_id'] ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($u['username']) ?></td>
                            <td>
                                <?php if($u['role'] === 'admin'): ?>
                                    <span class="badge bg-dark">ADMIN</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= strtoupper($u['role']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $u['is_active'] ? 
                                    '<span class="badge bg-success"><i class="fa fa-check"></i> Active</span>' :
                                    '<span class="badge bg-danger"><i class="fa fa-ban"></i> Disabled</span>' ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= BASE_URL ?>/users/change-password/<?= $u['user_id'] ?>" 
                                   class="btn btn-sm btn-outline-primary" 
                                   title="Change Password">
                                    <i class="fa fa-key"></i>
                                </a>

                                <button onclick="confirmToggle('<?= BASE_URL ?>/users/toggle?id=<?= $u['user_id'] ?>')" 
                                class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?> ms-1"
                                title="<?= $u['is_active'] ? 'Disable User' : 'Enable User' ?>">
                                    <i class="fa fa-power-off"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '<?= $_SESSION['success'] ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '<?= $_SESSION['error'] ?>',
            confirmButtonColor: '#d33'
        });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
});
</script>
<script>
// 1. The Confirmation Popup Function
function confirmToggle(url) {
    Swal.fire({
        title: 'Are you sure?',
        text: "Do you want to change this user's status?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6', // Blue for Yes
        cancelButtonColor: '#d33',     // Red for No
        confirmButtonText: 'Yes, update it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // If user clicks Yes, go to the PHP URL
            window.location.href = url;
        }
    })
}

// 2. The Success/Error Popup (Existing Code)
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Done!',
            text: '<?= $_SESSION['success'] ?>',
            timer: 2000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: '<?= $_SESSION['error'] ?>',
        });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>