<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

// Ambil semua mapel dari semua guru beserta nama gurunya
$stmt = mysqli_prepare($conn,
    "SELECT s.id, s.subject_name, u.name AS teacher_name
     FROM subjects s
     JOIN users u ON u.id = s.teacher_id
     ORDER BY s.subject_name ASC"
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($result)) $data[] = $row;

echo json_encode($data);
?>