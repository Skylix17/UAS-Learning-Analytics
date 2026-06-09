<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'siswa') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$student_id = $_SESSION['id'];

// Riwayat pengerjaan assessment
$stmt = mysqli_prepare($conn,
    "SELECT sa.score, sa.submitted_at,
            a.title AS assessment_title,
            s.subject_name
     FROM student_answers sa
     JOIN assessments a ON a.id = sa.assessment_id
     JOIN subjects s    ON s.id = a.subject_id
     WHERE sa.student_id = ?
     ORDER BY sa.submitted_at ASC"
);
mysqli_stmt_bind_param($stmt, "i", $student_id);
mysqli_stmt_execute($stmt);
$riwayat = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Summary
$total     = count($riwayat);
$nilai_arr = array_column($riwayat, 'score');
$rata      = $total ? round(array_sum($nilai_arr) / $total, 1) : null;
$tertinggi = $total ? max($nilai_arr) : null;
$terendah  = $total ? min($nilai_arr) : null;

// Hasil AI terakhir
$stmtAI = mysqli_prepare($conn,
    "SELECT prediction, recommendation, score_ai, insights, probabilitas, created_at
     FROM ai_results WHERE student_id = ? ORDER BY created_at DESC LIMIT 1"
);
mysqli_stmt_bind_param($stmtAI, "i", $student_id);
mysqli_stmt_execute($stmtAI);
$aiRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAI));

$ai = null;
if ($aiRow) {
    $ai = [
        'prediction'   => $aiRow['prediction'],
        'recommendation'=> $aiRow['recommendation'],
        'score_ai'     => $aiRow['score_ai'],
        'insights'     => json_decode($aiRow['insights'] ?? '[]', true),
        'probabilitas' => json_decode($aiRow['probabilitas'] ?? '{}', true),
        'created_at'   => $aiRow['created_at'],
    ];
    // Fallback rule-based jika kolom belum ada atau bernilai 0/kosong
    if (!$ai['prediction'] && $rata !== null) {
        $ai['prediction'] = $rata >= 85 ? 'Sangat Baik'
            : ($rata >= 70 ? 'Baik'
            : ($rata >= 55 ? 'Cukup' : 'Perlu Peningkatan'));
    }
    if (!$ai['prediction']) $ai['prediction'] = $rata >= 85 ? 'Sangat Baik'
        : ($rata >= 70 ? 'Baik' : ($rata >= 55 ? 'Cukup' : 'Perlu Peningkatan'));

    // Perbaiki rekomendasi yang bernilai 0, kosong, atau null
    if (!$ai['recommendation'] || $ai['recommendation'] === '0' || trim((string)$ai['recommendation']) === '') {
        if ($rata !== null) {
            if ($rata >= 85)      $ai['recommendation'] = 'Pertahankan prestasi! Kamu bisa diberikan materi pengayaan atau tantangan soal lebih tinggi.';
            elseif ($rata >= 70)  $ai['recommendation'] = 'Bagus! Tingkatkan lagi dengan berlatih soal-soal yang lebih variatif.';
            elseif ($rata >= 55)  $ai['recommendation'] = 'Pemahaman cukup. Fokus pada materi yang masih lemah dan perbanyak latihan.';
            else                  $ai['recommendation'] = 'Perlu peningkatan. Ulangi materi dasar dan minta bantuan guru untuk bagian yang sulit.';
        } else {
            $ai['recommendation'] = 'Terus semangat belajar!';
        }
    }
}

echo json_encode([
    'riwayat' => $riwayat,
    'summary' => [
        'total'     => $total,
        'rata'      => $rata,
        'tertinggi' => $tertinggi,
        'terendah'  => $terendah,
    ],
    'ai' => $ai
]);
?>
