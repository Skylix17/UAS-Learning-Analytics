<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;
if ($assessment_id <= 0) {
    echo json_encode([]); exit;
}

// Pastikan assessment milik guru ini
$cek = mysqli_prepare($conn,
    "SELECT a.id FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $assessment_id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode([]); exit;
}

// Guru boleh lihat correct_answer
$stmt = mysqli_prepare($conn,
    "SELECT id, question, option_a, option_b, option_c, option_d, correct_answer
     FROM questions WHERE assessment_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($stmt, "i", $assessment_id);
mysqli_stmt_execute($stmt);
$soal = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
echo json_encode($soal);
