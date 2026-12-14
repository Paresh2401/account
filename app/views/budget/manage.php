<?php require __DIR__ . '/../layouts/header.php'; ?>

<!-- Include TomSelect for beautiful Multi-select mapping -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 text-primary fw-bold"><i class="fa fa-sitemap"></i> Customise Budget Structure</h4>
        <div class="text-muted mt-1">Budget: <strong class="text-dark"><?= htmlspecialchars($budget['title']) ?></strong></div>
    </div>
    <a href="<?= BASE_URL ?>/budgets/worksheet/<?= $budget['id'] ?>" class="btn btn-success shadow-sm fw-bold">
        <i class="fa fa-table"></i> Open Worksheet
    </a>
</div>

<div class="row">
    <!-- Left: Create Heads -->
    <div class="col-md-4">
        <div class="card shadow-sm border-primary mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="fa fa-plus"></i> Step 1: Add Blank Head
            </div>
            <div class="card-body bg-light">
                <form action="<?= BASE_URL ?>/budgets/store_head" method="POST">
                    <input type="hidden" name="budget_id" value="<?= $budget['id'] ?>">
                    <div class="mb-3">
                        <label class="fw-bold form-label">Head Name <span class="text-danger">*</span></label>
                        <input type="text" name="head_name" class="form-control border-primary" required placeholder="e.g. સામાન્ય કારભાર">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 1</label>
                        <input type="text" name="detail_1" class="form-control form-control-sm" placeholder="e.g. ૧-અ-ગ્રાન્ટેબલ ખર્ચ">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 2</label>
                        <input type="text" name="detail_2" class="form-control form-control-sm" placeholder="e.g. સરકારશ્રી તરફથી મંજુર થયેલ...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 3</label>
                        <input type="text" name="detail_3" class="form-control form-control-sm" placeholder="e.g. ૧-નિરીક્ષક ૦-હેડકલાર્ક...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Order Number</label>
                        <input type="number" name="order_no" class="form-control form-control-sm" value="0">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 shadow-sm"><i class="fa fa-plus-circle"></i> Create Head</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Manage Rows under Heads -->
    <div class="col-md-8">
        <?php if(empty($heads)): ?>
            <div class="alert alert-info border-0 text-center py-4 shadow-sm">
                <i class="fa fa-info-circle fa-2x mb-2"></i><br>No heads created yet. Please create a head first.
            </div>
        <?php else: ?>
            <?php foreach($heads as $h): ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <div>
                            <h5 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($h['head_name']) ?></h5>
                            <small class="text-muted d-block">
                                <?= htmlspecialchars($h['detail_1'] . ' | ' . $h['detail_2'] . ' | ' . $h['detail_3']) ?>
                            </small>
                        </div>
                        <div>
                            <button class="btn btn-sm btn-outline-primary me-2" onclick="editHeadModal(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['head_name'])) ?>', '<?= htmlspecialchars(addslashes($h['detail_1'])) ?>', '<?= htmlspecialchars(addslashes($h['detail_2'])) ?>', '<?= htmlspecialchars(addslashes($h['detail_3'])) ?>', <?= $h['order_no'] ?>)">
                                <i class="fa fa-edit"></i> Edit Head
                            </button>
                            <button class="btn btn-sm btn-dark fw-bold" onclick="openItemModal(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['head_name'])) ?>')">
                                <i class="fa fa-plus"></i> Add Row
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">Row Name</th>
                                    <th>Linked System Data</th>
                                    <th width="80" class="text-center">Order</th>
                                    <th width="80" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                    $items = $this->budgetModel->getItems($h['id']);
                                    if(empty($items)): 
                                ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">No rows added to this head.</td></tr>
                                <?php else: ?>
                                    <?php foreach($items as $item): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold text-dark"><?= htmlspecialchars($item['item_name']) ?></td>
                                            <td><span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa fa-link"></i> Mapped directly to Bills</span></td>
                                            <td class="text-center text-muted"><?= $item['order_no'] ?></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-light border shadow-sm" onclick="editItemModal(<?= $item['id'] ?>, <?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($item['item_name'])) ?>', <?= $item['order_no'] ?>)">
                                                    <i class="fa fa-pen text-primary"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for Adding/Editing Items to Head -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?= BASE_URL ?>/budgets/store_item" method="POST" id="combinedForm">
            <input type="hidden" name="budget_id" value="<?= $budget['id'] ?>">
            <input type="hidden" name="head_id" id="modalHeadId">
            <input type="hidden" name="item_id" id="modalItemId">
            
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="modalActionTitle"><i class="fa fa-plus-circle"></i> Add Row to: <span id="modalHeadName" class="text-warning"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Row Name (e.g. પગાર, ઘરભાડું) <span class="text-danger">*</span></label>
                        <input type="text" name="item_name" id="modalItemName" class="form-control fw-bold border-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold form-label">Select Multiple Details to Sum (Optional)</label>
                        
                        <input type="text" id="detailSearch" class="form-control mb-2 border-primary shadow-sm" placeholder="Search by Head or Detail name...">
                        
                        <div class="border border-primary rounded p-2 bg-white shadow-sm" style="height: 250px; overflow-y: auto;">
                            <?php foreach($allDetails as $d): ?>
                                <div class="form-check border-bottom pb-1 mb-1 detail-item">
                                    <input class="form-check-input detail-checkbox border-secondary" type="checkbox" name="detail_ids[]" value="<?= $d['head_id'] ?>_<?= $d['detail_id'] ?>" id="chk_<?= $d['head_id'] ?>_<?= $d['detail_id'] ?>">
                                    <label class="form-check-label d-block text-dark" for="chk_<?= $d['head_id'] ?>_<?= $d['detail_id'] ?>" style="cursor: pointer;">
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
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">Order No</label>
                        <input type="number" name="order_no" id="modalItemOrder" class="form-control w-25" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-dark px-4"><i class="fa fa-save"></i> Save Row</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal for Editing Head -->
