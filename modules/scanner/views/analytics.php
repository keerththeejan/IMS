<div class="page-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-chart-line text-primary"></i> Scan analytics</h1>
            <p class="text-muted mb-0">QR &amp; barcode activity · warranty radar</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>api/tracking.php?action=export_csv" class="btn btn-outline-success btn-sm"><i class="fas fa-file-csv"></i> Export CSV</a>
            <a href="<?php echo BASE_URL; ?>scanner" class="btn btn-primary btn-sm"><i class="fas fa-camera"></i> Scanner</a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg,#667eea,#764ba2); color:#fff;">
            <div class="card-body">
                <div class="small opacity-75">Scans today</div>
                <div class="display-6 fw-bold"><?php echo (int)($summary['scans_today'] ?? 0); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">By scan type</div>
            <div class="card-body">
                <canvas id="typeChart" height="120"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Most scanned assets</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Asset</th><th>Name</th><th class="text-end">Scans</th></tr></thead>
                        <tbody>
                        <?php foreach ($summary['top_assets'] ?? [] as $r): ?>
                            <tr>
                                <td><a href="<?php echo BASE_URL; ?>scanner/result/<?php echo (int)($r['asset_pk'] ?? 0); ?>"><?php echo htmlspecialchars($r['asset_id'] ?? ''); ?></a></td>
                                <td><?php echo htmlspecialchars($r['item_name'] ?? ''); ?></td>
                                <td class="text-end"><?php echo (int)($r['scan_count'] ?? 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($summary['top_assets'])): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No scan data yet. Run the database migration and use the scanner.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold text-warning"><i class="fas fa-exclamation-triangle"></i> Warranty (30 days)</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($warranty as $w): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?php echo htmlspecialchars($w['item_name'] ?? ''); ?></span>
                    <span class="badge bg-warning text-dark"><?php echo htmlspecialchars((string)($w['warranty_date'] ?? '')); ?></span>
                </li>
                <?php endforeach; ?>
                <?php if (empty($warranty)): ?>
                <li class="list-group-item text-muted">No upcoming expiries.</li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Maintenance cue</div>
            <div class="card-body small text-muted">
                Flag assets in <strong>Under Repair</strong> status from the asset list. Connect a CMMS later for automated work orders.
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rows = <?php echo json_encode($summary['by_type'] ?? []); ?>;
    const labels = rows.map(r => r.scan_type || 'unknown');
    const data = rows.map(r => parseInt(r.c, 10) || 0);
    const ctx = document.getElementById('typeChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ data: data, backgroundColor: ['#667eea','#764ba2','#1abc9c','#f39c12','#95a5a6'] }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
