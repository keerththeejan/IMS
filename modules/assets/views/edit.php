<?php
$sel = static function ($a, $b): string {
    return (string)$a === (string)$b ? ' selected' : '';
};
$pd = $asset['purchase_date'] ?? '';
$purchaseDate = ($pd !== '' && $pd !== null && strpos((string)$pd, '0000-00') !== 0) ? substr((string)$pd, 0, 10) : '';
$wd = $asset['warranty_date'] ?? '';
$warrantyDate = ($wd !== '' && $wd !== null && strpos((string)$wd, '0000-00') !== 0) ? substr((string)$wd, 0, 10) : '';
$existingImg = !empty($asset['asset_image']) ? BASE_URL . 'uploads/' . ltrim(str_replace('\\', '/', (string)$asset['asset_image']), '/') : '';
$existingDoc = !empty($asset['invoice_document']) ? BASE_URL . 'uploads/' . ltrim(str_replace('\\', '/', (string)$asset['invoice_document']), '/') : '';
$condKey = $asset['condition'] ?? 'good';
$statusKey = $asset['status'] ?? 'active';
?>

<div class="page-header">
    <div class="row align-items-center mb-3">
        <div class="col">
            <h1><i class="fas fa-edit"></i> Edit Asset</h1>
            <p>Update <strong><?php echo htmlspecialchars((string)($asset['asset_id'] ?? '')); ?></strong></p>
        </div>
        <div class="col-auto">
            <a href="<?php echo BASE_URL; ?>assets/view/<?php echo (int)$asset['id']; ?>" class="btn btn-outline-primary me-1">
                <i class="fas fa-eye"></i> View
            </a>
            <a href="<?php echo BASE_URL; ?>assets" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Assets
            </a>
        </div>
    </div>
