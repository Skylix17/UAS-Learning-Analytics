<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;
if ($assessment_id <= 0) {
    echo json_encode(['error' => 'Assessment tidak valid']); exit;
}

// Ambil info assessment
$stmtA = mysqli_prepare($conn, "SELECT id, title FROM assessments WHERE id = ?");
mysqli_stmt_bind_param($stmtA, "i", $assessment_id);
mysqli_stmt_execute($stmtA);
$assessment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtA));

if (!$assessment) {
    echo json_encode(['error' => 'Assessment tidak ditemukan']); exit;
}

// Ambil soal (tanpa kirim correct_answer ke client)
$stmtQ = mysqli_prepare($conn,
    "SELECT id, question, option_a, option_b, option_c, option_d
     FROM questions WHERE assessment_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($stmtQ, "i", $assessment_id);
mysqli_stmt_execute($stmtQ);
$result = mysqli_stmt_get_result($stmtQ);

$soal = [];
while ($row = mysqli_fetch_assoc($result)) $soal[] = $row;

echo json_encode([
    'assessment' => $assessment,
    'soal'       => $soal
]);
?>