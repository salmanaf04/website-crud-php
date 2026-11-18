<?php
include 'db.php';

// Ambil data properti menggunakan JOIN ke tabel-tabel turunannya
$query = "SELECT p.*, 
          COALESCE(s.luas_lahan, k.luas_kamar, r.jumlah_kamar, rk.jumlah_lantai) AS info_spesifik
          FROM properti p
          LEFT JOIN sawah s ON p.id_properti = s.id_properti
          LEFT JOIN kost k ON p.id_properti = k.id_properti
          LEFT JOIN rumah_kontrak r ON p.id_properti = r.id_properti
          LEFT JOIN ruko rk ON p.id_properti = rk.id_properti
          ORDER BY p.id_properti ASC";
$result = pg_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Properti - CRUD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Daftar Properti</h4>
                <a href="tambah_properti.php" class="btn btn-light btn-sm fw-bold">+ Tambah Properti</a>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>ID Properti</th>
                            <th>Lokasi</th>
                            <th>Kondisi</th>
                            <th>Status Ketersediaan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if ($result && pg_num_rows($result) > 0) :
                            while ($row = pg_fetch_assoc($result)) : 
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><code><?= htmlspecialchars($row['id_properti']); ?></code></td>
                            <td><?= htmlspecialchars($row['lokasi']); ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kondisi']); ?></span></td>
                            <td>
                                <?php if ($row['status_ketersediaan'] == 'Tersedia'): ?>
                                    <span class="badge bg-success">Tersedia</span>
                                <?php elseif ($row['status_ketersediaan'] == 'Disewa'): ?>
                                    <span class="badge bg-danger">Disewa</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Dalam Perbaikan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit_properti.php?id=<?= $row['id_properti']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                <a href="hapus_properti.php?id=<?= $row['id_properti']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else :
                        ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada data properti.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>