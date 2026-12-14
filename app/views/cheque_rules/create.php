<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-primary"><i class="fa fa-gavel"></i> New Cheque Rule</h4>
            <a href="<?= BASE_URL ?>/cheque-rules" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-secondary">Define Automatic Cheque Logic</h6>
            </div>
            <div class="card-body p-4">
                
                <form action="<?= BASE_URL ?>/cheque-rules/store" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    
                    <div class="row g-3">
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Bill Head (Sadar)</label>
                            <select name="head_id" id="head_select" class="form-select" required>
                                <option value="">-- Select Head --</option>
                                <?php foreach($heads as $h): ?>
                                    <option value="<?= $h['head_id'] ?>"><?= htmlspecialchars($h['head_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Trigger Column (Detail)</label>
                            <select name="detail_id" id="detail_select" class="form-select" required>
                                <option value="">-- Select Head First --</option>
                                </select>
                            <div class="form-text small">Which column in the bill triggers this cheque?</div>
                        </div>

                        <div class="col-12"><hr class="text-muted opacity-25"></div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Cheque Group</label>
                            <select name="cheque_group" class="form-select bg-light" required>
                                <option value="">-- Select Group --</option>
                                <?php foreach($chequeGroups as $grp): ?>
                                    <option value="<?= htmlspecialchars($grp['group_name']) ?>">
                                        <?= htmlspecialchars($grp['group_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">Used to combine multiple bills into one cheque (e.g. TAX).</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Default Payee(s)</label>
                            <select id="payee_select" name="payee_id[]" multiple placeholder="Select Payees..." required>
                                <option value="">Select Payees...</option>
                                <?php foreach($payees as $p): ?>
                                    <option value="<?= $p['payee_id'] ?>">
                                        <?= htmlspecialchars($p['name']) ?> 
                                        <?= $p['bank_name'] ? "({$p['bank_name']})" : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">Search and select multiple payees.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-muted">Cheque Narration Template</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa fa-quote-left"></i></span>
                                <input type="text" name="narration_template" id="narrationInput" class="form-control"
                                        placeholder="e.g. CPF Deduction for {MONTH}-{YEAR}" required>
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
                            <textarea name="voucher_details" id="voucherInput" class="form-control" rows="3" placeholder="Enter default voucher details..."></textarea>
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
                                <option value="ACTUAL">Standard (Same as Bill Amount)</option>
                                <option value="CPF_OPTION_2">CPF Formula (Employee 10% + Govt 14%)</option>
                            </select>
                            <div class="form-text small">Select 'Standard' for most bills.</div>
                        </div>
						
						<div class="col-md-12">
							<label for="fund_rule" class="form-label fw-bold small text-muted">Fund Rule <span class="text-danger">*</span></label>
							<select name="fund_rule" id="fund_rule" class="form-select" required>
								<option value="">-- Select Allocation Rule --</option>
                                <optgroup label="Standard Splits">
                                    <option value="BOTH">Standard Split (80% Govt / 20% Corp)</option>
                                    <option value="GOVT">100% Government</option>
                                    <option value="CORP">100% Corporation</option>
                                </optgroup>
                                <optgroup label="Specific Funds (100%)">
                                    <?php 
                                    // Fetch funds dynamically if not passed to view, or assume $funds is available. 
                                    // Ideally passed from Controller. If not, we can rely on standard names if needed, 
                                    // but here we will assume the Controller passes 'funds' or we use a helper.
                                    // For now, I will add LIC manually as requested + generic logic pattern
                                    ?>
                                    <option value="LIC">LIC Fund</option>
                                    </optgroup>
							</select>
							<small class="text-muted">Select 'Standard Split' or a specific Fund for 100% allocation.</small>
						</div>

                        <div class="col-12"><hr class="text-muted opacity-25"></div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted">Priority</label>
                            <input type="number" name="priority" class="form-control" value="1">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted">Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>

                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa fa-save"></i> Save Rule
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
        create: false,
        sortField: { field: "text", direction: "asc" }
    });
	
    const allDetails = <?= json_encode($details ?? []) ?>; // Pass all details if available, or fetch via AJAX
    
    document.getElementById('head_select').addEventListener('change', function() {
        const headId = this.value;
        const detailSelect = document.getElementById('detail_select');
        detailSelect.innerHTML = '<option value="">-- Select Detail --</option>';
        
        // Filter logic if allDetails contains everything, OR use AJAX here
        // Assuming $details contains ALL details for simplicity:
        allDetails.forEach(d => {
            if(d.head_id == headId) {
                const opt = document.createElement('option');
                opt.value = d.detail_id;
                opt.textContent = d.detail_name;
                detailSelect.appendChild(opt);
            }
        });
    });
</script>

<script>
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