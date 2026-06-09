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

// Hapus cascade: jawaban siswa → hasil AI → soal → assessment
mysqli_query($conn, "DELETE FROM student_answer_details WHERE assessment_id = $id");
mysqli_query($conn, "DELETE FROM student_answers WHERE assessment_id = $id");
mysqli_query($conn, "DELETE FROM ai_results WHERE assessment_id = $id");
mysqli_query($conn, "DELETE FROM questions WHERE assessment_id = $id");
$stmt = mysqli_prepare($conn, "DELETE FROM assessments WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
// Note: student_answer_details sudah di-cascade via assessment_id di hapus_assessment.php
