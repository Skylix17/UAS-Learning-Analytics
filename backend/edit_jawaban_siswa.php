<?php
// Guru: edit jawaban yang dipilih siswa untuk satu soal, lalu recalculate skor
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data          = json_decode(file_get_contents('php://input'), true);
$student_id    = isset($data['student_id'])    ? (int)$data['student_id']               : 0;
$question_id   = isset($data['question_id'])   ? (int)$data['question_id']              : 0;
$assessment_id = isset($data['assessment_id']) ? (int)$data['assessment_id']            : 0;
$selected      = isset($data['selected_answer']) ? strtolower(trim($data['selected_answer'])) : '';

if (!$student_id || !$question_id || !$assessment_id || !in_array($selected, ['a','b','c','d'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid!']); exit;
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
    echo json_encode(['success' => false, 'message' => 'Assessment tidak ditemukan!']); exit;
}

// Ambil kunci jawaban soal ini
$kunciRes = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT correct_answer FROM questions WHERE id = $question_id"
));
if (!$kunciRes) {
    echo json_encode(['success' => false, 'message' => 'Soal tidak ditemukan!']); exit;
}
$is_correct = ($selected === strtolower($kunciRes['correct_answer'])) ? 1 : 0;

// Update / insert detail jawaban siswa
mysqli_query($conn,
    "INSERT INTO student_answer_details
       (student_id, assessment_id, question_id, selected_answer, is_correct, submitted_at)
     VALUES ($student_id, $assessment_id, $question_id, '$selected', $is_correct, NOW())
     ON DUPLICATE KEY UPDATE
       selected_answer = '$selected',
       is_correct      = $is_correct,
       submitted_at    = NOW()"
);

// Recalculate skor siswa ini di assessment ini
$totalRes = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM questions WHERE assessment_id = $assessment_id"
));
$benarRes = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(is_correct) AS benar FROM student_answer_details
     WHERE student_id = $student_id AND assessment_id = $assessment_id"
));
$total    = (int)$totalRes['total'];
$benar    = (int)$benarRes['benar'];
$newScore = $total > 0 ? round(($benar / $total) * 100) : 0;

$updS = mysqli_prepare($conn,
    "UPDATE student_answers SET score = ?, submitted_at = NOW()
     WHERE student_id = ? AND assessment_id = ?"
);
mysqli_stmt_bind_param($updS, "dii", $newScore, $student_id, $assessment_id);
mysqli_stmt_execute($updS);

echo json_encode([
    'success'   => true,
    'new_score' => $newScore,
    'is_correct'=> (bool)$is_correct,
    'message'   => "Jawaban diperbarui. Skor baru: $newScore"
]);
?>
