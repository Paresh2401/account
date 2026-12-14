<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-primary"><i class="fa fa-edit"></i> Edit Rule</h4>
            <a href="<?= BASE_URL ?>/cheque-rules" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-secondary">Update Cheque Logic #<?= $rule['rule_id'] ?></h6>
            </div>
            <div class="card-body p-4">
                
                <!-- FIX 1: Removed the ID from the action URL so it matches your index.php route perfectly -->
                <form action="<?= BASE_URL ?>/cheque-rules/update" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    
                    <!-- FIX 2: Added the hidden rule_id field so the controller knows what to update -->
                    <input type="hidden" name="rule_id" value="<?= $rule['rule_id'] ?>">
                    
                    <div class="row g-3">
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Bill Head</label>
                            <select class="form-select bg-light" disabled>
                                <?php foreach($heads as $h): ?>
                                    <option <?= ($h['head_id'] == $rule['head_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($h['head_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="head_id" value="<?= $rule['head_id'] ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Trigger Column</label>
                            <select name="detail_id" class="form-select bg-light" readonly style="pointer-events: none;">
                                <?php foreach($details as $d): ?>
                                    <option value="<?= $d['detail_id'] ?>" <?= ($d['detail_id'] == $rule['detail_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['detail_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small text-warning"><i class="fa fa-lock"></i> Cannot change trigger column for safety.</div>
                        </div>

                        <div class="col-12"><hr class="text-muted opacity-25"></div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Cheque Group</label>
                            <select name="cheque_group" class="form-select" required>
                                <option value="">-- Select Group --</option>
                                <?php foreach($chequeGroups as $grp): ?>
                                    <option value="<?= htmlspecialchars($grp['group_name']) ?>" 
                                        <?= ($rule['cheque_group'] === $grp['group_name']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($grp['group_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Default Payee(s)</label>
                            <select id="payee_select" name="payee_id[]" multiple placeholder="Select Payees..." required>
                                <option value="">Select Payees...</option>
                                <?php 
                                    $selectedIds = explode(',', $rule['payee_id'] ?? '');
                                    foreach($payees as $p): 
                                ?>
                                    <option value="<?= $p['payee_id'] ?>" 
                                        <?= in_array($p['payee_id'], $selectedIds) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['name']) ?>
                                        <?= $p['bank_name'] ? "({$p['bank_name']})" : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-muted">Cheque Narration Template</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa fa-quote-left"></i></span>
                                <input type="text" name="narration_template" id="narrationInput" class="form-control"
                                        value="<?= htmlspecialchars($rule['narration_template']) ?>" required>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted me-2">Click to insert:</small>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{PREV_MONTH_GUJ}')">
                                    <i class="fa fa-plus-circle text-primary"></i> Prev Month (Guj)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{MONTH_GUJ}')">
                                    <i class="fa fa-plus-circle text-primary"></i> Month (Guj)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{MONTH}')">
                                    <i class="fa fa-plus-circle text-primary"></i> Month (Eng)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{YEAR}')">
                                    <i class="fa fa-plus-circle text-primary"></i> Year
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal" onclick="insertTag('{BILL_NO}')">
                                    <i class="fa fa-plus-circle text-primary"></i> Bill No
                                </button>
                            </div>
                        </div>
                        <div class="col-12 mt-2">
                            <label class="form-label fw-bold small text-muted">Voucher Details Template</label>
                            <textarea name="voucher_details" id="voucherInput" class="form-control" rows="3"><?= htmlspecialchars($rule['voucher_details'] ?? '') ?></textarea>
                            <div class="mt-2">
                                <small class="text-muted me-2">Click to insert:</small>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{PREV_MONTH_GUJ}', 'voucherInput')">
                                    <i class="fa fa-plus-circle text-primary"></i> Prev Month (Guj)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{MONTH_GUJ}', 'voucherInput')">
                                    <i class="fa fa-plus-circle text-primary"></i> Month (Guj)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{MONTH}', 'voucherInput')">
                                    <i class="fa fa-plus-circle text-primary"></i> Month (Eng)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal me-1" onclick="insertTag('{YEAR}', 'voucherInput')">
                                    <i class="fa fa-plus-circle text-primary"></i> Year
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary badge rounded-pill text-dark fw-normal" onclick="insertTag('{BILL_NO}', 'voucherInput')">
                                    <i class="fa fa-plus-circle text-primary"></i> Bill No
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Amount Calculation</label>
                            <select name="amount_formula" class="form-select" required>
                                <option value="ACTUAL" <?= ($rule['amount_formula'] == 'ACTUAL') ? 'selected' : '' ?>>
                                    Standard (Same as Bill Amount)
                                </option>
                                <option value="CPF_OPTION_2" <?= ($rule['amount_formula'] == 'CPF_OPTION_2') ? 'selected' : '' ?>>
                                    CPF Formula (Employee 10% + Govt 14%)
                                </option>
                            </select>
                        </div>

                        <!-- FIX 3: Added the missing Fund Rule Dropdown -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Fund Rule</label>
                            <select name="fund_rule" class="form-select" required>
                                <option value="">-- Select Fund Rule --</option>
                                <option value="GOVT" <?= ($rule['fund_rule'] == 'GOVT') ? 'selected' : '' ?>>GOVT</option>
                                <option value="CORP" <?= ($rule['fund_rule'] == 'CORP') ? 'selected' : '' ?>>CORP</option>
                                <option value="BOTH" <?= ($rule['fund_rule'] == 'BOTH') ? 'selected' : '' ?>>BOTH</option>
                                <option value="NONE" <?= ($rule['fund_rule'] == 'NONE') ? 'selected' : '' ?>>NONE</option>
                            </select>
                        </div>

                        <div class="col-12"><hr class="text-muted opacity-25"></div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted">Priority</label>
                            <input type="number" name="priority" class="form-control" value="<?= $rule['priority'] ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted">Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1" <?= ($rule['is_active'] == 1) ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= ($rule['is_active'] == 0) ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa fa-save"></i> Update Rule
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
	new TomSelect('#payee_select', {
        plugins: ['remove_button'],
        maxItems: 10,
        create: false
    });
	
    function insertTag(tag, targetId = 'narrationInput') {
        const input = document.getElementById(targetId);
        const start = input.selectionStart;
        const end = input.selectionEnd;
        const text = input.value;
        
        // Insert tag at cursor position
        input.value = text.substring(0, start) + tag + text.substring(end);
        
        // Move cursor to after the inserted tag
        input.focus();
        input.selectionStart = input.selectionEnd = start + tag.length;
    }
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>