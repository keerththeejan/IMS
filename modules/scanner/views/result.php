<div class="scanner-result-wrap py-3">
    <?php include __DIR__ . '/partials/premium_asset_detail.php'; ?>
    <div class="mt-4">
        <a href="<?php echo BASE_URL; ?>scanner" class="btn btn-primary"><i class="fas fa-camera"></i> Scan another</a>
        <a href="<?php echo BASE_URL; ?>assets/view/<?php echo (int)$asset['id']; ?>" class="btn btn-outline-secondary">Classic view</a>
    </div>
</div>
<style>
.scanner-result-wrap {
    background: radial-gradient(800px 400px at 0% 0%, rgba(102,126,234,0.12), transparent),
                radial-gradient(700px 400px at 100% 0%, rgba(118,75,162,0.12), transparent);
    border-radius: 20px;
    padding: 1rem;
}
body:not(.dark-mode) .premium-asset-wrap .detail-value { color: #1a1d35 !important; }
body:not(.dark-mode) .premium-asset-wrap .detail-label { color: #6c757d !important; }
body:not(.dark-mode) .premium-asset-wrap .glass-card,
body:not(.dark-mode) .premium-asset-wrap .detail-tile {
    background: rgba(255,255,255,0.95) !important;
    border-color: rgba(0,0,0,0.06) !important;
}
</style>
