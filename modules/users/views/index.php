<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-users"></i> Users</h1>
        <p class="text-muted mb-0">Manage system users, roles, status, and account activity.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-value"><?php echo (int)$stats['total']; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#1abc9c,#16a085);">
            <i class="fas fa-user-check"></i>
            <div class="stat-value"><?php echo (int)$stats['active']; ?></div>
            <div class="stat-label">Active</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#f39c12,#e67e22);">
            <i class="fas fa-shield-check"></i>
            <div class="stat-value"><?php echo (int)$stats['verified']; ?></div>
            <div class="stat-label">Verified</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#e74c3c,#c0392b);">
            <i class="fas fa-user-lock"></i>
            <div class="stat-value"><?php echo (int)$stats['locked']; ?></div>
            <div class="stat-label">Locked</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list"></i> User Directory</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="usersTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th>Last Login</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars((string)$row['username']); ?></td>
                            <td><?php echo htmlspecialchars((string)$row['email']); ?></td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', (string)$row['role']))); ?></span></td>
                            <td><?php echo htmlspecialchars((string)($row['department'] ?: '-')); ?></td>
                            <td>
                                <?php if ((int)$row['is_active'] === 1): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$row['is_verified'] === 1): ?>
                                    <span class="badge bg-info">Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars((string)($row['last_login'] ?: '-')); ?></td>
                            <td><?php echo htmlspecialchars((string)$row['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
if (window.jQuery && $('#usersTable').length) {
    $('#usersTable').DataTable({
        pageLength: 15,
        order: [[8, 'desc']]
    });
}
</script>
