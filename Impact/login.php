<?php
session_start();
require_once 'koneksi.php'; 

if (isset($_POST['btnLogin'])) {

    $email_input = trim($_POST['txtUsername']); 
    $pass_input  = trim($_POST['txtPassword']);

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email_input]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // VALIDASI LOGIN (PLAINTEXT)
        if ($user && $pass_input === $user['password']) {

            $_SESSION['user_id']  = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];

            // Cek domain email
            $email_lower = strtolower($user['email']);

            if (substr($email_lower, -strlen('@hotelhoreg.com')) === '@hotelhoreg.com') {
                $_SESSION['role'] = 'admin';
                header("Location: role/admin/manage-bookings.php");
            } else {
                $_SESSION['role'] = 'customer';
                header("Location: role/customer/index.php");
            }
            exit();

        } else {
            $error = "Email atau Password salah!";
        }

    } catch (PDOException $e) {
        $error = "Koneksi Database Gagal!";
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | HoReg Luxury Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* TAMPILAN MEWAH KAMU TETAP SAMA */
        body { 
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), 
                        url('https://images.unsplash.com/photo-1566073771259-6a8506099945?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80'); 
            background-size: cover; background-position: center; height: 100vh; 
            display: flex; align-items: center; justify-content: center; font-family: sans-serif; 
        }
        .login-container { 
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px); 
            border: 1px solid rgba(255, 255, 255, 0.2); padding: 40px; border-radius: 20px; 
            width: 400px; color: white; box-shadow: 0 15px 35px rgba(0,0,0,0.5); 
        }
        .hotel-logo { font-size: 2.5rem; font-weight: 800; color: #d4af37; text-align: center; }
        .form-control { background: rgba(255, 255, 255, 0.2); border: none; color: white; margin-bottom: 20px; padding: 12px; border-radius: 10px; }
        .form-control:focus { background: rgba(255, 255, 255, 0.3); color: white; box-shadow: none; border: 1px solid #d4af37; }
        .btn-login { background: #d4af37; border: none; font-weight: bold; width: 100%; padding: 12px; border-radius: 10px; color: #000; text-transform: uppercase; cursor: pointer; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="hotel-logo">HoReg</div>
        <p class="text-center small opacity-75 mb-4">LUXURY HOTEL & RESORT</p>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger py-2 small text-center" style="background: rgba(255,0,0,0.4); color: white; border:none;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-1">
                <label class="small">Email</label>
                <input type="text" name="txtUsername" class="form-control" placeholder="example@gmail.com" required>
            </div>
            <div class="mb-1">
                <label class="small">Password</label>
                <input type="password" name="txtPassword" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" name="btnLogin" class="btn btn-login">SIGN IN</button>
        </form>
    </div>
</body>
</html>