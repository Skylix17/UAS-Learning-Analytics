<?php
// Guru: lihat jawaban per-soal semua siswa di sebuah assessment
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;
if (!$assessment_id) { echo json_encode(['error' => 'ID tidak valid']); exit; }

// Pastikan assessment milik guru ini
$cek = mysqli_prepare($conn,
    "SELECT a.id, a.title FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $assessment_id, $_SESSION['id']);
mysqli_stmt_execute($cek);
$cekRes = mysqli_stmt_get_result($cek);
$assessment = mysqli_fetch_assoc($cekRes);
if (!$assessment) { echo json_encode(['error' => 'Assessment tidak ditemukan']); exit; }

// Ambil semua soal
$stmtQ = mysqli_prepare($conn,
    "SELECT id, question, option_a, option_b, option_c, option_d, correct_answer
     FROM questions WHERE assessment_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($stmtQ, "i", $assessment_id);
mysqli_stmt_execute($stmtQ);
$soal = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

// Ambil semua siswa yang sudah mengerjakan + skor
$stmtS = mysqli_prepare($conn,
    "SELECT u.id, u.name, sa.score, sa.submitted_at
     FROM student_answers sa
     JOIN users u ON u.id = sa.student_id
     WHERE sa.assessment_id = ?
     ORDER BY u.name ASC"
);
mysqli_stmt_bind_param($stmtS, "i", $assessment_id);
mysqli_stmt_execute($stmtS);
$siswa_list = mysqli_fetch_all(mysqli_stmt_get_result($stmtS), MYSQLI_ASSOC);

// Ambil detail jawaban per siswa
$detail_map = [];
$stmtD = mysqli_prepare($conn,
    "SELECT student_id, question_id, selected_answer, is_correct
     FROM student_answer_details
     WHERE assessment_id = ?"
);
mysqli_stmt_bind_param($stmtD, "i", $assessment_id);
mysqli_stmt_execute($stmtD);
$details = mysqli_fetch_all(mysqli_stmt_get_result($stmtD), MYSQLI_ASSOC);
foreach ($details as $d) {
    $detail_map[$d['student_id']][$d['question_id']] = [
        'selected'   => $d['selected_answer'],
        'is_correct' => (bool)$d['is_correct']
    ];
}

// Gabungkan
$siswa_data = array_map(function($s) use ($detail_map) {
    return [
        'id'           => $s['id'],
        'name'         => $s['name'],
        'score'        => $s['score'],
        'submitted_at' => $s['submitted_at'],
        'jawaban'      => $detail_map[$s['id']] ?? []
    ];
}, $siswa_list);

echo json_encode([
    'assessment' => $assessment,
    'soal'       => $soal,
    'siswa'      => $siswa_data
]);
?>
