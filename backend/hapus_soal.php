<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id   = isset($data['id']) ? (int)$data['id'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid!']); exit;
}

// Pastikan soal milik guru ini
$cek = mysqli_prepare($conn,
    "SELECT q.id FROM questions q
     JOIN assessments a ON a.id = q.assessment_id
     JOIN subjects s ON s.id = a.subject_id
     WHERE q.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Soal tidak ditemukan!']); exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM questions WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
