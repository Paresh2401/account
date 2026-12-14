<?php require __DIR__ . '/../../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-success text-white fw-bold">
                <i class="fa fa-list-ul"></i> Head Detail Wise Ledger
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>/reports/detail-wise-ledger/generate" method="POST" target="_blank">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Financial Year</label>
                        <select name="financial_year_id" class="form-select" required>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['financial_year_id'] ?>" <?= $y['status'] === 'ACTIVE' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($y['year_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Head (સદર)</label>
                        <select id="head_select" class="form-select" placeholder="Search Head...">
                            <option value="">Select Head...</option>
                            <?php foreach ($heads as $h): ?>
                                <option value="<?= $h['head_id'] ?>">
                                    <?= htmlspecialchars($h['head_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Select Head Detail (પેટા શીર્ષક)</label>
                        <select id="detail_select" name="detail_id" class="form-select" required placeholder="Select Head First...">
                            <option value="">-- Select Head First --</option>
                        </select>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-print"></i> Generate & Print Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

<script>
    // Pass PHP Data to JS
    const ALL_DETAILS = <?= json_encode($allDetails ?? []) ?>;

    document.addEventListener('DOMContentLoaded', function() {
        
        // 1. Initialize Head Dropdown
        const headSelect = new TomSelect('#head_select', {
            create: false,
            sortField: { field: "text", direction: "asc" }
        });

        // 2. Initialize Detail Dropdown (Empty initially)
        const detailSelect = new TomSelect('#detail_select', {
            create: false,
            sortField: { field: "text", direction: "asc" },
            valueField: 'id',
            labelField: 'text',
            searchField: 'text'
        });

        // 3. Dependent Logic
        headSelect.on('change', function(selectedHeadId) {
            
            // Clear existing details
            detailSelect.clear();
            detailSelect.clearOptions();

            if (!selectedHeadId) {
                detailSelect.addOption({id: '', text: '-- Select Head First --'});
                return;
            }

            // Filter Details matching the selected Head ID
            const filteredDetails = ALL_DETAILS.filter(d => parseInt(d.head_id) === parseInt(selectedHeadId));

            if (filteredDetails.length > 0) {
                // Add new options
                const options = filteredDetails.map(d => ({
                    id: d.detail_id,
                    text: d.detail_name
                }));
                detailSelect.addOptions(options);
            } else {
                 // No details found for this head
                 // You might want to let the user know, or just leave it empty
            }
        });
    });
</script>