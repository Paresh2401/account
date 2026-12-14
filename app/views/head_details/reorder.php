<?php
/**
 * Developer Note
 * Page Name: reorder.php
 * Folder: acc/app/views/head_details/
 */
require_once __DIR__ . '/../layouts/header.php'; 
?>
<!-- Include SortableJS for Drag & Drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<div class="container-fluid mt-4">
    <div class="card shadow-sm max-w-800 mx-auto">
        <div class="card-header bg-info text-white d-flex justify-content-between">
            <h5 class="mb-0"><i class="fa fa-sort"></i> Reorder Head Details</h5>
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/head_details" class="btn btn-sm btn-light">Back to List</a>
        </div>
        <div class="card-body">
            
            <!-- Head Selector -->
            <form method="GET" class="mb-4 bg-light p-3 rounded border">
                <div class="row align-items-end">
                    <div class="col-md-9">
                        <label class="font-weight-bold">Select Head to Reorder</label>
                        <select name="head_id" class="form-control select2" onchange="this.form.submit()">
                            <option value="">-- Choose Head --</option>
                            <?php foreach ($heads as $h): ?>
                                <option value="<?= $h['head_id'] ?>" <?= ($selectedHeadId == $h['head_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($h['head_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>

            <!-- Draggable List -->
            <?php if ($selectedHeadId): ?>
                <?php if (empty($details)): ?>
                    <div class="alert alert-warning">No details mapped to this head.</div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Drag and drop the rows below to adjust their order. Changes save automatically!
                    </div>
                    
                    <ul class="list-group" id="sortable-list">
                        <?php foreach ($details as $index => $detail): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-white cursor-move" data-id="<?= $detail['detail_id'] ?>">
                                <div>
                                    <i class="fa fa-bars text-muted mr-3 handle"></i>
                                    <span class="font-weight-bold order-badge badge badge-dark mr-2"><?= $index + 1 ?></span>
                                    <?= htmlspecialchars($detail['detail_name']) ?>
                                </div>
                                <small class="text-muted">ID: <?= $detail['detail_id'] ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .cursor-move { cursor: grab; }
    .cursor-move:active { cursor: grabbing; background-color: #f8f9fa !important; }
    .sortable-ghost { opacity: 0.4; background-color: #d1ecf1 !important; border: 2px dashed #0c5460; }
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const list = document.getElementById('sortable-list');
    if (!list) return;

    new Sortable(list, {
        animation: 150,
        handle: '.cursor-move',
        ghostClass: 'sortable-ghost',
        onEnd: function () {
            let orderMappings = [];
            let items = list.querySelectorAll('li[data-id]');
            
            items.forEach((item, index) => {
                let newOrder = index + 1;
                item.querySelector('.order-badge').innerText = newOrder; // Update UI badge visually
                
                orderMappings.push({
                    detail_id: item.getAttribute('data-id'),
                    order_no: newOrder
                });
            });

            // Save to database
            fetch('<?= defined('BASE_URL') ? BASE_URL : '' ?>/head_details/updateOrder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orders: orderMappings })
            })
            .then(res => res.json())
            .then(data => {
                if(!data.success) {
                    alert('Error saving order! Please refresh the page.');
                }
            })
            .catch(error => console.error('Error:', error));
        }
    });
});
</script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>