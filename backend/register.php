<?php
include "koneksi.php";

// Validasi input tidak kosong
if (empty($_POST['name']) || empty($_POST['email']) || empty($_POST['password']) || empty($_POST['role'])) {
    echo "<script>
        alert('Semua field harus diisi!');
        window.location.href='../frontend/register.html';
    </script>";
    exit;
}

$name     = trim($_POST['name']);
$email    = trim($_POST['email']);
$password = $_POST['password'];
$role     = $_POST['role'];

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "<script>
        alert('Format email tidak valid!');
        window.location.href='../frontend/register.html';
    </script>";
    exit;
}

// Whitelist role
if (!in_array($role, ['guru', 'siswa'])) {
    echo "<script>
        alert('Role tidak valid!');
        window.location.href='../frontend/register.html';
    </script>";
    exit;
}

// Validasi panjang password minimal 6 karakter
if (strlen($password) < 6) {
    echo "<script>
        alert('Password minimal 6 karakter!');
        window.location.href='../frontend/register.html';
    </script>";
    exit;
}

// Cek email sudah terdaftar — prepared statement
$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    echo "<script>
        alert('Email sudah terdaftar!');
        window.location.href='../frontend/register.html';
    </script>";
    exit;
}

// Hash password dengan bcrypt
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Insert user — prepared statement
$stmt2 = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt2, "ssss", $name, $email, $hashedPassword, $role);

if (mysqli_stmt_execute($stmt2)) {
    // Redirect ke halaman sukses (ditangkap JS di register.html)
    header("Location: ../frontend/register.html?success=1");
    exit;
} else {
    echo "<script>
        alert('Registrasi gagal, coba lagi!');
        window.location.href='../frontend/register.html';
    </script>";
}
?>