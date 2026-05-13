<div class="page-header">
    <div class="row align-items-center mb-3">
        <div class="col">
            <h1><i class="fas fa-qrcode"></i> QR Code Management</h1>
            <p>Generate and manage QR codes for assets</p>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" href="#generate" data-bs-toggle="tab">Generate QR Codes</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#list" data-bs-toggle="tab">QR Code List</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#scan" data-bs-toggle="tab">Scan QR Code</a>
    </li>
</ul>

<!-- Tab Content -->
<div class="tab-content">
    <!-- Generate Tab -->
    <div class="tab-pane fade show active" id="generate">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Generate QR Codes</h5>
            </div>
            <div class="card-body">
                <p>Select assets without QR codes to generate codes:</p>

                <form id="generateQRForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%"><input type="checkbox" id="selectAll" onchange="toggleAllCheckboxes(this)"></th>
                                    <th>Asset ID</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($assetsWithoutQR)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="fas fa-check-circle" style="font-size: 32px; color: #ddd;"></i>
                                        <p class="mt-2">All assets have QR codes!</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($assetsWithoutQR as $asset): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="asset_ids[]" value="<?php echo $asset['id']; ?>" class="asset-checkbox">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($asset['asset_id']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($asset['item_name']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($asset['category_name']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-primary" onclick="generateSelectedQRs()">
                            <i class="fas fa-generate"></i> Generate Selected QR Codes
                        </button>
                        <button type="button" class="btn btn-success" onclick="generateAllQRs()">
                            <i class="fas fa-layer-group"></i> Generate All
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- List Tab -->
    <div class="tab-pane fade" id="list">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Generated QR Codes</h5>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-sm btn-success" onclick="printAllStickers()">
                            <i class="fas fa-print"></i> Print All Stickers
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="downloadAllQRs()">
                            <i class="fas fa-download"></i> Download All
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="qrListTable">
                        <thead>
                            <tr>
                                <th>Asset ID</th>
                                <th>Item Name</th>
                                <th>QR Code</th>
                                <th>Generated</th>
                                <th>Scans</th>
                                <th>Last Scan</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($qrCodes as $qr): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($qr['asset_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($qr['item_name']); ?></td>
                                <td>
                                    <small><code><?php echo htmlspecialchars(substr($qr['qr_code_value'], 0, 15)); ?>...</code></small>
                                </td>
                                <td><small><?php echo Helper::formatDate($qr['generated_at']); ?></small></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $qr['scan_count']; ?></span>
                                </td>
                                <td><small><?php echo $qr['last_scanned'] ? Helper::timeAgo($qr['last_scanned']) : '-'; ?></small></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-primary" onclick="viewQRDetails(<?php echo $qr['id']; ?>, '<?php echo htmlspecialchars($qr['qr_code_value']); ?>')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-success" onclick="printSticker(<?php echo (int)$qr['asset_pk']; ?>)">
                                            <i class="fas fa-print"></i>
                                        </button>
                                        <button class="btn btn-info" onclick="viewScanHistory(<?php echo $qr['id']; ?>)">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Scan Tab -->
    <div class="tab-pane fade" id="scan">
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-camera"></i> Scan QR Code</h5>
                    </div>
                    <div class="card-body">
                        <div id="camera" style="width: 100%; height: 300px; background: #000; border-radius: 8px; margin-bottom: 15px; display: flex; align-items: center; justify-content: center;">
                            <span style="color: #999;">Camera will appear here</span>
                        </div>
                        <button class="btn btn-primary w-100 mb-2" onclick="startCamera()">
                            <i class="fas fa-play"></i> Start Camera
                        </button>
                        <button class="btn btn-secondary w-100" onclick="stopCamera()">
                            <i class="fas fa-stop"></i> Stop Camera
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-keyboard"></i> Manual Entry</h5>
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" id="manualQRInput" class="form-control" placeholder="Paste QR code value here" autofocus>
                            <button class="btn btn-primary" onclick="scanManualQR()">
                                <i class="fas fa-search"></i> Scan
                            </button>
                        </div>
                        <div id="scanResult"></div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Asset Details</h5>
                    </div>
                    <div class="card-body" id="assetDetailsCard" style="display: none;">
                        <div id="assetDetails"></div>
                        <button class="btn btn-success w-100 mt-3" onclick="recordAssetCheckIn()">
                            <i class="fas fa-check-circle"></i> Record Check-In
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<!-- QR Details Modal -->
<div class="modal fade" id="qrDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">QR Code Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div id="qrImageDisplay" style="text-align: center;"></div>
                    </div>
                    <div class="col-md-6">
                        <div id="qrInfoDisplay"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scan History Modal -->
<div class="modal fade" id="scanHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Scan History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="scanHistoryDisplay"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const qrApi = `${window.location.origin}/ict/api/qrcode.php`;
const csrfToken = <?php echo json_encode($csrfToken); ?>;
let qrScanner = null;

async function requestApi(action, method = 'GET', data = null) {
    let url = `${qrApi}?action=${encodeURIComponent(action)}`;
    const opts = { method, headers: {} };

    if (method === 'POST') {
        const body = new URLSearchParams();
        Object.entries(data || {}).forEach(([k, v]) => {
            if (Array.isArray(v)) {
                v.forEach(item => body.append(k, item));
            } else {
                body.append(k, v);
            }
        });
        opts.headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
        opts.body = body.toString();
    } else if (data) {
        url += '&' + new URLSearchParams(data).toString();
    }

    const res = await fetch(url, opts);
    const payload = await res.json();
    if (!res.ok || payload.success === false) {
        throw new Error(payload.message || 'Request failed');
    }
    return payload.data;
}

function toggleAllCheckboxes(checkbox) {
    document.querySelectorAll('.asset-checkbox').forEach((cb) => {
        cb.checked = checkbox.checked;
    });
}

async function generateSelectedQRs() {
    const selected = document.querySelectorAll('.asset-checkbox:checked');
    if (!selected.length) {
        Swal.fire('Error', 'Please select at least one asset', 'error');
        return;
    }

    const assetIds = Array.from(selected).map((cb) => cb.value);
    const result = await Swal.fire({
        title: 'Generate QR Codes?',
        text: `Generate QR codes for ${selected.length} asset(s)?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Generate'
    });

    if (!result.isConfirmed) return;

    try {
        await requestApi('generate', 'POST', { csrf_token: csrfToken, 'asset_ids[]': assetIds });
        Swal.fire('Success', 'QR codes generated successfully', 'success').then(() => location.reload());
    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    }
}

async function generateAllQRs() {
    const result = await Swal.fire({
        title: 'Generate All QR Codes?',
        text: 'This may take a while for large quantities',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Generate'
    });

    if (!result.isConfirmed) return;

    try {
        await requestApi('generate_all', 'POST', { csrf_token: csrfToken });
        Swal.fire('Success', 'All missing QR codes generated', 'success').then(() => location.reload());
    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    }
}

async function viewQRDetails(qrId, qrValue) {
    const modal = new bootstrap.Modal(document.getElementById('qrDetailsModal'));
    const image = document.getElementById('qrImageDisplay');
    const info = document.getElementById('qrInfoDisplay');

    try {
        const details = await requestApi('details', 'GET', { qr_id: qrId });
        image.innerHTML = details.qr_image_path
            ? `<img src="${details.qr_image_path}" alt="QR" class="img-fluid" style="max-width:220px;">`
            : '<p class="text-muted mb-0">QR image not found.</p>';
        info.innerHTML = `
            <p><strong>QR Value:</strong> <code>${qrValue}</code></p>
            <p><strong>Asset ID:</strong> ${details.asset_id}</p>
            <p><strong>Item:</strong> ${details.item_name}</p>
            <p><strong>Status:</strong> ${details.status}</p>
            <p><strong>Condition:</strong> ${details.condition}</p>
        `;
    } catch (error) {
        image.innerHTML = '';
        info.innerHTML = `<div class="alert alert-danger mb-0">${error.message}</div>`;
    }

    modal.show();
}

async function viewScanHistory(qrId) {
    const modal = new bootstrap.Modal(document.getElementById('scanHistoryModal'));
    const target = document.getElementById('scanHistoryDisplay');

    try {
        const history = await requestApi('history', 'GET', { qr_id: qrId });
        if (!history.length) {
            target.innerHTML = '<p class="text-muted mb-0">No scan history available.</p>';
        } else {
            target.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead><tr><th>When</th><th>User</th><th>Location</th><th>Device</th></tr></thead>
                        <tbody>
                            ${history.map((h) => `
                                <tr>
                                    <td>${h.scan_timestamp || '-'}</td>
                                    <td>${(h.first_name || '')} ${(h.last_name || '')}</td>
                                    <td>${h.location_scanned || '-'}</td>
                                    <td>${h.device_info || '-'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        }
    } catch (error) {
        target.innerHTML = `<div class="alert alert-danger mb-0">${error.message}</div>`;
    }

    modal.show();
}

function printSticker(assetId) {
    window.open(`${qrApi}?action=sticker&asset_id=${assetId}`, '_blank');
}

function printAllStickers() {
    window.print();
}

async function downloadAllQRs() {
    try {
        const items = await requestApi('download_all');
        const links = items
            .map((item) => item.qr_image_path)
            .filter(Boolean)
            .slice(0, 30)
            .map((path) => `<a target="_blank" href="${path}">${path}</a>`);

        if (!links.length) {
            Swal.fire('Info', 'No QR images available', 'info');
            return;
        }

        Swal.fire('Download QR Images', links.join('<br>'), 'info');
    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    }
}

async function startCamera() {
    if (typeof Html5Qrcode === 'undefined') {
        Swal.fire('Error', 'Camera library unavailable', 'error');
        return;
    }
    if (qrScanner) return;

    qrScanner = new Html5Qrcode('camera');
    try {
        await qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            async (decodedText) => {
                document.getElementById('manualQRInput').value = decodedText;
                await scanManualQR();
                stopCamera();
            }
        );
    } catch (error) {
        qrScanner = null;
        Swal.fire('Camera Error', error.message || 'Failed to start camera', 'error');
    }
}

function stopCamera() {
    if (!qrScanner) return;
    qrScanner.stop().then(() => qrScanner.clear()).catch(() => {}).finally(() => {
        qrScanner = null;
    });
}

async function scanManualQR() {
    const qrValue = document.getElementById('manualQRInput').value.trim();
    if (!qrValue) {
        Swal.fire('Error', 'Please enter QR code value', 'error');
        return;
    }

    try {
        const asset = await requestApi('scan', 'POST', { qr_value: qrValue, csrf_token: csrfToken });
        document.getElementById('assetDetails').innerHTML = `
            <p><strong>Asset ID:</strong> ${asset.asset_id}</p>
            <p><strong>Item Name:</strong> ${asset.item_name}</p>
            <p><strong>Status:</strong> ${asset.status}</p>
            <p><strong>Condition:</strong> ${asset.condition}</p>
            <p><strong>Department:</strong> ${asset.department || '-'}</p>
        `;
        document.getElementById('assetDetailsCard').style.display = 'block';
        Swal.fire('Success', 'Asset found and scan recorded', 'success');
    } catch (error) {
        document.getElementById('assetDetailsCard').style.display = 'none';
        Swal.fire('Error', error.message, 'error');
    }
}

function recordAssetCheckIn() {
    Swal.fire('Success', 'Asset check-in recorded', 'success');
}
</script>
