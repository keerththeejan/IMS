<div class="page-header">
    <h1><i class="fas fa-file-pdf"></i> Reports</h1>
    <p>Generate comprehensive inventory and asset reports</p>
</div>

<div class="row">
    <!-- Inventory Report -->
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list"></i> Inventory Report</h5>
            </div>
            <div class="card-body">
                <p>Complete list of all assets with details and values.</p>
                <div class="btn-group w-100" role="group">
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=inventory&format=csv" class="btn btn-outline-primary">
                        <i class="fas fa-file-csv"></i> CSV
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=inventory&format=excel" class="btn btn-outline-primary">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=inventory&format=pdf" class="btn btn-outline-primary">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Missing Assets Report -->
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-search"></i> Missing Assets</h5>
            </div>
            <div class="card-body">
                <p>Report of all missing and unaccounted assets.</p>
                <div class="btn-group w-100" role="group">
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=missing&format=csv" class="btn btn-outline-danger">
                        <i class="fas fa-file-csv"></i> CSV
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=missing&format=excel" class="btn btn-outline-danger">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=missing&format=pdf" class="btn btn-outline-danger">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Damaged Assets Report -->
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-wrench"></i> Damaged Assets</h5>
            </div>
            <div class="card-body">
                <p>Report of all damaged and under-repair assets.</p>
                <div class="btn-group w-100" role="group">
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=damaged&format=csv" class="btn btn-outline-warning">
                        <i class="fas fa-file-csv"></i> CSV
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=damaged&format=excel" class="btn btn-outline-warning">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=damaged&format=pdf" class="btn btn-outline-warning">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- F.R.858 Report -->
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> F.R.858 Survey Report</h5>
            </div>
            <div class="card-body">
                <p>Government property survey form report.</p>
                <div class="btn-group w-100" role="group">
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=fr858&format=csv" class="btn btn-outline-success">
                        <i class="fas fa-file-csv"></i> CSV
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=fr858&format=excel" class="btn btn-outline-success">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                    <a href="<?php echo BASE_URL; ?>reports?action=generate&type=fr858&format=pdf" class="btn btn-outline-success">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Reports -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-cog"></i> Advanced Reports</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="form-group">
                    <label>Report Type</label>
                    <select class="form-control" id="reportType">
                        <option value="">Select Report</option>
                        <option value="depreciation">Asset Depreciation</option>
                        <option value="value">Asset Value Analysis</option>
                        <option value="category">Category Distribution</option>
                        <option value="location">Location-wise</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="form-group">
                    <label>Date From</label>
                    <input type="date" class="form-control">
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="form-group">
                    <label>Date To</label>
                    <input type="date" class="form-control">
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary w-100" id="btnAdvancedGenerate" type="button">
                        <i class="fas fa-sync"></i> Generate
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Reports -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-history"></i> Generated Reports</h5>
    </div>
    <div class="card-body">
        <p class="text-muted"><i class="fas fa-info-circle"></i> Downloaded reports are generated instantly from current live data.</p>
    </div>
</div>

<script>
document.getElementById('btnAdvancedGenerate')?.addEventListener('click', function () {
    const reportType = document.getElementById('reportType')?.value;
    if (!reportType) {
        Swal.fire('Select Report Type', 'Please choose a report type first.', 'warning');
        return;
    }

    const mapped = ['depreciation', 'value', 'category', 'location'].includes(reportType) ? 'inventory' : reportType;
    window.location.href = `<?php echo BASE_URL; ?>reports?action=generate&type=${encodeURIComponent(mapped)}&format=csv`;
});
</script>
