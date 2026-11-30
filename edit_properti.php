<?php
include 'db.php';

$id_properti = $_GET['id'] ?? '';
if ($id_properti === '') {
    header("Location: index.php");
    exit;
}

// Ambil data utama properti beserta data dari semua tabel turunan jika ada
$query = "SELECT
    p.id_properti,
    p.lokasi,
    p.kondisi,
    p.status_ketersediaan,
    s.luas_lahan,
    s.jenis_tanaman,
    k.luas_kamar,
    k.fasilitas,
    r.jumlah_kamar,
    r.luas_bangunan,
    rk.jumlah_lantai,
    rk.luas_area_usaha,
    CASE
        WHEN s.id_properti IS NOT NULL THEN 'sawah'
        WHEN k.id_properti IS NOT NULL THEN 'kost'
        WHEN r.id_properti IS NOT NULL THEN 'rumah_kontrak'
        WHEN rk.id_properti IS NOT NULL THEN 'ruko'
        ELSE ''
    END AS jenis_saat_ini
FROM properti p
LEFT JOIN sawah s ON p.id_properti = s.id_properti
LEFT JOIN kost k ON p.id_properti = k.id_properti
LEFT JOIN rumah_kontrak r ON p.id_properti = r.id_properti
LEFT JOIN ruko rk ON p.id_properti = rk.id_properti
WHERE p.id_properti = $1";

$res = pg_query_params($conn, $query, array($id_properti));
$data = pg_fetch_assoc($res);

if (!$data) {
    header("Location: index.php");
    exit;
}

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kondisi = trim($_POST['kondisi'] ?? '');
    $status = trim($_POST['status_ketersediaan'] ?? '');
    $jenis = $_POST['jenis_properti'] ?? '';

    $luas_lahan = ($_POST['luas_lahan'] ?? '') !== '' ? $_POST['luas_lahan'] : null;
    $jenis_tanaman = trim($_POST['jenis_tanaman'] ?? '');

    $luas_kamar = ($_POST['luas_kamar'] ?? '') !== '' ? $_POST['luas_kamar'] : null;
    $fasilitas = trim($_POST['fasilitas'] ?? '');

    $jumlah_kamar = ($_POST['jumlah_kamar'] ?? '') !== '' ? $_POST['jumlah_kamar'] : null;
    $luas_bangunan = ($_POST['luas_bangunan'] ?? '') !== '' ? $_POST['luas_bangunan'] : null;

    $jumlah_lantai = ($_POST['jumlah_lantai'] ?? '') !== '' ? $_POST['jumlah_lantai'] : null;
    $luas_area_usaha = ($_POST['luas_area_usaha'] ?? '') !== '' ? $_POST['luas_area_usaha'] : null;

    if ($lokasi === '' || $kondisi === '' || $status === '') {
        $error_msg = "Lokasi, kondisi, dan status ketersediaan wajib diisi.";
    } elseif ($jenis === 'sawah' && ($luas_lahan === null || $jenis_tanaman === '')) {
        $error_msg = "Luas lahan dan jenis tanaman wajib diisi untuk properti Sawah.";
    } elseif ($jenis === 'kost' && ($luas_kamar === null || $fasilitas === '')) {
        $error_msg = "Luas kamar dan fasilitas wajib diisi untuk properti Kost.";
    } elseif ($jenis === 'rumah_kontrak' && ($jumlah_kamar === null || $luas_bangunan === null)) {
        $error_msg = "Jumlah kamar dan luas bangunan wajib diisi untuk properti Rumah Kontrak.";
    } elseif ($jenis === 'ruko' && ($jumlah_lantai === null || $luas_area_usaha === null)) {
        $error_msg = "Jumlah lantai dan luas area usaha wajib diisi untuk properti Ruko.";
    } else {
        pg_query($conn, "BEGIN");

        $update_induk = pg_query_params(
            $conn,
            "UPDATE properti SET lokasi = $1, kondisi = $2, status_ketersediaan = $3 WHERE id_properti = $4",
            array($lokasi, $kondisi, $status, $id_properti)
        );

        $ok_subclass = (bool) $update_induk;

        // Bersihkan baris lama di semua tabel turunan agar tidak duplikat jika jenis berubah
        if ($ok_subclass) {
            foreach (array('sawah', 'kost', 'rumah_kontrak', 'ruko') as $tbl) {
                $del = pg_query_params($conn, "DELETE FROM $tbl WHERE id_properti = $1", array($id_properti));
                if (!$del) {
                    $ok_subclass = false;
                    break;
                }
            }
        }

        // Masukkan data baru ke tabel turunan yang dipilih beserta seluruh kolom NOT NULL
        if ($ok_subclass && $jenis === 'sawah') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO sawah (id_properti, luas_lahan, jenis_tanaman) VALUES ($1, $2, $3)",
                array($id_properti, $luas_lahan, $jenis_tanaman)
            );
        } elseif ($ok_subclass && $jenis === 'kost') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO kost (id_properti, luas_kamar, fasilitas) VALUES ($1, $2, $3)",
                array($id_properti, $luas_kamar, $fasilitas)
            );
        } elseif ($ok_subclass && $jenis === 'rumah_kontrak') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO rumah_kontrak (id_properti, jumlah_kamar, luas_bangunan) VALUES ($1, $2, $3)",
                array($id_properti, $jumlah_kamar, $luas_bangunan)
            );
        } elseif ($ok_subclass && $jenis === 'ruko') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO ruko (id_properti, jumlah_lantai, luas_area_usaha) VALUES ($1, $2, $3)",
                array($id_properti, $jumlah_lantai, $luas_area_usaha)
            );
        }

        if ($ok_subclass) {
            pg_query($conn, "COMMIT");
            header("Location: index.php?status=updated");
            exit;
        } else {
            $err = pg_last_error($conn);
            pg_query($conn, "ROLLBACK");
            $error_msg = "Gagal memperbarui data: " . htmlspecialchars($err);
        }
    }

    // Pertahankan isian form jika ada error
    $data['lokasi'] = $lokasi;
    $data['kondisi'] = $kondisi;
    $data['status_ketersediaan'] = $status;
    $data['jenis_saat_ini'] = $jenis;
    $data['luas_lahan'] = $luas_lahan;
    $data['jenis_tanaman'] = $jenis_tanaman;
    $data['luas_kamar'] = $luas_kamar;
    $data['fasilitas'] = $fasilitas;
    $data['jumlah_kamar'] = $jumlah_kamar;
    $data['luas_bangunan'] = $luas_bangunan;
    $data['jumlah_lantai'] = $jumlah_lantai;
    $data['luas_area_usaha'] = $luas_area_usaha;
}

