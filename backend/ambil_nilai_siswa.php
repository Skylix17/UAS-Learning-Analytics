<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$teacher_id = $_SESSION['id'];

// Grafik: rata-rata nilai per assessment milik guru ini
$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.title,
            ROUND(AVG(sa.score), 1) AS avg_score,
            COUNT(DISTINCT sa.student_id) AS total_peserta
     FROM assessments a
     JOIN subjects s ON s.id = a.subject_id
     LEFT JOIN student_answers sa ON sa.assessment_id = a.id
     WHERE s.teacher_id = ?
     GROUP BY a.id
     ORDER BY a.created_at ASC"
);
mysqli_stmt_bind_param($stmt, "i", $teacher_id);
mysqli_stmt_execute($stmt);
$grafik = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Per siswa: total dikerjakan, rata-rata nilai, rekomendasi
$stmt2 = mysqli_prepare($conn,
    "SELECT u.id, u.name,
            COUNT(DISTINCT sa.assessment_id) AS total_dikerjakan,
            ROUND(AVG(sa.score), 1) AS rata_nilai
     FROM student_answers sa
     JOIN users u ON u.id = sa.student_id
     JOIN assessments a ON a.id = sa.assessment_id
     JOIN subjects s ON s.id = a.subject_id
     WHERE s.teacher_id = ?
     GROUP BY u.id
     ORDER BY rata_nilai DESC"
);
mysqli_stmt_bind_param($stmt2, "i", $teacher_id);
mysqli_stmt_execute($stmt2);
$siswa_rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);

// Tambahkan rekomendasi rule-based
$siswa = array_map(function($s) {
    $nilai = floatval($s['rata_nilai']);
    if ($nilai >= 85) {
        $s['recommendation'] = 'Pertahankan prestasi. Bisa diberikan materi pengayaan atau tantangan soal lebih tinggi.';
    } elseif ($nilai >= 70) {
        $s['recommendation'] = 'Performa baik. Fokus pada materi yang belum dikuasai untuk mencapai nilai lebih tinggi.';
    } elseif ($nilai >= 55) {
        $s['recommendation'] = 'Perlu bimbingan tambahan. Disarankan sesi remedial dan latihan soal rutin.';
    } else {
        $s['recommendation'] = 'Perlu perhatian khusus segera. Konsultasikan dengan wali kelas dan berikan program remedial intensif.';
    }
    return $s;
}, $siswa_rows);

// Summary
$total_siswa = count($siswa);
$rata_kelas  = $total_siswa > 0
    ? round(array_sum(array_column($siswa, 'rata_nilai')) / $total_siswa, 1)
    : 0;

echo json_encode([
    'grafik'  => $grafik,
    'siswa'   => $siswa,
    'summary' => [
        'total_siswa' => $total_siswa,
        'rata_kelas'  => $rata_kelas
    ]
]);
?>
