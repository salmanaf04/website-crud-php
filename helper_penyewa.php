<?php

function generateIdBerikutnya($conn, $tabel, $kolom, $prefix)
{
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING($kolom FROM '[0-9]+$') AS INTEGER)), 0) AS max_num
            FROM $tabel
            WHERE $kolom ~ $1";
    $res = pg_query_params($conn, $sql, array('^' . $prefix . '[0-9]+$'));
    $next = 1;
    if ($res && ($row = pg_fetch_assoc($res))) {
        $next = (int) $row['max_num'] + 1;
    }
    return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
}

function validasiInputPenyewa($status, $nama_penyewa, $no_telepon)
{
    if ($status !== 'Disewa') {
        return '';
    }
    if ($nama_penyewa === '') {
        return 'Nama penyewa wajib diisi.';
    }
    if (!preg_match('/^[0-9]{10,13}$/', $no_telepon)) {
        return 'Nomor telepon penyewa harus berupa 10 sampai 13 digit angka.';
    }
    return '';
}

function simpanRelasiPenyewa($conn, $id_properti, $status, $nama_penyewa, $no_telepon)
{
    if ($status !== 'Disewa') {
        $del = pg_query_params(
            $conn,
            "DELETE FROM transaksi_penyewaan WHERE id_properti = $1",
            array($id_properti)
        );
        return $del ? null : false;
    }

    $cek_trx = pg_query_params(
        $conn,
        "SELECT id_penyewa FROM transaksi_penyewaan WHERE id_properti = $1 ORDER BY id_transaksi DESC LIMIT 1",
        array($id_properti)
    );
    if (!$cek_trx) {
        return false;
    }

    if ($trx = pg_fetch_assoc($cek_trx)) {
        $id_penyewa_aktif = trim($trx['id_penyewa']);
        $upd = pg_query_params(
            $conn,
            "UPDATE penyewa SET nama = $1, no_telepon = $2 WHERE id_penyewa = $3",
            array($nama_penyewa, $no_telepon, $id_penyewa_aktif)
        );
        return $upd ? $id_penyewa_aktif : false;
    }

    $id_penyewa = generateIdBerikutnya($conn, 'penyewa', 'id_penyewa', 'PW');
    $ins_penyewa = pg_query_params(
        $conn,
        "INSERT INTO penyewa (id_penyewa, nama, no_telepon) VALUES ($1, $2, $3)",
        array($id_penyewa, $nama_penyewa, $no_telepon)
    );
    if (!$ins_penyewa) {
        return false;
    }

    $id_transaksi = generateIdBerikutnya($conn, 'transaksi_penyewaan', 'id_transaksi', 'TR');
    $ins_trx = pg_query_params(
        $conn,
        "INSERT INTO transaksi_penyewaan (id_transaksi, id_penyewa, id_properti) VALUES ($1, $2, $3)",
        array($id_transaksi, $id_penyewa, $id_properti)
    );
    return $ins_trx ? $id_penyewa : false;
}
