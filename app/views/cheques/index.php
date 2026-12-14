<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white fw-semibold">
        <i class="fa fa-money-check"></i> Cheque Review
    </div>

    <div class="card-body table-responsive">
        <table class="table table-bordered table-sm align-middle">
            <tbody>
            <?php foreach ($cheques as $c): ?>
                <tr>
                    <td><?= $c['cheque_id'] ?></td>
                    <td><?= $c['cheque_group'] ?></td>
                    <td class="text-end"><?= formatIndianAmount($c['amount']) ?></td>
                    <td><?= htmlspecialchars($c['payee_name']) ?></td>
                    <td><?= htmlspecialchars($c['cheque_number']) ?></td>
                    <td><?= $c['bank_id'] ?></td>
                    <td>
                        <span class="badge bg-<?= $c['status'] === 'CLEARED' ? 'success' : 'warning' ?>">
                            <?= $c['status'] ?>
                        </span>
                    </td>
                    <td>
                    </td>
                    <td>
                        <button type="button" 
                            class="btn btn-warning" 
                            data-bs-toggle="modal" 
                            data-bs-target="#editChequeModal"
                            data-cheque='<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>'> 
                            Edit
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php include __DIR__ . '/modal_edit.php'; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
