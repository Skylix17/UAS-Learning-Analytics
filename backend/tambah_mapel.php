<?php
session_start();
include "koneksi.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$subject_name = isset($data['subject_name']) ? trim($data['subject_name']) : '';

if ($subject_name === '') {
    echo json_encode(['success' => false, 'message' => 'Nama mata pelajaran tidak boleh kosong!']);
    exit;
}

$teacher_id = $_SESSION['id'];

$stmt = mysqli_prepare($conn, "INSERT INTO subjects (teacher_id, subject_name) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "is", $teacher_id, $subject_name);

if (mysqli_stmt_execute($stmt)) {
    $new_id = mysqli_insert_id($conn);
    echo json_encode(['success' => true, 'id' => $new_id, 'subject_name' => $subject_name]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan: ' . mysqli_error($conn)]);
}
?>