$jenis_aktif = $data['jenis_saat_ini'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Properti - Admin Penyewaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="container py-5">
    <div class="card admin-card col-md-8 mx-auto">
        <div class="card-header admin-card-header">
            <div class="header-brand-wrap">
                <div class="header-icon-box" aria-hidden="true">
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <span class="header-eyebrow">Admin Penyewaan Properti</span>
                    <h4 class="mb-0">Edit Data Properti</h4>
                </div>
            </div>
        </div>
        <div class="card-body admin-card-body">
            <?php if ($error_msg !== ''): ?>
                <div class="alert admin-alert mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <span><?= $error_msg ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="admin-form">
                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-upc-scan" aria-hidden="true"></i> ID Properti</label>
                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($data['id_properti']) ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-geo-alt" aria-hidden="true"></i> Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" value="<?= htmlspecialchars($data['lokasi']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Kondisi</label>
                    <select name="kondisi" class="form-select" required>
                        <?php foreach (array('Baik', 'Rusak Ringan', 'Rusak Berat') as $kond): ?>
                            <option value="<?= $kond ?>" <?= $data['kondisi'] === $kond ? 'selected' : '' ?>><?= $kond ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-check2-circle" aria-hidden="true"></i> Status Ketersediaan</label>
                    <select name="status_ketersediaan" class="form-select" required>
                        <?php foreach (array('Tersedia', 'Disewa', 'Dalam Perbaikan') as $st): ?>
                            <option value="<?= $st ?>" <?= $data['status_ketersediaan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-grid" aria-hidden="true"></i> Jenis Properti (Subclass)</label>
                    <select name="jenis_properti" id="jenis_properti" class="form-select" onchange="toggleSubclass()">
                        <option value="" <?= $jenis_aktif === '' ? 'selected' : '' ?>>-- Tidak Ada / Umum --</option>
                        <option value="sawah" <?= $jenis_aktif === 'sawah' ? 'selected' : '' ?>>Sawah</option>
                        <option value="kost" <?= $jenis_aktif === 'kost' ? 'selected' : '' ?>>Kost</option>
                        <option value="rumah_kontrak" <?= $jenis_aktif === 'rumah_kontrak' ? 'selected' : '' ?>>Rumah Kontrak</option>
                        <option value="ruko" <?= $jenis_aktif === 'ruko' ? 'selected' : '' ?>>Ruko</option>
                    </select>
                </div>

                <div id="field_sawah" class="subclass-form d-none">
                    <h6 class="subclass-title"><i class="bi bi-tree" aria-hidden="true"></i> Atribut Sawah</h6>
                    <div class="mb-3">
                        <label class="form-label">Luas Lahan (m²)</label>
                        <input type="number" step="any" name="luas_lahan" class="form-control" value="<?= htmlspecialchars((string)($data['luas_lahan'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Tanaman</label>
                        <input type="text" name="jenis_tanaman" class="form-control" placeholder="Contoh: Padi, Jagung" value="<?= htmlspecialchars((string)($data['jenis_tanaman'] ?? '')) ?>">
                    </div>
                </div>

                <div id="field_kost" class="subclass-form d-none">
                    <h6 class="subclass-title"><i class="bi bi-door-open" aria-hidden="true"></i> Atribut Kost</h6>
                    <div class="mb-3">
                        <label class="form-label">Luas Kamar (m²)</label>
                        <input type="number" step="any" name="luas_kamar" class="form-control" value="<?= htmlspecialchars((string)($data['luas_kamar'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fasilitas</label>
                        <input type="text" name="fasilitas" class="form-control" placeholder="Contoh: AC, WiFi, Kamar Mandi Dalam" value="<?= htmlspecialchars((string)($data['fasilitas'] ?? '')) ?>">
                    </div>
                </div>

                <div id="field_rumah_kontrak" class="subclass-form d-none">
                    <h6 class="subclass-title"><i class="bi bi-house-door" aria-hidden="true"></i> Atribut Rumah Kontrak</h6>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Kamar</label>
                        <input type="number" name="jumlah_kamar" class="form-control" value="<?= htmlspecialchars((string)($data['jumlah_kamar'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Luas Bangunan (m²)</label>
                        <input type="number" step="any" name="luas_bangunan" class="form-control" value="<?= htmlspecialchars((string)($data['luas_bangunan'] ?? '')) ?>">
                    </div>
                </div>

                <div id="field_ruko" class="subclass-form d-none">
                    <h6 class="subclass-title"><i class="bi bi-shop" aria-hidden="true"></i> Atribut Ruko</h6>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Lantai</label>
                        <input type="number" name="jumlah_lantai" class="form-control" value="<?= htmlspecialchars((string)($data['jumlah_lantai'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Luas Area Usaha (m²)</label>
                        <input type="number" step="any" name="luas_area_usaha" class="form-control" value="<?= htmlspecialchars((string)($data['luas_area_usaha'] ?? '')) ?>">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-submit-primary">
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                    <a href="index.php" class="btn btn-back-secondary">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Kembali</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleSubclass() {
    const jenis = document.getElementById('jenis_properti').value;
    const map = {
        'sawah': 'field_sawah',
        'kost': 'field_kost',
        'rumah_kontrak': 'field_rumah_kontrak',
        'ruko': 'field_ruko'
    };
    Object.values(map).forEach(id => {
        const el = document.getElementById(id);
        el.classList.add('d-none');
        el.classList.remove('is-visible');
    });
    if (map[jenis]) {
        const target = document.getElementById(map[jenis]);
        target.classList.remove('d-none');
        void target.offsetWidth;
        target.classList.add('is-visible');
    }
}
toggleSubclass();
</script>
</body>
</html>
