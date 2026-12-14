<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 text-primary fw-bold"><i class="fa fa-building-columns"></i> Bank & Cheque Book Config</h4>
        <p class="text-muted mb-0 small">Manage bank accounts and issue new cheque books.</p>
    </div>
    <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white p-0 border-bottom-0">
        <ul class="nav nav-tabs nav-justified" id="bankTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold py-3" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bank-pane" type="button">
                    <i class="fa fa-university me-2"></i> Bank Management
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold py-3" id="book-tab" data-bs-toggle="tab" data-bs-target="#book-pane" type="button">
                    <i class="fa fa-book-open me-2"></i> Cheque Books
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content" id="bankTabsContent">

            <div class="tab-pane fade show active" id="bank-pane" role="tabpanel">
                <div class="row g-4">
                    
                    <div class="col-md-5">
                        <div class="card bg-light border-0">
                            <div class="card-body">
                                <h6 class="card-title fw-bold text-dark mb-3">Add / Update Bank</h6>
                                
                                <form method="POST" action="<?= BASE_URL ?>/banks/save">
                                    <input type="hidden" name="bank_id"> <div class="mb-3">
                                        <label class="form-label small fw-bold">Bank Name</label>
                                        <input type="text" name="bank_name" class="form-control" placeholder="e.g. State Bank of India" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Branch Name</label>
                                        <input type="text" name="branch" class="form-control" placeholder="e.g. Main Branch">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Account Number</label>
                                        <input type="text" name="account_number" class="form-control font-monospace">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">IFSC Code</label>
                                        <input type="text" name="ifsc_code" class="form-control font-monospace text-uppercase">
                                    </div>

                                    <button class="btn btn-primary w-100">
                                        <i class="fa fa-save"></i> Save Bank Details
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <h6 class="fw-bold text-muted mb-3">Registered Banks</h6>
                        
                        <?php if(empty($banks)): ?>
                            <div class="alert alert-info border-0">No banks added yet.</div>
                        <?php else: ?>
                            <div class="list-group shadow-sm">
                                <?php foreach ($banks as $b): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center p-3 action-hover">
                                    <div>
                                        <div class="fw-bold text-primary mb-1"><?= htmlspecialchars($b['bank_name']) ?></div>
                                        <div class="small text-muted">
                                            <i class="fa fa-code-branch me-1"></i> <?= $b['branch'] ?: 'N/A' ?>
                                            <span class="mx-2">|</span>
                                            <i class="fa fa-hashtag me-1"></i> <?= $b['account_number'] ?: 'N/A' ?>
                                        </div>
                                    </div>
                                    <span class="badge bg-light text-dark border">
                                        <?= $b['ifsc_code'] ?: '-' ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <div class="tab-pane fade" id="book-pane" role="tabpanel">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        
                        <div class="alert alert-info border-0 d-flex align-items-center">
                            <i class="fa fa-info-circle fa-2x me-3 text-info"></i>
                            <div>
                                <strong>Active Cheque Book Logic:</strong><br>
                                Adding a new cheque book for a bank will automatically <b>CLOSE</b> the previous active book for that bank.
                            </div>
                        </div>

                        <div class="card border border-primary border-opacity-25 shadow-sm">
                            <div class="card-header bg-primary bg-opacity-10 text-primary fw-bold">
                                <i class="fa fa-plus-circle"></i> Activate New Cheque Book
                            </div>
                            <div class="card-body p-4">
                                
                                <form method="POST" action="<?= BASE_URL ?>/banks/cheque-book/save">
                                    
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">Select Bank</label>
                                            <select name="bank_id" class="form-select" required>
                                                <option value="">-- Choose Bank --</option>
                                                <?php foreach ($banks as $b): ?>
                                                <option value="<?= $b['bank_id'] ?>">
                                                    <?= htmlspecialchars($b['bank_name']) ?> (<?= $b['account_number'] ?>)
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">Cheque Book Number / ID</label>
                                            <input type="text" name="cheque_book_number" class="form-control" placeholder="e.g. Bk-2024-01" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Start Cheque No.</label>
                                            <input type="number" name="cheque_from" class="form-control font-monospace" placeholder="000001" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">End Cheque No.</label>
                                            <input type="number" name="cheque_to" class="form-control font-monospace" placeholder="000100" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Issue Date</label>
                                            <input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>">
                                        </div>

                                        <div class="col-12 mt-4 text-end">
                                            <button class="btn btn-success px-4">
                                                <i class="fa fa-check-circle"></i> Activate Cheque Book
                                            </button>
                                        </div>
                                    </div>

                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>