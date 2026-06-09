<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$teacher_id   = $_SESSION['id'];
$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

if ($assessment_id <= 0) {
    echo json_encode(['error' => 'assessment_id diperlukan']); exit;
}

// Pastikan assessment ini milik guru yang login
$chk = mysqli_prepare($conn,
    "SELECT a.id, a.title, s.subject_name
     FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($chk, "ii", $assessment_id, $teacher_id);
mysqli_stmt_execute($chk);
$info = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

if (!$info) {
    echo json_encode(['error' => 'Assessment tidak ditemukan']); exit;
}

// Ambil nilai tiap siswa untuk assessment ini
$stmt = mysqli_prepare($conn,
    "SELECT u.name, sa.score, sa.submitted_at
     FROM student_answers sa
     JOIN users u ON u.id = sa.student_id
     WHERE sa.assessment_id = ?
     ORDER BY sa.score DESC"
);
mysqli_stmt_bind_param($stmt, "i", $assessment_id);
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Hitung total soal untuk assessment ini
$stmtSoal = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total FROM questions WHERE assessment_id = ?"
);
mysqli_stmt_bind_param($stmtSoal, "i", $assessment_id);
mysqli_stmt_execute($stmtSoal);
$totalSoal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSoal))['total'];

$avg = count($rows) > 0
    ? round(array_sum(array_column($rows, 'score')) / count($rows), 1)
    : 0;

echo json_encode([
    'assessment'   => $info,
    'total_soal'   => (int)$totalSoal,
    'total_peserta'=> count($rows),
    'rata_rata'    => $avg,
    'siswa'        => $rows
]);
?>
