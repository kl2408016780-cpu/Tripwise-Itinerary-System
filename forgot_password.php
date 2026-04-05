<?php
session_start();
include 'db_connect.php';

$step    = $_GET['step'] ?? 'request';   // request | reset
$token   = $_GET['token'] ?? '';
$success = '';
$error   = '';

// ── STEP 1: User submits email ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim(strtolower($_POST['email']));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate secure token
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store token (create table if not exists)
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                token VARCHAR(100) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");

            // Remove old tokens for this email
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

            // Insert new token
            $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?,?,?)")
                ->execute([$email, $token, $expires]);

            // In real app you'd send email. For FYP demo, show reset link directly.
            $reset_link = "http://localhost/tripwise/forgot_password.php?step=reset&token=$token";
            $success = $reset_link;
        } else {
            // Don't reveal if email exists — generic message
            $success = "none"; // trigger same UI
        }
        $step = 'sent';
    }
}

// ── STEP 2: User submits new password ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_reset'])) {
    $token    = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token=? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $rec = $stmt->fetch();

    if (!$rec) {
        $error = "This reset link has expired or is invalid. Please request a new one.";
        $step  = 'expired';
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
        $step  = 'reset';
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
        $step  = 'reset';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE email=?")->execute([$hashed, $rec['email']]);
        $pdo->prepare("DELETE FROM password_resets WHERE email=?")->execute([$rec['email']]);
        $step = 'done';
    }
}

