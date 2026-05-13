<div class="page-header">
    <div class="row align-items-center mb-3">
        <div class="col">
            <h1><i class="fas fa-clipboard-list"></i> Government Survey (F.R.858)</h1>
            <p>Annual property survey and verification</p>
        </div>
        <div class="col-auto">
            <?php if ($user['role'] !== 'viewer'): ?>
            <a href="<?php echo BASE_URL; ?>survey/import" class="btn btn-info">
                <i class="fas fa-file-import"></i> OCR Import F.R.858
            </a>
            <a href="<?php echo BASE_URL; ?>survey/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Survey
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Survey List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Surveys (<?php echo number_format($pagination['total']); ?> total)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Survey Code</th>
                        <th>Year</th>
                        <th>Survey Date</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Balance</th>
                        <th>Surplus</th>
                        <th>Deficiency</th>
                        <th>Created By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($surveys)): ?>
                    <tr>
                        <td colspan="10" class="text-center py-4">
                            <i class="fas fa-inbox" style="font-size: 32px; color: #ddd;"></i>
                            <p class="mt-2" style="color: #999;">No surveys found. Create a new survey to get started.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($surveys as $survey): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($survey['survey_code']); ?></strong></td>
                        <td><?php echo $survey['survey_year']; ?></td>
                        <td><?php echo Helper::formatDate($survey['survey_date']); ?></td>
                        <td><?php echo htmlspecialchars($survey['room_name'] ?? $survey['department'] ?? 'N/A'); ?></td>
                        <td>
                            <?php 
                            $statusClass = match($survey['approval_status']) {
                                'pending' => 'bg-warning text-dark',
                                'submitted' => 'bg-info',
                                'approved' => 'bg-success',
                                'rejected' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($survey['approval_status']); ?></span>
                        </td>
                        <td><?php echo $survey['ledger_balance']; ?></td>
                        <td><span class="badge bg-info"><?php echo $survey['surplus_count']; ?></span></td>
                        <td><span class="badge bg-warning text-dark"><?php echo $survey['deficiency_count']; ?></span></td>
                        <td><small><?php echo htmlspecialchars($survey['first_name'] . ' ' . $survey['last_name']); ?></small></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo BASE_URL; ?>survey/view/<?php echo $survey['id']; ?>" class="btn btn-primary" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($user['role'] !== 'viewer'): ?>
                                <a href="<?php echo BASE_URL; ?>survey/edit/<?php echo $survey['id']; ?>" class="btn btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <?php if ($pagination['has_previous']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=1">First</a>
                </li>
                <?php endif; ?>

                <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>

                <?php if ($pagination['has_next']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $pagination['total_pages']; ?>">Last</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- F.R.858 Information Card -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-info-circle"></i> About F.R.858</h5>
    </div>
    <div class="card-body">
        <p>
            <strong>F.R.858</strong> is the government property survey form used in Sri Lanka for annual inventory verification.
        </p>
        <ul>
            <li><strong>Ledger Balance:</strong> Number of items recorded in the ledger</li>
            <li><strong>Actual Balance:</strong> Number of items physically verified</li>
            <li><strong>Surplus:</strong> Items found but not recorded in ledger</li>
            <li><strong>Deficiency:</strong> Items in ledger but not found</li>
        </ul>
        <p class="mt-2">
            <i class="fas fa-warning" style="color: #f39c12;"></i> Ensure all surveys are properly verified and approved before submission.
        </p>
    </div>
</div>
