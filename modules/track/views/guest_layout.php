<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Asset · SLGTI IMS'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; min-height: 100vh;
            background: radial-gradient(1200px 600px at 10% -10%, rgba(102,126,234,0.45), transparent),
                        radial-gradient(900px 500px at 100% 0%, rgba(118,75,162,0.5), transparent),
                        linear-gradient(160deg, #0f1020 0%, #1a1d35 40%, #12141f 100%);
            color: #e8ecf7;
            padding: 1.5rem;
        }
        .brand-chip { display:inline-flex; align-items:center; gap:.5rem; padding:.35rem .85rem; border-radius:999px;
            background: rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.12); font-size:.8rem; color:rgba(255,255,255,0.75); }
    </style>
</head>
<body>
    <div class="container py-3" style="max-width: 1100px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div class="brand-chip"><i class="fas fa-shield-alt text-success"></i> SLGTI Inventory · Secure view</div>
            <div class="text-white-50 small">Read-only</div>
        </div>
        <?php include __DIR__ . '/../../scanner/views/partials/premium_asset_detail.php'; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
