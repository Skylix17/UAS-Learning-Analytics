<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'siswa') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$student_id    = $_SESSION['id'];
$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

if ($assessment_id <= 0) {
    echo json_encode(['error' => 'Assessment tidak valid']); exit;
}

// Pastikan siswa ini memang sudah mengerjakan assessment ini
$cek = mysqli_prepare($conn,
    "SELECT score, submitted_at FROM student_answers WHERE student_id = ? AND assessment_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $student_id, $assessment_id);
mysqli_stmt_execute($cek);
$hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$hasil) {
    echo json_encode(['error' => 'Kamu belum mengerjakan assessment ini.']); exit;
}

// Ambil soal beserta kunci jawaban
$stmtQ = mysqli_prepare($conn,
    "SELECT id, question, option_a, option_b, option_c, option_d, correct_answer
     FROM questions WHERE assessment_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($stmtQ, "i", $assessment_id);
mysqli_stmt_execute($stmtQ);
$soalList = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

// Ambil jawaban siswa per soal
$stmtD = mysqli_prepare($conn,
    "SELECT question_id, selected_answer, is_correct
     FROM student_answer_details WHERE student_id = ? AND assessment_id = ?"
);
mysqli_stmt_bind_param($stmtD, "ii", $student_id, $assessment_id);
mysqli_stmt_execute($stmtD);
$detailRows = mysqli_fetch_all(mysqli_stmt_get_result($stmtD), MYSQLI_ASSOC);

// Index jawaban siswa by question_id
$jawabanSiswa = [];
foreach ($detailRows as $d) {
    $jawabanSiswa[$d['question_id']] = [
        'selected'   => $d['selected_answer'],
        'is_correct' => (bool)$d['is_correct']
    ];
}

// Gabungkan soal + jawaban siswa + kunci
$review = array_map(function($s) use ($jawabanSiswa) {
    $detail = $jawabanSiswa[$s['id']] ?? null;
    return [
        'id'             => $s['id'],
        'question'       => $s['question'],
        'option_a'       => $s['option_a'],
        'option_b'       => $s['option_b'],
        'option_c'       => $s['option_c'],
        'option_d'       => $s['option_d'],
        'correct_answer' => $s['correct_answer'],
        'selected'       => $detail['selected']   ?? null,
        'is_correct'     => $detail['is_correct'] ?? false,
    ];
}, $soalList);

echo json_encode([
    'score'        => $hasil['score'],
    'submitted_at' => $hasil['submitted_at'],
    'review'       => $review
]);
?>
