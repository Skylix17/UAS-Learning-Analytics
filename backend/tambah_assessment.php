<?php
session_start();
include "koneksi.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$title      = isset($data['title'])      ? trim($data['title'])      : '';
$subject_id = isset($data['subject_id']) ? (int)$data['subject_id']  : 0;

if ($title === '') {
    echo json_encode(['success' => false, 'message' => 'Judul assessment tidak boleh kosong!']);
    exit;
}
if ($subject_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Pilih mata pelajaran terlebih dahulu!']);
    exit;
}

// Pastikan subject_id milik guru yang login
$cek = mysqli_prepare($conn, "SELECT id FROM subjects WHERE id = ? AND teacher_id = ?");
mysqli_stmt_bind_param($cek, "ii", $subject_id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Mata pelajaran tidak ditemukan!']);
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT INTO assessments (subject_id, title) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "is", $subject_id, $title);

if (mysqli_stmt_execute($stmt)) {
    $new_id = mysqli_insert_id($conn);
    echo json_encode(['success' => true, 'id' => $new_id, 'title' => $title]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan: ' . mysqli_error($conn)]);
}
?>