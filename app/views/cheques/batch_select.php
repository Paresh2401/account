<?php require __DIR__ . '/../layouts/header.php'; ?>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

<div class="container-fluid mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fa fa-layer-group text-primary"></i> Batch Print Cheques</h4>
        
        <form method="GET" class="d-flex align-items-center">
            <label class="me-2 fw-bold">Month:</label>
            <input type="month" name="month" class="form-control form-control-sm" value="<?= htmlspecialchars($selectedMonth) ?>" onchange="this.form.submit()">
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <table id="batchTable" class="table table-hover table-bordered align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th width="40" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAllPage" title="Select visible rows">
                        </th>
                        <th width="100">Date</th>
                        <th width="120">Cheque No.</th>
                        <th>Payee Name</th>
                        <th width="150" class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($cheques as $c): ?>
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input cheque-cb" value="<?= $c['cheque_id'] ?>">
                            </td>
                            <td><?= date('d-m-Y', strtotime($c['cheque_date'])) ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($c['cheque_number'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($c['payee_name']) ?></td>
                            <td class="text-end fw-bold">₹ <?= formatIndianAmount($c['amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-light d-flex justify-content-between align-items-center">
            <span class="text-danger fw-bold" id="counterText">0 / 10 Selected</span>
            <button type="button" class="btn btn-primary" id="printBtn" disabled>
                <i class="fa fa-print"></i> Print Selected Cheques
            </button>
        </div>
    </div>
</div>

<!-- jQuery and DataTables JS -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document.ready(function() {
    const MAX_ALLOWED = 10;
    
    // Initialize DataTable (10 rows by default)
    const table = $('#batchTable').DataTable({
        pageLength: 10,
        ordering: false, // Turn off sorting so chronological order is maintained
        lengthChange: false // Hide "Show 10/25/50 entries" dropdown
    });

    function updateCounter() {
        // Count ONLY checkboxes that are checked across all pages
        const checkedCount = table.$('.cheque-cb:checked').length;
        $('#counterText').text(`${checkedCount} / ${MAX_ALLOWED} Selected`);
        
        $('#printBtn').prop('disabled', (checkedCount === 0 || checkedCount > MAX_ALLOWED));
        
        if(checkedCount > MAX_ALLOWED) {
            $('#counterText').removeClass('text-danger').addClass('text-bg-danger px-2 rounded');
        } else {
            $('#counterText').removeClass('text-bg-danger px-2 rounded').addClass('text-danger');
        }
    }

    // Handle individual checkbox changes (delegated for DataTables)
    $('#batchTable tbody').on('change', '.cheque-cb', function() {
        let currentChecked = table.$('.cheque-cb:checked').length;
        if (this.checked && currentChecked > MAX_ALLOWED) {
            alert(`You can only print a maximum of ${MAX_ALLOWED} cheques at once.`);
            this.checked = false;
        }
        updateCounter();
        
        // Uncheck "Select All" if a box is unchecked manually
        if (!this.checked) $('#selectAllPage').prop('checked', false);
    });

    // Handle "Select All" on the CURRENT PAGE ONLY
    $('#selectAllPage').on('change', function() {
        let isChecked = this.checked;
        let checkedCount = table.$('.cheque-cb:checked').length;
        
        // Loop ONLY through nodes on the currently visible page
        $('.cheque-cb', table.rows({ page: 'current' }).nodes()).each(function() {
            if (isChecked && checkedCount < MAX_ALLOWED && !this.checked) {
                this.checked = true;
                checkedCount++;
            } else if (!isChecked) {
                this.checked = false;
            }
        });
        
        updateCounter();
    });

    // Print Button Action
    $('#printBtn').on('click', function() {
        let selectedIds = [];
        table.$('.cheque-cb:checked').each(function() {
            selectedIds.push($(this).val());
        });
        
        window.open('<?= BASE_URL ?>/cheques/batchPrint?ids=' + selectedIds.join(','), '_blank');
    });
}));
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>