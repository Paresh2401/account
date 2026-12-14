<?php require __DIR__ . '/../layouts/header.php'; ?>

<style>
    /* Padding for DataTables controls (Search & Show Entries) */
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_length {
        padding-top: 20px;
        padding-bottom: 10px;
        padding-left: 20px;
        padding-right: 20px;
    }
    
    /* Ensure the table itself has breathing room */
    .table-responsive {
        padding: 0 5px;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 text-primary fw-bold"><i class="fa fa-file-invoice"></i> Bill Management</h4>
        <p class="text-muted mb-0 small">Create, Edit and Manage Bills</p>
    </div>
    
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary shadow-sm">
            <i class="fa fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="<?= BASE_URL ?>/bills/create" class="btn btn-primary shadow-sm">
            <i class="fa fa-plus-circle"></i> Create New Bill
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body py-2">
        <form method="GET" action="<?= BASE_URL ?>/bills" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="month" name="month" class="form-control form-control-sm" value="<?= $_GET['month'] ?? date('Y-m') ?>" title="Filter by Month">
            </div>
            <div class="col-md-4">
                <select name="head_id" class="form-select form-select-sm">
                    <option value="">-- All Heads --</option>
                    <?php foreach ($heads ?? [] as $h): ?>
                        <option value="<?= $h['head_id'] ?>" <?= (($_GET['head_id'] ?? '') == $h['head_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa fa-filter"></i> Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?= BASE_URL ?>/bills" class="btn btn-outline-secondary btn-sm w-100">
                    Clear
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <table class="table table-hover table-striped align-middle mb-0 datatable" data-order="[]">
            <thead class="table-dark">
                <tr>
                    <th width="80">Bill No.</th>
                    <th>Head</th>
                    <th>Month</th>
                    <th>Bill Date</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th class="text-end" width="220">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($bills as $b): ?>
                <tr>
                    <td class="fw-bold text-primary"><?= htmlspecialchars($b['bill_number'] ?? '#'.$b['bill_id']) ?></td>
                    <td><?= htmlspecialchars($b['head_name']) ?></td>
                    <td>
                        <?= date('M Y', strtotime($b['expense_month'])) ?>
                    </td>
                    <td><?= date('d-m-Y', strtotime($b['bill_date'])) ?></td>
<td class="text-end fw-bold text-mute"><?= number_format((float)($b['total_amount'] ?? 0), 2) ?></td>
                    <td>
                         <span class="badge bg-success">ACTIVE</span>
                    </td>
                    
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="<?= BASE_URL ?>/bills/edit/<?= $b['bill_id'] ?>" 
                               class="btn btn-sm btn-primary" title="Edit Bill & Amounts">
                                <i class="fa fa-edit"></i> Edit
                            </a>
                            
                            <a href="<?= BASE_URL ?>/cheques/manage?bill_id=<?= $b['bill_id'] ?>" 
                               class="btn btn-sm btn-outline-dark" title="Manage Cheques">
                                <i class="fa fa-money-check"></i> Cheques
                            </a>

                            <button type="button"
                                    class="btn btn-sm btn-danger" 
                                    onclick="confirmDelete(<?= $b['bill_id'] ?>)">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<form id="deleteForm" method="POST" action="<?= BASE_URL ?>/bills/delete">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="bill_id" id="delete_bill_id">
    <input type="hidden" name="secret_code" id="delete_secret_code">
</form>

<script>
function confirmDelete(billId) {
    Swal.fire({
        title: 'Delete Bill?',
        text: "This will delete the Bill and ALL associated Cheques/Vouchers. This cannot be undone.",
        icon: 'warning',
        input: 'password',
        inputPlaceholder: 'Enter Secret Code',
        inputAttributes: {
            autocapitalize: 'off',
            autocorrect: 'off'
        },
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Delete Permanently',
        preConfirm: (code) => {
            if (!code) {
                Swal.showValidationMessage('Please enter the secret code');
            }
            return code;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Set values and submit form
            document.getElementById('delete_bill_id').value = billId;
            document.getElementById('delete_secret_code').value = result.value;
            document.getElementById('deleteForm').submit();
        }
    });
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>