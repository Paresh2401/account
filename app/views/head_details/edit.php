<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-pen-to-square"></i> Edit Head Detail</h4>
        <p class="text-muted mb-0 small">Update configuration for bill calculation.</p>
    </div>
    <a href="<?= BASE_URL ?>/head-details" class="btn btn-outline-secondary btn-sm">
        <i class="fa fa-arrow-left"></i> Back to List
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <span class="fw-bold text-dark">Configuration Form</span>
            </div>
            
            <div class="card-body p-4">
                
                <div class="alert alert-warning border-0 bg-warning bg-opacity-10 d-flex align-items-center">
                    <i class="fa fa-triangle-exclamation text-warning me-2 fa-lg"></i>
                    <small>
                        <strong>Note:</strong> Changes here will affect new bills. Existing finalized bills will remain unchanged.
                    </small>
                </div>

                <form method="POST" action="<?= BASE_URL ?>/head-details/update">
                    <input type="hidden" name="detail_id" value="<?= $detail['detail_id'] ?>">

                    <div class="row g-3">
                        
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Head (સદર)</label>
                            <select name="head_id" class="form-select" required>
                                <?php foreach ($heads as $h): ?>
                                    <option value="<?= $h['head_id'] ?>" <?= $h['head_id'] == $detail['head_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($h['head_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Detail Name</label>
                            <input type="text" name="detail_name" class="form-control" 
                                   value="<?= htmlspecialchars($detail['detail_name']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="detail_type" class="form-select" required>
                                <option value="INCOME" <?= $detail['detail_type'] === 'INCOME' ? 'selected' : '' ?>>INCOME (Credit)</option>
                                <option value="DEDUCTION" <?= $detail['detail_type'] === 'DEDUCTION' ? 'selected' : '' ?>>DEDUCTION (Debit)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Cheque Group</label>
                            <select name="cheque_group" class="form-select" required>
                                <option value="">-- Select Group --</option>
                                <?php foreach($chequeGroups as $grp): ?>
                                    <option value="<?= htmlspecialchars($grp['group_name']) ?>" 
                                        <?= ($detail['cheque_group'] === $grp['group_name']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($grp['group_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Calculation Method</label>
                            <select name="calculation_type" class="form-select" required>
                                <option value="MANUAL" <?= $detail['calculation_type'] === 'MANUAL' ? 'selected' : '' ?>>MANUAL (User Input)</option>
                                <option value="FORMULA" <?= $detail['calculation_type'] === 'FORMULA' ? 'selected' : '' ?>>FORMULA (Auto Calc)</option>
                            </select>
                        </div>

                        <?php
                            $rule = json_decode($detail['calculation_rule'] ?? '{}', true);
                            $isCpf = (isset($rule['type']) && $rule['type'] === 'CPF_GOVT');
                            $sourceId = $isCpf ? $rule['source_detail_id'] : '';
                        ?>

                        <div class="col-12">
                            <div class="p-3 bg-light border rounded">
                                <label class="form-label fw-bold text-primary">Special Configuration</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="isCpfGovt" name="is_cpf_govt" value="1" <?= $isCpf ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="isCpfGovt">Is Government CPF Contribution?</label>
                                </div>
                                
                                <div class="mt-2 <?= $isCpf ? '' : 'd-none' ?>" id="cpfSourceDiv">
                                    <label class="form-label small text-muted">Link to Employee CPF Field</label>
                                    <select class="form-select form-select-sm border-primary" name="cpf_source_id">
                                        <option value="">-- Select Employee CPF Field --</option>
                                        <?php foreach($siblings as $sib): ?>
                                            <?php if($sib['detail_id'] == $detail['detail_id']) continue; ?>
                                            <option value="<?= $sib['detail_id'] ?>" <?= $sourceId == $sib['detail_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($sib['detail_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <script>
                        document.getElementById('isCpfGovt').addEventListener('change', function() {
                            document.getElementById('cpfSourceDiv').classList.toggle('d-none', !this.checked);
                        });
                        </script>

                        <div class="col-12 mt-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= $detail['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="isActive">Status Active</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="show_in_bill_register" id="showInBillRegister" <?= (!isset($detail['show_in_bill_register']) || $detail['show_in_bill_register'] == 1) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold text-primary" for="showInBillRegister">Show in Bill Register Column</label>
                            </div>
                        </div>

                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/head-details" class="btn btn-light px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa fa-save"></i> Update Detail
                        </button>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>