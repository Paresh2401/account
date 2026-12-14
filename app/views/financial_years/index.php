<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-calendar-days"></i> Financial Years</h4>
        <p class="text-muted mb-0 small">Manage Active Sessions. (Only developer can add new years)</p>
    </div>
    
    <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-dark small">
                    <tr>
                        <th>Year Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" width="150">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($years as $y): ?>
                    <tr>
                        <td class="fw-bold text-primary">
                            <?= htmlspecialchars($y['year_name']) ?>
                        </td>
                        <td>
                            <?= date('d-M-Y', strtotime($y['start_date'])) ?>
                        </td>
                        <td>
                            <?= date('d-M-Y', strtotime($y['end_date'])) ?>
                        </td>
                        <td class="text-center">
                            <?php if($y['status'] === 'ACTIVE'): ?>
                                <span class="badge bg-success px-3 py-2 shadow-sm">
                                    <i class="fa fa-check-circle me-1"></i> ACTIVE
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary px-3 py-2">CLOSED</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if($y['status'] === 'ACTIVE'): ?>
                                <a href="<?= BASE_URL ?>/financial-years/toggle?id=<?= $y['financial_year_id'] ?>" 
                                   class="btn btn-sm btn-outline-danger fw-bold"
                                   onclick="return confirm('Are you sure you want to CLOSE this year? Work will stop.')">
                                    <i class="fa fa-lock"></i> CLOSE
                                </a>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/financial-years/toggle?id=<?= $y['financial_year_id'] ?>" 
                                   class="btn btn-sm btn-success fw-bold"
                                   onclick="return confirm('Activate this year? Make sure to close others.')">
                                    <i class="fa fa-unlock"></i> ACTIVATE
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert alert-warning mt-4 border-0 shadow-sm d-flex align-items-center">
    <i class="fa fa-triangle-exclamation fa-2x me-3 text-warning"></i>
    <div>
        <strong>Developer Note:</strong><br>
        New Financial Years must be added directly via Database. This page is restricted to Toggling Status only.
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>