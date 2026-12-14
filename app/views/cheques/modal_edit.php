<div class="modal fade" id="editChequeModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <form method="POST" action="<?= BASE_URL ?>/bills/cheques/update">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="cheque_id" id="edit_cheque_id">
        <input type="hidden" name="voucher_id" id="edit_voucher_id">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fa fa-pen-to-square"></i> Edit Details</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body p-0">
            <ul class="nav nav-tabs nav-fill bg-light" id="editTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#cheque-pane" type="button">
                        <i class="fa fa-money-check"></i> Cheque Details
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#voucher-pane" type="button">
                        <i class="fa fa-receipt"></i> Voucher Details
                    </button>
                </li>
            </ul>

            <div class="tab-content p-4">
                <div class="tab-pane fade show active" id="cheque-pane">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Bank</label>
                            <select name="bank_id" id="edit_bank_id" class="form-select" required>
                                <?php foreach ($banks as $b): ?>
                                    <option value="<?= $b['bank_id'] ?>"><?= htmlspecialchars($b['bank_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Cheque Book</label>
                            <select name="cheque_book_id" id="edit_cheque_book_id" class="form-select" required>
                                <?php foreach ($chequeBooks as $cb): ?>
                                    <option value="<?= $cb['cheque_book_id'] ?>"><?= htmlspecialchars($cb['cheque_book_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Cheque No</label>
                            <input type="text" name="cheque_number" id="edit_cheque_number" class="form-control fw-bold">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Cheque Date</label>
                            <input type="date" name="cheque_date" id="edit_cheque_date" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="status" id="edit_status" class="form-select bg-light" onchange="toggleEditClearance()">
                                <option value="PENDING">Pending</option>
                                <option value="UNCLEARED">Uncleared</option>
                                <option value="CLEARED">Cleared</option>
                                <option value="CANCELLED">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="col-md-12 d-none" id="edit_clearance_div">
                            <label class="form-label small fw-bold text-success">Clearance Date (When was it cleared?)</label>
                            <input type="date" name="clearance_date" id="edit_clearance_date" class="form-control border-success">
                        </div>

                       <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Payee Name</label>
                            <select name="payee_name" id="edit_payee_name" class="form-control" required placeholder="Select Payee...">
                                </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Cheque Description</label>
                            <input type="text" name="cheque_description" id="edit_cheque_description" class="form-control" placeholder="E.g. Bill payment for...">
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="voucher-pane">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Voucher Number</label>
                            <input type="text" name="voucher_number" id="edit_voucher_number" class="form-control fw-bold">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Voucher Date</label>
                            <input type="date" name="voucher_date" id="edit_voucher_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Voucher Details</label>
                            <textarea name="voucher_details" id="edit_voucher_details" class="form-control" rows="4"></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4">Save All Changes</button>
        </div>

      </form>
    </div>
  </div>
</div>


<script>
let payeeSelect = null;

function processTemplateTags(template, dateString, billNo) {
    if (!template) return '';
    const d = dateString ? new Date(dateString) : new Date();
    const gujMonths = ['', 'જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઓગસ્ટ', 'સપ્ટેમ્બર', 'ઓક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'];
    
    let currentMonthNum = d.getMonth() + 1;
    let prevMonthNum = currentMonthNum === 1 ? 12 : currentMonthNum - 1;
    
    let currentMonthGuj = gujMonths[currentMonthNum];
    let prevMonthGuj = gujMonths[prevMonthNum];
    
    let currentYear = d.getFullYear();
    let currentMonthEng = d.toLocaleString('en-US', { month: 'short' }).toUpperCase();
    
    return template.replace(/{PREV_MONTH_GUJ}/g, prevMonthGuj)
                   .replace(/{MONTH_GUJ}/g, currentMonthGuj)
                   .replace(/{MONTH}/g, currentMonthEng)
                   .replace(/{YEAR}/g, currentYear)
                   .replace(/{BILL_NO}/g, billNo || '');
}

function toggleEditClearance() {
    const status = document.getElementById('edit_status').value;
    const div = document.getElementById('edit_clearance_div');
    if(status === 'CLEARED') {
        div.classList.remove('d-none');
    } else {
        div.classList.add('d-none');
    }
} // <--- THIS WAS MISSING!

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('editChequeModal');
    if (!modal) return;

    // Initialize TomSelect (Empty initially)
    payeeSelect = new TomSelect('#edit_payee_name', {
        create: false,
        sortField: [{field: '$order'}, {field: '$score'}], // Use custom order
        maxOptions: null
    });

    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const data = JSON.parse(button.getAttribute('data-cheque'));

        // 1. Basic Fields
        document.getElementById('edit_cheque_id').value = data.cheque_id;
        document.getElementById('edit_bank_id').value = data.bank_id;
        document.getElementById('edit_cheque_book_id').value = data.cheque_book_id;
        document.getElementById('edit_cheque_number').value = data.cheque_number || '';
        document.getElementById('edit_cheque_date').value = data.cheque_date || '';
        document.getElementById('edit_status').value = data.status;

        // 2. PAYEE & RULE LOGIC
        payeeSelect.clear();
        payeeSelect.clearOptions();

        // A. Find Matching Rule
        const rule = CHEQUE_RULES.find(r => 
             parseInt(r.head_id) === parseInt(data.head_id) && 
             r.cheque_group === data.cheque_group
        );

        let priorityIds = [];
        let narrationTemplate = '';
        let voucherDetailsTemplate = '';
        if (rule) {
            if (rule.payee_id) {
                // payee_id is CSV "14,15,16"
                priorityIds = rule.payee_id.split(',').map(id => parseInt(id));
            }
            if (rule.narration_template) {
                narrationTemplate = rule.narration_template;
            }
            if (rule.voucher_details) {
                voucherDetailsTemplate = rule.voucher_details;
            }
        }

        // B. Build Payee Options
        let options = [];
        ALL_PAYEES.forEach(p => {
            const pId = parseInt(p.payee_id);
            const isPriority = priorityIds.includes(pId);
            
            // Order: Priority items first (0,1,2...), others 9999
            let sortOrder = isPriority ? priorityIds.indexOf(pId) : 9999;
            options.push({
                value: p.name, // Storing Name as per current DB schema
                text: p.name + (p.bank_name ? ` (${p.bank_name})` : ''),
                $order: sortOrder
            });
        });
        payeeSelect.addOptions(options);

        // C. Set Selected Payee
        if (data.payee_name) {
            payeeSelect.setValue(data.payee_name);
        } else if (priorityIds.length > 0) {
            // Auto-select first priority payee if no name exists
            const firstPriorityId = priorityIds[0];
            const firstPayee = ALL_PAYEES.find(p => parseInt(p.payee_id) === firstPriorityId);
            if (firstPayee) {
                payeeSelect.setValue(firstPayee.name);
            }
        }

        // 3. NARRATION LOGIC
        let currentDesc = data.cheque_description || '';
        
        // If description is empty AND we have a template from rule, use it
        if (currentDesc === '' && narrationTemplate !== '') {
            currentDesc = processTemplateTags(narrationTemplate, data.cheque_date, data.bill_id);
        }
        document.getElementById('edit_cheque_description').value = currentDesc;
        
        // 4. Other Fields
        document.getElementById('edit_clearance_date').value = data.clearance_date || '<?= date('Y-m-d') ?>';
        toggleEditClearance();
        
        document.getElementById('edit_voucher_id').value = data.voucher_id || '';
        document.getElementById('edit_voucher_number').value = data.voucher_number || '';
        document.getElementById('edit_voucher_date').value = data.v_date || data.cheque_date || '';
        
        let currentVDetails = data.v_details || '';
        if (currentVDetails === '' && voucherDetailsTemplate !== '') {
            currentVDetails = processTemplateTags(voucherDetailsTemplate, data.cheque_date, data.bill_id);
        }
        document.getElementById('edit_voucher_details').value = currentVDetails;    });
}); // <--- THIS WAS ALSO MISSING!
</script>