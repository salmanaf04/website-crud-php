<?php
include 'db.php';
include_once 'helper_pemasaran.php';

$id_properti = trim($_GET['id'] ?? '');
if ($id_properti === '') {
    header("Location: index.php");
    exit;
}

$query = "SELECT
    p.id_properti,
    p.lokasi,
    p.kondisi,
    p.detail_kerusakan,
    p.status_ketersediaan,
    s.luas_lahan,
    s.jenis_tanaman,
    k.luas_kamar,
    k.fasilitas,
    r.jumlah_kamar,
    r.luas_bangunan,
    rk.jumlah_lantai,
    rk.luas_area_usaha,
    t.nama_penyewa,
    t.no_telepon_penyewa,
    CASE
        WHEN s.id_properti IS NOT NULL THEN 'sawah'
        WHEN k.id_properti IS NOT NULL THEN 'kost'
        WHEN r.id_properti IS NOT NULL THEN 'rumah_kontrak'
        WHEN rk.id_properti IS NOT NULL THEN 'ruko'
        ELSE ''
    END AS jenis_properti
FROM properti p
LEFT JOIN sawah s ON p.id_properti = s.id_properti
LEFT JOIN kost k ON p.id_properti = k.id_properti
LEFT JOIN rumah_kontrak r ON p.id_properti = r.id_properti
LEFT JOIN ruko rk ON p.id_properti = rk.id_properti
LEFT JOIN LATERAL (
    SELECT py.nama AS nama_penyewa, py.no_telepon AS no_telepon_penyewa
    FROM transaksi_penyewaan tp
    JOIN penyewa py ON tp.id_penyewa = py.id_penyewa
    WHERE tp.id_properti = p.id_properti
    ORDER BY tp.id_transaksi DESC
    LIMIT 1
) t ON true
WHERE p.id_properti = $1";

$res = pg_query_params($conn, $query, array($id_properti));
$data = $res ? pg_fetch_assoc($res) : false;

if (!$data) {
    header("Location: index.php");
    exit;
}

$jenisConfig = array(
    'sawah' => array(
        'label' => 'Sawah',
        'icon'  => 'bi-tree',
        'fields' => array(
            array('label' => 'Luas Lahan', 'value' => $data['luas_lahan'] !== null ? $data['luas_lahan'] . ' m²' : '-'),
            array('label' => 'Jenis Tanaman', 'value' => $data['jenis_tanaman'] ?? '-'),
        ),
    ),
    'kost' => array(
        'label' => 'Kost',
        'icon'  => 'bi-door-open',
        'fields' => array(
            array('label' => 'Luas Kamar', 'value' => $data['luas_kamar'] !== null ? $data['luas_kamar'] . ' m²' : '-'),
            array('label' => 'Fasilitas', 'value' => $data['fasilitas'] ?? '-'),
        ),
    ),
    'rumah_kontrak' => array(
        'label' => 'Rumah Kontrak',
        'icon'  => 'bi-house-door',
        'fields' => array(
            array('label' => 'Jumlah Kamar', 'value' => $data['jumlah_kamar'] !== null ? $data['jumlah_kamar'] . ' Kamar' : '-'),
            array('label' => 'Luas Bangunan', 'value' => $data['luas_bangunan'] !== null ? $data['luas_bangunan'] . ' m²' : '-'),
        ),
    ),
    'ruko' => array(
        'label' => 'Ruko',
        'icon'  => 'bi-shop',
        'fields' => array(
            array('label' => 'Jumlah Lantai', 'value' => $data['jumlah_lantai'] !== null ? $data['jumlah_lantai'] . ' Lantai' : '-'),
            array('label' => 'Luas Area Usaha', 'value' => $data['luas_area_usaha'] !== null ? $data['luas_area_usaha'] . ' m²' : '-'),
        ),
    ),
);

$jenisKey = $data['jenis_properti'] ?? '';
$jenisMeta = $jenisConfig[$jenisKey] ?? null;
$jenisLabel = $jenisMeta ? $jenisMeta['label'] : 'Umum';

$kondisiMap = array(
    'Baik'         => 'condition-baik',
    'Rusak Ringan' => 'condition-ringan',
    'Rusak Berat'  => 'condition-berat',
);
$kondisiClass = $kondisiMap[$data['kondisi']] ?? 'condition-default';

$statusMap = array(
    'Tersedia'        => 'status-tersedia',
    'Disewa'          => 'status-disewa',
    'Dalam Perbaikan' => 'status-perbaikan',
);
$statusClass = $statusMap[$data['status_ketersediaan']] ?? 'status-perbaikan';

$pemasaran_aktif = ($data['status_ketersediaan'] === 'Tersedia')
    ? ambilPemasaranAktif($conn, $id_properti)
    : array('online' => array(), 'offline' => array());
