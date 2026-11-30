<?php
include 'db.php';

$id_properti = $_GET['id'] ?? '';

if ($id_properti === '') {
    header("Location: index.php");
    exit;
}

$query = "DELETE FROM properti WHERE id_properti = $1";
$result = pg_query_params($conn, $query, array($id_properti));

if ($result) {
    header("Location: index.php?status=deleted");
    exit;
} else {
    echo "Gagal menghapus data properti: " . htmlspecialchars(pg_last_error($conn));
}