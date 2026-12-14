<?php
/**
 * Developer Note
 * Page Name: formula.php
 * Folder: acc/app/views/head_details/
 */
require_once __DIR__ . '/../layouts/header.php'; 

$existingRule = !empty($detail['calculation_rule']) ? json_decode($detail['calculation_rule'], true) : [];
$expressionVal = $existingRule['expression'] ?? '';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-light fw-bold">
                    <i class="fa fa-list"></i> Available Fields
                </div>
                <div class="card-body p-2" style="max-height: 400px; overflow-y: auto;">
                    <p class="text-muted small mb-2">Click to add to formula:</p>
                    <div class="list-group">
                        <?php if(empty($variables)): ?>
                            <div class="text-center text-muted py-3">No other fields found in this Head.</div>
                        <?php else: ?>
                            <?php foreach ($variables as $var): ?>
                                <button type="button" 
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                        onclick="insertToken('<?= $var['detail_id'] ?>', '<?= addslashes($var['detail_name']) ?>')">
                                    <span><?= htmlspecialchars($var['detail_name']) ?></span>
                                    <span class="badge bg-secondary rounded-pill">ID: <?= $var['detail_id'] ?></span>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-calculator"></i> Formula Editor</h5>
                    <span class="badge bg-light text-primary">Target: <?= htmlspecialchars($detail['detail_name']) ?></span>
                </div>
                
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/head-details/saveFormula/<?= $detail['detail_id'] ?>" method="POST">
                        
                        <div class="alert alert-info py-2 small">
                            <i class="fa fa-info-circle"></i> This field will be <strong>Read Only</strong> and auto-calculated based on the expression below.
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-success">Mathematical Expression</label>
                            <div class="input-group">
                                <textarea name="expression" id="exprInput" class="form-control text-monospace fs-5" rows="4" placeholder="e.g., {5} + {12}"><?= htmlspecialchars($expressionVal) ?></textarea>
                            </div>
                            <small class="form-text text-muted mt-2">
                                Use <code>{ID}</code> to reference fields. Supported: <code>+</code> <code>-</code> <code>*</code> <code>/</code> <code>( )</code>.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="small text-muted fw-bold">Quick Operators:</label>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText('+')">+</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText('-')">-</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText('*')">*</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText('/')">/</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText('(')">(</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="insertText(')')">)</button>
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-danger" onclick="document.getElementById('exprInput').value='';">
                                <i class="fa fa-trash"></i> Clear Rule
                            </button>
                            <button type="submit" class="btn btn-success px-4">
                                <i class="fa fa-save"></i> Save Formula
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function insertToken(id, name) {
    const field = document.getElementById('exprInput');
    const token = `{${id}}`; 
    
    if (field.selectionStart || field.selectionStart == '0') {
        var startPos = field.selectionStart;
        var endPos = field.selectionEnd;
        field.value = field.value.substring(0, startPos)
            + token
            + field.value.substring(endPos, field.value.length);
        field.focus();
        field.selectionStart = startPos + token.length;
        field.selectionEnd = startPos + token.length;
    } else {
        field.value += token;
    }
}

function insertText(text) {
    const field = document.getElementById('exprInput');
    field.value += ' ' + text + ' ';
    field.focus();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>