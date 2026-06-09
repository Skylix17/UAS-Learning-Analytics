<?php
session_start();
include "koneksi.php";

// Validasi input tidak kosong
if (empty($_POST['email']) || empty($_POST['password']) || empty($_POST['role'])) {
    echo "<script>
        alert('Semua field harus diisi!');
        window.location.href='../frontend/index.html';
    </script>";
    exit;
}

$email = trim($_POST['email']);
$password = $_POST['password'];
$role  = $_POST['role'];

// Whitelist role
if (!in_array($role, ['guru', 'siswa'])) {
    echo "<script>
        alert('Role tidak valid!');
        window.location.href='../frontend/index.html';
    </script>";
    exit;
}

// Prepared statement — aman dari SQL Injection
$stmt = mysqli_prepare($conn, "SELECT id, name, email, role, password FROM users WHERE email = ? AND role = ?");
mysqli_stmt_bind_param($stmt, "ss", $email, $role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    // Verifikasi password dengan password_verify (bcrypt)
    if (password_verify($password, $row['password'])) {
        session_regenerate_id(true); // Cegah session fixation

        $_SESSION['id']    = $row['id'];
        $_SESSION['name']  = $row['name'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['role']  = $row['role'];

        if ($row['role'] === 'guru') {
            header("Location: ../frontend/dashboard-guru.html");
        } else {
            header("Location: ../frontend/dashboard-siswa.html");
        }
        exit;
    }
}

// Pesan error sama untuk email/password/role salah (hindari user enumeration)
echo "<script>
    alert('Email, password, atau role salah!');
    window.location.href='../frontend/index.html';
</script>";
?>