$ada_pemasaran = ($data['status_ketersediaan'] === 'Tersedia'
    && $pemasaran_aktif
    && (!empty($pemasaran_aktif['online']) || !empty($pemasaran_aktif['offline'])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Properti - Admin Penyewaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css?v=3" rel="stylesheet">
</head>
<body class="admin-body">
<div class="container py-5">
    <div class="card admin-card col-md-8 mx-auto">
        <div class="card-header admin-card-header">
            <div class="header-brand-wrap">
                <div class="header-icon-box" aria-hidden="true">
                    <i class="bi bi-building-check"></i>
                </div>
                <div>
                    <span class="header-eyebrow">Admin Penyewaan Properti</span>
                    <h4 class="mb-0">Detail Properti</h4>
                </div>
            </div>
        </div>
        <div class="card-body admin-card-body">
            <div class="detail-section">
                <h6 class="subclass-title"><i class="bi bi-info-circle" aria-hidden="true"></i> Informasi Umum Properti</h6>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-upc-scan" aria-hidden="true"></i> ID Properti</div>
                            <div class="detail-value"><span class="id-chip"><?= htmlspecialchars($data['id_properti']); ?></span></div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-grid" aria-hidden="true"></i> Jenis Properti</div>
                            <div class="detail-value"><?= htmlspecialchars($jenisLabel); ?></div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-geo-alt-fill text-success" aria-hidden="true"></i> Lokasi</div>
                            <div class="detail-value"><?= htmlspecialchars($data['lokasi']); ?></div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Kondisi</div>
                            <div class="detail-value">
                                <span class="condition-badge <?= $kondisiClass; ?>"><?= htmlspecialchars($data['kondisi']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($data['detail_kerusakan'])): ?>
                    <div class="detail-damage-box">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Detail Kerusakan</div>
                        <div><?= nl2br(htmlspecialchars($data['detail_kerusakan'])); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-section detail-section-accent">
                <h6 class="subclass-title"><i class="bi bi-check2-circle" aria-hidden="true"></i> Status Ketersediaan</h6>
                <div class="mb-<?= ($data['status_ketersediaan'] === 'Disewa' && !empty($data['nama_penyewa'])) ? '3' : '0'; ?>">
                    <span class="status-pill <?= $statusClass; ?>">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span><?= htmlspecialchars($data['status_ketersediaan']); ?></span>
                    </span>
                </div>

                <?php if ($data['status_ketersediaan'] === 'Disewa' && !empty($data['nama_penyewa'])): ?>
                    <div class="row g-3 mt-1">
                        <div class="col-sm-6">
                            <div class="detail-item">
                                <div class="detail-label"><i class="bi bi-person-fill" aria-hidden="true"></i> Nama Penyewa</div>
                                <div class="detail-value"><?= htmlspecialchars($data['nama_penyewa']); ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="detail-item">
                                <div class="detail-label"><i class="bi bi-telephone-fill" aria-hidden="true"></i> No. Telepon Penyewa</div>
                                <div class="detail-value"><?= htmlspecialchars((string)($data['no_telepon_penyewa'] ?? '-')); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($ada_pemasaran): ?>
                <div class="detail-section detail-section-accent">
                    <h6 class="subclass-title"><i class="bi bi-megaphone" aria-hidden="true"></i> Saluran Pemasaran</h6>
                    <div class="row g-3">
                        <?php foreach ($pemasaran_aktif['online'] as $item): ?>
                            <div class="col-sm-6">
                                <div class="detail-item">
                                    <div class="detail-label"><i class="bi bi-globe2" aria-hidden="true"></i> Saluran Online</div>
                                    <div class="detail-value mb-1">
                                        <span class="marketing-badge marketing-online">
                                            <i class="bi bi-globe2" aria-hidden="true"></i>
                                            <span>Online: <?= htmlspecialchars($item['nama_platform']); ?></span>
                                        </span>
                                    </div>
                                    <div class="small text-muted">Mulai dipasarkan: <?= htmlspecialchars($item['tanggal_mulai']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($pemasaran_aktif['offline'] as $item): ?>
                            <div class="col-sm-6">
                                <div class="detail-item">
                                    <div class="detail-label"><i class="bi bi-telephone" aria-hidden="true"></i> Saluran Offline</div>
                                    <div class="detail-value mb-1">
                                        <span class="marketing-badge marketing-offline">
                                            <i class="bi bi-telephone" aria-hidden="true"></i>
                                            <span>Offline: <?= htmlspecialchars($item['nomor_kontak']); ?></span>
                                        </span>
                                    </div>
                                    <div class="small text-muted">Mulai dipasarkan: <?= htmlspecialchars($item['tanggal_mulai']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($jenisMeta): ?>
                <div class="detail-section detail-section-accent">
                    <h6 class="subclass-title"><i class="bi <?= $jenisMeta['icon']; ?>" aria-hidden="true"></i> Spesifikasi <?= htmlspecialchars($jenisMeta['label']); ?></h6>
                    <div class="row g-3">
                        <?php foreach ($jenisMeta['fields'] as $field): ?>
                            <div class="col-sm-6">
                                <div class="detail-item">
                                    <div class="detail-label"><?= htmlspecialchars($field['label']); ?></div>
                                    <div class="detail-value"><?= htmlspecialchars((string)$field['value']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a href="edit_properti.php?id=<?= urlencode($data['id_properti']); ?>" class="btn btn-edit-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    <span>Edit Properti</span>
                </a>
                <a href="index.php" class="btn btn-back-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
