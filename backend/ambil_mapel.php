<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['id'];

$stmt = mysqli_prepare($conn, "SELECT id, subject_name FROM subjects WHERE teacher_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$mapel = [];
while ($row = mysqli_fetch_assoc($result)) {
    $mapel[] = $row;
}

header('Content-Type: application/json');
echo json_encode($mapel);
?>