<div class="modal fade" id="editHeadModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= BASE_URL ?>/budgets/update_head" method="POST">
            <input type="hidden" name="budget_id" value="<?= $budget['id'] ?>">
            <input type="hidden" name="head_id" id="editHeadId">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fa fa-edit"></i> Edit Head</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="mb-3">
                        <label class="fw-bold form-label">Head Name <span class="text-danger">*</span></label>
                        <input type="text" name="head_name" id="editHeadName" class="form-control border-primary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 1</label>
                        <input type="text" name="detail_1" id="editHeadD1" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 2</label>
                        <input type="text" name="detail_2" id="editHeadD2" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Detail Line 3</label>
                        <input type="text" name="detail_3" id="editHeadD3" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Order Number</label>
                        <input type="number" name="order_no" id="editHeadOrder" class="form-control form-control-sm" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save"></i> Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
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
            // Removed the restriction blocking submission when 0 checkboxes are selected,
            // allowing blank rows to be created successfully with 0 values.
            combinedForm.addEventListener('submit', function(e) {
                document.getElementById('checkboxError').classList.add('d-none');
            });
        }
    });

    function openItemModal(headId, headName) {
        document.getElementById('combinedForm').action = "<?= BASE_URL ?>/budgets/store_item";
        document.getElementById('modalActionTitle').innerHTML = `<i class="fa fa-plus-circle"></i> Add Row to: <span class="text-warning">${headName}</span>`;
        document.getElementById('modalHeadId').value = headId;
        document.getElementById('modalItemId').value = '';
        document.getElementById('modalItemName').value = '';
        document.getElementById('modalItemOrder').value = '0';
        
        document.querySelectorAll('.detail-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('detailSearch').value = '';
        document.getElementById('detailSearch').dispatchEvent(new Event('keyup'));

        new bootstrap.Modal(document.getElementById('addItemModal')).show();
    }

    function editItemModal(itemId, headId, itemName, orderNo) {
        document.getElementById('combinedForm').action = "<?= BASE_URL ?>/budgets/update_item";
        document.getElementById('modalActionTitle').innerHTML = `<i class="fa fa-pen"></i> Edit Row`;
        document.getElementById('modalHeadId').value = headId;
        document.getElementById('modalItemId').value = itemId;
        document.getElementById('modalItemName').value = itemName;
        document.getElementById('modalItemOrder').value = orderNo;
        
        document.querySelectorAll('.detail-checkbox').forEach(cb => cb.checked = false);
        
        // Fetch existing mappings to check the boxes
        fetch('<?= BASE_URL ?>/budgets/get_item_data?item_id=' + itemId)
            .then(res => res.json())
            .then(data => {
                data.forEach(mapping => {
                    let checkboxId = 'chk_' + mapping.head_id + '_' + (mapping.detail_id || '');
                    let cb = document.getElementById(checkboxId);
                    if(cb) cb.checked = true;
                });
                new bootstrap.Modal(document.getElementById('addItemModal')).show();
            });
    }

    function editHeadModal(id, name, d1, d2, d3, order) {
        document.getElementById('editHeadId').value = id;
        document.getElementById('editHeadName').value = name;
        document.getElementById('editHeadD1').value = d1;
        document.getElementById('editHeadD2').value = d2;
        document.getElementById('editHeadD3').value = d3;
        document.getElementById('editHeadOrder').value = order;
        
        new bootstrap.Modal(document.getElementById('editHeadModal')).show();
    }
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>