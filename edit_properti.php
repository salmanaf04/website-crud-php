<?php
include 'db.php';
include_once 'helper_penyewa.php';
include_once 'helper_pemasaran.php';

$id_properti = $_GET['id'] ?? '';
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
    END AS jenis_saat_ini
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
$data = pg_fetch_assoc($res);

if (!$data) {
    header("Location: index.php");
    exit;
}

$nama_penyewa = trim((string)($data['nama_penyewa'] ?? ''));
$no_telepon = trim((string)($data['no_telepon_penyewa'] ?? ''));

$pemasaran_aktif = ambilPemasaranAktif($conn, $id_properti);
$use_online = !empty($pemasaran_aktif['online']);
$nama_platform = $use_online ? $pemasaran_aktif['online'][0]['nama_platform'] : '';
$use_offline = !empty($pemasaran_aktif['offline']);
$nomor_kontak = $use_offline ? $pemasaran_aktif['offline'][0]['nomor_kontak'] : '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kondisi = trim($_POST['kondisi'] ?? '');
    $raw_detail = trim($_POST['detail_kerusakan'] ?? '');
    $detail_kerusakan = ($kondisi === 'Rusak Ringan' || $kondisi === 'Rusak Berat') ? $raw_detail : null;
    $status = trim($_POST['status_ketersediaan'] ?? '');
    $nama_penyewa = trim($_POST['nama_penyewa'] ?? '');
    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $use_online = isset($_POST['saluran_online']);
    $nama_platform = trim($_POST['nama_platform'] ?? '');
    $use_offline = isset($_POST['saluran_offline']);
    $nomor_kontak = trim($_POST['nomor_kontak'] ?? '');
    $jenis = $_POST['jenis_properti'] ?? '';

    $luas_lahan = ($_POST['luas_lahan'] ?? '') !== '' ? $_POST['luas_lahan'] : null;
    $jenis_tanaman = trim($_POST['jenis_tanaman'] ?? '');

    $luas_kamar = ($_POST['luas_kamar'] ?? '') !== '' ? $_POST['luas_kamar'] : null;
    $fasilitas = trim($_POST['fasilitas'] ?? '');

    $jumlah_kamar = ($_POST['jumlah_kamar'] ?? '') !== '' ? $_POST['jumlah_kamar'] : null;
    $luas_bangunan = ($_POST['luas_bangunan'] ?? '') !== '' ? $_POST['luas_bangunan'] : null;

    $jumlah_lantai = ($_POST['jumlah_lantai'] ?? '') !== '' ? $_POST['jumlah_lantai'] : null;
    $luas_area_usaha = ($_POST['luas_area_usaha'] ?? '') !== '' ? $_POST['luas_area_usaha'] : null;

    $err_penyewa = validasiInputPenyewa($status, $nama_penyewa, $no_telepon);
    $err_pemasaran = validasiInputPemasaran($status, $use_online, $nama_platform, $use_offline, $nomor_kontak);

    if ($lokasi === '' || $kondisi === '' || $status === '') {
        $error_msg = "Lokasi, kondisi, dan status ketersediaan wajib diisi.";
    } elseif (($kondisi === 'Rusak Ringan' || $kondisi === 'Rusak Berat') && $detail_kerusakan === '') {
        $error_msg = "Detail kerusakan wajib diisi untuk kondisi $kondisi.";
    } elseif ($err_penyewa !== '') {
        $error_msg = $err_penyewa;
    } elseif ($err_pemasaran !== '') {
        $error_msg = $err_pemasaran;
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
            "UPDATE properti SET lokasi = $1, kondisi = $2, detail_kerusakan = $3, status_ketersediaan = $4 WHERE id_properti = $5",
            array($lokasi, $kondisi, $detail_kerusakan, $status, $id_properti)
        );

        $ok_subclass = (bool) $update_induk;
        $id_penyewa_aktif = null;

        if ($ok_subclass) {
            $id_penyewa_aktif = simpanRelasiPenyewa($conn, $id_properti, $status, $nama_penyewa, $no_telepon);
            if ($id_penyewa_aktif === false) {
                $ok_subclass = false;
            }
        }

        if ($ok_subclass) {
            if (!simpanRelasiPemasaran($conn, $id_properti, $status, $use_online, $nama_platform, $use_offline, $nomor_kontak)) {
                $ok_subclass = false;
            }
        }

        if ($ok_subclass) {
            foreach (array('sawah', 'kost', 'rumah_kontrak', 'ruko') as $tbl) {
                $del = pg_query_params($conn, "DELETE FROM $tbl WHERE id_properti = $1", array($id_properti));
                if (!$del) {
                    $ok_subclass = false;
                    break;
                }
            }
        }

        if ($ok_subclass && $jenis === 'sawah') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO sawah (id_properti, luas_lahan, jenis_tanaman, id_penyewa) VALUES ($1, $2, $3, $4)",
                array($id_properti, $luas_lahan, $jenis_tanaman, $id_penyewa_aktif)
            );
        } elseif ($ok_subclass && $jenis === 'kost') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO kost (id_properti, luas_kamar, fasilitas, id_penyewa) VALUES ($1, $2, $3, $4)",
                array($id_properti, $luas_kamar, $fasilitas, $id_penyewa_aktif)
            );
        } elseif ($ok_subclass && $jenis === 'rumah_kontrak') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO rumah_kontrak (id_properti, jumlah_kamar, luas_bangunan, id_penyewa) VALUES ($1, $2, $3, $4)",
                array($id_properti, $jumlah_kamar, $luas_bangunan, $id_penyewa_aktif)
            );
        } elseif ($ok_subclass && $jenis === 'ruko') {
            $ok_subclass = (bool) pg_query_params(
                $conn,
                "INSERT INTO ruko (id_properti, jumlah_lantai, luas_area_usaha, id_penyewa) VALUES ($1, $2, $3, $4)",
                array($id_properti, $jumlah_lantai, $luas_area_usaha, $id_penyewa_aktif)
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
    $data['detail_kerusakan'] = $detail_kerusakan;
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
    <link href="style.css?v=3" rel="stylesheet">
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
                    <select name="kondisi" id="kondisi" class="form-select" onchange="toggleDetailKerusakan()" required>
                        <?php foreach (array('Baik', 'Rusak Ringan', 'Rusak Berat') as $kond): ?>
                            <option value="<?= $kond ?>" <?= $data['kondisi'] === $kond ? 'selected' : '' ?>><?= $kond ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none" id="wrap_detail_kerusakan">
                    <label class="form-label"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Detail Kerusakan</label>
                    <textarea name="detail_kerusakan" id="detail_kerusakan" class="form-control" rows="3" placeholder="Jelaskan bagian yang mengalami kerusakan"><?= htmlspecialchars((string)($data['detail_kerusakan'] ?? '')) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-check2-circle" aria-hidden="true"></i> Status Ketersediaan</label>
                    <select name="status_ketersediaan" id="status_ketersediaan" class="form-select" required>
                        <?php foreach (array('Tersedia', 'Disewa', 'Dalam Perbaikan') as $st): ?>
                            <option value="<?= $st ?>" <?= $data['status_ketersediaan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php $is_disewa = ($data['status_ketersediaan'] === 'Disewa'); ?>
                <div id="wrap_penyewa" class="subclass-form mb-3<?= $is_disewa ? '' : ' d-none' ?>" style="display: <?= $is_disewa ? 'block' : 'none' ?>;">
                    <h6 class="subclass-title"><i class="bi bi-person-badge" aria-hidden="true"></i> Informasi Penyewa</h6>
                    <div class="mb-3">
                        <label class="form-label">Nama Penyewa</label>
                        <input type="text" name="nama_penyewa" id="nama_penyewa" class="form-control" maxlength="100" placeholder="Masukkan nama lengkap penyewa" value="<?= htmlspecialchars($nama_penyewa) ?>" <?= $is_disewa ? 'required' : '' ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon Penyewa</label>
                        <input type="text" name="no_telepon" id="no_telepon" class="form-control" maxlength="13" pattern="[0-9]{10,13}" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($no_telepon) ?>" <?= $is_disewa ? 'required' : '' ?>>
                    </div>
                </div>

                <?php
                $status_pemasaran_ui = $data['status_ketersediaan'];
                include 'partial_form_pemasaran.php';
                ?>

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

function toggleDetailKerusakan() {
    const kondisi = document.getElementById('kondisi').value;
    const wrap = document.getElementById('wrap_detail_kerusakan');
    const input = document.getElementById('detail_kerusakan');
    const perluDetail = (kondisi === 'Rusak Ringan' || kondisi === 'Rusak Berat');

    wrap.classList.toggle('d-none', !perluDetail);
    wrap.style.display = perluDetail ? 'block' : 'none';
    input.required = perluDetail;
}

function togglePenyewa() {
    const statusSelect = document.getElementById('status_ketersediaan');
    const wrap = document.getElementById('wrap_penyewa');
    const namaInput = document.getElementById('nama_penyewa');
    const telpInput = document.getElementById('no_telepon');
    const isDisewa = (statusSelect.value === 'Disewa');

    wrap.classList.toggle('d-none', !isDisewa);
    wrap.style.display = isDisewa ? 'block' : 'none';
    namaInput.required = isDisewa;
    telpInput.required = isDisewa;
    if (isDisewa) {
        void wrap.offsetWidth;
        wrap.classList.add('is-visible');
    } else {
        wrap.classList.remove('is-visible');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const statusSelect = document.getElementById('status_ketersediaan');
    if (statusSelect) {
        statusSelect.addEventListener('change', togglePenyewa);
    }
    toggleSubclass();
    toggleDetailKerusakan();
    togglePenyewa();
});
window.addEventListener('pageshow', togglePenyewa);
</script>
</body>
</html>
