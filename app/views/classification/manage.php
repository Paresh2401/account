<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 text-primary fw-bold"><i class="fa fa-sitemap"></i> Map Items to Document</h4>
        <div class="text-muted mt-1">
            Editing: <strong class="text-dark"><?= htmlspecialchars($classification['name']) ?></strong>
        </div>
    </div>
    <a href="<?= BASE_URL ?>/classifications" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fa fa-arrow-left"></i> Back
    </a>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <ul class="nav nav-tabs mb-3" id="mappingTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="single-tab" data-bs-toggle="tab" data-bs-target="#single" type="button" role="tab">Single</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="combined-tab" data-bs-toggle="tab" data-bs-target="#combined" type="button" role="tab">Combined Sum</button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="single" role="tabpanel">
                <div class="card shadow-sm border-primary">
                    <div class="card-header bg-primary text-white fw-bold">
                        <i class="fa fa-plus"></i> Add Single Mapping
                    </div>
                    <div class="card-body bg-light">
                        <form action="<?= BASE_URL ?>/classifications/add-item" method="POST">
                    <input type="hidden" name="classification_document_id" value="<?= $classification['id'] ?>">
                    
                    <div class="mb-3">
                        <label class="fw-bold form-label">1. Select Head <span class="text-danger">*</span></label>
                        <select name="head_id" id="headSelect" class="form-select border-primary" required>
                            <option value="">-- Choose Head --</option>
                            <?php foreach($heads as $h): ?>
                                <option value="<?= $h['head_id'] ?>"><?= htmlspecialchars($h['head_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="fw-bold form-label">2. Select Detail (Optional)</label>
                        <select name="head_detail_id" id="detailSelect" class="form-select">
                            <option value="">-- All Details in this Head --</option>
                        </select>
                        <div class="form-text text-muted"><i class="fa fa-info-circle"></i> Leave empty to group all details from the selected head together in the report.</div>
                    </div>

                   <button type="submit" class="btn btn-primary w-100 shadow-sm"><i class="fa fa-link"></i> Map to Document</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="tab-pane fade" id="combined" role="tabpanel">
                <div class="card shadow-sm border-success">
                    <div class="card-header bg-success text-white fw-bold">
                        <i class="fa fa-plus-circle"></i> Add Combined Sum Mapping
                    </div>
                    <div class="card-body bg-light">
                        <form action="<?= BASE_URL ?>/classifications/add-combined-item" method="POST" id="combinedForm">
                            <input type="hidden" name="classification_document_id" value="<?= $classification['id'] ?>">
                            
                            <div class="mb-3">
                                <label class="fw-bold form-label">1. Select Multiple Details <span class="text-danger">*</span></label>
                                
                                <input type="text" id="detailSearch" class="form-control mb-2 border-success shadow-sm" placeholder="Search by Head or Detail name...">
                                
                                <div class="border border-success rounded p-2 bg-white shadow-sm" style="height: 220px; overflow-y: auto;">
                                    <?php foreach($allDetails as $d): ?>
                                        <div class="form-check border-bottom pb-1 mb-1 detail-item">
                                            <input class="form-check-input detail-checkbox border-secondary" type="checkbox" name="detail_ids[]" value="<?= $d['detail_id'] ?>" id="chk_<?= $d['detail_id'] ?>">
                                            <label class="form-check-label d-block text-dark" for="chk_<?= $d['detail_id'] ?>" style="cursor: pointer;">
                                                <span class="badge bg-light text-secondary border me-1"><?= htmlspecialchars($d['head_name']) ?></span> 
                                                <?= htmlspecialchars($d['detail_name']) ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-text text-danger d-none mt-1 fw-bold" id="checkboxError">
                                    <i class="fa fa-exclamation-triangle"></i> Please check at least one detail.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="fw-bold form-label">2. Custom Column Name <span class="text-danger">*</span></label>
                                <input type="text" name="custom_name" class="form-control border-success" placeholder="e.g. Total GPF" required>
                                <div class="form-text">This name will appear as the column header in the report.</div>
                            </div>

                            <button type="submit" class="btn btn-success w-100 shadow-sm"><i class="fa fa-link"></i> Map Combined Group</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom fw-bold text-secondary">
                Currently Mapped Items
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Head Name</th>
                            <th>Detail Name</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                   <tbody id="mappingTableBody">
                        <?php if(empty($mappedItems)): ?>
                            <tr><td colspan="3" class="text-center py-5 text-muted"><i class="fa fa-folder-open mb-2 fs-4"></i><br>No items mapped yet.</td></tr>
                        <?php else: ?>
                            <?php foreach($mappedItems as $item): ?>
                            <tr data-id="<?= $item['id'] ?>">
                                <?php if($item['custom_name']): ?>
                                    <td class="ps-4 fw-bold text-dark">Combined: <?= htmlspecialchars($item['custom_name']) ?></td>
                                    <td><span class="badge bg-primary shadow-sm px-2 py-1"><i class="fa fa-layer-group"></i> Multiple Details</span> <small class="text-muted">(IDs: <?= htmlspecialchars($item['head_detail_id']) ?>)</small></td>
                                <?php else: ?>
                                    <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($item['head_name']) ?></td>
                                    <td>
                                        <?php if($item['head_detail_id']): ?>
                                        <span class="badge bg-info text-dark shadow-sm px-2 py-1"><i class="fa fa-tag"></i> <?= htmlspecialchars($item['detail_name']) ?></span>
                                    <?php else: ?>
                                            <span class="badge bg-secondary shadow-sm px-2 py-1"><i class="fa fa-layer-group"></i> ENTIRE HEAD</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="text-end pe-4">
                                    <button type="button" class="btn btn-sm btn-light border shadow-sm move-up" title="Move Up" onclick="moveRow(this, 'up')"><i class="fa fa-arrow-up text-secondary"></i></button>
                                    <button type="button" class="btn btn-sm btn-light border shadow-sm move-down" title="Move Down" onclick="moveRow(this, 'down')"><i class="fa fa-arrow-down text-secondary"></i></button>
                                    <a href="<?= BASE_URL ?>/classifications/remove-item/<?= $item['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger ms-2"
                                       title="Remove mapping"
                                       onclick="return confirm('Are you sure you want to remove this mapping?')">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('headSelect').addEventListener('change', function() {
    const headId = this.value;
    const detailSelect = document.getElementById('detailSelect');
    
    // Reset dropdown
    detailSelect.innerHTML = '<option value="">-- All Details in this Head --</option>';
    
    if(!headId) return;

    // Fetch details for selected head via AJAX
    fetch('<?= BASE_URL ?>/classifications/get-head-details?head_id=' + headId)
        .then(response => response.json())
        .then(data => {
            if(data.length > 0) {
                data.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.detail_id;
                    opt.textContent = d.detail_name;
                    detailSelect.appendChild(opt);
                });
            }
        })
        .catch(err => console.error('Error fetching details:', err));
});

