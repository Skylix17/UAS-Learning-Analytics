<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data     = json_decode(file_get_contents('php://input'), true);
$id       = isset($data['id'])             ? (int)$data['id']                  : 0;
$question = isset($data['question'])       ? trim($data['question'])            : '';
$opt_a    = isset($data['option_a'])       ? trim($data['option_a'])            : '';
$opt_b    = isset($data['option_b'])       ? trim($data['option_b'])            : '';
$opt_c    = isset($data['option_c'])       ? trim($data['option_c'])            : '';
$opt_d    = isset($data['option_d'])       ? trim($data['option_d'])            : '';
$correct  = isset($data['correct_answer']) ? trim($data['correct_answer'])      : '';

if (!$id || !$question || !$opt_a || !$opt_b || !$correct) {
    echo json_encode(['success' => false, 'message' => 'Isi semua field yang wajib!']); exit;
}
if (!in_array($correct, ['a','b','c','d'])) {
    echo json_encode(['success' => false, 'message' => 'Jawaban benar tidak valid!']); exit;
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

$stmt = mysqli_prepare($conn,
    "UPDATE questions SET question=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_answer=?
     WHERE id=?"
);
mysqli_stmt_bind_param($stmt, "ssssssi", $question, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
