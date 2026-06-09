<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$id      = isset($data['id'])           ? (int)trim($data['id'])           : 0;
$nama    = isset($data['subject_name']) ? trim($data['subject_name'])      : '';

if (!$id || $nama === '') {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid!']); exit;
}

// Pastikan mapel milik guru ini
$cek = mysqli_prepare($conn, "SELECT id FROM subjects WHERE id = ? AND teacher_id = ?");
mysqli_stmt_bind_param($cek, "ii", $id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Mata pelajaran tidak ditemukan!']); exit;
}

$stmt = mysqli_prepare($conn, "UPDATE subjects SET subject_name = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $nama, $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
