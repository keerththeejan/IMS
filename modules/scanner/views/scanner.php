<div class="scanner-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h1 class="h2 fw-bold text-white mb-1"><i class="fas fa-qrcode me-2"></i>Smart Scanner</h1>
            <p class="text-white-50 mb-0">QR &amp; barcode · Camera or USB wedge · Instant asset lookup</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-light btn-sm" id="btnTheme"><i class="fas fa-moon"></i></button>
            <a href="<?php echo BASE_URL; ?>scanner/analytics" class="btn btn-outline-light btn-sm"><i class="fas fa-chart-line"></i> Analytics</a>
            <a href="<?php echo BASE_URL; ?>assets" class="btn btn-light btn-sm"><i class="fas fa-box"></i> Assets</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="scanner-glass p-3 p-md-4 rounded-4 position-relative" id="scanShell">
            <div id="reader" class="rounded-3 overflow-hidden"></div>
            <div class="scan-flash position-absolute top-0 start-0 w-100 h-100 pointer-events-none rounded-4" id="scanFlash" style="opacity:0; background: rgba(46,204,113,0.35); transition: opacity .35s;"></div>
        </div>
        <p class="small text-muted mt-2 mb-0"><i class="fas fa-info-circle"></i> HTTPS recommended for camera on some devices. Allow camera when prompted.</p>
    </div>
    <div class="col-lg-5">
        <div class="scanner-glass p-4 rounded-4 mb-3">
            <h5 class="text-white mb-3">USB barcode scanner</h5>
            <p class="text-white-50 small">Focus the field below, scan with a wedge scanner, press Enter.</p>
            <input type="text" class="form-control form-control-lg mb-2" id="wedgeInput" autocomplete="off" placeholder="Scan here…" aria-label="USB scanner input">
            <button type="button" class="btn btn-primary w-100" id="wedgeSubmit"><i class="fas fa-search"></i> Lookup</button>
        </div>
        <div class="scanner-glass p-4 rounded-4">
            <h5 class="text-white mb-2">Continuous mode</h5>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="continuousMode">
                <label class="form-check-label text-white-50" for="continuousMode">Stay on camera after a match (inventory pass)</label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="soundOn" checked>
                <label class="form-check-label text-white-50" for="soundOn">Beep on success</label>
            </div>
        </div>
    </div>
</div>

<input type="hidden" id="csrfToken" value="<?php echo htmlspecialchars($csrfToken); ?>">
<meta name="base-url" content="<?php echo htmlspecialchars(rtrim(BASE_URL, '/')); ?>">

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function() {
    const BASE = (document.querySelector('meta[name="base-url"]') || {}).content || '';
    const csrf = document.getElementById('csrfToken').value;
    const flash = document.getElementById('scanFlash');
    const body = document.body;

    function playBeep() {
        if (!document.getElementById('soundOn').checked) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.connect(g); g.connect(ctx.destination);
            o.frequency.value = 880;
            g.gain.setValueAtTime(0.08, ctx.currentTime);
            o.start();
            o.stop(ctx.currentTime + 0.12);
        } catch (e) {}
    }

    function pulseSuccess() {
        flash.style.opacity = '1';
        setTimeout(() => { flash.style.opacity = '0'; }, 400);
        if (navigator.vibrate) navigator.vibrate(60);
        playBeep();
    }

    async function resolveRaw(raw) {
        const fd = new FormData();
        fd.append('action', 'resolve');
        fd.append('csrf_token', csrf);
        fd.append('raw', raw);
        fd.append('device_type', /Mobile|Android|iPhone/i.test(navigator.userAgent || '') ? 'mobile' : 'desktop');
        const res = await fetch(BASE + '/api/tracking.php', { method: 'POST', body: fd, credentials: 'same-origin' });
        const json = await res.json();
        return json;
    }

    async function handleDecoded(text) {
        const trimmed = (text || '').trim();
        if (!trimmed) return;
        try {
            const json = await resolveRaw(trimmed);
            if (!json.success) {
                Swal.fire({ icon: 'error', title: 'Not found', text: json.message || 'No asset matches this code.', confirmButtonColor: '#667eea' });
                return;
            }
            pulseSuccess();
            const url = json.data && json.data.redirect;
            const cont = document.getElementById('continuousMode').checked;
            if (url) {
                if (cont) {
                    setTimeout(() => { window.open(url, '_blank'); }, 200);
                } else {
                    window.location.href = url;
                }
            }
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Network error', text: String(e), confirmButtonColor: '#667eea' });
        }
    }

    const formatsToSupport = (typeof Html5QrcodeSupportedFormats !== 'undefined') ? [
        Html5QrcodeSupportedFormats.QR_CODE,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.EAN_8,
        Html5QrcodeSupportedFormats.UPC_A,
        Html5QrcodeSupportedFormats.UPC_E,
        Html5QrcodeSupportedFormats.CODE_39
    ] : undefined;

    const scannerOpts = {
        fps: 12,
        qrbox: { width: 280, height: 200 },
        rememberLastUsedCamera: true
    };
    if (formatsToSupport) {
        scannerOpts.formatsToSupport = formatsToSupport;
    }

    const scanner = new Html5QrcodeScanner('reader', scannerOpts, false);

    scanner.render(
        (decodedText) => { handleDecoded(decodedText); },
        () => {}
    );

    document.getElementById('wedgeSubmit').addEventListener('click', () => {
        handleDecoded(document.getElementById('wedgeInput').value);
    });
    document.getElementById('wedgeInput').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); handleDecoded(e.target.value); }
    });

    document.getElementById('btnTheme').addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        const on = body.classList.contains('dark-mode');
        document.getElementById('btnTheme').innerHTML = on ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
    });

    const params = new URLSearchParams(location.search);
    if (params.get('err') === 'notfound') {
        Swal.fire({ icon: 'warning', title: 'Asset missing', text: 'That asset may be inactive or deleted.', confirmButtonColor: '#667eea' });
    }
})();
</script>
<style>
.scanner-hero { background: linear-gradient(120deg, rgba(102,126,234,0.25), rgba(118,75,162,0.2)); border: 1px solid rgba(255,255,255,0.12);
    border-radius: 20px; padding: 1.5rem 1.75rem; }
.scanner-glass { background: rgba(15,16,32,0.55); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 20px 50px rgba(0,0,0,0.2); }
body:not(.dark-mode) .scanner-glass { background: rgba(255,255,255,0.92); border-color: rgba(0,0,0,0.06); }
body:not(.dark-mode) .scanner-hero h1, body:not(.dark-mode) .scanner-glass h5 { color: #1a1d35 !important; }
body:not(.dark-mode) .scanner-hero p, body:not(.dark-mode) .scanner-glass .text-white-50 { color: #5c6478 !important; }
#reader video { border-radius: 12px; }
</style>
