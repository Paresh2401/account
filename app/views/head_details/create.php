<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="card shadow-sm">
    <div class="card-header fw-semibold bg-primary text-white">
        <i class="fa fa-plus"></i> Add Head Detail (નવી વિગત)
    </div>

    <div class="card-body">

        <!-- Gujarati Help -->
        <div class="alert alert-info">
            <strong>📌 નોંધ:</strong><br>
            • અહીં કોઈ રકમ દાખલ થતી નથી<br>
            • આ માત્ર બિલની વિગતની રચના છે<br>
            • રકમ બિલ બનાવતી વખતે દાખલ થશે
        </div>

        <form method="POST" action="<?= BASE_URL ?>/head-details/store">

            <!-- Head -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Head (સદર)</label>
                <select name="head_id" class="form-select" required>
                    <option value="">Select Head</option>
                    <?php foreach ($heads as $h): ?>
                        <option value="<?= $h['head_id'] ?>">
                            <?= htmlspecialchars($h['head_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Detail Name -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Detail Name (વિગત નામ)</label>
                <input type="text"
                       name="detail_name"
                       class="form-control"
                       required>
            </div>

            <!-- Detail Type -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Calculation Type</label>
                <select name="calculation_type" class="form-select" required>
                    <option value="MANUAL">MANUAL (User દાખલ કરશે)</option>
                    <option value="FORMULA">FORMULA (System ગણશે)</option>
                </select>
            </div>

            <div class="mb-3 p-3 bg-light border rounded">
                <label class="form-label fw-bold text-primary">Special Configuration</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="isCpfGovt" name="is_cpf_govt" value="1">
                    <label class="form-check-label" for="isCpfGovt">Is Government CPF Contribution?</label>
                </div>
                
                <div class="mt-2 d-none" id="cpfSourceDiv">
                    <label class="form-label small text-muted">Link to Employee CPF Field</label>
                    <select class="form-select form-select-sm border-primary" name="cpf_source_id" id="cpfSourceSelect">
                        <option value="">-- Select Employee CPF Field --</option>
                        <?php if(!empty($allDetails)): ?>
                            <?php foreach($allDetails as $d): ?>
                                <option value="<?= $d['detail_id'] ?>" data-head="<?= $d['head_id'] ?>">
                                    <?= htmlspecialchars($d['detail_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <div class="form-text small">This field will be hidden and auto-calculated based on rules.</div>
                </div>
            </div>

            <script>
            document.getElementById('isCpfGovt').addEventListener('change', function() {
                document.getElementById('cpfSourceDiv').classList.toggle('d-none', !this.checked);
            });
            // Filter dropdown by Head
            document.querySelector('[name="head_id"]').addEventListener('change', function() {
                const headId = this.value;
                document.querySelectorAll('#cpfSourceSelect option').forEach(opt => {
                    if(opt.value === "") return;
                    opt.hidden = (opt.dataset.head != headId);
                });
                document.getElementById('cpfSourceSelect').value = "";
            });
            </script>

            <!-- Cheque Group -->
            <div class="mb-3">
                <label class="form-label">Cheque Group</label>
                <select name="cheque_group" class="form-select" required>
                    <option value="">-- Select Group --</option>
                    <?php foreach($chequeGroups as $grp): ?>
                        <option value="<?= htmlspecialchars($grp['group_name']) ?>">
                            <?= htmlspecialchars($grp['group_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Used for combining bills into cheques (e.g. TAX, SALARY).</small>
            </div>

            <!-- Calculation Type -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Calculation Type</label>
                <select name="calculation_type" class="form-select" required>
                    <option value="MANUAL">MANUAL (User દાખલ કરશે)</option>
                    <option value="FORMULA">FORMULA (System ગણશે)</option>
                </select>
            </div>

            <!-- Active -->
            <div class="form-check mb-3">
                <input class="form-check-input"
                       type="checkbox"
                       name="is_active"
                       checked>
                <label class="form-check-label">
                    Active
                </label>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input"
                       type="checkbox"
                       name="show_in_bill_register"
                       checked>
                <label class="form-check-label fw-semibold">
                    Show this detail as a column in Bill Register?
                </label>
            </div>

            <!-- Actions -->
            <div class="text-end">
                <button class="btn btn-success">
                    <i class="fa fa-save"></i> Save
                </button>
                <a href="<?= BASE_URL ?>/head-details" class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
