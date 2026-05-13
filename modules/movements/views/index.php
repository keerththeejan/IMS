<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-exchange-alt"></i> Asset Movements</h1>
        <p class="text-muted mb-0">Track transfers, borrowing, returns, repairs, and disposal history.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <i class="fas fa-list"></i>
            <div class="stat-value"><?php echo (int)$stats['total']; ?></div>
            <div class="stat-label">Total Movements</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#1abc9c,#16a085);">
            <i class="fas fa-calendar-day"></i>
            <div class="stat-value"><?php echo (int)$stats['today']; ?></div>
            <div class="stat-label">Today</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#f39c12,#e67e22);">
            <i class="fas fa-random"></i>
            <div class="stat-value"><?php echo (int)$stats['transfers']; ?></div>
            <div class="stat-label">Transfers</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#34495e,#2c3e50);">
            <i class="fas fa-hand-holding"></i>
            <div class="stat-value"><?php echo (int)$stats['borrowed']; ?></div>
            <div class="stat-label">Borrowed</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-history"></i> Movement Log</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="movementsTable">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Asset</th>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Status</th>
                        <th>Assigned Person</th>
                        <th>By</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movements as $move): ?>
                        <tr>
                            <td>
                                <div><?php echo htmlspecialchars((string)($move['moved_date'] ?: date('Y-m-d', strtotime((string)$move['created_at'])))); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars((string)($move['moved_time'] ?: date('H:i:s', strtotime((string)$move['created_at'])))); ?></small>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars((string)$move['asset_id']); ?></strong></div>
                                <small class="text-muted"><?php echo htmlspecialchars((string)$move['item_name']); ?></small>
                            </td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars(ucfirst((string)$move['movement_type'])); ?></span></td>
                            <td><?php echo htmlspecialchars((string)($move['from_room_name'] ?: '-')); ?></td>
                            <td><?php echo htmlspecialchars((string)($move['to_room_name'] ?: '-')); ?></td>
                            <td>
                                <small>
                                    <?php echo htmlspecialchars((string)($move['old_status'] ?: '-')); ?>
                                    <i class="fas fa-arrow-right mx-1"></i>
                                    <?php echo htmlspecialchars((string)($move['new_status'] ?: '-')); ?>
                                </small>
                            </td>
                            <td>
                                <small>
                                    <?php echo htmlspecialchars((string)($move['old_assigned_person'] ?: '-')); ?>
                                    <i class="fas fa-arrow-right mx-1"></i>
                                    <?php echo htmlspecialchars((string)($move['new_assigned_person'] ?: '-')); ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars((string)($move['username'] ?: 'System')); ?></td>
                            <td>
                                <small><?php echo htmlspecialchars((string)($move['reason'] ?: $move['notes'] ?: '-')); ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
if (window.jQuery && $('#movementsTable').length) {
    $('#movementsTable').DataTable({
        pageLength: 15,
        order: [[0, 'desc']]
    });
}
</script>
