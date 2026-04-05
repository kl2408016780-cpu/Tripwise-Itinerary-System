<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

// Fetch user email
$stmt = $pdo->prepare("SELECT email FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $category = $_POST['category'] ?? '';
    $message  = trim($_POST['message'] ?? '');

    if (empty($subject) || empty($message) || empty($category)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($message) < 20) {
        $error = "Message is too short. Please provide more details (at least 20 characters).";
    } else {
        // In a real app, you'd send an email here.
        // For FYP demo purposes, we just show success.
        $success = "Your message has been sent! We'll get back to you within 1–2 business days.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Contact Us</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }

        /* SIDEBAR */
        .sidebar { width: 220px; min-width: 220px; background: white; border-right: 1px solid #f0f0f0; display: flex; flex-direction: column; height: 100vh; position: sticky; top: 0; padding: 20px 14px; }
        .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 6px 10px; margin-bottom: 28px; }
        .logo-icon { width: 36px; height: 36px; background: #40E0D0; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px; flex-shrink: 0; }
        .logo-text { font-size: 16px; font-weight: 700; }
        .logo-sub { font-size: 11px; color: #94a3b8; }
        .nav-section-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: #cbd5e1; padding: 0 10px; margin: 20px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 500; color: #64748b; transition: all 0.18s; margin-bottom: 2px; }
        .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 2; }
        .nav-item:hover { background: #f8fafc; color: #1e293b; }
        .nav-item.active { background: #f0fffe; color: #40E0D0; font-weight: 600; }
        .sidebar-bottom { margin-top: auto; padding: 14px; }
        .btn-create { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #40E0D0; color: white; border-radius: 12px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-create:hover { background: #2bcfc0; }

        /* MAIN */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; }
        .search-wrap svg { width: 16px; height: 16px; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { flex: 1; overflow-y: auto; height: 0; }

        /* HERO BANNER */
        .contact-hero {
            background: linear-gradient(135deg, #0f766e, #40E0D0);
            padding: 48px 48px 80px;
        }
        .contact-hero-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: rgba(255,255,255,0.7); margin-bottom: 10px; }
        .contact-hero h1 { font-size: 30px; font-weight: 700; color: white; margin-bottom: 8px; letter-spacing: -0.3px; }
        .contact-hero p { font-size: 14px; color: rgba(255,255,255,0.75); max-width: 420px; line-height: 1.7; }

        /* BODY */
        .contact-body { padding: 0 48px 48px; margin-top: -44px; }
        .contact-grid { display: grid; grid-template-columns: 1fr 340px; gap: 20px; align-items: flex-start; }

        /* FORM CARD */
        .form-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; padding: 28px 32px; }
        .form-card-title { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .form-card-sub { font-size: 13px; color: #94a3b8; margin-bottom: 24px; }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 6px; }
        .field input, .field select, .field textarea {
            width: 100%; padding: 11px 14px;
            border: 1.5px solid #e2e8f0; border-radius: 11px;
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px;
            color: #1e293b; background: #fafafa; outline: none; transition: all 0.2s;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #40E0D0; background: white;
            box-shadow: 0 0 0 3px rgba(64,224,208,0.1);
        }
        .field textarea { resize: vertical; min-height: 130px; line-height: 1.6; }
        .field input::placeholder, .field textarea::placeholder { color: #cbd5e1; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .char-count { font-size: 11px; color: #94a3b8; text-align: right; margin-top: 4px; }
        .btn-send {
            width: 100%; padding: 13px; background: #40E0D0; border: none;
            border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 700; color: white; cursor: pointer;
            transition: all 0.2s; box-shadow: 0 4px 16px rgba(64,224,208,0.3);
            margin-top: 4px; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-send:hover { background: #2bcfc0; transform: translateY(-1px); box-shadow: 0 6px 22px rgba(64,224,208,0.45); }
        .alert-success { background: #f0fffe; border: 1px solid #c8f5f2; color: #0f766e; padding: 13px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fff0f0; border: 1px solid #fecaca; color: #dc2626; padding: 13px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 20px; }

        /* RIGHT INFO CARDS */
        .info-card { background: white; border-radius: 16px; border: 1px solid #f0f0f0; padding: 22px 22px; margin-bottom: 14px; }
        .info-card:last-child { margin-bottom: 0; }
        .info-card-header { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
        .info-card-icon { width: 38px; height: 38px; border-radius: 11px; background: #f0fffe; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .info-card-icon svg { width: 17px; height: 17px; stroke: #40E0D0; fill: none; stroke-width: 2; }
        .info-card-title { font-size: 14px; font-weight: 700; color: #1e293b; }
        .info-card-sub { font-size: 12px; color: #94a3b8; }
        .info-row { display: flex; flex-direction: column; gap: 4px; padding: 10px 0; border-bottom: 1px solid #f8fafc; }
        .info-row:last-child { border-bottom: none; padding-bottom: 0; }
        .info-row-label { font-size: 11px; color: #94a3b8; font-weight: 500; }
        .info-row-value { font-size: 13px; color: #1e293b; font-weight: 600; }
        .info-row-value a { color: #40E0D0; text-decoration: none; }
        .info-row-value a:hover { text-decoration: underline; }

        /* FAQ */
        .faq-item { padding: 13px 0; border-bottom: 1px solid #f8fafc; cursor: pointer; }
        .faq-item:last-child { border-bottom: none; padding-bottom: 0; }
        .faq-q { display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 600; color: #1e293b; gap: 10px; }
        .faq-arrow { color: #94a3b8; font-size: 14px; transition: transform 0.2s; flex-shrink: 0; }
        .faq-a { font-size: 12px; color: #64748b; line-height: 1.65; margin-top: 8px; display: none; }
        .faq-item.open .faq-arrow { transform: rotate(180deg); color: #40E0D0; }
        .faq-item.open .faq-a { display: block; }
        .faq-item.open .faq-q { color: #40E0D0; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
        <a href="my_trips.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>My Trips</a>
        <a href="explore.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore</a>
        <a href="saved.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved</a>
        <div class="nav-section-label">Support</div>
        <a href="contact.php" class="nav-item active"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>Contact Us</a>
        <div class="nav-section-label">Preferences</div>
        <a href="settings.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings</a>
    </nav>
    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a>
        <a href="create_trip.php" class="btn-create"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip</a>
    </div>
</aside>

<div class="main">
    <!-- TOPBAR -->
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">

        <!-- HERO -->
        <div class="contact-hero">
            <div class="contact-hero-label">Support</div>
            <h1>Contact Us</h1>
            <p>Have a question, found a bug, or just want to say hello? We'd love to hear from you. Fill in the form and we'll get back to you as soon as possible.</p>
        </div>

        <div class="contact-body">
            <div class="contact-grid">

                <!-- FORM -->
                <div class="form-card">
                    <div class="form-card-title">Send Us a Message</div>
                    <div class="form-card-sub">We typically respond within 1–2 business days.</div>

                    <?php if ($success): ?>
                    <div class="alert-success">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0f766e" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?= $success ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                    <div class="alert-error">&#9888; <?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST" id="contactForm">
                        <div class="grid-2">
                            <div class="field">
                                <label>Your Name</label>
                                <input type="text" value="<?= htmlspecialchars($user_name) ?>" readonly style="background:#f8fafc;color:#94a3b8;cursor:not-allowed;">
                            </div>
                            <div class="field">
                                <label>Your Email</label>
                                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background:#f8fafc;color:#94a3b8;cursor:not-allowed;">
                            </div>
                        </div>
                        <div class="field">
                            <label>Category</label>
                            <select name="category" required>
                                <option value="" disabled selected>Select a category</option>
                                <option value="General Enquiry">General Enquiry</option>
                                <option value="Bug Report">Bug Report</option>
                                <option value="Feature Request">Feature Request</option>
                                <option value="Account Issue">Account Issue</option>
                                <option value="Billing">Billing</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Subject</label>
                            <input type="text" name="subject" placeholder="Brief description of your enquiry" required maxlength="100" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label>Message</label>
                            <textarea name="message" id="msgArea" placeholder="Describe your issue or question in detail..." required maxlength="1000"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                            <div class="char-count"><span id="charCount">0</span> / 1000</div>
                        </div>
                        <button type="submit" class="btn-send">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Send Message
                        </button>
                    </form>
                </div>

                <!-- RIGHT COLUMN -->
                <div>
                    <!-- CONTACT INFO -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6.07 6.07l.95-.95a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg></div>
                            <div><div class="info-card-title">Contact Information</div><div class="info-card-sub">Ways to reach us</div></div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-label">Email</div>
                            <div class="info-row-value"><a href="mailto:support@tripwise.my">support@tripwise.my</a></div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-label">Response Time</div>
                            <div class="info-row-value">1 – 2 business days</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-label">Support Hours</div>
                            <div class="info-row-value">Mon – Fri, 9am – 6pm MYT</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-label">University</div>
                            <div class="info-row-value">Universiti Poly-Tech Malaysia</div>
                        </div>
                    </div>

                    <!-- FAQ -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
                            <div><div class="info-card-title">Common Questions</div><div class="info-card-sub">Quick answers</div></div>
                        </div>
                        <div class="faq-item" onclick="toggleFaq(this)">
                            <div class="faq-q">How do I invite friends to my trip? <span class="faq-arrow">&#8964;</span></div>
                            <div class="faq-a">Open your trip detail page, scroll to the Travellers section on the right panel and click the "+ Invite" button. Enter your friend's registered TripWise email and they'll receive a notification.</div>
                        </div>
                        <div class="faq-item" onclick="toggleFaq(this)">
                            <div class="faq-q">Can I edit a trip after creating it? <span class="faq-arrow">&#8964;</span></div>
                            <div class="faq-a">Yes! Go to your Dashboard, click the "..." button on any trip card and select "Edit Trip" to update the name, destination, dates or budget.</div>
                        </div>
                        <div class="faq-item" onclick="toggleFaq(this)">
                            <div class="faq-q">How does the budget tracker work? <span class="faq-arrow">&#8964;</span></div>
                            <div class="faq-a">Inside each trip, go to the "Expenses" tab to log your spending. TripWise will automatically calculate your total spent and show you how much budget remains.</div>
                        </div>
                        <div class="faq-item" onclick="toggleFaq(this)">
                            <div class="faq-q">Is TripWise free to use? <span class="faq-arrow">&#8964;</span></div>
                            <div class="faq-a">Yes, TripWise is completely free. This is a Final Year Project built for Universiti Poly-Tech Malaysia.</div>
                        </div>
                        <div class="faq-item" onclick="toggleFaq(this)">
                            <div class="faq-q">How do I delete my account? <span class="faq-arrow">&#8964;</span></div>
                            <div class="faq-a">Go to Settings, scroll to the Danger Zone section at the bottom, and click "Delete Account". This action is permanent and cannot be undone.</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Character counter
const msgArea = document.getElementById('msgArea');
const charCount = document.getElementById('charCount');
if (msgArea) {
    charCount.textContent = msgArea.value.length;
    msgArea.addEventListener('input', () => {
        charCount.textContent = msgArea.value.length;
    });
}

// FAQ toggle
function toggleFaq(el) {
    const isOpen = el.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(f => f.classList.remove('open'));
    if (!isOpen) el.classList.add('open');
}
</script>
</body>
</html>