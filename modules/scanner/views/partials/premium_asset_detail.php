<?php
$statusLabel = $GLOBALS['ASSET_STATUS'][$asset['status']] ?? $asset['status'];
$condKey = $asset['condition'] ?? 'good';
$conditionLabel = $GLOBALS['ASSET_CONDITION'][$condKey] ?? $condKey;
$img = $asset['asset_image'] ?? '';
$imgUrl = $img !== '' ? (BASE_URL . 'uploads/' . ltrim(str_replace('\\', '/', $img), '/')) : '';
$qrPath = $asset['qr_image_path'] ?? '';
$qrUrl = $qrPath !== '' ? (BASE_URL . ltrim(str_replace('\\', '/', $qrPath), '/')) : '';
$bcVal = rawurlencode((string)($asset['barcode_value'] ?? $asset['asset_id'] ?? ''));
$bcUrl = $bcVal !== '' ? ('https://quickchart.io/barcode?type=code128&text=' . $bcVal . '&width=2&height=70&format=png') : '';
$inv = $asset['invoice_document'] ?? '';
$invUrl = $inv !== '' ? (BASE_URL . 'uploads/' . ltrim(str_replace('\\', '/', $inv), '/')) : '';
?>
<div class="premium-asset-wrap">
    <div class="row g-4">
        <div class="col-lg-4 order-lg-2">
            <div class="glass-card text-center mb-4">
                <?php if ($imgUrl !== ''): ?>
                    <img src="<?php echo htmlspecialchars($imgUrl); ?>" class="img-fluid rounded-4 shadow mb-3" alt="Asset" style="max-height: 280px; object-fit: contain;">
                <?php else: ?>
                    <div class="placeholder-glow rounded-4 bg-secondary bg-opacity-25 mb-3" style="height: 220px; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-image fa-3x text-white-50"></i>
                    </div>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <?php if (!empty($isPublic)): ?>
                        <span class="badge bg-success bg-opacity-75">Verified link</span>
                    <?php endif; ?>
                    <span class="badge bg-primary bg-opacity-75"><?php echo htmlspecialchars((string)($asset['category_name'] ?? '')); ?></span>
                </div>
            </div>
            <div class="glass-card text-center">
                <h6 class="text-white-50 text-uppercase small mb-3">Codes</h6>
                <?php if ($qrUrl !== ''): ?>
                    <p class="small text-white-50 mb-1">QR</p>
                    <img src="<?php echo htmlspecialchars($qrUrl); ?>" alt="QR" class="img-fluid mb-3" style="max-width: 200px;">
                <?php endif; ?>
                <?php if ($bcUrl !== ''): ?>
                    <p class="small text-white-50 mb-1">Barcode (<?php echo htmlspecialchars((string)($asset['barcode_value'] ?? $asset['asset_id'])); ?>)</p>
                    <img src="<?php echo htmlspecialchars($bcUrl); ?>" alt="Barcode" class="img-fluid bg-white rounded p-2 mb-2" style="max-width: 100%;">
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-8 order-lg-1">
            <div class="glass-card mb-4">
                <h1 class="h3 fw-bold text-white mb-1"><?php echo htmlspecialchars((string)$asset['item_name']); ?></h1>
                <p class="text-white-50 mb-0"><?php echo htmlspecialchars((string)($asset['asset_id'] ?? '')); ?></p>
            </div>
            <div class="row g-3">
                <?php
                $rows = [
                    ['QR value', (string)($asset['qr_code_value'] ?? $asset['qr_code_id'] ?? '—')],
                    ['Category', (string)($asset['category_name'] ?? '—')],
                    ['Brand', (string)($asset['brand'] ?? '—')],
                    ['Model', (string)($asset['model'] ?? '—')],
                    ['Serial', (string)(($asset['serial_number'] ?? '') !== '' ? $asset['serial_number'] : '—')],
                    ['Quantity', (string)(int)($asset['quantity'] ?? 1)],
                    ['Condition', (string)$conditionLabel],
                    ['Status', (string)$statusLabel],
                    ['Department', (string)(($asset['department'] ?? '') !== '' ? $asset['department'] : '—')],
                    ['Room / Lab', (string)($asset['room_name'] ?? '—')],
                    ['Assigned person', (string)(($asset['assigned_person'] ?? '') !== '' ? $asset['assigned_person'] : '—')],
                    ['Gov. ledger #', (string)(($asset['government_ledger_number'] ?? '') !== '' ? $asset['government_ledger_number'] : '—')],
                    ['Purchase date', Helper::formatDate($asset['purchase_date'] ?? '')],
                    ['Warranty expiry', Helper::formatDate($asset['warranty_date'] ?? '')],
                    ['Asset value', Helper::formatCurrency((float)($asset['asset_value'] ?? 0))],
                    ['Current value', Helper::formatCurrency((float)($asset['current_value'] ?? 0))],
                    ['Supplier', (string)($asset['supplier_name'] ?? '—')],
                ];
                foreach ($rows as $pair):
                ?>
                <div class="col-md-6">
                    <div class="detail-tile">
                        <div class="detail-label"><?php echo htmlspecialchars($pair[0]); ?></div>
                        <div class="detail-value"><?php echo htmlspecialchars($pair[1]); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="col-12">
                    <div class="detail-tile">
                        <div class="detail-label">Remarks</div>
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars((string)($asset['remarks'] ?? '—'))); ?></div>
                    </div>
                </div>
                <?php if ($invUrl !== ''): ?>
                <div class="col-12">
                    <a class="btn btn-outline-light btn-sm" href="<?php echo htmlspecialchars($invUrl); ?>" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> Invoice</a>
                </div>
                <?php endif; ?>
            </div>
            <?php if (empty($isPublic) && isset($user) && ($user['role'] ?? '') !== 'viewer'): ?>
            <div class="mt-4 d-flex flex-wrap gap-2">
                <a href="<?php echo BASE_URL; ?>assets/edit/<?php echo (int)$asset['id']; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
                <a href="<?php echo BASE_URL; ?>scanner/label/<?php echo (int)$asset['id']; ?>" class="btn btn-outline-light" target="_blank"><i class="fas fa-print"></i> Print label</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<style>
.premium-asset-wrap .glass-card {
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 20px;
    padding: 1.5rem;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
}
.premium-asset-wrap .detail-tile {
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    padding: 1rem 1.1rem;
    height: 100%;
}
.premium-asset-wrap .detail-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: rgba(255,255,255,0.55);
    margin-bottom: 0.35rem;
}
.premium-asset-wrap .detail-value {
    font-size: 1rem;
    color: #fff;
    font-weight: 500;
    word-break: break-word;
}
</style>
