<?php
$statusLabel = $GLOBALS['ASSET_STATUS'][$asset['status']] ?? ucfirst(str_replace('_', ' ', (string)$asset['status']));
$conditionKey = $asset['condition'] ?? 'good';
$conditionLabel = $GLOBALS['ASSET_CONDITION'][$conditionKey] ?? ucfirst((string)$conditionKey);

$uploadUrl = static function (?string $relative): string {
    if ($relative === null || $relative === '') {
        return '';
    }
    $p = str_replace('\\', '/', $relative);
    return BASE_URL . 'uploads/' . ltrim($p, '/');
};

$publicPathUrl = static function (?string $relative): string {
    if ($relative === null || $relative === '') {
        return '';
    }
    $p = str_replace('\\', '/', $relative);
    return BASE_URL . ltrim($p, '/');
};

$assetImg = $uploadUrl($asset['asset_image'] ?? '');
$invoiceUrl = $uploadUrl($asset['invoice_document'] ?? '');
$qrUrl = $publicPathUrl($asset['qr_image_path'] ?? '');
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-eye"></i> Asset details</h1>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($asset['item_name']); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>assets" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to list
        </a>
        <?php if ($user['role'] !== 'viewer'): ?>
            <a href="<?php echo BASE_URL; ?>assets/edit/<?php echo (int)$asset['id']; ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Identification</h5></div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Internal ID</div>
                    <div class="col-sm-8"><?php echo (int)$asset['id']; ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Asset ID</div>
                    <div class="col-sm-8"><strong><?php echo htmlspecialchars($asset['asset_id']); ?></strong></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">QR code value</div>
                    <div class="col-sm-8"><code><?php echo htmlspecialchars((string)($asset['qr_code_value'] ?? $asset['qr_code_id'] ?? '-')); ?></code></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Serial number</div>
                    <div class="col-sm-8">
                        <?php if (($asset['serial_number'] ?? '') !== '' && $asset['serial_number'] !== null): ?>
                            <?php echo htmlspecialchars((string)$asset['serial_number']); ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Category</div>
                    <div class="col-sm-8"><?php echo htmlspecialchars($asset['category_name'] ?? '-'); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Brand / model</div>
                    <div class="col-sm-8">
                        <?php
                        $brandModel = trim((string)($asset['brand'] ?? '') . ' ' . (string)($asset['model'] ?? ''));
                        echo $brandModel !== '' ? htmlspecialchars($brandModel) : '<span class="text-muted">—</span>';
                        ?>
                    </div>
                </div>
                <div class="row mb-0">
                    <div class="col-sm-4 text-muted">Quantity</div>
                    <div class="col-sm-8"><?php echo (int)($asset['quantity'] ?? 1); ?></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Status &amp; location</h5></div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Status</div>
                    <div class="col-sm-8"><?php echo htmlspecialchars($statusLabel); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Condition</div>
                    <div class="col-sm-8"><?php echo htmlspecialchars($conditionLabel); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Room / location</div>
                    <div class="col-sm-8"><?php echo htmlspecialchars($asset['room_name'] ?? '-'); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Department</div>
                    <div class="col-sm-8">
                        <?php if (($asset['department'] ?? '') !== ''): ?>
                            <?php echo htmlspecialchars((string)$asset['department']); ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="row mb-0">
                    <div class="col-sm-4 text-muted">Assigned to</div>
                    <div class="col-sm-8">
                        <?php if (($asset['assigned_person'] ?? '') !== ''): ?>
                            <?php echo htmlspecialchars((string)$asset['assigned_person']); ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Financial &amp; procurement</h5></div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Supplier</div>
                    <div class="col-sm-8"><?php echo htmlspecialchars($asset['supplier_name'] ?? '-'); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Purchase date</div>
                    <div class="col-sm-8"><?php echo !empty($asset['purchase_date']) ? htmlspecialchars($asset['purchase_date']) : '<span class="text-muted">—</span>'; ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Warranty until</div>
                    <div class="col-sm-8"><?php echo !empty($asset['warranty_date']) ? htmlspecialchars($asset['warranty_date']) : '<span class="text-muted">—</span>'; ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Asset value</div>
                    <div class="col-sm-8"><?php echo Helper::formatCurrency((float)($asset['asset_value'] ?? 0)); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Current value</div>
                    <div class="col-sm-8"><?php echo Helper::formatCurrency((float)($asset['current_value'] ?? 0)); ?></div>
                </div>
                <div class="row mb-0">
                    <div class="col-sm-4 text-muted">Ledger / references</div>
                    <div class="col-sm-8">
                        <?php if (!empty($asset['government_ledger_number'])): ?>
                            <div>Gov. ledger: <?php echo htmlspecialchars($asset['government_ledger_number']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($asset['section_page_number'])): ?>
                            <div>Section / page: <?php echo htmlspecialchars($asset['section_page_number']); ?></div>
                        <?php endif; ?>
                        <?php if (empty($asset['government_ledger_number']) && empty($asset['section_page_number'])): ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($asset['remarks'])): ?>
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Remarks</h5></div>
            <div class="card-body">
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($asset['remarks'])); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($qrUrl !== ''): ?>
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">QR code</h5></div>
            <div class="card-body text-center">
                <img src="<?php echo htmlspecialchars($qrUrl); ?>" alt="Asset QR code" class="img-fluid border rounded" style="max-width: 220px;">
            </div>
        </div>
        <?php endif; ?>

        <?php if ($assetImg !== ''): ?>
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Photo</h5></div>
            <div class="card-body text-center">
                <img src="<?php echo htmlspecialchars($assetImg); ?>" alt="Asset photo" class="img-fluid rounded border">
            </div>
        </div>
        <?php endif; ?>

        <?php if ($invoiceUrl !== ''): ?>
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Invoice</h5></div>
            <div class="card-body">
                <a href="<?php echo htmlspecialchars($invoiceUrl); ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
                    <i class="fas fa-file-download"></i> Open document
                </a>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><h5 class="mb-0">Record</h5></div>
            <div class="card-body small text-muted">
                <div>Created: <?php echo htmlspecialchars($asset['created_at'] ?? '-'); ?></div>
                <?php if (!empty($asset['updated_at'])): ?>
                <div class="mt-1">Updated: <?php echo htmlspecialchars($asset['updated_at']); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
