<?php
session_start();
include "koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id   = isset($data['id']) ? (int)$data['id'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid!']); exit;
}

$cek = mysqli_prepare($conn, "SELECT id FROM subjects WHERE id = ? AND teacher_id = ?");
mysqli_stmt_bind_param($cek, "ii", $id, $_SESSION['id']);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) === 0) {
    echo json_encode(['success' => false, 'message' => 'Mata pelajaran tidak ditemukan!']); exit;
}

// Hapus cascade: jawaban siswa → hasil AI → soal → assessment → mapel
mysqli_query($conn,
    "DELETE sad FROM student_answer_details sad
     JOIN assessments a ON a.id = sad.assessment_id
     WHERE a.subject_id = $id"
);
mysqli_query($conn,
    "DELETE sa FROM student_answers sa
     JOIN assessments a ON a.id = sa.assessment_id
     WHERE a.subject_id = $id"
);
mysqli_query($conn,
    "DELETE ar FROM ai_results ar
     JOIN assessments a ON a.id = ar.assessment_id
     WHERE a.subject_id = $id"
);
mysqli_query($conn,
    "DELETE q FROM questions q
     JOIN assessments a ON a.id = q.assessment_id
     WHERE a.subject_id = $id"
);
mysqli_query($conn, "DELETE FROM assessments WHERE subject_id = $id");
$stmt = mysqli_prepare($conn, "DELETE FROM subjects WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
}
