<div class="page-header">
    <div class="row align-items-center mb-3">
        <div class="col">
            <h1><i class="fas fa-box"></i> Asset Inventory</h1>
            <p>Manage and track all inventory items</p>
        </div>
        <div class="col-auto">
            <?php if ($user['role'] !== 'viewer'): ?>
            <a href="<?php echo BASE_URL; ?>assets/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Asset
            </a>
            <a href="<?php echo BASE_URL; ?>assets/import" class="btn btn-secondary">
                <i class="fas fa-upload"></i> Bulk Import
            </a>
            <button class="btn btn-info" onclick="openQRScanner()">
                <i class="fas fa-qrcode"></i> QR Scanner
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search asset, ID, serial..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="col-md-2">
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($_GET['category'] ?? '') === (string)$cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">All Status</option>
                        <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo ($_GET['status'] ?? '') === $key ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="condition" class="form-control">
                        <option value="">All Conditions</option>
                        <?php foreach ($GLOBALS['ASSET_CONDITION'] as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo ($_GET['condition'] ?? '') === $key ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assets Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            Assets (<?php echo number_format($pagination['total']); ?> total)
            <span class="badge bg-info" style="float: right;">Page <?php echo $pagination['current_page']; ?> of <?php echo $pagination['total_pages']; ?></span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped" id="assetsTable">
                <thead>
                    <tr>
                        <th width="10%">Asset ID</th>
                        <th width="15%">Item Name</th>
                        <th width="12%">Category</th>
                        <th width="10%">Serial Number</th>
                        <th width="10%">Status</th>
                        <th width="10%">Condition</th>
                        <th width="12%">Location</th>
                        <th width="10%">Value</th>
                        <th width="5%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assets)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <i class="fas fa-inbox" style="font-size: 32px; color: #ddd;"></i>
                            <p class="mt-2" style="color: #999;">No assets found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($assets as $asset): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($asset['asset_id']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($asset['item_name']); ?></td>
                        <td>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($asset['category_name']); ?></span>
                        </td>
                        <td><small><?php echo htmlspecialchars($asset['serial_number'] ?? '-'); ?></small></td>
                        <td>
                            <?php 
                            $statusClass = match($asset['status']) {
                                'active' => 'bg-success',
                                'in_use' => 'bg-info',
                                'damaged' => 'bg-danger',
                                'missing' => 'bg-warning text-dark',
                                'repair' => 'bg-secondary',
                                'disposed' => 'bg-dark',
                                'surplus' => 'bg-warning text-dark',
                                'deficiency' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $asset['status'])); ?></span>
                        </td>
                        <td>
                            <?php 
                            $condClass = match($asset['condition']) {
                                'new' => 'bg-success',
                                'good' => 'bg-info',
                                'fair' => 'bg-warning text-dark',
                                'damaged' => 'bg-danger',
                                'missing' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $condClass; ?>"><?php echo ucfirst($asset['condition']); ?></span>
                        </td>
                        <td><small><?php echo htmlspecialchars($asset['room_name'] ?? '-'); ?></small></td>
                        <td><?php echo Helper::formatCurrency($asset['asset_value']); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="<?php echo BASE_URL; ?>assets/view/<?php echo $asset['id']; ?>" class="btn btn-primary" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($user['role'] !== 'viewer'): ?>
                                <a href="<?php echo BASE_URL; ?>assets/edit/<?php echo $asset['id']; ?>" class="btn btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-danger" onclick="deleteAsset(<?php echo $asset['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <?php if ($pagination['has_previous']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=1&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">First</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">Previous</a>
                </li>
                <?php endif; ?>

                <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>

                <?php if ($pagination['has_next']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">Next</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $pagination['total_pages']; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">Last</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<script>
function deleteAsset(id) {
    Swal.fire({
        title: 'Delete Asset?',
        text: 'This action cannot be undone',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?php echo BASE_URL; ?>api/assets/delete?id=' + id;
        }
    });
}

function openQRScanner() {
    window.location.href = '<?php echo BASE_URL; ?>qrcode#scan';
}

// Initialize DataTable
// $(document).ready(function() {
//     $('#assetsTable').DataTable({
//         pageLength: 20,
//         responsive: true
//     });
// });
</script>