// --- NEW SCRIPT FOR CHECKBOX SEARCH AND VALIDATION ---
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('detailSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let items = document.querySelectorAll('.detail-item');
            
            items.forEach(function(item) {
                let text = item.textContent.toLowerCase();
                item.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }

    const combinedForm = document.getElementById('combinedForm');
    if (combinedForm) {
        combinedForm.addEventListener('submit', function(e) {
            let checkedCount = document.querySelectorAll('.detail-checkbox:checked').length;
            if (checkedCount === 0) {
                e.preventDefault();
                document.getElementById('checkboxError').classList.remove('d-none');
            } else {
                document.getElementById('checkboxError').classList.add('d-none');
            }
        });
    }
});

// --- SCRIPT FOR REORDERING ---

function moveRow(btn, direction) {
    let row = btn.closest('tr');
    let moved = false;

    if (direction === 'up' && row.previousElementSibling) {
        row.parentNode.insertBefore(row, row.previousElementSibling);
        moved = true;
    } else if (direction === 'down' && row.nextElementSibling) {
        row.parentNode.insertBefore(row.nextElementSibling, row);
        moved = true;
    }

    if (moved) {
        saveOrder();
    }
}

function saveOrder() {
    let params = new URLSearchParams();
    let hasItems = false;
    
    document.querySelectorAll('#mappingTableBody tr').forEach((row, index) => {
        if(row.dataset.id) {
            params.append('order[' + index + ']', row.dataset.id);
            hasItems = true;
        }
    });

    if (!hasItems) return;

    fetch('<?= BASE_URL ?>/classifications/update-order', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params.toString()
    })
    .then(res => res.text())
    .then(text => {
        try {
            let response = JSON.parse(text);
            if (!response.success) {
                showToast('<i class="fa fa-times-circle"></i> Save failed: ' + response.message, 'danger');
            } else {
                showToast('<i class="fa fa-check-circle"></i> Order updated successfully!', 'success');
            }
        } catch(e) {
            console.error("SERVER RETURNED HTML INSTEAD OF JSON! Here is the response:");
            console.error(text); 
            showToast('<i class="fa fa-exclamation-triangle"></i> Server Error. Check Console.', 'danger');
        }
    })
    .catch(err => {
        console.error("Fetch request failed:", err);
        showToast('<i class="fa fa-wifi"></i> Network error while saving.', 'danger');
    });
}

// --- REQUIRED HELPER FOR NOTIFICATIONS ---
function showToast(message, type) {
    let toastContainer = document.getElementById('dynamic-toast-container');
    
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'dynamic-toast-container';
        toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        toastContainer.style.zIndex = '1055';
        document.body.appendChild(toastContainer);
    }

    let toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center text-white bg-${type} border-0 show shadow-lg`;
    toastEl.setAttribute('role', 'alert');
    
    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body fw-bold">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" onclick="this.closest('.toast').remove()"></button>
        </div>
    `;
    
    toastContainer.appendChild(toastEl);

    setTimeout(() => {
        if (toastEl.parentNode) {
            toastEl.classList.remove('show');
            setTimeout(() => toastEl.remove(), 200); 
        }
    }, 2500);
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>