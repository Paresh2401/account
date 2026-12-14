<div class="modal fade" id="statusModal" tabindex="-1">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content shadow">
      
      <form method="POST" action="<?= BASE_URL ?>/cheques/updateStatus">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="cheque_id" id="status_cheque_id">
        
        <div class="modal-header bg-dark text-white py-2">
          <h6 class="modal-title">Update Status</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            
            <div class="mb-3">
                <label class="form-label small fw-bold">New Status</label>
                <select name="status" id="status_select" class="form-select form-select-sm" onchange="toggleDateInput()">
                    <option value="PENDING">PENDING</option>
                    <option value="UNCLEARED">UNCLEARED</option>
                    <option value="CLEARED">CLEARED</option>
                    <option value="CANCELLED">CANCELLED</option>
                </select>
            </div>

            <div class="mb-2 d-none" id="clearance_date_div">
                <label class="form-label small fw-bold text-success">Clearance Date</label>
                <input type="date" name="clearance_date" id="status_clearance_date" 
                       class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
            </div>

        </div>

        <div class="modal-footer py-1">
          <button type="submit" class="btn btn-sm btn-success w-100">Update</button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
function toggleDateInput() {
    const val = document.getElementById('status_select').value;
    const div = document.getElementById('clearance_date_div');
    if (val === 'CLEARED') {
        div.classList.remove('d-none');
    } else {
        div.classList.add('d-none');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('statusModal');
    if (!modal) return;

    modal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const id = btn.getAttribute('data-id');
        const status = btn.getAttribute('data-status');
        const clearDate = btn.getAttribute('data-cleardate');
        
        document.getElementById('status_cheque_id').value = id;
        document.getElementById('status_select').value = status;
        
        // If already cleared, preload that date. Else default to today.
        if (clearDate) {
            document.getElementById('status_clearance_date').value = clearDate;
        }

        toggleDateInput();
    });
});
</script>