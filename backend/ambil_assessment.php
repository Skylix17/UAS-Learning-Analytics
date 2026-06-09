<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

// Mode guru: ambil semua assessment milik guru yang login
if (isset($_GET['guru']) || $_SESSION['role'] === 'guru') {
    $teacher_id = $_SESSION['id'];
    $stmt = mysqli_prepare($conn,
        "SELECT a.id, a.title, a.created_at,
                s.id AS subject_id,
                s.subject_name,
                COUNT(q.id) AS total_soal
         FROM assessments a
         JOIN subjects s ON s.id = a.subject_id
         LEFT JOIN questions q ON q.assessment_id = a.id
         WHERE s.teacher_id = ?
         GROUP BY a.id
         ORDER BY a.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, "i", $teacher_id);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    echo json_encode($data);
    exit;
}

// Mode siswa: ambil assessment per subject_id
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
if ($subject_id <= 0) {
    echo json_encode([]); exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.title, a.description, a.created_at,
            COUNT(q.id) AS total_soal,
            sa.score AS nilai_saya
     FROM assessments a
     LEFT JOIN questions q ON q.assessment_id = a.id
     LEFT JOIN student_answers sa ON sa.assessment_id = a.id AND sa.student_id = ?
     WHERE a.subject_id = ?
     GROUP BY a.id
     ORDER BY a.created_at DESC"
);
$student_id = $_SESSION['id'];
mysqli_stmt_bind_param($stmt, "ii", $student_id, $subject_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($result)) $data[] = $row;

echo json_encode($data);
?>
