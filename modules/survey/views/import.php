<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1><i class="fas fa-file-import"></i> F.R.858 OCR Import</h1>
            <p class="mb-0">Upload scanned government survey forms and convert to assets with OCR.</p>
        </div>
        <a href="<?php echo BASE_URL; ?>survey" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Survey</a>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-upload"></i> Upload F.R.858 Document</h5></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" id="ocrUploadForm">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label class="form-label">Supported types: JPG, PNG, PDF</label>
                    <input type="file" class="form-control" name="survey_file" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-magic"></i> Run OCR</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($import)): ?>
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Import Summary - <?php echo htmlspecialchars($import['import_code']); ?></h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3"><strong>Status:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($import['status']); ?></span></div>
            <div class="col-md-3"><strong>Rows Extracted:</strong> <?php echo (int)$import['extracted_rows']; ?></div>
            <div class="col-md-3"><strong>OCR Confidence:</strong> <?php echo number_format((float)$import['confidence_avg'], 2); ?>%</div>
            <div class="col-md-3"><strong>File:</strong> <?php echo htmlspecialchars($import['source_file_name']); ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-table"></i> Preview & Edit Before Import</h5>
        <button class="btn btn-sm btn-warning" id="toggleDuplicates">Highlight Duplicates</button>
    </div>
    <div class="card-body">
        <form method="POST" id="confirmImportForm">
            <input type="hidden" name="action" value="confirm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <input type="hidden" name="import_id" value="<?php echo (int)$import['id']; ?>">
            <input type="hidden" name="rows_json" id="rows_json" value="[]">

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="previewTable">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Section/Page</th>
                            <th>Ledger</th>
                            <th>Actual</th>
                            <th>Surplus</th>
                            <th>Deficiency</th>
                            <th>Remarks</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Duplicate Check</th>
                            <th>Skip</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr data-row-id="<?php echo (int)$row['id']; ?>" class="<?php echo $row['is_duplicate'] ? 'table-warning' : ''; ?>">
                                <td><input class="form-control form-control-sm" data-k="item_name" value="<?php echo htmlspecialchars($row['item_name']); ?>"></td>
                                <td><input class="form-control form-control-sm" data-k="section_page" value="<?php echo htmlspecialchars($row['section_page']); ?>"></td>
                                <td><input class="form-control form-control-sm" type="number" data-k="ledger_balance" value="<?php echo (int)$row['ledger_balance']; ?>"></td>
                                <td><input class="form-control form-control-sm" type="number" data-k="actual_balance" value="<?php echo (int)$row['actual_balance']; ?>"></td>
                                <td><input class="form-control form-control-sm" type="number" data-k="surplus" value="<?php echo (int)$row['surplus']; ?>"></td>
                                <td><input class="form-control form-control-sm" type="number" data-k="deficiency" value="<?php echo (int)$row['deficiency']; ?>"></td>
                                <td><input class="form-control form-control-sm" data-k="remarks" value="<?php echo htmlspecialchars((string)$row['remarks']); ?>"></td>
                                <td><input class="form-control form-control-sm" data-k="category_name" value="<?php echo htmlspecialchars((string)$row['category_name']); ?>"></td>
                                <td>
                                    <select class="form-select form-select-sm" data-k="suggested_status">
                                        <?php foreach ($GLOBALS['ASSET_STATUS'] as $k => $label): ?>
                                            <option value="<?php echo htmlspecialchars($k); ?>" <?php echo ($row['suggested_status'] === $k) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <?php if ($row['is_duplicate']): ?>
                                        <span class="badge bg-warning text-dark"><?php echo htmlspecialchars((string)$row['duplicate_reason']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success">No duplicate</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><input type="checkbox" data-k="skip"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-success"><i class="fas fa-check-circle"></i> Confirm Import & Create Assets</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('confirmImportForm')?.addEventListener('submit', function (e) {
    const rows = [];
    document.querySelectorAll('#previewTable tbody tr').forEach(tr => {
        const row = { id: parseInt(tr.dataset.rowId, 10) };
        tr.querySelectorAll('[data-k]').forEach(input => {
            const key = input.dataset.k;
            row[key] = (input.type === 'checkbox') ? input.checked : input.value;
        });
        rows.push(row);
    });
    document.getElementById('rows_json').value = JSON.stringify(rows);
});

document.getElementById('toggleDuplicates')?.addEventListener('click', function () {
    document.querySelectorAll('#previewTable tbody tr.table-warning').forEach(row => {
        row.style.display = row.style.display === 'none' ? '' : 'none';
    });
});
</script>
