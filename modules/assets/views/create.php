<div class="page-header">
    <div class="row align-items-center mb-3">
        <div class="col">
            <h1><i class="fas fa-plus-circle"></i> Create New Asset</h1>
            <p>Add a new item to the inventory</p>
        </div>
        <div class="col-auto">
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

<form method="POST" enctype="multipart/form-data" id="createAssetForm">
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Basic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item Name *</label>
                            <input type="text" name="item_name" class="form-control" placeholder="e.g., Dell Laptop ProBook" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category *</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control" placeholder="e.g., Dell">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" class="form-control" placeholder="e.g., ProBook 450">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" placeholder="e.g., SN12345678">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Condition *</label>
                            <select name="condition" class="form-control" required>
                                <?php foreach ($conditions as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo $key === 'good' ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-control" required>
                                <?php foreach ($statuses as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo $key === 'active' ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Depreciation Rate (%)</label>
                            <input type="number" name="depreciation_rate" class="form-control" value="10" min="0" max="100" step="0.1">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Location & Department -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Location & Department</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room/Lab</label>
                            <select name="room_id" class="form-control">
                                <option value="">Select Location</option>
                                <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['id']; ?>"><?php echo htmlspecialchars($room['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control" placeholder="e.g., ICT Department">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Section/Page Number</label>
                            <input type="text" name="section_page_number" class="form-control" placeholder="e.g., A-1">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Government Ledger Number</label>
                            <input type="text" name="government_ledger_number" class="form-control" placeholder="e.g., FR-858-001">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Assigned Person</label>
                        <input type="text" name="assigned_person" class="form-control" placeholder="Name or ID of responsible person">
                    </div>
                </div>
            </div>

            <!-- Financial Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-money-bill-alt"></i> Financial Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Asset Value (LKR)</label>
                            <input type="number" name="asset_value" class="form-control" placeholder="0.00" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Current Value (LKR)</label>
                            <input type="number" name="current_value" class="form-control" placeholder="0.00" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" class="form-control">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Warranty Expiry Date</label>
                            <input type="date" name="warranty_date" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Remarks -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-sticky-note"></i> Additional Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Add any additional notes..."></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- File Uploads -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-image"></i> Asset Image</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div id="imagePreview" style="background: #f5f5f5; border: 2px dashed #ddd; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: #999;"></i>
                            <p style="margin-top: 10px; color: #999;">Click to upload or drag image</p>
                            <input type="file" name="asset_image" id="assetImage" accept="image/*" style="display: none;">
                        </div>
                    </div>
                    <small class="text-muted">Supported: JPG, PNG, GIF (Max 5MB)</small>
                </div>
            </div>

            <!-- Document Upload -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file"></i> Invoice Document</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div id="documentPreview" style="background: #f5f5f5; border: 2px dashed #ddd; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer;">
                            <i class="fas fa-file-upload" style="font-size: 32px; color: #999;"></i>
                            <p style="margin-top: 10px; color: #999;">Click to upload document</p>
                            <input type="file" name="invoice_document" id="invoiceDoc" accept=".pdf,.doc,.docx,.xls,.xlsx" style="display: none;">
                        </div>
                    </div>
                    <small class="text-muted">Supported: PDF, DOC, DOCX, XLS, XLSX (Max 5MB)</small>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-check"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save"></i> Create Asset
                    </button>
                    <a href="<?php echo BASE_URL; ?>assets" class="btn btn-secondary w-100">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    // Image preview
    document.getElementById('imagePreview').addEventListener('click', function() {
        document.getElementById('assetImage').click();
    });
    
    document.getElementById('assetImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('imagePreview').innerHTML = '<img src="' + event.target.result + '" style="max-height: 150px; max-width: 100%;">';
            };
            reader.readAsDataURL(file);
        }
    });

    // Document preview
    document.getElementById('documentPreview').addEventListener('click', function() {
        document.getElementById('invoiceDoc').click();
    });

    document.getElementById('invoiceDoc').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            document.getElementById('documentPreview').innerHTML = '<i class="fas fa-check-circle" style="color: #27ae60; font-size: 32px;"></i><p style="margin-top: 10px; color: #27ae60;">✓ ' + file.name + '</p>';
        }
    });

    // Form submission
    document.getElementById('createAssetForm').addEventListener('submit', function(event) {
        // Add loading state
        const submitBtn = event.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    });
</script>
