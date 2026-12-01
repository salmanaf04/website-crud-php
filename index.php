<?php
include 'db.php';

$query = "SELECT p.*, 
          COALESCE(s.luas_lahan, k.luas_kamar, r.jumlah_kamar, rk.jumlah_lantai) AS info_spesifik,
          m.saluran_online_list,
          m.saluran_offline_list
          FROM properti p
          LEFT JOIN sawah s ON p.id_properti = s.id_properti
          LEFT JOIN kost k ON p.id_properti = k.id_properti
          LEFT JOIN rumah_kontrak r ON p.id_properti = r.id_properti
          LEFT JOIN ruko rk ON p.id_properti = rk.id_properti
          LEFT JOIN LATERAL (
              SELECT
                  STRING_AGG(DISTINCT son.nama_platform, ', ' ORDER BY son.nama_platform) AS saluran_online_list,
                  STRING_AGG(DISTINCT sof.nomor_kontak, ', ' ORDER BY sof.nomor_kontak) AS saluran_offline_list
              FROM pemasaran pm
              LEFT JOIN saluran_online son ON pm.id_saluran = son.id_saluran
              LEFT JOIN saluran_offline sof ON pm.id_saluran = sof.id_saluran
              WHERE pm.id_properti = p.id_properti
                AND pm.tanggal_selesai IS NULL
          ) m ON true
          ORDER BY p.id_properti ASC";
$result = pg_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Properti - Admin Penyewaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css?v=3" rel="stylesheet">
</head>
<body class="admin-body">

    <div class="container py-5">
        <div class="card admin-card">
            <div class="card-header admin-card-header d-flex justify-content-between align-items-center">
                <div class="header-brand-wrap">
                    <div class="header-icon-box" aria-hidden="true">
                        <i class="bi bi-buildings"></i>
                    </div>
                    <div>
                        <span class="header-eyebrow">Admin Penyewaan Properti</span>
                        <h4 class="mb-0">Daftar Properti</h4>
                    </div>
                </div>
                <a href="tambah_properti.php" class="btn btn-header-cta">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Properti</span>
                </a>
            </div>
            <div class="card-body admin-card-body">
                <div class="property-table-wrap">
                    <table class="table property-table align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Properti</th>
                                <th>Lokasi</th>
                                <th>Kondisi</th>
                                <th>Status Ketersediaan</th>
                                <th>Saluran Pemasaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if ($result && pg_num_rows($result) > 0) :
                                while ($row = pg_fetch_assoc($result)) : 
                                    $kondisiClass = 'condition-default';
                                    if ($row['kondisi'] == 'Baik') {
                                        $kondisiClass = 'condition-baik';
                                    } elseif ($row['kondisi'] == 'Rusak Ringan') {
                                        $kondisiClass = 'condition-ringan';
                                    } elseif ($row['kondisi'] == 'Rusak Berat') {
                                        $kondisiClass = 'condition-berat';
                                    }
                            ?>
                            <tr style="--row-index: <?= $no - 1; ?>;">
                                <td class="row-number"><?= $no++; ?></td>
                                <td><span class="id-chip"><?= htmlspecialchars($row['id_properti']); ?></span></td>
                                <td>
                                    <span class="location-text">
                                        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                                        <span><?= htmlspecialchars($row['lokasi']); ?></span>
                                    </span>
                                </td>
                                <td><span class="condition-badge <?= $kondisiClass; ?>"><?= htmlspecialchars($row['kondisi']); ?></span></td>
                                <td>
                                    <?php if ($row['status_ketersediaan'] == 'Tersedia'): ?>
                                        <span class="status-pill status-tersedia">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <span>Tersedia</span>
                                        </span>
                                    <?php elseif ($row['status_ketersediaan'] == 'Disewa'): ?>
                                        <span class="status-pill status-disewa">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <span>Disewa</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-perbaikan">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <span>Dalam Perbaikan</span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $onlineList  = trim((string)($row['saluran_online_list'] ?? ''));
                                    $offlineList = trim((string)($row['saluran_offline_list'] ?? ''));
                                    if ($row['status_ketersediaan'] === 'Tersedia' && ($onlineList !== '' || $offlineList !== '')) :
                                    ?>
                                        <div class="marketing-badge-stack">
                                            <?php if ($onlineList !== '') : ?>
                                                <span class="marketing-badge marketing-online">
                                                    <i class="bi bi-globe2" aria-hidden="true"></i>
                                                    <span>Online: <?= htmlspecialchars($onlineList); ?></span>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($offlineList !== '') : ?>
                                                <span class="marketing-badge marketing-offline">
                                                    <i class="bi bi-telephone" aria-hidden="true"></i>
                                                    <span>Offline: <?= htmlspecialchars($offlineList); ?></span>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else : ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="detail_properti.php?id=<?= urlencode($row['id_properti']); ?>" class="btn btn-action btn-action-detail">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </a>
                                        <a href="edit_properti.php?id=<?= urlencode($row['id_properti']); ?>" class="btn btn-action btn-action-edit">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            <span>Edit</span>
                                        </a>
                                        <a href="hapus_properti.php?id=<?= urlencode($row['id_properti']); ?>" class="btn btn-action btn-action-delete" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            <span>Hapus</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile; 
                            else :
                            ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state-box">
                                        <div class="empty-state-icon" aria-hidden="true">
                                            <i class="bi bi-building-slash"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">Belum ada data properti.</div>
                                        <div class="small">Data properti yang Anda tambahkan akan tampil di daftar ini.</div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>