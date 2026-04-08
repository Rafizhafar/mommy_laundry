<?php
// Panggil session_start() di baris pertama, sebelum ada output HTML
session_start();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Chewy&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f0f4f8;
        }

        .login-container {
            display: flex;
            width: 850px;
            height: 500px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        }

        /* ===== BAGIAN KIRI - LOGO ===== */
        .left-section {
            flex: 1;
            background: white; /* ubah jadi putih */
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            color: #333; /* teks jadi gelap agar kontras */
            position: relative;
            overflow: hidden;
        }


        .left-section::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            left: -100px;
        }

        .left-section::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            bottom: -50px;
            right: -50px;
        }

        .logo-container {
            z-index: 1;
            text-align: center;
        }

        .logo-icon {
            width: 120px;
            height: 120px;
            background: transparent;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 25px;
            backdrop-filter: none;
            border: none;
        }

        .logo-icon i {
            font-size: 50px;
            color: white;
        }

        .brand-mommy {
            font-family: 'Chewy', cursive;
            font-size: 78px;
            font-weight: 700;
            color: #69c6ff;
            letter-spacing: 2px;
            margin-bottom: 0;   /* hilangkan jarak bawah */
            line-height: 1.1;   /* rapatkan tinggi baris */
            margin-top: -30px;

        }

        .brand-laundry {
            font-family: 'Montserrat', sans-serif; /* font tegas */
            font-size: 32px;
            font-weight: 800;
            color: #69c6ff;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 5px;    /* jarak kecil dari MommY */
            line-height: 1.1;   /* rapatkan tinggi baris */
            margin-top: -10px;  /* jarak negatif untuk menyesuaikan posisi */
        }
        .brand-tagline {
            font-size: 14px;
            color: #69c6ff;
            margin-top: 15px;
            font-style: italic;
        }



        /* ===== BAGIAN KANAN - LOGIN FORM ===== */
        .right-section {
            flex: 1;
            background: #69c6ff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 50px;
            color: white; /* teks default putih */
        }


        .login-header {
            margin-bottom: 35px;
        }

        .login-header h2 {
            font-size: 28px;
            color: white;
            margin-bottom: 8px;
        }

        .login-header p {
            color: white;
            font-size: 14px;
        }

        .input-group {
            margin-bottom: 20px;
            position: relative;
        }

        .input-group label {
            display: block;
            font-size: 13px;
            color: whitesmoke;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .input-group input:focus {
            border-color: #69c6ff;
            background: white;
            outline: none;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 42px;
            color: #aaa;
            transition: 0.3s;
        }

        .input-group input:focus + i,
        .input-group input:valid + i {
            color: #69c6ff;
        }

        
       .btn-login {
            width: 100%;
            padding: 14px;
            background: white; /* ubah jadi putih */
            border: none;
            color: #69c6ff; /* teks biru biar tetap jelas */
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }

        .btn-login:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .btn-login:active {
            transform: translateY(0);
        }
        .error-message {
            background: #ffe5e5;
            color: #d8000c;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            border: 1px solid #d8000c;
        }


        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                width: 90%;
                height: auto;
                max-width: 400px;
            }

            .left-section {
                padding: 40px 30px;
            }

            .logo-icon {
                width: 80px;
                height: 80px;
            }

            .logo-icon i {
                font-size: 35px;
            }

            .brand-name {
                font-size: 24px;
            }

            .right-section {
                padding: 35px;
            }
        }
    </style>
</head>
<body>


<div class="login-container">
    <!-- Bagian Kiri - Logo -->
    <div class="left-section">
        <div class="logo-container">
            <div class="logo-icon">
                <img src="assets/logo1.png" alt="Logo" width="250">
            </div>
            <h1 class="brand-mommy">MommY</h1>
            <h1 class="brand-laundry">Laundry</h1>
            <p class="brand-tagline">Bersih • Cepat • Filter Air </p>
        </div>
    </div>

    <!-- Bagian Kanan - Form Login -->
    <div class="right-section">
        <div class="login-header">
            <h2>Selamat Datang!</h2>
            <p>Silakan login ke akun Anda</p>
        </div>

        <form method="POST" action="proses_login.php">
            <?php
                // Tampilkan pesan error jika ada
                if (isset($_SESSION['error'])) {
                    echo "<div class='error-message'>".$_SESSION['error']."</div>";
                    unset($_SESSION['error']);
                }
            ?>
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
                <i class="fas fa-user"></i>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
                <i class="fas fa-lock"></i>
            </div>

            <button type="submit" class="btn-login">Login</button>
        </form>
    </div>
</div>


</body>
</html>
