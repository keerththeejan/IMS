<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h1><i class="fas fa-home"></i> Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>! Here's your inventory overview.</p>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary" onclick="refreshDashboard()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
</div>

<!-- Key Statistics -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="stat-card">
            <div style="font-size: 24px;"><i class="fas fa-box"></i></div>
            <div class="stat-value"><?php echo number_format($stats['total_assets']); ?></div>
            <div class="stat-label">Total Assets</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #27ae60 0%, #16a085 100%);">
            <div style="font-size: 24px;"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?php echo number_format($stats['active_assets']); ?></div>
            <div class="stat-label">Active Assets</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);">
            <div style="font-size: 24px;"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stat-value"><?php echo number_format($stats['damaged']); ?></div>
            <div class="stat-label">Damaged Items</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">
            <div style="font-size: 24px;"><i class="fas fa-search"></i></div>
            <div class="stat-value"><?php echo number_format($stats['missing']); ?></div>
            <div class="stat-label">Missing Items</div>
        </div>
    </div>
</div>

<!-- Additional Statistics Row -->
<div class="row mb-4">
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-tools"></i></div>
            <div class="stat-value" style="font-size: 24px;"><?php echo number_format($stats['under_repair']); ?></div>
            <div class="stat-label">Under Repair</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-plus-circle"></i></div>
            <div class="stat-value" style="font-size: 24px;"><?php echo number_format($stats['surplus']); ?></div>
            <div class="stat-label">Surplus</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-list"></i></div>
            <div class="stat-value" style="font-size: 24px;"><?php echo number_format($stats['categories']); ?></div>
            <div class="stat-label">Categories</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-map-marker-alt"></i></div>
            <div class="stat-value" style="font-size: 24px;"><?php echo number_format($stats['departments']); ?></div>
            <div class="stat-label">Departments</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-qrcode"></i></div>
            <div class="stat-value" style="font-size: 24px;"><?php echo number_format($stats['qr_scans_today']); ?></div>
            <div class="stat-label">QR Scans Today</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #16a085 0%, #117a65 100%); padding: 15px;">
            <div style="font-size: 18px;"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value" style="font-size: 20px;">₨ <?php echo number_format($stats['total_asset_value'], 0); ?></div>
            <div class="stat-label">Total Value</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Asset Status Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Assets by Category</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Assets -->
<div class="row mb-4">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history"></i> Recently Added Assets</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Asset ID</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Condition</th>
                                <th>Added</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAssets as $asset): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($asset['asset_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($asset['item_name']); ?></td>
                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($asset['category_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($asset['room_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php 
                                    $statusClass = match($asset['status']) {
                                        'active' => 'bg-success',
                                        'damaged' => 'bg-danger',
                                        'missing' => 'bg-warning',
                                        'repair' => 'bg-info',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $asset['status'])); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $condClass = match($asset['condition']) {
                                        'new' => 'bg-success',
                                        'good' => 'bg-info',
                                        'fair' => 'bg-warning',
                                        'damaged' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $condClass; ?>"><?php echo ucfirst($asset['condition']); ?></span>
                                </td>
                                <td><small><?php echo Helper::formatDate($asset['created_at']); ?></small></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>assets/view/<?php echo $asset['id']; ?>" class="btn btn-sm btn-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Activities</h5>
            </div>
            <div class="card-body">
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php foreach ($recentActivities as $activity): ?>
                    <div style="padding: 12px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></strong>
                            <span style="color: #7f8c8d; margin-left: 10px;">
                                <?php echo ucfirst(str_replace('_', ' ', $activity['action'])); ?>
                            </span>
                            <span style="color: #95a5a6;">
                                in <?php echo htmlspecialchars($activity['module']); ?>
                            </span>
                        </div>
                        <small style="color: #bdc3c7;"><?php echo Helper::timeAgo($activity['created_at']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Asset Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($statusDistribution, 'status')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($statusDistribution, 'count')); ?>,
                backgroundColor: [
                    '#27ae60',
                    '#3498db',
                    '#e74c3c',
                    '#f39c12',
                    '#9b59b6',
                    '#1abc9c'
                ],
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Category Distribution Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($categoryDistribution, 'name')); ?>,
            datasets: [{
                label: 'Number of Assets',
                data: <?php echo json_encode(array_column($categoryDistribution, 'count')); ?>,
                backgroundColor: '#667eea',
                borderColor: '#667eea',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            indexAxis: 'x',
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    function refreshDashboard() {
        location.reload();
    }
</script>
