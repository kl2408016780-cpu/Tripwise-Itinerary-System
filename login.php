<?php
session_start();
include 'db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise | Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f8fafa;
            min-height: 100vh;
            display: flex;
        }

        /* LEFT PANEL */
        .left-panel {
            width: 42%;
            min-height: 100vh;
            background: url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000&q=80') center/cover no-repeat;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 36px 40px;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.15) 0%, rgba(0,150,140,0.3) 50%, rgba(0,100,90,0.7) 100%);
        }

        .left-logo {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 18px;
            font-weight: 700;
        }

        .left-logo-icon {
            width: 34px;
            height: 34px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(8px);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .left-bottom {
            position: relative;
        }

        .left-bottom h2 {
            font-size: 40px;
            font-weight: 700;
            color: white;
            line-height: 1.15;
            margin-bottom: 14px;
            letter-spacing: -0.5px;
        }

        .left-bottom p {
            color: rgba(255,255,255,0.75);
            font-size: 15px;
            font-weight: 400;
            line-height: 1.6;
        }

        /* RIGHT PANEL */
        .right-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 60px;
            background: #f8fafa;
        }

        .form-box {
            width: 100%;
            max-width: 420px;
        }

        .form-box h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            letter-spacing: -0.3px;
        }

        .form-box .subtitle {
            color: #94a3b8;
            font-size: 14px;
            font-weight: 400;
            margin-bottom: 36px;
        }

        .alert-error {
            background: #fff0f0;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .field { margin-bottom: 20px; }

        .field-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #475569;

            margin-bottom: 8px;
        }

        .input-wrap { position: relative; }

        .field-input {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px;
            font-weight: 400;
            color: #1e293b;
            background: white;
            outline: none;
            transition: all 0.2s;
        }

        .field-input:focus {
            border-color: #40E0D0;
            box-shadow: 0 0 0 3px rgba(64,224,208,0.12);
        }

        .field-input::placeholder { color: #cbd5e1; }

        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #94a3b8;
            font-size: 16px;
            line-height: 1;
        }

        .row-between {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #64748b;
            font-weight: 400;
            cursor: pointer;
        }

        .remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #40E0D0;
            cursor: pointer;
        }

        .forgot-link {
            font-size: 13px;
            color: #40E0D0;
            text-decoration: none;
            font-weight: 500;
        }

        .forgot-link:hover { color: #2bcfc0; }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: #40E0D0;
            border: none;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 600;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 16px rgba(64,224,208,0.3);
            margin-bottom: 24px;
        }

        .btn-login:hover { background: #2bcfc0; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(64,224,208,0.4); }

        .divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 24px;
        }

        .divider-line { flex: 1; height: 1px; background: #e2e8f0; }
        .divider-text { font-size: 11px; font-weight: 600; color: #cbd5e1; text-transform: uppercase; letter-spacing: 0.08em; white-space: nowrap; }

        .signup-row {
            text-align: center;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 400;
        }

        .signup-row a {
            color: #40E0D0;
            font-weight: 600;
            text-decoration: none;
        }

        .signup-row a:hover { color: #2bcfc0; }
    </style>
</head>
<body>

    <div class="left-panel">
        <div class="left-logo">
            <div class="left-logo-icon">&#9992;</div>
            TripWise
        </div>
        <div class="left-bottom">
            <h2>Plan Smarter,<br>Travel Better</h2>
            <p>Access your personalized travel itineraries<br>and explore Malaysia with confidence.</p>
        </div>
    </div>

    <div class="right-panel">
        <div class="form-box">
            <h1>Welcome Back</h1>
            <p class="subtitle">Please enter your details to log in to your account.</p>

            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label class="field-label">Email Address</label>
                    <input type="email" name="email" class="field-input" placeholder="name@gmail.com.com" required>
                </div>

                <div class="field">
                    <label class="field-label">Password</label>
                    <div class="input-wrap">
                        <input type="password" name="password" id="pw" class="field-input" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required style="padding-right:44px">
                        <button type="button" class="toggle-pw" onclick="togglePw()">&#128065;</button>
                    </div>
                </div>

                <div class="row-between">
                    <label class="remember">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-login">Log In</button>
            </form>

            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">or continue with</span>
                <div class="divider-line"></div>
            </div>

            <div class="signup-row">
                Don't have an account? <a href="register.php">Sign Up</a>
            </div>
        </div>
    </div>

    <script>
        function togglePw() {
            const pw = document.getElementById('pw');
            pw.type = pw.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>