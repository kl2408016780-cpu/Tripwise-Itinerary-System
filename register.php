<?php
session_start();
include 'db_connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif (!isset($_POST['agree'])) {
        $error = "Please agree to the Terms and Conditions.";
    } else {
        // Check if email exists
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = "An account with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $hashed])) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise | Create Account</title>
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

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 36px;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: #40E0D0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }

        .logo-text {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .form-box h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            letter-spacing: -0.3px;
        }

        .subtitle {
            color: #94a3b8;
            font-size: 14px;
            font-weight: 400;
            margin-bottom: 32px;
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

        .field { margin-bottom: 18px; }

        .field-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #475569;
            margin-bottom: 7px;
        }

        .input-wrap { position: relative; }

        .field-input {
            width: 100%;
            padding: 12px 16px;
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

        .agree-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
        }

        .agree-row input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #40E0D0;
            cursor: pointer;
            flex-shrink: 0;
        }

        .agree-row label {
            font-size: 13px;
            color: #64748b;
            font-weight: 400;
            cursor: pointer;
        }

        .agree-row a {
            color: #40E0D0;
            font-weight: 500;
            text-decoration: none;
        }

        .btn-register {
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

        .btn-register:hover { background: #2bcfc0; transform: translateY(-1px); }

        .login-row {
            text-align: center;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 400;
            margin-bottom: 28px;
        }

        .login-row a { color: #40E0D0; font-weight: 600; text-decoration: none; }
        .login-row a:hover { color: #2bcfc0; }

        .copyright {
            text-align: center;
            font-size: 12px;
            color: #cbd5e1;
            font-weight: 400;
        }

        /* RIGHT PANEL */
        .right-panel {
            width: 42%;
            min-height: 100vh;
            background: url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1000&q=80') center/cover no-repeat;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 40px;
        }

        .right-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.05) 0%, rgba(0,120,110,0.25) 50%, rgba(0,80,75,0.65) 100%);
        }

        .location-tag {
            position: absolute;
            top: 32px;
            right: 32px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(12px);
            color: white;
            padding: 8px 16px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .testimonial {
            position: relative;
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 24px 28px;
        }

        .stars { color: #40E0D0; font-size: 16px; margin-bottom: 12px; letter-spacing: 2px; }

        .testimonial blockquote {
            color: white;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.7;
            font-style: italic;
            margin-bottom: 18px;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .author-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .author-name {
            font-size: 13px;
            font-weight: 600;
            color: white;
        }

        .author-title {
            font-size: 11px;
            color: rgba(255,255,255,0.6);
            font-weight: 400;
        }
    </style>
</head>
<body>

    <div class="left-panel">
        <div class="form-box">
            <div class="logo">
                <div class="logo-icon">&#9992;</div>
                <span class="logo-text">TripWise</span>
            </div>

            <h1>Create an account</h1>
            <p class="subtitle">Join thousands of travelers planning their dream trips today.</p>

            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label class="field-label">Full Name</label>
                    <input type="text" name="full_name" class="field-input" placeholder="Your full name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>

                <div class="field">
                    <label class="field-label">Email Address</label>
                    <input type="email" name="email" class="field-input" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="field">
                    <label class="field-label">Password</label>
                    <input type="password" name="password" class="field-input" placeholder="Min. 6 characters" required>
                </div>

                <div class="field">
                    <label class="field-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="field-input" placeholder="Repeat your password" required>
                </div>

                <div class="agree-row">
                    <input type="checkbox" name="agree" id="agree">
                    <label for="agree">I agree to the <a href="#" onclick="document.getElementById('termsModal').style.display='flex';return false;" style="color:#40E0D0;font-weight:600;">Terms and Conditions</a></label>
                </div>

                <button type="submit" class="btn-register">Create Account</button>
            </form>

            <div class="login-row">
                Already have an account? <a href="login.php">Log In</a>
            </div>

            <div class="copyright">&copy; 2025 TripWise. All rights reserved.</div>
        </div>
    </div>

    <div class="right-panel">
        <span class="location-tag"></span>
        <div class=>
            <div class=</div>
            <blockquote></blockquote>
            <div class=>
                <div class=></div>
                <div>
                    <div class="author-name"></div>
                    <div class="author-title"></div>
                </div>
            </div>
        </div>
    </div>

<!-- TERMS & CONDITIONS MODAL -->
<div id="termsModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:white;border-radius:22px;width:100%;max-width:540px;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 24px 60px rgba(0,0,0,0.2);overflow:hidden;">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,#0f766e,#40E0D0);padding:24px 28px;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
            <div>
                <div style="font-size:18px;font-weight:700;color:white;margin-bottom:3px;">Terms and Conditions</div>
                <div style="font-size:12px;color:rgba(255,255,255,0.75);">TripWise &mdash; Last updated: January 2025</div>
            </div>
            <button onclick="document.getElementById('termsModal').style.display='none'" style="background:rgba(255,255,255,0.15);border:none;border-radius:50%;width:32px;height:32px;color:white;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;">&#215;</button>
        </div>

        <!-- Scrollable Content -->
        <div style="padding:24px 28px;overflow-y:auto;flex:1;font-size:13px;color:#475569;line-height:1.75;">

            <p style="margin-bottom:16px;">Welcome to <strong style="color:#1e293b;">TripWise</strong>. By registering and using this application, you agree to the following terms and conditions. Please read them carefully.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">1. Acceptance of Terms</div>
            <p style="margin-bottom:14px;">By creating an account on TripWise, you confirm that you are at least 13 years of age and agree to be bound by these Terms and Conditions. If you do not agree, please do not use this application.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">2. Use of the Application</div>
            <p style="margin-bottom:14px;">TripWise is a travel itinerary planning application developed as a Final Year Project at Universiti Poly-Tech Malaysia. You agree to use this application only for lawful purposes and in a manner that does not infringe the rights of others.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">3. User Account</div>
            <p style="margin-bottom:14px;">You are responsible for maintaining the confidentiality of your account credentials. You agree to notify us immediately of any unauthorised use of your account. TripWise is not liable for any loss resulting from unauthorised access to your account.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">4. Personal Data & Privacy</div>
            <p style="margin-bottom:14px;">We collect your name, email address and travel data solely for the purpose of providing the TripWise service. Your data will not be sold or shared with third parties. Data is stored securely on our server in accordance with applicable privacy laws.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">5. User-Generated Content</div>
            <p style="margin-bottom:14px;">Any trip information, itineraries, expenses or packing lists you create belong to you. By using TripWise, you grant us permission to store and display this content within the application for your personal use.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">6. Limitation of Liability</div>
            <p style="margin-bottom:14px;">TripWise is provided on an "as is" basis for academic purposes. We do not guarantee uninterrupted or error-free service. We are not liable for any direct or indirect damages arising from your use of the application.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">7. Modifications</div>
            <p style="margin-bottom:14px;">We reserve the right to update these Terms and Conditions at any time. Continued use of TripWise after any changes constitutes your acceptance of the new terms.</p>

            <div style="font-size:13px;font-weight:700;color:#1e293b;margin:18px 0 6px;">8. Contact</div>
            <p>For any questions regarding these terms, please contact us via the Contact Us page within the application or email <strong>support@tripwise.my</strong>.</p>
        </div>

        <!-- Footer buttons -->
        <div style="padding:18px 28px;border-top:1px solid #f0f0f0;display:flex;gap:10px;flex-shrink:0;">
            <button onclick="document.getElementById('agree').checked=true; document.getElementById('termsModal').style.display='none';"
                style="flex:1;padding:12px;background:#40E0D0;border:none;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;font-weight:700;color:white;cursor:pointer;">
                I Agree
            </button>
            <button onclick="document.getElementById('termsModal').style.display='none';"
                style="padding:12px 20px;background:white;border:1.5px solid #e2e8f0;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;font-weight:600;color:#64748b;cursor:pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<script>
document.getElementById('termsModal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
</body>
</html>