// Validate token for reset form
if ($step === 'reset' && $token) {
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token=? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $rec = $stmt->fetch();
    if (!$rec) { $step = 'expired'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Reset Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:#f8fafa; min-height:100vh; display:flex; align-items:center; justify-content:center; }

        .card {
            background:white; border-radius:22px; padding:44px 48px;
            width:100%; max-width:460px;
            box-shadow:0 8px 40px rgba(0,0,0,0.08);
            border:1px solid #f0f0f0;
        }

        .logo { display:flex; align-items:center; gap:10px; margin-bottom:32px; }
        .logo-icon { width:36px; height:36px; background:#40E0D0; border-radius:10px; display:flex; align-items:center; justify-content:center; color:white; font-size:16px; }
        .logo-text { font-size:17px; font-weight:800; color:#1e293b; }

        h2 { font-size:24px; font-weight:700; color:#1e293b; margin-bottom:6px; letter-spacing:-0.3px; }
        .subtitle { font-size:14px; color:#94a3b8; line-height:1.6; margin-bottom:28px; }

        .field { margin-bottom:16px; }
        .field label { display:block; font-size:12px; font-weight:600; color:#64748b; margin-bottom:6px; }
        .field input {
            width:100%; padding:12px 14px;
            border:1.5px solid #e2e8f0; border-radius:12px;
            font-family:'Plus Jakarta Sans',sans-serif; font-size:14px;
            color:#1e293b; background:#fafafa; outline:none; transition:all 0.2s;
        }
        .field input:focus { border-color:#40E0D0; background:white; box-shadow:0 0 0 3px rgba(64,224,208,0.12); }
        .field input::placeholder { color:#cbd5e1; }
        .pw-wrap { position:relative; }
        .pw-wrap input { padding-right:44px; }
        .pw-toggle { position:absolute; right:13px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#94a3b8; padding:4px; }
        .pw-toggle:hover { color:#40E0D0; }
        .pw-toggle svg { width:17px; height:17px; fill:none; stroke:currentColor; stroke-width:2; display:block; }

        .btn {
            width:100%; padding:14px; background:#40E0D0; border:none;
            border-radius:13px; font-family:'Plus Jakarta Sans',sans-serif;
            font-size:15px; font-weight:700; color:white; cursor:pointer;
            transition:all 0.2s; box-shadow:0 4px 16px rgba(64,224,208,0.3); margin-top:4px;
        }
        .btn:hover { background:#2bcfc0; transform:translateY(-1px); box-shadow:0 6px 22px rgba(64,224,208,0.45); }

        .back-link { display:flex; align-items:center; gap:6px; font-size:13px; color:#94a3b8; text-decoration:none; margin-bottom:28px; transition:color 0.18s; }
        .back-link:hover { color:#40E0D0; }
        .back-link svg { width:15px; height:15px; fill:none; stroke:currentColor; stroke-width:2; }

        .alert-error { background:#fff0f0; border:1px solid #fecaca; color:#dc2626; padding:12px 16px; border-radius:11px; font-size:13px; margin-bottom:18px; }

        /* SENT STATE */
        .sent-box { background:#f0fffe; border:1px solid #c8f5f2; border-radius:14px; padding:20px; margin-bottom:20px; }
        .sent-box p { font-size:13px; color:#0f766e; line-height:1.65; }
        .sent-box strong { display:block; margin-bottom:8px; font-size:14px; }

        .reset-link-box {
            background:#f8fafa; border:1.5px solid #e2e8f0; border-radius:11px;
            padding:12px 14px; font-size:12px; color:#475569; word-break:break-all;
            margin:12px 0; font-family:monospace; line-height:1.5;
        }
        .reset-link-box a { color:#40E0D0; text-decoration:none; font-weight:600; }
        .reset-link-box a:hover { text-decoration:underline; }

        .copy-btn { width:100%; padding:11px; background:white; border:1.5px solid #e2e8f0; border-radius:11px; font-family:'Plus Jakarta Sans',sans-serif; font-size:13px; font-weight:600; color:#64748b; cursor:pointer; transition:all 0.2s; margin-bottom:10px; }
        .copy-btn:hover { border-color:#40E0D0; color:#40E0D0; }

        /* DONE STATE */
        .success-icon { width:64px; height:64px; background:#f0fffe; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; border:2px solid #c8f5f2; }
        .success-icon svg { width:28px; height:28px; stroke:#40E0D0; fill:none; stroke-width:2.5; }

        /* STRENGTH BAR */
        .strength-bar { height:4px; border-radius:4px; background:#e2e8f0; margin-top:6px; overflow:hidden; }
        .strength-fill { height:100%; border-radius:4px; width:0%; transition:all 0.3s; }
        .strength-label { font-size:11px; margin-top:4px; font-weight:500; }
    </style>
</head>
<body>
<div class="card">

    <?php if ($step === 'request'): ?>
    <!-- ── STEP 1: Request reset ── -->
    <div class="logo"><div class="logo-icon">&#9992;</div><div class="logo-text">TripWise</div></div>
    <a href="login.php" class="back-link"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg> Back to Login</a>
    <h2>Forgot Password?</h2>
    <p class="subtitle">Enter the email address linked to your account and we'll generate a reset link for you.</p>
    <?php if ($error): ?><div class="alert-error">&#9888; <?= $error ?></div><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="request_reset" value="1">
        <div class="field">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="name@email.com" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <button type="submit" class="btn">Send Reset Link</button>
    </form>

    <?php elseif ($step === 'sent'): ?>
    <!-- ── STEP 1b: Email sent / show link ── -->
    <div class="logo"><div class="logo-icon">&#9992;</div><div class="logo-text">TripWise</div></div>
    <h2>Reset Link Ready</h2>
    <p class="subtitle">For this demo, your password reset link is shown below. Click it to set a new password.</p>
    <div class="sent-box">
        <?php if ($success && $success !== 'none'): ?>
        <strong>Your reset link:</strong>
        <div class="reset-link-box" id="resetLinkBox">
            <a href="<?= htmlspecialchars($success) ?>"><?= htmlspecialchars($success) ?></a>
        </div>
        <button class="copy-btn" onclick="copyLink()">Copy Link</button>
        <p>This link will expire in <strong>1 hour</strong>. Click the link above to proceed.</p>
        <?php else: ?>
        <p>If an account exists with that email, a reset link has been generated. Please check your records.</p>
        <?php endif; ?>
    </div>
    <a href="login.php" class="back-link"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg> Back to Login</a>

    <?php elseif ($step === 'reset'): ?>
    <!-- ── STEP 2: Set new password ── -->
    <div class="logo"><div class="logo-icon">&#9992;</div><div class="logo-text">TripWise</div></div>
    <a href="login.php" class="back-link"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg> Back to Login</a>
    <h2>Set New Password</h2>
    <p class="subtitle">Choose a strong password for your account. It must be at least 6 characters long.</p>
    <?php if ($error): ?><div class="alert-error">&#9888; <?= $error ?></div><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="do_reset" value="1">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <div class="field">
            <label>New Password</label>
            <div class="pw-wrap">
                <input type="password" name="password" id="pw1" placeholder="Min. 6 characters" required oninput="checkStrength(this.value)">
                <button type="button" class="pw-toggle" onclick="togglePw('pw1',this)"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div class="strength-label" id="strengthLabel" style="color:#94a3b8"></div>
        </div>
        <div class="field">
            <label>Confirm New Password</label>
            <div class="pw-wrap">
                <input type="password" name="confirm" id="pw2" placeholder="Repeat new password" required>
                <button type="button" class="pw-toggle" onclick="togglePw('pw2',this)"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
        </div>
        <button type="submit" class="btn">Update Password</button>
    </form>

    <?php elseif ($step === 'done'): ?>
    <!-- ── DONE ── -->
    <div style="text-align:center;padding:20px 0">
        <div class="success-icon"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
        <h2 style="text-align:center;margin-bottom:8px">Password Updated!</h2>
        <p style="font-size:14px;color:#94a3b8;margin-bottom:28px">Your password has been changed successfully. You can now log in with your new password.</p>
        <a href="login.php" class="btn" style="display:block;text-decoration:none;text-align:center">Back to Login</a>
    </div>

    <?php elseif ($step === 'expired'): ?>
    <!-- ── EXPIRED ── -->
    <div class="logo"><div class="logo-icon">&#9992;</div><div class="logo-text">TripWise</div></div>
    <h2>Link Expired</h2>
    <p class="subtitle">This reset link has expired or is invalid. Please request a new one.</p>
    <?php if ($error): ?><div class="alert-error">&#9888; <?= $error ?></div><?php endif; ?>
    <a href="forgot_password.php" class="btn" style="display:block;text-decoration:none;text-align:center;margin-bottom:14px">Request New Link</a>
    <a href="login.php" class="back-link" style="justify-content:center"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg> Back to Login</a>

    <?php endif; ?>
</div>

<script>
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const isText = inp.type === 'text';
    inp.type = isText ? 'password' : 'text';
    btn.innerHTML = isText
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
}

function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    if (!fill) return;
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { pct:'0%',   color:'#e2e8f0', text:'' },
        { pct:'25%',  color:'#f87171', text:'Weak' },
        { pct:'50%',  color:'#fb923c', text:'Fair' },
        { pct:'75%',  color:'#facc15', text:'Good' },
        { pct:'100%', color:'#40E0D0', text:'Strong' },
    ];
    const l = levels[Math.min(score, 4)];
    fill.style.width  = l.pct;
    fill.style.background = l.color;
    label.textContent = l.text;
    label.style.color = l.color;
}

function copyLink() {
    const box = document.getElementById('resetLinkBox');
    const link = box.querySelector('a').href;
    navigator.clipboard.writeText(link).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.textContent = 'Copied!';
        btn.style.borderColor = '#40E0D0';
        btn.style.color = '#40E0D0';
        setTimeout(() => { btn.textContent = 'Copy Link'; btn.style.borderColor=''; btn.style.color=''; }, 2000);
    });
}
</script>
</body>
</html>