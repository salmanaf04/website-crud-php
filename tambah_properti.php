<?php
include 'db.php';

if (isset($_POST['submit'])) {
    $id_properti       = $_POST['id_properti'];
    $lokasi            = $_POST['lokasi'];
    $kondisi           = $_POST['kondisi'];
    $status_ketersedia = $_POST['status_ketersediaan'];
    $jenis_properti    = $_POST['jenis_properti']; // Pilihan: sawah, kost, rumah_kontrak, ruko

    // 1. Insert ke tabel induk (properti)
    $query_properti = "INSERT INTO properti (id_properti, lokasi, kondisi, status_ketersediaan) VALUES ('$id_properti', '$lokasi', '$kondisi', '$status_ketersedia')";
    $result_properti = pg_query($conn, $query_properti);

    if ($result_properti) {
        // 2. Insert ke tabel subclass sesuai pilihan jenis properti
        if ($jenis_properti == 'sawah') {
            $luas_lahan = $_POST['luas_lahan'];
            $jenis_tanaman = $_POST['jenis_tanaman'];
            pg_query($conn, "INSERT INTO sawah (id_properti, luas_lahan, jenis_tanaman) VALUES ('$id_properti', '$luas_lahan', '$jenis_tanaman')");
        } elseif ($jenis_properti == 'kost') {
            $luas_kamar = $_POST['luas_kamar'];
            $fasilitas = $_POST['fasilitas'];
            pg_query($conn, "INSERT INTO kost (id_properti, luas_kamar, fasilitas) VALUES ('$id_properti', '$luas_kamar', '$fasilitas')");
        } elseif ($jenis_properti == 'rumah_kontrak') {
            $jumlah_kamar = $_POST['jumlah_kamar'];
            $luas_bangunan = $_POST['luas_bangunan'];
            pg_query($conn, "INSERT INTO rumah_kontrak (id_properti, jumlah_kamar, luas_bangunan) VALUES ('$id_properti', '$jumlah_kamar', '$luas_bangunan')");
        } elseif ($jenis_properti == 'ruko') {
            $jumlah_lantai = $_POST['jumlah_lantai'];
            $luas_area_usaha = $_POST['luas_area_usaha'];
            pg_query($conn, "INSERT INTO ruko (id_properti, jumlah_lantai, luas_area_usaha) VALUES ('$id_properti', '$jumlah_lantai', '$luas_area_usaha')");
        }

        header("Location: index.php");
        exit();
    } else {
        $error = "Gagal menyimpan data properti!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Properti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        function tampilkanFormSubclass(val) {
            document.querySelectorAll('.subclass-form').forEach(el => el.style.display = 'none');
            if (val) {
                document.getElementById('form_' + val).style.display = 'block';
            }
        }
    </script>
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <div class="card shadow-sm col-md-8 mx-auto">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Tambah Properti Baru</h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)) : ?>
                    <div class="alert alert-danger"><?= $error; ?></div>
                <?php endif; ?>
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">ID Properti (Contoh: PR001)</label>
                        <input type="text" name="id_properti" class="form-control" maxlength="5" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kondisi</label>
                        <select name="kondisi" class="form-select">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status Ketersediaan</label>
                        <select name="status_ketersediaan" class="form-select">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Disewa">Disewa</option>
                            <option value="Dalam Perbaikan">Dalam Perbaikan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Properti (Subclass)</label>
                        <select name="jenis_properti" id="jenis_properti" class="form-select" onchange="tampilkanFormSubclass(this.value)" required>
                            <option value="">-- Pilih Jenis Properti --</option>
                            <option value="sawah">Sawah</option>
                            <option value="kost">Kost</option>
                            <option value="rumah_kontrak">Rumah Kontrak</option>
                            <option value="ruko">Ruko</option>
                        </select>
                    </div>

                    <!-- Form Dinamis Sawah -->
                    <div id="form_sawah" class="subclass-form border p-3 mb-3 rounded bg-white" style="display:none;">
                        <h6 class="text-primary">Atribut Sawah</h6>
                        <div class="mb-3">
                            <label class="form-label">Luas Lahan (m²)</label>
                            <input type="number" step="0.01" name="luas_lahan" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Tanaman</label>
                            <input type="text" name="jenis_tanaman" class="form-control">
                        </div>
                    </div>

                    <!-- Form Dinamis Kost -->
                    <div id="form_kost" class="subclass-form border p-3 mb-3 rounded bg-white" style="display:none;">
                        <h6 class="text-primary">Atribut Kost</h6>
                        <div class="mb-3">
                            <label class="form-label">Luas Kamar (m²)</label>
                            <input type="number" step="0.01" name="luas_kamar" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <input type="text" name="fasilitas" class="form-control">
                        </div>
                    </div>

                    <!-- Form Dinamis Rumah Kontrak -->
                    <div id="form_rumah_kontrak" class="subclass-form border p-3 mb-3 rounded bg-white" style="display:none;">
                        <h6 class="text-primary">Atribut Rumah Kontrak</h6>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Kamar</label>
                            <input type="number" name="jumlah_kamar" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Luas Bangunan (m²)</label>
                            <input type="number" step="0.01" name="luas_bangunan" class="form-control">
                        </div>
                    </div>

                    <!-- Form Dinamis Ruko -->
                    <div id="form_ruko" class="subclass-form border p-3 mb-3 rounded bg-white" style="display:none;">
                        <h6 class="text-primary">Atribut Ruko</h6>
                        <div class="mb-3">
                            <label class="form-label">Jumlah Lantai</label>
                            <input type="number" name="jumlah_lantai" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Luas Area Usaha (m²)</label>
                            <input type="number" step="0.01" name="luas_area_usaha" class="form-control">
                        </div>
                    </div>

                    <button type="submit" name="submit" class="btn btn-success">Simpan Properti</button>
                    <a href="index.php" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>