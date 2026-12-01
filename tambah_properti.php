<?php
include 'db.php';
include_once 'helper_penyewa.php';
include_once 'helper_pemasaran.php';

$id_properti       = '';
$lokasi            = '';
$kondisi           = 'Baik';
$detail_kerusakan  = '';
$status_ketersedia = 'Tersedia';
$nama_penyewa      = '';
$no_telepon        = '';
$use_online        = false;
$nama_platform     = '';
$use_offline       = false;
$nomor_kontak      = '';
$jenis_properti    = '';
$luas_lahan        = '';
$jenis_tanaman     = '';
$luas_kamar        = '';
$fasilitas         = '';
$jumlah_kamar      = '';
$luas_bangunan     = '';
$jumlah_lantai     = '';
$luas_area_usaha   = '';

if (isset($_POST['submit'])) {
    $id_properti       = trim($_POST['id_properti'] ?? '');
    $lokasi            = trim($_POST['lokasi'] ?? '');
    $kondisi           = trim($_POST['kondisi'] ?? '');
    $raw_detail        = trim($_POST['detail_kerusakan'] ?? '');
    $detail_kerusakan  = ($kondisi === 'Rusak Ringan' || $kondisi === 'Rusak Berat') ? $raw_detail : null;
    $status_ketersedia = trim($_POST['status_ketersediaan'] ?? '');
    $nama_penyewa      = trim($_POST['nama_penyewa'] ?? '');
    $no_telepon        = trim($_POST['no_telepon'] ?? '');
    $use_online        = isset($_POST['saluran_online']);
    $nama_platform     = trim($_POST['nama_platform'] ?? '');
    $use_offline       = isset($_POST['saluran_offline']);
    $nomor_kontak      = trim($_POST['nomor_kontak'] ?? '');
    $jenis_properti    = $_POST['jenis_properti'] ?? '';

    $luas_lahan      = trim($_POST['luas_lahan'] ?? '');
    $jenis_tanaman   = trim($_POST['jenis_tanaman'] ?? '');
    $luas_kamar      = trim($_POST['luas_kamar'] ?? '');
    $fasilitas       = trim($_POST['fasilitas'] ?? '');
    $jumlah_kamar    = trim($_POST['jumlah_kamar'] ?? '');
    $luas_bangunan   = trim($_POST['luas_bangunan'] ?? '');
    $jumlah_lantai   = trim($_POST['jumlah_lantai'] ?? '');
    $luas_area_usaha = trim($_POST['luas_area_usaha'] ?? '');

    $err_penyewa = validasiInputPenyewa($status_ketersedia, $nama_penyewa, $no_telepon);
    $err_pemasaran = validasiInputPemasaran($status_ketersedia, $use_online, $nama_platform, $use_offline, $nomor_kontak);

    if ($id_properti === '' || $lokasi === '' || $jenis_properti === '') {
        $error = "ID Properti, lokasi, dan jenis properti wajib diisi.";
    } elseif (($kondisi === 'Rusak Ringan' || $kondisi === 'Rusak Berat') && $detail_kerusakan === '') {
        $error = "Detail kerusakan wajib diisi untuk kondisi $kondisi.";
    } elseif ($err_penyewa !== '') {
        $error = $err_penyewa;
    } elseif ($err_pemasaran !== '') {
        $error = $err_pemasaran;
    } elseif ($jenis_properti === 'sawah' && ($luas_lahan === '' || $jenis_tanaman === '')) {
        $error = "Luas lahan dan jenis tanaman wajib diisi untuk properti Sawah.";
    } elseif ($jenis_properti === 'kost' && ($luas_kamar === '' || $fasilitas === '')) {
        $error = "Luas kamar dan fasilitas wajib diisi untuk properti Kost.";
    } elseif ($jenis_properti === 'rumah_kontrak' && ($jumlah_kamar === '' || $luas_bangunan === '')) {
        $error = "Jumlah kamar dan luas bangunan wajib diisi untuk properti Rumah Kontrak.";
    } elseif ($jenis_properti === 'ruko' && ($jumlah_lantai === '' || $luas_area_usaha === '')) {
        $error = "Jumlah lantai dan luas area usaha wajib diisi untuk properti Ruko.";
    } else {
        $cek_id = pg_query_params(
            $conn,
            "SELECT 1 FROM properti WHERE id_properti = $1",
            array($id_properti)
        );

        if ($cek_id && pg_num_rows($cek_id) > 0) {
            $error = 'ID Properti "' . htmlspecialchars($id_properti) . '" sudah terdaftar, silakan gunakan ID lain';
        } else {
            pg_query($conn, "BEGIN");

            $result_properti = pg_query_params(
                $conn,
                "INSERT INTO properti (id_properti, lokasi, kondisi, detail_kerusakan, status_ketersediaan) VALUES ($1, $2, $3, $4, $5)",
                array($id_properti, $lokasi, $kondisi, $detail_kerusakan, $status_ketersedia)
            );

            $ok_subclass = (bool) $result_properti;
            $id_penyewa_aktif = null;

            if ($ok_subclass) {
                $id_penyewa_aktif = simpanRelasiPenyewa($conn, $id_properti, $status_ketersedia, $nama_penyewa, $no_telepon);
                if ($id_penyewa_aktif === false) {
                    $ok_subclass = false;
                }
            }

            if ($ok_subclass) {
                if (!simpanRelasiPemasaran($conn, $id_properti, $status_ketersedia, $use_online, $nama_platform, $use_offline, $nomor_kontak)) {
                    $ok_subclass = false;
                }
            }

            if ($ok_subclass) {
                if ($jenis_properti === 'sawah') {
                    $ok_subclass = (bool) pg_query_params(
                        $conn,
                        "INSERT INTO sawah (id_properti, luas_lahan, jenis_tanaman, id_penyewa) VALUES ($1, $2, $3, $4)",
                        array($id_properti, $luas_lahan, $jenis_tanaman, $id_penyewa_aktif)
                    );
                } elseif ($jenis_properti === 'kost') {
                    $ok_subclass = (bool) pg_query_params(
                        $conn,
                        "INSERT INTO kost (id_properti, luas_kamar, fasilitas, id_penyewa) VALUES ($1, $2, $3, $4)",
                        array($id_properti, $luas_kamar, $fasilitas, $id_penyewa_aktif)
                    );
                } elseif ($jenis_properti === 'rumah_kontrak') {
                    $ok_subclass = (bool) pg_query_params(
                        $conn,
                        "INSERT INTO rumah_kontrak (id_properti, jumlah_kamar, luas_bangunan, id_penyewa) VALUES ($1, $2, $3, $4)",
                        array($id_properti, $jumlah_kamar, $luas_bangunan, $id_penyewa_aktif)
                    );
                } elseif ($jenis_properti === 'ruko') {
                    $ok_subclass = (bool) pg_query_params(
                        $conn,
                        "INSERT INTO ruko (id_properti, jumlah_lantai, luas_area_usaha, id_penyewa) VALUES ($1, $2, $3, $4)",
                        array($id_properti, $jumlah_lantai, $luas_area_usaha, $id_penyewa_aktif)
                    );
                }
            }

            if ($ok_subclass) {
                pg_query($conn, "COMMIT");
                header("Location: index.php");
                exit();
            } else {
                $db_err = pg_last_error($conn);
                pg_query($conn, "ROLLBACK");
                if (stripos($db_err, 'duplicate key') !== false || stripos($db_err, '23505') !== false) {
                    $error = 'ID Properti "' . htmlspecialchars($id_properti) . '" sudah terdaftar, silakan gunakan ID lain';
                } else {
                    $error = "Gagal menyimpan data properti!";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Properti - Admin Penyewaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css?v=3" rel="stylesheet">
    <script>
        function tampilkanFormSubclass(val) {
            document.querySelectorAll('.subclass-form').forEach(el => {
                el.style.display = 'none';
                el.classList.remove('is-visible');
            });
            if (val) {
                const target = document.getElementById('form_' + val);
                if (target) {
                    target.style.display = 'block';
                    void target.offsetWidth;
                    target.classList.add('is-visible');
                }
            }
        }

        function toggleDetailKerusakan() {
            const kondisi = document.getElementById('kondisi').value;
            const wrap = document.getElementById('wrap_detail_kerusakan');
            const input = document.getElementById('detail_kerusakan');
            const perluDetail = (kondisi === 'Rusak Ringan' || kondisi === 'Rusak Berat');

            wrap.style.display = perluDetail ? 'block' : 'none';
            input.required = perluDetail;
        }

        function togglePenyewa() {
            const status = document.getElementById('status_ketersediaan').value;
            const wrap = document.getElementById('wrap_penyewa');
            const namaInput = document.getElementById('nama_penyewa');
            const telpInput = document.getElementById('no_telepon');
            const isDisewa = (status === 'Disewa');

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
    </script>
</head>
<body class="admin-body">
    <div class="container py-5">
        <div class="card admin-card col-md-8 mx-auto">
            <div class="card-header admin-card-header">
                <div class="header-brand-wrap">
                    <div class="header-icon-box" aria-hidden="true">
                        <i class="bi bi-building-add"></i>
                    </div>
                    <div>
                        <span class="header-eyebrow">Admin Penyewaan Properti</span>
                        <h4 class="mb-0">Tambah Properti Baru</h4>
                    </div>
                </div>
            </div>
            <div class="card-body admin-card-body">
                <?php if (isset($error)) : ?>
                    <div class="alert admin-alert mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <span><?= $error; ?></span>
                    </div>
                <?php endif; ?>
                <form action="" method="POST" class="admin-form">
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-upc-scan" aria-hidden="true"></i> ID Properti (Contoh: PR001)</label>
                        <input type="text" name="id_properti" class="form-control" maxlength="5" placeholder="PR001" value="<?= htmlspecialchars($id_properti); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-geo-alt" aria-hidden="true"></i> Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Masukkan alamat atau lokasi properti" value="<?= htmlspecialchars($lokasi); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Kondisi</label>
                        <select name="kondisi" id="kondisi" class="form-select" onchange="toggleDetailKerusakan()">
                            <option value="Baik" <?= $kondisi === 'Baik' ? 'selected' : ''; ?>>Baik</option>
                            <option value="Rusak Ringan" <?= $kondisi === 'Rusak Ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                            <option value="Rusak Berat" <?= $kondisi === 'Rusak Berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                        </select>
                    </div>
                    <div class="mb-3" id="wrap_detail_kerusakan" style="display:none;">
                        <label class="form-label"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Detail Kerusakan</label>
                        <textarea name="detail_kerusakan" id="detail_kerusakan" class="form-control" rows="3" placeholder="Jelaskan bagian yang mengalami kerusakan"><?= htmlspecialchars((string)$detail_kerusakan); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-check2-circle" aria-hidden="true"></i> Status Ketersediaan</label>
                        <select name="status_ketersediaan" id="status_ketersediaan" class="form-select">
                            <option value="Tersedia" <?= $status_ketersedia === 'Tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                            <option value="Disewa" <?= $status_ketersedia === 'Disewa' ? 'selected' : ''; ?>>Disewa</option>
                            <option value="Dalam Perbaikan" <?= $status_ketersedia === 'Dalam Perbaikan' ? 'selected' : ''; ?>>Dalam Perbaikan</option>
                        </select>
                    </div>
                    <?php $is_disewa = ($status_ketersedia === 'Disewa'); ?>
                    <div id="wrap_penyewa" class="subclass-form mb-3<?= $is_disewa ? '' : ' d-none'; ?>" style="display: <?= $is_disewa ? 'block' : 'none'; ?>;">
                        <h6 class="subclass-title"><i class="bi bi-person-badge" aria-hidden="true"></i> Informasi Penyewa</h6>
                        <div class="mb-3">
                            <label class="form-label">Nama Penyewa</label>
                            <input type="text" name="nama_penyewa" id="nama_penyewa" class="form-control" maxlength="100" placeholder="Masukkan nama lengkap penyewa" value="<?= htmlspecialchars($nama_penyewa); ?>" <?= $is_disewa ? 'required' : ''; ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. Telepon Penyewa</label>
                            <input type="text" name="no_telepon" id="no_telepon" class="form-control" maxlength="13" pattern="[0-9]{10,13}" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($no_telepon); ?>" <?= $is_disewa ? 'required' : ''; ?>>
                        </div>
                    </div>
                    <?php
                    $status_pemasaran_ui = $status_ketersedia;
                    include 'partial_form_pemasaran.php';
                    ?>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-grid" aria-hidden="true"></i> Jenis Properti (Subclass)</label>
                        <select name="jenis_properti" id="jenis_properti" class="form-select" onchange="tampilkanFormSubclass(this.value)" required>
                            <option value="">-- Pilih Jenis Properti --</option>
                            <option value="sawah" <?= $jenis_properti === 'sawah' ? 'selected' : ''; ?>>Sawah</option>
                            <option value="kost" <?= $jenis_properti === 'kost' ? 'selected' : ''; ?>>Kost</option>
                            <option value="rumah_kontrak" <?= $jenis_properti === 'rumah_kontrak' ? 'selected' : ''; ?>>Rumah Kontrak</option>
                            <option value="ruko" <?= $jenis_properti === 'ruko' ? 'selected' : ''; ?>>Ruko</option>
                        </select>
                    </div>

                    <!-- Form Dinamis Sawah -->
                    <div id="form_sawah" class="subclass-form" style="display:none;">
                        <h6 class="subclass-title"><i class="bi bi-tree" aria-hidden="true"></i> Atribut Sawah</h6>
                        <div class="mb-3">
                            <label class="form-label">Luas Lahan (m²)</label>
                            <input type="number" step="0.01" name="luas_lahan" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($luas_lahan); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Tanaman</label>
                            <input type="text" name="jenis_tanaman" class="form-control" placeholder="Contoh: Padi, Jagung" value="<?= htmlspecialchars($jenis_tanaman); ?>">
                        </div>
                    </div>

                    <!-- Form Dinamis Kost -->
                    <div id="form_kost" class="subclass-form" style="display:none;">
                        <h6 class="subclass-title"><i class="bi bi-door-open" aria-hidden="true"></i> Atribut Kost</h6>
                        <div class="mb-3">
                            <label class="form-label">Luas Kamar (m²)</label>
                            <input type="number" step="0.01" name="luas_kamar" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($luas_kamar); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <input type="text" name="fasilitas" class="form-control" placeholder="Contoh: AC, WiFi, Kamar Mandi Dalam" value="<?= htmlspecialchars($fasilitas); ?>">
                        </div>
                    </div>

                    <!-- Form Dinamis Rumah Kontrak -->
                    <div id="form_rumah_kontrak" class="subclass-form" style="display:none;">
                        <h6 class="subclass-title"><i class="bi bi-house-door" aria-hidden="true"></i> Atribut Rumah Kontrak</h6>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Kamar</label>
                            <input type="number" name="jumlah_kamar" class="form-control" placeholder="0" value="<?= htmlspecialchars($jumlah_kamar); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Luas Bangunan (m²)</label>
                            <input type="number" step="0.01" name="luas_bangunan" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($luas_bangunan); ?>">
                        </div>
                    </div>

                    <!-- Form Dinamis Ruko -->
                    <div id="form_ruko" class="subclass-form" style="display:none;">
                        <h6 class="subclass-title"><i class="bi bi-shop" aria-hidden="true"></i> Atribut Ruko</h6>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Lantai</label>
                            <input type="number" name="jumlah_lantai" class="form-control" placeholder="0" value="<?= htmlspecialchars($jumlah_lantai); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Luas Area Usaha (m²)</label>
                            <input type="number" step="0.01" name="luas_area_usaha" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($luas_area_usaha); ?>">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn btn-submit-primary">
                            <i class="bi bi-check-circle" aria-hidden="true"></i>
                            <span>Simpan Properti</span>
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
        document.addEventListener('DOMContentLoaded', function () {
            const jenisSelect = document.getElementById('jenis_properti');
            if (jenisSelect && jenisSelect.value) {
                tampilkanFormSubclass(jenisSelect.value);
            }
            const statusSelect = document.getElementById('status_ketersediaan');
            if (statusSelect) {
                statusSelect.addEventListener('change', togglePenyewa);
            }
            toggleDetailKerusakan();
            togglePenyewa();
        });
        window.addEventListener('pageshow', togglePenyewa);
    </script>
</body>
</html>