</div>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="editAssetForm">
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Basic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Asset ID</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars((string)($asset['asset_id'] ?? '')); ?>" readonly disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">QR / scan value</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars((string)($asset['qr_code_id'] ?? '')); ?>" readonly disabled>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item Name *</label>
                            <input type="text" name="item_name" class="form-control" required
                                value="<?php echo htmlspecialchars((string)($asset['item_name'] ?? '')); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category *</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id']; ?>"<?php echo $sel($cat['id'], $asset['category_id'] ?? ''); ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['brand'] ?? '')); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['model'] ?? '')); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['serial_number'] ?? '')); ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="1"
                                value="<?php echo (int)($asset['quantity'] ?? 1); ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Condition *</label>
                            <select name="condition" class="form-control" required>
                                <?php foreach ($conditions as $key => $label): ?>
                                <option value="<?php echo htmlspecialchars($key); ?>"<?php echo $sel($key, $condKey); ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-control" required>
                                <?php foreach ($statuses as $key => $label): ?>
                                <option value="<?php echo htmlspecialchars($key); ?>"<?php echo $sel($key, $statusKey); ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Depreciation Rate (%)</label>
                            <input type="number" name="depreciation_rate" class="form-control" min="0" max="100" step="0.1"
                                value="<?php echo htmlspecialchars((string)($asset['depreciation_rate'] ?? '10')); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Location &amp; Department</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room/Lab</label>
                            <select name="room_id" class="form-control">
                                <option value="">Select Location</option>
                                <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo (int)$room['id']; ?>"<?php echo $sel($room['id'], $asset['room_id'] ?? ''); ?>>
                                    <?php echo htmlspecialchars($room['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['department'] ?? '')); ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Section/Page Number</label>
                            <input type="text" name="section_page_number" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['section_page_number'] ?? '')); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Government Ledger Number</label>
                            <input type="text" name="government_ledger_number" class="form-control"
                                value="<?php echo htmlspecialchars((string)($asset['government_ledger_number'] ?? '')); ?>">
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Assigned Person</label>
                        <input type="text" name="assigned_person" class="form-control"
                            value="<?php echo htmlspecialchars((string)($asset['assigned_person'] ?? '')); ?>">
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-money-bill-alt"></i> Financial Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Asset Value (LKR)</label>
                            <input type="number" name="asset_value" class="form-control" step="0.01" min="0"
                                value="<?php echo htmlspecialchars((string)((float)($asset['asset_value'] ?? 0))); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Current Value (LKR)</label>
                            <input type="number" name="current_value" class="form-control" step="0.01" min="0"
                                value="<?php echo htmlspecialchars((string)((float)($asset['current_value'] ?? 0))); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" class="form-control">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo (int)$sup['id']; ?>"<?php echo $sel($sup['id'], $asset['supplier_id'] ?? ''); ?>>
                                    <?php echo htmlspecialchars($sup['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control" value="<?php echo htmlspecialchars($purchaseDate); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Warranty Expiry Date</label>
                            <input type="date" name="warranty_date" class="form-control" value="<?php echo htmlspecialchars($warrantyDate); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-sticky-note"></i> Additional Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-0">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars((string)($asset['remarks'] ?? '')); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-image"></i> Asset Image</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div id="imagePreviewBox" style="background: #f5f5f5; border: 2px dashed #ddd; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer;">
                            <div id="imagePreviewInner">
                            <?php if ($existingImg !== ''): ?>
                            <img src="<?php echo htmlspecialchars($existingImg); ?>" alt="Current" style="max-height: 140px; max-width: 100%;" class="rounded border mb-2">
                            <p class="mb-0 text-muted small">Click to choose a new image (optional)</p>
                            <?php else: ?>
                            <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: #999;"></i>
                            <p style="margin-top: 10px; color: #999;">Click to upload or replace image</p>
                            <?php endif; ?>
                            </div>
                            <input type="file" name="asset_image" id="assetImage" accept="image/*" style="display: none;">
                        </div>
                    </div>
                    <small class="text-muted">Supported: JPG, PNG, GIF (Max 5MB)</small>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file"></i> Invoice Document</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div id="documentPreviewBox" style="background: #f5f5f5; border: 2px dashed #ddd; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer;">
                            <div id="documentPreviewInner">
                            <?php if ($existingDoc !== ''): ?>
                            <p class="mb-1"><a href="<?php echo htmlspecialchars($existingDoc); ?>" target="_blank" rel="noopener">Open current document</a></p>
                            <p class="mb-0 text-muted small">Click below to replace</p>
                            <?php else: ?>
                            <i class="fas fa-file-upload" style="font-size: 32px; color: #999;"></i>
                            <p style="margin-top: 10px; color: #999;">Click to upload document</p>
                            <?php endif; ?>
                            </div>
                            <input type="file" name="invoice_document" id="invoiceDoc" accept=".pdf,.doc,.docx,.xls,.xlsx" style="display: none;">
                        </div>
                    </div>
                    <small class="text-muted">Supported: PDF, DOC, DOCX, XLS, XLSX (Max 5MB)</small>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-check"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save"></i> Save changes
                    </button>
                    <a href="<?php echo BASE_URL; ?>assets/view/<?php echo (int)$asset['id']; ?>" class="btn btn-secondary w-100">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    document.getElementById('imagePreviewBox').addEventListener('click', function(e) {
        if (e.target.id !== 'assetImage') {
            document.getElementById('assetImage').click();
        }
    });
    document.getElementById('assetImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('imagePreviewInner').innerHTML =
                    '<img src="' + event.target.result + '" style="max-height: 150px; max-width: 100%;" class="rounded border mb-2">' +
                    '<p class="mb-0 text-muted small">New image selected — save to apply</p>';
            };
            reader.readAsDataURL(file);
        }
    });
    document.getElementById('documentPreviewBox').addEventListener('click', function(e) {
        if (e.target.tagName !== 'A' && e.target.id !== 'invoiceDoc') {
            document.getElementById('invoiceDoc').click();
        }
    });
    document.getElementById('invoiceDoc').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            document.getElementById('documentPreviewInner').innerHTML =
                '<i class="fas fa-check-circle" style="color: #27ae60; font-size: 32px;"></i>' +
                '<p style="margin-top: 10px; color: #27ae60;">✓ ' + file.name + '</p>';
        }
    });
    document.getElementById('editAssetForm').addEventListener('submit', function(event) {
        const submitBtn = event.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    });
</script>
