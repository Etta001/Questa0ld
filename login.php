<?php
require_once 'includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']        = $user['id'];
            $_SESSION['user_name']      = $user['name'];
            $_SESSION['user_email']     = $user['email'];
            $_SESSION['user_role']      = $user['role'];
            $_SESSION['user_matricule'] = $user['matricule'];
            $_SESSION['user_avatar']    = $user['avatar'];

            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] === 'lecturer') {
                header('Location: lecturer/dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Sign in · Questa CITEC-HITM</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #0d0d14;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* ── Page wrapper ── */
        .login-wrapper {
            width: 100%;
            max-width: 860px;
            display: flex;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6);
            animation: fadeUp 0.5s ease-out;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Left panel ── */
        .left-panel {
            width: 42%;
            background: #f59e0b;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 44px 36px;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            width: 280px;
            height: 280px;
            background: rgba(0,0,0,0.08);
            border-radius: 50%;
            top: -70px;
            right: -70px;
            pointer-events: none;
        }

        .left-panel::after {
            content: '';
            position: absolute;
            width: 180px;
            height: 180px;
            background: rgba(0,0,0,0.06);
            border-radius: 50%;
            bottom: 30px;
            left: -50px;
            pointer-events: none;
        }

        .brand { position: relative; z-index: 1; }

        .brand-icon {
            width: 54px;
            height: 54px;
            background: rgba(0,0,0,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
        }

        .brand-icon i { font-size: 26px; color: white; }

        .brand h1 {
            font-size: 26px;
            font-weight: 700;
            color: white;
            line-height: 1.2;
            margin-bottom: 8px;
        }

        .brand h1 span { color: rgba(0,0,0,0.45); font-weight: 600; }

        .brand p {
            font-size: 13px;
            color: rgba(255,255,255,0.78);
            line-height: 1.6;
            max-width: 220px;
        }

        .features {
            position: relative;
            z-index: 1;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }

        .feature:last-child { margin-bottom: 0; }

        .feature-dot {
            width: 7px;
            height: 7px;
            background: rgba(255,255,255,0.55);
            border-radius: 50%;
            flex-shrink: 0;
        }

        .feature span {
            font-size: 13px;
            color: rgba(255,255,255,0.85);
        }

        .left-tag {
            margin-top: 24px;
            font-size: 10.5px;
            color: rgba(0,0,0,0.38);
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        /* ── Right panel ── */
        .right-panel {
            flex: 1;
            background: #12121e;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 52px 44px;
        }

        .right-panel h2 {
            font-size: 22px;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 36px;
        }

        /* ── Error ── */
        .error-box {
            background: rgba(239,68,68,0.08);
            border: 1px solid rgba(239,68,68,0.22);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 22px;
            font-size: 13px;
            color: #f87171;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-box i { font-size: 16px; color: #ef4444; flex-shrink: 0; }

        /* ── Form ── */
        .form-group { margin-bottom: 20px; }

        .form-group label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            color: #9ca3af;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.55px;
        }

        .input-row {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-row .icon-left {
            position: absolute;
            left: 14px;
            font-size: 17px;
            color: #374151;
            pointer-events: none;
            transition: color 0.2s;
            z-index: 2;
        }

        .input-row input {
            width: 100%;
            padding: 13px 14px 13px 44px;
            background: #1c1c2e;
            border: 1px solid #252535;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: #ffffff;
            transition: border-color 0.2s, background 0.2s;
            outline: none;
        }

        .input-row input::placeholder { color: #374151; }

        .input-row input:focus {
            border-color: #f59e0b;
            background: #1e1e30;
        }

        .input-row input:focus + .icon-left,
        .input-row:focus-within .icon-left {
            color: #f59e0b;
        }

        .toggle-pw {
            position: absolute;
            right: 14px;
            background: none;
            border: none;
            cursor: pointer;
            color: #374151;
            font-size: 17px;
            padding: 4px;
            transition: color 0.2s;
            z-index: 2;
            line-height: 1;
        }

        .toggle-pw:hover { color: #f59e0b; }

        /* ── Submit ── */
        .submit-btn {
            width: 100%;
            padding: 14px;
            background: #f59e0b;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            color: #ffffff;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
        }

        .submit-btn:hover  { background: #d97706; }
        .submit-btn:active { transform: scale(0.98); }
        .submit-btn i { font-size: 18px; }

        /* ── Footer note ── */
        .footer-note {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #1a1a2a;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .footer-note i { color: #f59e0b; font-size: 15px; margin-top: 2px; flex-shrink: 0; }

        .footer-note p {
            font-size: 12.5px;
            color: #4b5563;
            line-height: 1.7;
        }

        .footer-note a {
            color: #f59e0b;
            text-decoration: none;
        }

        .footer-note a:hover { text-decoration: underline; }

        /* ── Responsive ── */
        @media (max-width: 640px) {
            .login-wrapper { flex-direction: column; max-width: 420px; border-radius: 16px; }
            .left-panel    { width: 100%; padding: 32px 28px; }
            .brand p, .features { display: none; }
            .right-panel   { padding: 32px 28px; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- ── Left brand panel ── -->
    <div class="left-panel">
        <div class="brand">
            <div class="brand-icon">
                <i class="ti ti-school"></i>
            </div>
            <h1>Questa <span>CITEC-HITM</span></h1>
            <p>Your digital sanctuary of knowledge — access past HND questions and study resources.</p>
        </div>

        <div>
            <div class="features">
                <div class="feature">
                    <div class="feature-dot"></div>
                    <span>Past HND examination papers</span>
                </div>
                <div class="feature">
                    <div class="feature-dot"></div>
                    <span>Organised by module and year</span>
                </div>
                <div class="feature">
                    <div class="feature-dot"></div>
                    <span>Lecturer-curated resources</span>
                </div>
                <div class="feature">
                    <div class="feature-dot"></div>
                    <span>Secure, student-only access</span>
                </div>
            </div>
            <div class="left-tag">CITEC-HITM University Institute · University of Bamenda . University of Douala</div>
        </div>
    </div>

    <!-- ── Right login panel ── -->
    <div class="right-panel">
        <h2>Sign in to Questa</h2>
        <p class="subtitle">Enter your credentials to access the portal</p>

        <?php if ($error): ?>
            <div class="error-box">
                <i class="ti ti-alert-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
            <div class="form-group">
                <label for="email">Email address</label>
                <div class="input-row">
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@hiptex.cm"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required
                        autocomplete="email"
                    >
                    <i class="ti ti-mail icon-left" aria-hidden="true"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-row">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                    >
                    <i class="ti ti-lock icon-left" aria-hidden="true"></i>
                    <button type="button" class="toggle-pw" id="togglePw" aria-label="Toggle password visibility">
                        <i class="ti ti-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                <i class="ti ti-arrow-right"></i>
                Sign in
            </button>
        </form>

        <div class="footer-note">
            <i class="ti ti-info-circle" aria-hidden="true"></i>
            <p>
                Only registered students and staff can access this portal.<br>
                Contact your <a href="#">administrator</a> for account setup.
            </p>
        </div>
    </div>

</div>

<script>
    const togglePw  = document.getElementById('togglePw');
    const pwInput   = document.getElementById('password');
    const eyeIcon   = document.getElementById('eyeIcon');

    togglePw.addEventListener('click', function () {
        const isHidden = pwInput.type === 'password';
        pwInput.type   = isHidden ? 'text' : 'password';
        eyeIcon.className = isHidden ? 'ti ti-eye-off' : 'ti ti-eye';
    });
</script>

</body>
</html>
