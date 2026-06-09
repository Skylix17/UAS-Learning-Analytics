<?php
// Guru: edit correct_answer soal + recalculate skor semua siswa di assessment itu
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$soal_id = isset($data['question_id'])    ? (int)$data['question_id']          : 0;
$kunci   = isset($data['correct_answer']) ? strtolower(trim($data['correct_answer'])) : '';

if (!$soal_id || !in_array($kunci, ['a','b','c','d'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid!']); exit;
}

// Pastikan soal milik guru ini & ambil assessment_id
$cek = mysqli_prepare($conn,
    "SELECT q.id, q.assessment_id FROM questions q
     JOIN assessments a ON a.id = q.assessment_id
     JOIN subjects s ON s.id = a.subject_id
     WHERE q.id = ? AND s.teacher_id = ?"
);
mysqli_stmt_bind_param($cek, "ii", $soal_id, $_SESSION['id']);
mysqli_stmt_execute($cek);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Soal tidak ditemukan!']); exit;
}
$assessment_id = $row['assessment_id'];

// 1. Update kunci jawaban soal
$updQ = mysqli_prepare($conn, "UPDATE questions SET correct_answer = ? WHERE id = ?");
mysqli_stmt_bind_param($updQ, "si", $kunci, $soal_id);
mysqli_stmt_execute($updQ);

// 2. Update is_correct di student_answer_details untuk soal ini
mysqli_query($conn,
    "UPDATE student_answer_details
     SET is_correct = (selected_answer = '$kunci')
     WHERE question_id = $soal_id"
);

// 3. Recalculate skor semua siswa di assessment ini
// Ambil semua siswa yang punya jawaban di assessment ini
$stmtSiswa = mysqli_query($conn,
    "SELECT DISTINCT student_id FROM student_answers WHERE assessment_id = $assessment_id"
);
$total_soal_res = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM questions WHERE assessment_id = $assessment_id"
));
$total_soal = (int)$total_soal_res['total'];

$updated = 0;
while ($siswa = mysqli_fetch_assoc($stmtSiswa)) {
    $sid = $siswa['student_id'];

    // Hitung benar dari detail (jika ada)
    $hasDetail = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM student_answer_details WHERE student_id=$sid AND assessment_id=$assessment_id"
    ));

    if ($hasDetail['c'] > 0) {
        // Hitung ulang dari detail jawaban
        $benarRes = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT SUM(is_correct) AS benar FROM student_answer_details
             WHERE student_id=$sid AND assessment_id=$assessment_id"
        ));
        $benar    = (int)$benarRes['benar'];
        $newScore = $total_soal > 0 ? round(($benar / $total_soal) * 100) : 0;
    } else {
        // Tidak ada detail → hitung ulang dari kunci saat ini vs jawaban yang tersimpan
        // (data lama, skip recalculate — skor tidak berubah)
        continue;
    }

    $updS = mysqli_prepare($conn,
        "UPDATE student_answers SET score = ? WHERE student_id = ? AND assessment_id = ?"
    );
    mysqli_stmt_bind_param($updS, "dii", $newScore, $sid, $assessment_id);
    mysqli_stmt_execute($updS);
    $updated++;
}

echo json_encode([
    'success'      => true,
    'message'      => "Kunci diperbarui. $updated skor siswa dihitung ulang.",
    'updated_siswa'=> $updated
]);
?>
