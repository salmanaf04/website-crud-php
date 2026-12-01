<?php
require_once __DIR__ . '/helper_penyewa.php';

/**
 * Validasi input saluran pemasaran ketika status properti 'Tersedia'.
 */
function validasiInputPemasaran($status, $use_online, $nama_platform, $use_offline, $nomor_kontak)
{
    if ($status !== 'Tersedia') {
        return '';
    }
    if ($use_online) {
        if ($nama_platform === '') {
            return 'Nama platform online wajib diisi jika Saluran Online dipilih.';
        }
        $panjang = function_exists('mb_strlen') ? mb_strlen($nama_platform, 'UTF-8') : strlen($nama_platform);
        if ($panjang > 50) {
            return 'Nama platform online maksimal 50 karakter.';
        }
    }
    if ($use_offline) {
        if ($nomor_kontak === '') {
            return 'Nomor kontak pemasaran offline wajib diisi jika Saluran Offline dipilih.';
        }
        if (!preg_match('/^[0-9]{10,13}$/', $nomor_kontak)) {
            return 'Nomor kontak pemasaran offline harus berupa 10 sampai 13 digit angka.';
        }
    }
    return '';
}

/**
 * Ambil daftar saluran pemasaran aktif (tanggal_selesai IS NULL) untuk properti tertentu.
 */
function ambilPemasaranAktif($conn, $id_properti)
{
    $sql = "SELECT pm.id_saluran, pm.tanggal_mulai, son.nama_platform, sof.nomor_kontak
            FROM pemasaran pm
            LEFT JOIN saluran_online son ON pm.id_saluran = son.id_saluran
            LEFT JOIN saluran_offline sof ON pm.id_saluran = sof.id_saluran
            WHERE pm.id_properti = $1 AND pm.tanggal_selesai IS NULL
            ORDER BY pm.id_saluran ASC";
    $res = pg_query_params($conn, $sql, array($id_properti));
    if (!$res) {
        return false;
    }

    $hasil = array(
        'online'  => array(),
        'offline' => array(),
    );
    while ($row = pg_fetch_assoc($res)) {
        if ($row['nama_platform'] !== null) {
            $hasil['online'][] = array(
                'id_saluran'    => trim($row['id_saluran']),
                'nama_platform' => $row['nama_platform'],
                'tanggal_mulai' => $row['tanggal_mulai'],
            );
        }
        if ($row['nomor_kontak'] !== null) {
            $hasil['offline'][] = array(
                'id_saluran'    => trim($row['id_saluran']),
                'nomor_kontak'  => $row['nomor_kontak'],
                'tanggal_mulai' => $row['tanggal_mulai'],
            );
        }
    }
    return $hasil;
}

/**
 * Nonaktifkan semua catatan pemasaran aktif milik properti dengan mengisi tanggal_selesai.
 */
function nonaktifkanSemuaPemasaran($conn, $id_properti)
{
    $res = pg_query_params(
        $conn,
        "UPDATE pemasaran
         SET tanggal_selesai = GREATEST(tanggal_mulai, CURRENT_DATE)
         WHERE id_properti = $1 AND tanggal_selesai IS NULL",
        array($id_properti)
    );
    return (bool) $res;
}

/**
 * Buat entri saluran_pemasaran baru (SLxxx), sub-tabel online/offline, dan relasi pemasaran aktif.
 */
function buatSaluranPemasaranBaru($conn, $id_properti, $tipe, $nilai)
{
    $id_saluran = generateIdBerikutnya($conn, 'saluran_pemasaran', 'id_saluran', 'SL');
    $ins_induk = pg_query_params(
        $conn,
        "INSERT INTO saluran_pemasaran (id_saluran) VALUES ($1)",
        array($id_saluran)
    );
    if (!$ins_induk) {
        return false;
    }

    if ($tipe === 'online') {
        $ins_anak = pg_query_params(
            $conn,
            "INSERT INTO saluran_online (id_saluran, nama_platform) VALUES ($1, $2)",
            array($id_saluran, $nilai)
        );
    } else {
        $ins_anak = pg_query_params(
            $conn,
            "INSERT INTO saluran_offline (id_saluran, nomor_kontak) VALUES ($1, $2)",
            array($id_saluran, $nilai)
        );
    }
    if (!$ins_anak) {
        return false;
    }

    $ins_relasi = pg_query_params(
        $conn,
        "INSERT INTO pemasaran (id_properti, id_saluran, tanggal_mulai, tanggal_selesai)
         VALUES ($1, $2, CURRENT_DATE, NULL)",
        array($id_properti, $id_saluran)
    );
    return (bool) $ins_relasi;
}

/**
 * Sinkronkan satu tipe saluran pemasaran (online atau offline) untuk properti berstatus 'Tersedia'.
 */
function sinkronkanSaluranTipe($conn, $id_properti, $tipe, $aktif_di_form, $nilai, $daftar_aktif)
{
    $tabel_anak = ($tipe === 'online') ? 'saluran_online' : 'saluran_offline';
    $kolom_nilai = ($tipe === 'online') ? 'nama_platform' : 'nomor_kontak';

    if (!$aktif_di_form) {
        foreach ($daftar_aktif as $item) {
            $upd = pg_query_params(
                $conn,
                "UPDATE pemasaran
                 SET tanggal_selesai = GREATEST(tanggal_mulai, CURRENT_DATE)
                 WHERE id_properti = $1 AND id_saluran = $2 AND tanggal_selesai IS NULL",
                array($id_properti, $item['id_saluran'])
            );
            if (!$upd) {
                return false;
            }
        }
        return true;
    }

    if (empty($daftar_aktif)) {
        return buatSaluranPemasaranBaru($conn, $id_properti, $tipe, $nilai);
    }

    $id_utama = $daftar_aktif[0]['id_saluran'];
    $upd_anak = pg_query_params(
        $conn,
        "UPDATE $tabel_anak SET $kolom_nilai = $1 WHERE id_saluran = $2",
        array($nilai, $id_utama)
    );
    if (!$upd_anak) {
        return false;
    }

    // Nonaktifkan duplikat aktif jika ada lebih dari satu saluran bertipe sama
    foreach (array_slice($daftar_aktif, 1) as $ekstra) {
        $upd_ekstra = pg_query_params(
            $conn,
            "UPDATE pemasaran
             SET tanggal_selesai = GREATEST(tanggal_mulai, CURRENT_DATE)
             WHERE id_properti = $1 AND id_saluran = $2 AND tanggal_selesai IS NULL",
            array($id_properti, $ekstra['id_saluran'])
        );
        if (!$upd_ekstra) {
            return false;
        }
    }

    return true;
}

/**
 * Simpan atau perbarui relasi pemasaran properti dalam transaksi database.
 */
function simpanRelasiPemasaran($conn, $id_properti, $status, $use_online, $nama_platform, $use_offline, $nomor_kontak)
{
    if ($status !== 'Tersedia') {
        return nonaktifkanSemuaPemasaran($conn, $id_properti);
    }

    $aktif = ambilPemasaranAktif($conn, $id_properti);
    if ($aktif === false) {
        return false;
    }

    if (!sinkronkanSaluranTipe($conn, $id_properti, 'online', $use_online, $nama_platform, $aktif['online'])) {
        return false;
    }
    if (!sinkronkanSaluranTipe($conn, $id_properti, 'offline', $use_offline, $nomor_kontak, $aktif['offline'])) {
        return false;
    }

    return true;
}
