<?php
session_start();
include "koneksi.php";

$username = mysqli_real_escape_string($koneksi, $_POST['txtUsername']);
$password = mysqli_real_escape_string($koneksi, $_POST['txtPassword']);

// Ambil data user termasuk kolom 'role'
$query = mysqli_query($koneksi, "SELECT * FROM tbl_login WHERE username='$username' AND password='$password'");
$data = mysqli_fetch_assoc($query);

if(mysqli_num_rows($query) > 0){
    // Simpan data ke Session
    $_SESSION['username'] = $data['username'];
    $_SESSION['fullname'] = $data['fullname']; // Pastikan kolom ini ada di DB
    $_SESSION['role']     = $data['role'];     // Ini kunci utamanya (isi: admin atau customer)

    // REDIRECT BERDASARKAN ROLE
    if($data['role'] == 'admin'){
        header('location:./role/admin/manage-bookings.php');
    } else {
        header('location:./role/customer/index.php');
    }
} else {
    echo "<script>alert('Username atau Password salah!'); window.location='login.php';</script>";
}
?>