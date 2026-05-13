<style>
.categories-toolbar { position: sticky; top: 76px; z-index: 20; backdrop-filter: blur(10px); background: rgba(255,255,255,.8); border: 1px solid #e9ecef; border-radius: 14px; padding: 16px; margin-bottom: 20px; }
body.dark-mode .categories-toolbar { background: rgba(30,30,30,.8); border-color:#3b3b3b; }
.categories-grid .category-card { border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,.08); transition: all .25s ease; border: 1px solid #edf0f5; }
.categories-grid .category-card:hover { transform: translateY(-4px); box-shadow: 0 18px 35px rgba(0,0,0,.15); }
.category-top { padding: 16px; color: #fff; background: linear-gradient(135deg, var(--cat-color,#667eea), #7b61ff); }
.category-top .title { font-weight: 700; font-size: 1.05rem; margin: 0; }
.category-top .icon { font-size: 1.45rem; opacity: .95; }
.category-body { padding: 16px; }
.metric-chip { background: #f4f7ff; color: #334155; border-radius: 999px; padding: 6px 10px; font-size: .8rem; }
body.dark-mode .metric-chip { background:#1f2430; color:#dbeafe; }
.view-toggle .btn.active { background:#667eea; color:#fff; }
.floating-label .form-control, .floating-label .form-select { height: 48px; border-radius: 10px; }
.floating-label textarea.form-control { height:auto; min-height: 96px; }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="mb-1"><i class="fas fa-tags"></i> Categories</h1>
        <p class="text-muted mb-0">Enterprise category management with smart filtering and bulk actions.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" id="btnAddCategory"><i class="fas fa-plus"></i> Add Category</button>
        <button class="btn btn-outline-secondary" id="btnExportCsv"><i class="fas fa-file-csv"></i> Export CSV</button>
    </div>
</div>

<div class="categories-toolbar">
    <div class="row g-2 align-items-end">
        <div class="col-xl-3 col-md-6">
            <label class="form-label">Search</label>
            <input id="searchInput" class="form-control" placeholder="Search by name/description">
        </div>
        <div class="col-xl-2 col-md-6">
            <label class="form-label">Status</label>
            <select id="statusFilter" class="form-select">
                <option value="">All</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>
        <div class="col-xl-2 col-md-6">
            <label class="form-label">Asset Count</label>
            <select id="assetFilter" class="form-select">
                <option value="">Any</option>
                <option value="zero">0 assets</option>
                <option value="low">1-10 assets</option>
                <option value="high">11+ assets</option>
            </select>
        </div>
        <div class="col-xl-2 col-md-6">
            <label class="form-label">Sort</label>
            <select id="sortFilter" class="form-select">
                <option value="newest">Newest</option>
                <option value="name_asc">Name A-Z</option>
                <option value="name_desc">Name Z-A</option>
            </select>
        </div>
        <div class="col-xl-3 col-md-12 d-flex justify-content-md-end justify-content-start gap-2">
            <div class="btn-group view-toggle" role="group">
                <button class="btn btn-outline-secondary active" id="gridViewBtn"><i class="fas fa-th-large"></i></button>
                <button class="btn btn-outline-secondary" id="listViewBtn"><i class="fas fa-table"></i></button>
            </div>
            <button class="btn btn-outline-secondary" id="resetFilters"><i class="fas fa-undo"></i> Reset</button>
        </div>
    </div>
</div>

<div id="gridContainer" class="row categories-grid g-3">
    <?php foreach ($categories as $category): ?>
        <?php
        $catColor = $category['color'] ?: '#667eea';
        $isActive = (int)$category['is_active'] === 1;
        ?>
        <div class="col-12 col-md-6 col-xl-3 category-item"
             data-id="<?php echo (int)$category['id']; ?>"
             data-name="<?php echo htmlspecialchars(strtolower($category['name'])); ?>"
             data-desc="<?php echo htmlspecialchars(strtolower((string)$category['description'])); ?>"
             data-status="<?php echo (int)$category['is_active']; ?>"
             data-assets="<?php echo (int)$category['asset_count']; ?>"
             data-created="<?php echo htmlspecialchars((string)$category['created_at']); ?>">
            <div class="card category-card h-100">
                <div class="category-top d-flex justify-content-between align-items-start" style="--cat-color: <?php echo htmlspecialchars($catColor); ?>;">
                    <div>
                        <p class="title"><?php echo htmlspecialchars($category['name']); ?></p>
                        <span class="badge <?php echo $isActive ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                    <i class="fas <?php echo htmlspecialchars($category['icon'] ?: 'fa-box'); ?> icon"></i>
                </div>
                <div class="category-body d-flex flex-column">
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($category['description'] ?: 'No description provided.'); ?></p>
                    <div class="d-flex gap-2 flex-wrap mb-3">
                        <span class="metric-chip"><i class="fas fa-boxes-stacked"></i> <?php echo (int)$category['asset_count']; ?> assets</span>
                        <span class="metric-chip"><i class="fas fa-calendar"></i> <?php echo Helper::formatDate($category['created_at'] ?? ''); ?></span>
                    </div>
                    <div class="mt-auto d-grid gap-2">
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-warning js-edit" data-id="<?php echo (int)$category['id']; ?>"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-danger js-delete" data-id="<?php echo (int)$category['id']; ?>"><i class="fas fa-trash"></i> Delete</button>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-outline-primary" href="<?php echo BASE_URL; ?>assets?category=<?php echo (int)$category['id']; ?>"><i class="fas fa-eye"></i> View Assets</a>
                            <a class="btn btn-outline-info" href="<?php echo BASE_URL; ?>qrcode"><i class="fas fa-qrcode"></i> QR Generate</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="tableContainer" class="card d-none">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="categoriesTable">
                <thead>
                    <tr>
                        <th>Icon</th><th>Name</th><th>Description</th><th>Assets</th><th>Status</th><th>Created</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><i class="fas <?php echo htmlspecialchars($category['icon'] ?: 'fa-box'); ?>" style="color: <?php echo htmlspecialchars($category['color'] ?: '#667eea'); ?>"></i></td>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td><?php echo htmlspecialchars((string)$category['description']); ?></td>
                            <td><?php echo (int)$category['asset_count']; ?></td>
                            <td><span class="badge <?php echo ((int)$category['is_active']===1)?'bg-success':'bg-secondary'; ?>"><?php echo ((int)$category['is_active']===1)?'Active':'Inactive'; ?></span></td>
                            <td><?php echo Helper::formatDate($category['created_at'] ?? ''); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning js-edit" data-id="<?php echo (int)$category['id']; ?>"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-danger js-delete" data-id="<?php echo (int)$category['id']; ?>"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="categoryModalTitle">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm" class="row g-3">
                    <input type="hidden" name="id" id="catId">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                    <div class="col-md-6 floating-label">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" name="name" id="catName" required maxlength="100">
                    </div>
                    <div class="col-md-6 floating-label">
                        <label class="form-label">Parent Category</label>
                        <select class="form-select" name="parent_category_id" id="catParent">
                            <option value="">None</option>
                            <?php foreach ($parentCategories as $p): ?>
                                <option value="<?php echo (int)$p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 floating-label">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="catDesc" maxlength="500"></textarea>
                    </div>

                    <div class="col-md-4 floating-label">
                        <label class="form-label">Icon (Font Awesome)</label>
                        <input type="text" class="form-control" name="icon" id="catIcon" placeholder="fa-wifi">
                    </div>
                    <div class="col-md-4 floating-label">
                        <label class="form-label">Color</label>
                        <input type="color" class="form-control form-control-color w-100" name="color" id="catColor" value="#667eea">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="catStatus" checked>
                            <label class="form-check-label" for="catStatus">Active Category</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSaveCategory"><i class="fas fa-save"></i> Save Category</button>
            </div>
        </div>
    </div>
</div>

<script>
const categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));
const categoriesApi = `${window.location.origin}/ict/api/categories`;
const categoryForm = document.getElementById('categoryForm');

function setView(mode) {
    const grid = document.getElementById('gridContainer');
    const table = document.getElementById('tableContainer');
    document.getElementById('gridViewBtn').classList.toggle('active', mode === 'grid');
    document.getElementById('listViewBtn').classList.toggle('active', mode === 'list');
    grid.classList.toggle('d-none', mode !== 'grid');
    table.classList.toggle('d-none', mode !== 'list');
}

function applyFilters() {
    const q = document.getElementById('searchInput').value.toLowerCase().trim();
    const status = document.getElementById('statusFilter').value;
    const assets = document.getElementById('assetFilter').value;
    const sort = document.getElementById('sortFilter').value;
    const items = [...document.querySelectorAll('.category-item')];

    items.forEach(el => {
        const matchQ = !q || el.dataset.name.includes(q) || el.dataset.desc.includes(q);
        const matchStatus = !status || el.dataset.status === status;
        const count = parseInt(el.dataset.assets || '0', 10);
        const matchAssets = !assets || (assets === 'zero' ? count === 0 : (assets === 'low' ? count > 0 && count <= 10 : count > 10));
        el.classList.toggle('d-none', !(matchQ && matchStatus && matchAssets));
    });

    const parent = document.getElementById('gridContainer');
    const visible = items.filter(i => !i.classList.contains('d-none'));
    visible.sort((a,b) => {
        if (sort === 'name_asc') return a.dataset.name.localeCompare(b.dataset.name);
        if (sort === 'name_desc') return b.dataset.name.localeCompare(a.dataset.name);
        return new Date(b.dataset.created) - new Date(a.dataset.created);
    });
    visible.forEach(v => parent.appendChild(v));
}

async function apiRequest(url, options = {}) {
    const response = await fetch(url, options);
    const payload = await response.json();
    if (!response.ok || payload.success === false) {
        throw new Error(payload.message || 'Request failed');
    }
    return payload;
}

function resetForm() {
    categoryForm.reset();
    document.getElementById('catId').value = '';
    document.getElementById('catColor').value = '#667eea';
    document.getElementById('catStatus').checked = true;
}

document.getElementById('btnAddCategory').addEventListener('click', () => {
    resetForm();
    document.getElementById('categoryModalTitle').textContent = 'Add Category';
    categoryModal.show();
});

document.querySelectorAll('.js-edit').forEach(btn => btn.addEventListener('click', async () => {
    try {
        const id = btn.dataset.id;
        const res = await apiRequest(`${categoriesApi}?action=get&id=${id}`);
        const c = res.data;
        document.getElementById('categoryModalTitle').textContent = 'Edit Category';
        document.getElementById('catId').value = c.id;
        document.getElementById('catName').value = c.name || '';
        document.getElementById('catDesc').value = c.description || '';
        document.getElementById('catIcon').value = c.icon || '';
        document.getElementById('catColor').value = c.color || '#667eea';
        document.getElementById('catStatus').checked = parseInt(c.is_active || 0, 10) === 1;
        document.getElementById('catParent').value = c.parent_category_id || '';
        categoryModal.show();
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    }
}));

document.getElementById('btnSaveCategory').addEventListener('click', async () => {
    try {
        const fd = new FormData(categoryForm);
        fd.set('is_active', document.getElementById('catStatus').checked ? '1' : '0');
        fd.set('action', document.getElementById('catId').value ? 'update' : 'create');
        const payload = new URLSearchParams(fd);
        await apiRequest(`${categoriesApi}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: payload
        });
        Swal.fire('Saved', 'Category saved successfully', 'success').then(() => location.reload());
    } catch (err) {
        Swal.fire('Validation Error', err.message, 'warning');
    }
});

document.querySelectorAll('.js-delete').forEach(btn => btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const yes = await Swal.fire({title: 'Delete category?', text: 'This action can be reverted only by DB restore.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete'});
    if (!yes.isConfirmed) return;
    try {
        const csrf = document.querySelector('input[name="csrf_token"]').value;
        await apiRequest(`${categoriesApi}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action:'delete', id, csrf_token: csrf})
        });
        Swal.fire('Deleted', 'Category deleted', 'success').then(() => location.reload());
    } catch (err) {
        Swal.fire('Cannot Delete', err.message, 'error');
    }
}));

['searchInput','statusFilter','assetFilter','sortFilter'].forEach(id => document.getElementById(id).addEventListener('input', applyFilters));
document.getElementById('resetFilters').addEventListener('click', () => {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('assetFilter').value = '';
    document.getElementById('sortFilter').value = 'newest';
    applyFilters();
});
document.getElementById('gridViewBtn').addEventListener('click', () => setView('grid'));
document.getElementById('listViewBtn').addEventListener('click', () => setView('list'));

document.getElementById('btnExportCsv').addEventListener('click', () => {
    window.location.href = `${categoriesApi}?action=export_csv`;
});

if (window.jQuery && $('#categoriesTable').length) {
    $('#categoriesTable').DataTable({pageLength: 10, order: [[5, 'desc']]});
}
</script>
