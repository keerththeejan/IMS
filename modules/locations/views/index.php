<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-map-marker-alt"></i> Locations</h1>
        <p class="text-muted mb-0">Manage buildings, rooms, and labs where assets are assigned.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <i class="fas fa-building"></i>
            <div class="stat-value"><?php echo (int)$stats['buildings']; ?></div>
            <div class="stat-label">Buildings</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#1abc9c,#16a085);">
            <i class="fas fa-door-open"></i>
            <div class="stat-value"><?php echo (int)$stats['rooms']; ?></div>
            <div class="stat-label">Rooms</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#f39c12,#e67e22);">
            <i class="fas fa-flask"></i>
            <div class="stat-value"><?php echo (int)$stats['labs']; ?></div>
            <div class="stat-label">Labs</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#34495e,#2c3e50);">
            <i class="fas fa-boxes-stacked"></i>
            <div class="stat-value"><?php echo (int)$stats['assets_assigned']; ?></div>
            <div class="stat-label">Assigned Assets</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list"></i> Location Directory</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="locationsTable">
                <thead>
                    <tr>
                        <th>Building</th>
                        <th>Room/Lab</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Floor</th>
                        <th>Assets</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($loc['building_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($loc['name']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($loc['code'] ?? '-'); ?></span></td>
                            <td><?php echo htmlspecialchars(ucfirst((string)$loc['room_type'])); ?></td>
                            <td><?php echo htmlspecialchars((string)($loc['floor_number'] ?? '-')); ?></td>
                            <td><span class="badge bg-info"><?php echo (int)$loc['asset_count']; ?></span></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo BASE_URL; ?>assets?room=<?php echo (int)$loc['id']; ?>">
                                    <i class="fas fa-eye"></i> View Assets
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
if (window.jQuery && $('#locationsTable').length) {
    $('#locationsTable').DataTable({
        pageLength: 10,
        order: [[0, 'asc'], [1, 'asc']]
    });
}
</script>
