<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'siswa') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data          = json_decode(file_get_contents('php://input'), true);
$assessment_id = isset($data['assessment_id']) ? (int)$data['assessment_id'] : 0;
$jawaban       = isset($data['jawaban'])        ? $data['jawaban']            : [];
$student_id    = $_SESSION['id'];

if ($assessment_id <= 0 || empty($jawaban)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid!']); exit;
}

// ── Blokir pengumpulan ulang jika sudah pernah submit ──
$cekSudah = mysqli_prepare($conn,
    "SELECT id FROM student_answers WHERE student_id = ? AND assessment_id = ?"
);
mysqli_stmt_bind_param($cekSudah, "ii", $student_id, $assessment_id);
mysqli_stmt_execute($cekSudah);
mysqli_stmt_store_result($cekSudah);
if (mysqli_stmt_num_rows($cekSudah) > 0) {
    echo json_encode(['success' => false, 'message' => 'Kamu sudah mengumpulkan assessment ini sebelumnya.']); exit;
}

// Pastikan tabel detail ada (auto-migrate)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS student_answer_details (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  student_id     INT NOT NULL,
  assessment_id  INT NOT NULL,
  question_id    INT NOT NULL,
  selected_answer VARCHAR(10) NOT NULL,
  is_correct      TINYINT(1) NOT NULL DEFAULT 0,
  submitted_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_siswa_soal (student_id, question_id)
)");

// Ambil semua soal & kunci jawaban
$stmt = mysqli_prepare($conn, "SELECT id, correct_answer FROM questions WHERE assessment_id = ?");
mysqli_stmt_bind_param($stmt, "i", $assessment_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$total = 0; $benar = 0; $soal_list = [];
while ($row = mysqli_fetch_assoc($result)) {
    $total++;
    $soal_list[$row['id']] = $row['correct_answer'];
    $soal_id   = (string)$row['id'];
    $is_correct = isset($jawaban[$soal_id]) &&
                  strtolower($jawaban[$soal_id]) === strtolower($row['correct_answer']) ? 1 : 0;
    if ($is_correct) $benar++;
}

if ($total === 0) {
    echo json_encode(['success' => false, 'message' => 'Belum ada soal di assessment ini!']); exit;
}

$score = round(($benar / $total) * 100);

// Simpan / update skor di student_answers
// Simpan skor di student_answers (INSERT saja — update tidak mungkin karena sudah diblokir di atas)
$ins = mysqli_prepare($conn,
    "INSERT INTO student_answers (student_id, assessment_id, score) VALUES (?, ?, ?)"
);
mysqli_stmt_bind_param($ins, "iid", $student_id, $assessment_id, $score);
mysqli_stmt_execute($ins);

// Simpan detail jawaban per soal (UPSERT)
foreach ($jawaban as $question_id => $selected) {
    $qid        = (int)$question_id;
    $sel        = strtolower(trim($selected));
    $is_correct = isset($soal_list[$qid]) && $sel === strtolower($soal_list[$qid]) ? 1 : 0;
    mysqli_query($conn,
        "INSERT INTO student_answer_details
           (student_id, assessment_id, question_id, selected_answer, is_correct, submitted_at)
         VALUES ($student_id, $assessment_id, $qid, '$sel', $is_correct, NOW())
         ON DUPLICATE KEY UPDATE
           selected_answer = VALUES(selected_answer),
           is_correct      = VALUES(is_correct),
           submitted_at    = NOW()"
    );
}

// Ambil semua nilai siswa untuk AI
$stmtNilai = mysqli_prepare($conn,
    "SELECT score FROM student_answers WHERE student_id = ? ORDER BY submitted_at ASC"
);
mysqli_stmt_bind_param($stmtNilai, "i", $student_id);
mysqli_stmt_execute($stmtNilai);
$resNilai   = mysqli_stmt_get_result($stmtNilai);
$nilai_list = [];
while ($r = mysqli_fetch_assoc($resNilai)) $nilai_list[] = (float)$r['score'];

$rata      = round(array_sum($nilai_list) / count($nilai_list), 1);
$tertinggi = max($nilai_list);
$terendah  = min($nilai_list);

$payload     = json_encode(['rata'=>$rata,'tertinggi'=>$tertinggi,'terendah'=>$terendah,'total'=>count($nilai_list),'nilai_list'=>$nilai_list]);
$script_path = __DIR__ . '/../AI services/ai_mode.py';
$escaped     = escapeshellarg($payload);
$ai_output   = shell_exec("python3 $script_path $escaped 2>/dev/null");
$ai          = $ai_output ? json_decode($ai_output, true) : null;

$prediksi    = $ai['prediksi']    ?? ($score>=85?'Sangat Baik':($score>=70?'Baik':($score>=55?'Cukup':'Perlu Peningkatan')));
$rekomendasi = $ai['rekomendasi'] ?? 'Terus semangat belajar!';
$score_ai    = $ai['score']       ?? 0;
$insights_j  = json_encode($ai['insights']     ?? [], JSON_UNESCAPED_UNICODE);
$proba_j     = json_encode($ai['probabilitas'] ?? [], JSON_UNESCAPED_UNICODE);

mysqli_query($conn, "ALTER TABLE ai_results ADD COLUMN IF NOT EXISTS assessment_id INT DEFAULT NULL");
mysqli_query($conn, "ALTER TABLE ai_results ADD COLUMN IF NOT EXISTS score_ai FLOAT DEFAULT 0");
mysqli_query($conn, "ALTER TABLE ai_results ADD COLUMN IF NOT EXISTS insights TEXT");
mysqli_query($conn, "ALTER TABLE ai_results ADD COLUMN IF NOT EXISTS probabilitas TEXT");

$cekAI = mysqli_prepare($conn, "SELECT id FROM ai_results WHERE student_id = ?");
mysqli_stmt_bind_param($cekAI, "i", $student_id);
mysqli_stmt_execute($cekAI);
mysqli_stmt_store_result($cekAI);

if (mysqli_stmt_num_rows($cekAI) > 0) {
    $upd2 = mysqli_prepare($conn,
        "UPDATE ai_results SET prediction=?,recommendation=?,score_ai=?,insights=?,probabilitas=?,created_at=NOW() WHERE student_id=?"
    );
    mysqli_stmt_bind_param($upd2, "sdsssi", $prediksi, $rekomendasi, $score_ai, $insights_j, $proba_j, $student_id);
    mysqli_stmt_execute($upd2);
} else {
    $ins2 = mysqli_prepare($conn,
        "INSERT INTO ai_results (student_id, prediction, recommendation, score_ai, insights, probabilitas) VALUES (?,?,?,?,?,?)"
    );
    mysqli_stmt_bind_param($ins2, "issdss", $student_id, $prediksi, $rekomendasi, $score_ai, $insights_j, $proba_j);
    mysqli_stmt_execute($ins2);
}

echo json_encode([
    'success'        => true,
    'score'          => $score,
    'benar'          => $benar,
    'total'          => $total,
    'prediction'     => $prediksi,
    'recommendation' => $rekomendasi,
    'score_ai'       => $score_ai,
    'insights'       => $ai['insights']     ?? [],
    'probabilitas'   => $ai['probabilitas'] ?? []
]);
?>
