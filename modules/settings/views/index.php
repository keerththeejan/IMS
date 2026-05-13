<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-cog"></i> Settings</h1>
        <p class="text-muted mb-0">System configuration overview and environment details.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-value"><?php echo (int)$stats['users']; ?></div>
            <div class="stat-label">Users</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#1abc9c,#16a085);">
            <i class="fas fa-boxes-stacked"></i>
            <div class="stat-value"><?php echo (int)$stats['assets']; ?></div>
            <div class="stat-label">Active Assets</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#f39c12,#e67e22);">
            <i class="fas fa-tags"></i>
            <div class="stat-value"><?php echo (int)$stats['categories']; ?></div>
            <div class="stat-label">Categories</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#34495e,#2c3e50);">
            <i class="fas fa-door-open"></i>
            <div class="stat-value"><?php echo (int)$stats['rooms']; ?></div>
            <div class="stat-label">Rooms</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-server"></i> Application Environment</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            <tr><th>App Name</th><td><?php echo htmlspecialchars((string)$envInfo['app_name']); ?></td></tr>
                            <tr><th>Version</th><td><?php echo htmlspecialchars((string)$envInfo['app_version']); ?></td></tr>
                            <tr><th>Environment</th><td><span class="badge bg-<?php echo $envInfo['app_env'] === 'production' ? 'success' : 'warning'; ?>"><?php echo htmlspecialchars((string)$envInfo['app_env']); ?></span></td></tr>
                            <tr><th>Base URL</th><td><code><?php echo htmlspecialchars((string)$envInfo['base_url']); ?></code></td></tr>
                            <tr><th>Timezone</th><td><?php echo htmlspecialchars((string)$envInfo['timezone']); ?></td></tr>
                            <tr><th>PHP Version</th><td><?php echo htmlspecialchars((string)$envInfo['php_version']); ?></td></tr>
                            <tr><th>DB Host</th><td><?php echo htmlspecialchars((string)$envInfo['db_host']); ?></td></tr>
                            <tr><th>Database</th><td><?php echo htmlspecialchars((string)$envInfo['db_name']); ?></td></tr>
                            <tr><th>Max Upload</th><td><?php echo (int)$envInfo['max_upload_mb']; ?> MB</td></tr>
                            <tr><th>Session Timeout</th><td><?php echo (int)$envInfo['session_timeout_min']; ?> minutes</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-shield"></i> Roles</h5>
            </div>
            <div class="card-body">
                <?php foreach ($roles as $key => $label): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <span><?php echo htmlspecialchars((string)$label); ?></span>
                        <span class="badge bg-primary"><?php echo htmlspecialchars((string)$key); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-key"></i> Permission Summary</h5>
            </div>
            <div class="card-body">
                <?php foreach ($permissions as $role => $perms): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <span><?php echo htmlspecialchars((string)$role); ?></span>
                        <span class="badge bg-secondary"><?php echo in_array('*', $perms, true) ? 'all' : count($perms); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
