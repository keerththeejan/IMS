<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-file-import"></i> Import Assets</h1>
        <p class="text-muted mb-0">Bulk import assets from CSV with automatic QR generation.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>assets" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Assets
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (!empty($summary)): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="alert alert-info mb-0"><strong>Total:</strong> <?php echo (int)$summary['total']; ?></div></div>
        <div class="col-md-4"><div class="alert alert-success mb-0"><strong>Created:</strong> <?php echo (int)$summary['created']; ?></div></div>
        <div class="col-md-4"><div class="alert alert-danger mb-0"><strong>Failed:</strong> <?php echo (int)$summary['failed']; ?></div></div>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-upload"></i> Upload CSV</h5>
        <a href="<?php echo BASE_URL; ?>assets/import?download=template" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-download"></i> Download import template
        </a>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="mb-3">
                <label class="form-label">CSV File</label>
                <input type="file" name="import_file" accept=".csv,text/csv" class="form-control" required>
                <small class="text-muted">Required columns: <code>item_name</code> and either <code>category_id</code> or <code>category</code>.</small>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-file-import"></i> Start Import
            </button>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-table"></i> Supported CSV Columns</h5>
    </div>
    <div class="card-body">
        <code>asset_id,item_name,category_id,category,brand,model,serial_number,quantity,condition,status,department,assigned_person,remarks,asset_value,current_value</code>
    </div>
</div>

<?php if (!empty($results)): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-list-check"></i> Import Results</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover" id="importResultsTable">
                    <thead>
                        <tr>
                            <th>Line</th>
                            <th>Status</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                            <tr>
                                <td><?php echo (int)$r['line']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $r['status'] === 'created' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars((string)$r['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars((string)$r['message']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    if (window.jQuery && $('#importResultsTable').length) {
        $('#importResultsTable').DataTable({ pageLength: 25, order: [[0, 'asc']] });
    }
    </script>
<?php endif; ?>
