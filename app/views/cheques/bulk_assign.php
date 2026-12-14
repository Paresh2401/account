<?php require __DIR__ . '/../layouts/header.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<style>
    .drag-handle { cursor: grab; font-size: 18px; color: #aab2bd; padding: 10px; }
    .drag-handle:active { cursor: grabbing; }
    .cheque-row-item { background: white; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; transition: all 0.2s; }
    .cheque-row-item:hover { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-color: #cbd5e1; }
    .sortable-ghost { opacity: 0.4; background-color: #f8fafc; }
    .input-sm-custom { padding: 4px 8px; font-size: 13px; border: 1px solid #ced4da; border-radius: 4px; width: 100%; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-list-check"></i> Advanced Bulk Editor</h4>
        <p class="text-muted mb-0 small">Drag rows to arrange, apply sequence automatically across Cheque Books.</p>
    </div>
    <div>
        <button type="button" class="btn btn-success shadow-sm fw-bold px-4" onclick="saveBulkData()">
            <i class="fa fa-save"></i> Save All Changes
        </button>
        <a href="<?= BASE_URL ?>/cheques/manage" class="btn btn-outline-secondary shadow-sm ms-2">
            <i class="fa fa-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/cheques/bulk-assign" class="row g-3 align-items-end mb-4 border-bottom pb-4">
            <div class="col-md-3">
                <label class="form-label fw-bold small text-muted">Select Month to Load</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa fa-calendar-alt"></i></span>
                    <input type="month" name="month_year" class="form-control" value="<?= $_GET['month_year'] ?? date('Y-m') ?>">
                    <button type="submit" class="btn btn-dark"><i class="fa fa-search"></i> Load Data</button>
                </div>
            </div>
        </form>

        <?php if(!empty($cheques)): ?>
        <div class="row g-3 align-items-end">
            <div class="col-12 mb-1">
                <span class="badge bg-primary">SMART AUTO-FILL</span>
                <small class="text-muted ms-2">System will automatically skip to the next available Cheque Book when numbering.</small>
            </div>
            
            <div class="col-md-3">
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" id="chk_update_cheque" checked>
                    <label class="form-check-label fw-bold text-dark small" for="chk_update_cheque">Update Cheque No.</label>
                </div>
                <input type="number" id="start_cheque_no" class="form-control border-primary bg-white fw-bold" value="<?= htmlspecialchars($autoFill['next_cheque']) ?>">
            </div>
            
            <div class="col-md-3">
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" id="chk_update_voucher" checked>
                    <label class="form-check-label fw-bold text-dark small" for="chk_update_voucher">Update Voucher No.</label>
                </div>
                <input type="number" id="start_voucher_no" class="form-control border-primary bg-white fw-bold" value="<?= htmlspecialchars($autoFill['next_voucher']) ?>">
            </div>
            
            <div class="col-md-3">
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" id="chk_update_date" checked>
                    <label class="form-check-label fw-bold text-dark small" for="chk_update_date">Update Date</label>
                </div>
                <input type="date" id="common_date" class="form-control border-primary bg-white" value="<?= date('Y-m-d') ?>">
            </div>
            
            <div class="col-md-3">
                <button type="button" class="btn btn-primary w-100 fw-bold" onclick="generateSequence()">
                    <i class="fa fa-bolt"></i> Apply Sequence
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-2 px-3 fw-bold text-muted small text-uppercase">
    <div class="col-auto" style="width: 40px;"></div>
    <div class="col-4">Payee Name & Head</div>
    <div class="col-2 text-end pe-4">Amount</div>
    <div class="col" style="width: 120px;">Cheque No.</div>
    <div class="col" style="width: 100px;">Voucher No.</div>
    <div class="col" style="width: 130px;">Date</div>
    <div class="col-auto" style="width: 50px;"></div>
</div>

<?php if (empty($cheques)): ?>
    <div class="card shadow-sm border-0">
        <div class="card-body text-center py-5">
            <i class="fa fa-folder-open fa-3x text-muted mb-3 opacity-25"></i>
            <h6 class="text-muted">No pending cheques found for this month.</h6>
        </div>
    </div>
<?php else: ?>
    <div id="sortable-list" class="pb-5">
        <?php foreach ($cheques as $c): ?>
        <div class="cheque-row-item px-2 py-3" data-cheque-id="<?= $c['cheque_id'] ?>" data-voucher-id="<?= $c['voucher_id'] ?>">
            
            <div class="d-flex align-items-center gap-2">
                <span class="drag-handle"><i class="fa fa-grip-vertical"></i></span>
                
                <div class="flex-grow-1 px-2" style="min-width: 0;">
                    <div class="fw-bold text-truncate" title="<?= htmlspecialchars($c['payee_name']) ?>">
                        <?= htmlspecialchars($c['payee_name']) ?>
                    </div>
                    <div class="small text-muted text-truncate">
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($c['head_name']) ?></span>
                        <?= $c['bill_id'] ? "Bill #{$c['bill_id']}" : '' ?>
                    </div>
                </div>

                <div class="flex-shrink-0 text-end pe-3 fw-bold text-primary" style="width: 120px;">
                    <?= formatIndianAmount($c['amount']) ?>
                </div>

                <div class="flex-shrink-0" style="width: 110px;">
                    <input type="text" class="input-sm-custom input-cheque fw-bold" placeholder="Cheque" value="<?= htmlspecialchars($c['cheque_number'] ?? '') ?>">
                </div>

                <div class="flex-shrink-0" style="width: 90px;">
                    <input type="text" class="input-sm-custom input-voucher fw-bold" placeholder="Voucher" value="<?= htmlspecialchars($c['voucher_number'] ?? '') ?>">
                </div>

                <div class="flex-shrink-0" style="width: 130px;">
                    <input type="date" class="input-sm-custom input-date" value="<?= $c['cheque_date'] ?? '' ?>">
                </div>

                <div class="flex-shrink-0 text-end" style="width: 50px;">
                    <button class="btn btn-sm btn-light border shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#details-<?= $c['cheque_id'] ?>" title="Edit Extra Details">
                        <i class="fa fa-chevron-down"></i>
                    </button>
                </div>
            </div>

            <div class="collapse mt-3 mx-4" id="details-<?= $c['cheque_id'] ?>">
                <div class="card card-body bg-light border-0 shadow-inner p-3">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Payee Name Override</label>
                            <input type="text" class="form-control form-control-sm input-payee-name" value="<?= htmlspecialchars($c['payee_name']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Select Bank</label>
                            <select class="form-select form-select-sm input-bank-id">
                                <option value="">-- No Bank --</option>
                                <?php foreach($banks as $b): ?>
                                    <option value="<?= $b['bank_id'] ?>" <?= ($b['bank_id'] == $c['bank_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['bank_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Cheque Book</label>
                            <select class="form-select form-select-sm input-book-id">
                                <option value="">-- No Book --</option>
                                <?php foreach($autoFill['books'] as $bk): ?>
                                    <option value="<?= $bk['cheque_book_id'] ?>" <?= ($bk['cheque_book_id'] == $c['cheque_book_id']) ? 'selected' : '' ?>>
                                        Book: <?= htmlspecialchars($bk['cheque_book_number']) ?> (<?= $bk['cheque_from'] ?> - <?= $bk['cheque_to'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted mb-1">Cheque Description</label>
                            <textarea class="form-control form-control-sm input-cheque-desc" rows="2"><?= htmlspecialchars($c['cheque_description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted mb-1">Voucher Details</label>
                            <textarea class="form-control form-control-sm input-voucher-desc" rows="2"><?= htmlspecialchars($c['v_details'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted mb-1">Status</label>
                            <select class="form-select form-select-sm input-status">
                                <option value="PENDING" <?= $c['status'] === 'PENDING' ? 'selected' : '' ?>>Pending</option>
                                <option value="UNCLEARED" <?= $c['status'] === 'UNCLEARED' ? 'selected' : '' ?>>Uncleared</option>
                                <option value="CANCELLED" <?= $c['status'] === 'CANCELLED' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
// 1. Data passed from PHP (Sorted Active Books)
const activeBooks = <?= json_encode($autoFill['books']) ?>;

// 2. Smart Algorithm to bridge cheque books
function getNextValidCheque(currentNum) {
    if (!currentNum) return null;
    let num = parseInt(currentNum, 10);
    
    // Check if the current number is inside ANY active book
    let currentBook = activeBooks.find(b => num >= parseInt(b.cheque_from, 10) && num <= parseInt(b.cheque_to, 10));
    
    if (currentBook) {
        return { num: num, bookId: currentBook.cheque_book_id };
    }
    
    // If not in a book (e.g., previous book finished), find the NEXT available book sequence
    let nextBook = activeBooks.find(b => parseInt(b.cheque_from, 10) >= num);
    if (nextBook) {
        return { num: parseInt(nextBook.cheque_from, 10), bookId: nextBook.cheque_book_id };
    }
    
    // Fallback if no books cover it
    return { num: num, bookId: "" };
}

// 3. Initialize Drag and Drop
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('sortable-list');
    if (el) {
        new Sortable(el, {
            handle: '.drag-handle', // Restrict drag to the icon
            animation: 150,
            ghostClass: 'sortable-ghost'
        });
    }
});

// 4. Smart Auto-Fill Logic
function generateSequence() {
    let updateCheque = document.getElementById('chk_update_cheque').checked;
    let startCheque = document.getElementById('start_cheque_no').value;
    
    let updateVoucher = document.getElementById('chk_update_voucher').checked;
    let startVoucher = document.getElementById('start_voucher_no').value;
    
    let updateDate = document.getElementById('chk_update_date').checked;
    let commonDate = document.getElementById('common_date').value;
    
    let currentCheque = startCheque ? parseInt(startCheque, 10) : null;
    let currentVoucher = startVoucher ? parseInt(startVoucher, 10) : null;

    const rows = document.querySelectorAll('.cheque-row-item');
    
    rows.forEach(row => {
        // Cheque (Cross-book jumping logic)
        if (updateCheque && currentCheque !== null) {
            let chkData = getNextValidCheque(currentCheque);
            if (chkData) {
                row.querySelector('.input-cheque').value = String(chkData.num).padStart(6, '0');
                row.querySelector('.input-book-id').value = chkData.bookId;
                currentCheque = chkData.num + 1; // Increment for next row
            }
        }
        
        // Voucher
        if (updateVoucher && currentVoucher !== null) {
            row.querySelector('.input-voucher').value = currentVoucher;
            currentVoucher++;
        }
        
        // Date
        if (updateDate && commonDate !== '') {
            row.querySelector('.input-date').value = commonDate;
        }
    });

    // Notify user
    Swal.fire({
        toast: true, position: 'top-end', showConfirmButton: false, timer: 2000,
        icon: 'success', title: 'Sequence Successfully Applied'
    });
}

// 5. Save Logic via AJAX
function saveBulkData() {
    const rows = document.querySelectorAll('.cheque-row-item');
    const items = [];
    
    rows.forEach(row => {
        items.push({
            cheque_id: row.dataset.chequeId,
            voucher_id: row.dataset.voucherId,
            cheque_number: row.querySelector('.input-cheque').value.trim(),
            voucher_number: row.querySelector('.input-voucher').value.trim(),
            date: row.querySelector('.input-date').value,
            
            // Advanced Fields from Collapsible
            payee_name: row.querySelector('.input-payee-name').value.trim(),
            cheque_description: row.querySelector('.input-cheque-desc').value.trim(),
            voucher_details: row.querySelector('.input-voucher-desc').value.trim(),
            bank_id: row.querySelector('.input-bank-id').value,
            cheque_book_id: row.querySelector('.input-book-id').value,
            status: row.querySelector('.input-status').value
        });
    });

    if (items.length === 0) return;

    Swal.fire({
        title: 'Saving Database...',
        text: 'Please wait while all records are updated.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('<?= BASE_URL ?>/cheques/bulk-assign-save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: items })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', data.message, 'success').then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'An unexpected error occurred.', 'error');
    });
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>