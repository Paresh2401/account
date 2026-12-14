<!-- Requirement 4: Minimal, print-friendly accountant support page -->
<?php include __DIR__ . '/../layouts/header.php'; ?>

<style>
    .hierarchy-container { max-width: 800px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .tree-ul { list-style-type: none; padding-left: 20px; }
    .tree-ul li { margin: 8px 0; position: relative; }
    .tree-ul li::before { content: ""; position: absolute; top: 0; bottom: 0; left: -15px; border-left: 1px solid #ccc; }
    .head-node { font-weight: bold; cursor: pointer; color: #2c3e50; font-size: 1.1em; }
    .head-node:hover { color: #3498db; }
    .detail-node { color: #555; background: #f9f9f9; padding: 5px 10px; border-radius: 4px; border: 1px solid #eee; display: inline-block;}
    
    @media print {
        body { background: #fff; }
        .hierarchy-container { box-shadow: none; border: none; }
        .no-print { display: none; }
    }
</style>

<div class="hierarchy-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Chart of Accounts (Hierarchy View)</h2>
        <button onclick="window.print()" class="btn btn-secondary no-print">Print Chart</button>
    </div>

    <ul class="tree-ul" id="accountTree">
        <?php foreach($hierarchy as $head): ?>
            <li>
                <span class="head-node" onclick="toggleNode(this)">
                    <i class="fa fa-folder-open text-warning"></i> <?= htmlspecialchars($head['head_name']) ?>
                </span>
                <ul class="tree-ul nested-ul">
                    <?php if(empty($head['details'])): ?>
                        <li><span class="detail-node text-muted">No details mapped</span></li>
                    <?php else: ?>
                        <?php foreach($head['details'] as $detail): ?>
                            <li>
                                <span class="detail-node">
                                    <i class="fa fa-file-text-o text-secondary"></i> 
                                    <?= htmlspecialchars($detail['detail_name']) ?>
                                    <small class="text-muted">(Order: <?= $detail['order_no'] ?>)</small>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<script>
function toggleNode(element) {
    let nextUl = element.nextElementSibling;
    let icon = element.querySelector('i');
    if(nextUl) {
        if(nextUl.style.display === "none") {
            nextUl.style.display = "block";
            icon.classList.replace("fa-folder", "fa-folder-open");
        } else {
            nextUl.style.display = "none";
            icon.classList.replace("fa-folder-open", "fa-folder");
        }
    }
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>