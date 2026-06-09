<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data  = json_decode(file_get_contents('php://input'), true);
$id    = isset($data['id'])    ? (int)$data['id']        : 0;
$title = isset($data['title']) ? trim($data['title'])     : '';

if (!$id || $title === '') {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid!']); exit;
}

// Pastikan assessment milik guru ini
$cek = mysqli_prepare($conn,
    "SELECT a.id FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Assessment tidak ditemukan!']); exit;
}

$stmt = mysqli_prepare($conn, "UPDATE assessments SET title = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $title, $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
