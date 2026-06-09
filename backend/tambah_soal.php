<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data          = json_decode(file_get_contents('php://input'), true);
$assessment_id = isset($data['assessment_id']) ? (int)$data['assessment_id']   : 0;
$question      = isset($data['question'])      ? trim($data['question'])         : '';
$option_a      = isset($data['option_a'])      ? trim($data['option_a'])         : '';
$option_b      = isset($data['option_b'])      ? trim($data['option_b'])         : '';
$option_c      = isset($data['option_c'])      ? trim($data['option_c'])         : '';
$option_d      = isset($data['option_d'])      ? trim($data['option_d'])         : '';
$correct       = isset($data['correct_answer'])? trim($data['correct_answer'])   : '';

if (!$assessment_id || !$question || !$option_a || !$option_b || !$correct) {
    echo json_encode(['success' => false, 'message' => 'Isi semua field yang wajib!']); exit;
}
if (!in_array($correct, ['a','b','c','d'])) {
    echo json_encode(['success' => false, 'message' => 'Jawaban benar tidak valid!']); exit;
}

// Pastikan assessment milik guru yang login
$cek = mysqli_prepare($conn,
    "SELECT a.id FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $assessment_id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Assessment tidak ditemukan!']); exit;
}

$stmt = mysqli_prepare($conn,
    "INSERT INTO questions (assessment_id, question, option_a, option_b, option_c, option_d, correct_answer)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "issssss", $assessment_id, $question, $option_a, $option_b, $option_c, $option_d, $correct);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
?>