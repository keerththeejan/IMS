<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Label · <?php echo htmlspecialchars((string)($asset['asset_id'] ?? '')); ?></title>
    <style>
        @media print { .no-print { display: none; } }
        body { font-family: Inter, Segoe UI, sans-serif; margin: 0; padding: 12px; }
        .sheet { width: 100mm; border: 1px dashed #ccc; padding: 6mm; box-sizing: border-box; }
        .row { display: flex; gap: 6mm; align-items: flex-start; }
        .qr { width: 38mm; height: 38mm; object-fit: contain; }
        .meta { flex: 1; font-size: 9pt; line-height: 1.35; }
        .bc { margin-top: 4mm; max-width: 100%; height: auto; }
        h1 { font-size: 11pt; margin: 0 0 2mm; }
    </style>
</head>
<body>
    <p class="no-print"><button onclick="window.print()">Print</button> <a href="<?php echo BASE_URL; ?>scanner/result/<?php echo (int)$asset['id']; ?>">Back</a></p>
    <div class="sheet">
        <div class="row">
            <?php
            $qrPath = $asset['qr_image_path'] ?? '';
            $qrUrl = $qrPath !== '' ? (BASE_URL . ltrim(str_replace('\\', '/', $qrPath), '/')) : '';
            $bcText = rawurlencode((string)($asset['barcode_value'] ?? $asset['asset_id'] ?? ''));
            $bcUrl = 'https://quickchart.io/barcode?type=code128&text=' . $bcText . '&width=2&height=70&format=png';
            ?>
            <?php if ($qrUrl !== ''): ?>
            <img class="qr" src="<?php echo htmlspecialchars($qrUrl); ?>" alt="QR">
            <?php endif; ?>
            <div class="meta">
                <h1><?php echo htmlspecialchars((string)($asset['item_name'] ?? '')); ?></h1>
                <div><strong>ID:</strong> <?php echo htmlspecialchars((string)($asset['asset_id'] ?? '')); ?></div>
                <div><strong>Room:</strong> <?php echo htmlspecialchars((string)($asset['room_name'] ?? '—')); ?></div>
                <div><strong>Serial:</strong> <?php echo htmlspecialchars((string)($asset['serial_number'] ?? '—')); ?></div>
                <div><strong>Qty:</strong> <?php echo (int)($asset['quantity'] ?? 1); ?></div>
            </div>
        </div>
        <img class="bc" src="<?php echo htmlspecialchars($bcUrl); ?>" alt="Barcode">
    </div>
</body>
</html>
