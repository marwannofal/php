<?php
require_once __DIR__ . "/db.php";
session_start();

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit;
}

$err_signup = "";
$err_login  = "";

// Handle POST (signup or login)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($action === 'signup') {
        if ($email === '' || $password === '') {
            $err_signup = "Email and password are required.";
        } else {
            // Check if email already exists
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $err_signup = "Email is already registered.";
            } else {
                // Create account
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
                $ins->execute([$email, $hash]);

                // Log them in immediately
                $_SESSION['user_id'] = $pdo->lastInsertId();
                header("Location: /dashboard.php");
                exit;
            }
        }
    }

    if ($action === 'login') {
        if ($email === '' || $password === '') {
            $err_login = "Email and password are required.";
        } else {
            $q = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
            $q->execute([$email]);
            $row = $q->fetch();
            if ($row && password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['id'];
                header("Location: /dashboard.php");
                exit;
            } else {
                $err_login = "Invalid email or password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Sign in • Video Portal</title>

    <style>
        :root {
            /* LIGHT THEME (default) */
            --bg-page: #F5EFE6;
            --bg-grad-1: rgba(109, 148, 197, 0.18);
            /* #6D94C5 @ low alpha */
            --bg-grad-2: rgba(203, 220, 235, 0.4);
            /* #CBDCEB @ low alpha */

            --card-bg: #E8DFCA;
            --card-border: rgba(0, 0, 0, 0.07);

            --accent-main: #6D94C5;
            --accent-main-text: #ffffff;
            --accent-soft-bg: #CBDCEB;

            --text-main: #1a1a1a;
            --text-dim: #5a5a5a;

            --error-bg: rgba(200, 0, 0, 0.07);
            --error-border: rgba(200, 0, 0, 0.4);
            --error-text: #a00000;

            --radius-xl: 20px;
            --radius-md: 10px;
            --transition-fast: .15s ease;

            --card-shadow:
                0 20px 60px rgba(0, 0, 0, .08),
                0 4px 16px rgba(0, 0, 0, .06);

            --focus-ring: 0 0 0 4px rgba(109, 148, 197, .25);

            --input-bg: #fff;
            --input-border: rgba(0, 0, 0, 0.15);
            --button-shadow:
                0 16px 32px rgba(109, 148, 197, .35),
                0 4px 12px rgba(0, 0, 0, .15);
            --button-shadow-hover:
                0 22px 40px rgba(109, 148, 197, .45),
                0 6px 16px rgba(0, 0, 0, .18);

            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Inter", Roboto, "Segoe UI", sans-serif;
            color-scheme: light;
        }

        /* DARK THEME OVERRIDES */
        body.dark {
            --bg-page: #0f172a;
            /* deep navy/charcoal */
            --bg-grad-1: rgba(109, 148, 197, 0.18);
            /* keep subtle blue glow */
            --bg-grad-2: rgba(203, 220, 235, 0.08);

            --card-bg: #1e2535;
            --card-border: rgba(255, 255, 255, 0.07);

            --accent-main: #6D94C5;
            --accent-main-text: #ffffff;
            --accent-soft-bg: rgba(203, 220, 235, 0.08);

            --text-main: #f5f6fa;
            --text-dim: #9ca9c9;

            --error-bg: rgba(255, 50, 50, 0.08);
            --error-border: rgba(255, 50, 50, 0.4);
            --error-text: #ff6b6b;

            --card-shadow:
                0 30px 80px rgba(0, 0, 0, .9),
                0 6px 20px rgba(0, 0, 0, .6);

            --focus-ring: 0 0 0 4px rgba(109, 148, 197, .4);

            --input-bg: #0f172a;
            --input-border: rgba(255, 255, 255, 0.18);

            --button-shadow:
                0 20px 40px rgba(109, 148, 197, .4),
                0 6px 16px rgba(0, 0, 0, .8);
            --button-shadow-hover:
                0 28px 50px rgba(109, 148, 197, .5),
                0 10px 24px rgba(0, 0, 0, .9);

            color-scheme: dark;
        }

        * {
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at 20% 20%, var(--bg-grad-1) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, var(--bg-grad-2) 0%, transparent 60%),
                var(--bg-page);
            background-attachment: fixed;
            display: grid;
            place-items: center;
            padding: 2rem;
            color: var(--text-main);
            position: relative;
        }

        /* theme toggle button */
        .theme-toggle {
            position: fixed;
            top: 1rem;
            right: 1rem;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 999px;
            font-size: .8rem;
            line-height: 1;
            color: var(--text-main);
            cursor: pointer;
            box-shadow: var(--card-shadow);
            padding: .5rem .75rem;
            display: flex;
            align-items: center;
            gap: .4rem;
            user-select: none;
        }

        .theme-toggle span.mode-label {
            font-weight: 500;
            color: var(--text-main);
        }

        .auth-shell {
            width: 100%;
            max-width: 360px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: var(--radius-xl);
            box-shadow: var(--card-shadow);
            padding: 1.5rem 1.5rem 2rem;
            position: relative;
            color: var(--text-main);
        }

        .app-brand {
            text-align: center;
            margin-bottom: 1.5rem;
            color: var(--text-main);
        }

        .logo-circle {
            width: 44px;
            height: 44px;
            background: var(--accent-main);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(109, 148, 197, .4);
            margin: 0 auto .75rem;
            display: grid;
            place-items: center;
            font-size: .8rem;
            font-weight: 600;
            color: var(--accent-main-text);
        }

        .brand-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-main);
            letter-spacing: -0.03em;
        }

        .brand-sub {
            font-size: .8rem;
            color: var(--text-dim);
            line-height: 1.3;
        }

        .tab-row {
            display: flex;
            background: var(--accent-soft-bg);
            border: 1px solid var(--card-border);
            border-radius: var(--radius-md);
            padding: 4px;
            margin-bottom: 1rem;
        }

        .tab-btn {
            flex: 1;
            background: transparent;
            border: 0;
            color: var(--text-dim);
            font-size: .8rem;
            font-weight: 500;
            padding: .6rem .75rem;
            border-radius: var(--radius-md);
            cursor: pointer;
            line-height: 1.2;
            transition: all var(--transition-fast);
        }

        .tab-btn.active {
            background: var(--accent-main);
            color: var(--accent-main-text);
            box-shadow: 0 10px 20px rgba(109, 148, 197, .35);
            text-shadow: 0 0 4px rgba(255, 255, 255, .4);
        }

        form {
            display: flex;
            flex-direction: column;
            gap: .9rem;
            margin: 0;
        }

        label {
            font-size: .75rem;
            font-weight: 500;
            color: var(--text-main);
            display: flex;
            justify-content: space-between;
        }

        label span:last-child {
            color: var(--text-dim);
            font-weight: 400;
        }

        .input-wrap {
            display: flex;
            flex-direction: column;
            gap: .4rem;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            appearance: none;
            border-radius: var(--radius-md);
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            padding: .7rem .75rem;
            font-size: .85rem;
            line-height: 1.4;
            color: var(--text-main);
            outline: none;
            transition: border var(--transition-fast), box-shadow var(--transition-fast), background var(--transition-fast), color var(--transition-fast);
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: var(--accent-main);
            box-shadow: var(--focus-ring);
        }

        .submit-btn {
            appearance: none;
            border: 0;
            border-radius: var(--radius-md);
            background: var(--accent-main);
            color: var(--accent-main-text);
            font-weight: 600;
            font-size: .9rem;
            line-height: 1.2;
            padding: .8rem .75rem;
            margin-top: .4rem;
            cursor: pointer;
            box-shadow: var(--button-shadow);
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
        }

        .submit-btn:hover {
            transform: translateY(-1px) scale(1.01);
            box-shadow: var(--button-shadow-hover);
        }

        .error-msg {
            font-size: .75rem;
            font-weight: 500;
            color: var(--error-text);
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            padding: .5rem .6rem;
            border-radius: var(--radius-md);
            line-height: 1.3;
        }

        .hint-text {
            font-size: .7rem;
            color: var(--text-dim);
            line-height: 1.4;
            text-align: center;
            margin-top: 1rem;
        }

        .hidden {
            display: none;
        }

        @media (max-width:400px) {
            .auth-shell {
                border-radius: 16px;
                padding: 1.25rem 1.25rem 1.5rem;
            }

            .logo-circle {
                border-radius: 10px;
            }
        }
    </style>

</head>

<body>
    <div class="theme-toggle" id="themeToggle">
        <span class="mode-emoji" id="modeEmoji">🌙</span>
        <span class="mode-label" id="modeLabel">Dark</span>
    </div>


    <div class="auth-shell">
        <div class="app-brand">
            <div class="logo-circle">VID</div>
            <div class="brand-title">Video Portal</div>
            <div class="brand-sub">Upload & embed private training videos</div>
        </div>

        <div class="tab-row">
            <button class="tab-btn active" id="tab-login" type="button" data-target="login-form">Sign in</button>
            <button class="tab-btn" id="tab-signup" type="button" data-target="signup-form">Create account</button>
        </div>

        <!-- LOGIN FORM -->
        <form id="login-form" method="post" novalidate>
            <input type="hidden" name="action" value="login" />

            <?php if ($err_login): ?>
                <div class="error-msg"><?= htmlspecialchars($err_login) ?></div>
            <?php endif; ?>

            <div class="input-wrap">
                <label>
                    <span>Email</span>
                </label>
                <input type="email" name="email" placeholder="you@example.com" required />
            </div>

            <div class="input-wrap">
                <label>
                    <span>Password</span>
                </label>
                <input type="password" name="password" placeholder="••••••••" required />
            </div>

            <button class="submit-btn" type="submit">Sign in</button>
        </form>

        <!-- SIGNUP FORM -->
        <form id="signup-form" method="post" class="hidden" novalidate>
            <input type="hidden" name="action" value="signup" />

            <?php if ($err_signup): ?>
                <div class="error-msg"><?= htmlspecialchars($err_signup) ?></div>
            <?php endif; ?>

            <div class="input-wrap">
                <label>
                    <span>Email</span>
                </label>
                <input type="email" name="email" placeholder="you@example.com" required />
            </div>

            <div class="input-wrap">
                <label>
                    <span>Password</span>
                    <span style="color:var(--text-dim);font-weight:400;">min 6 chars</span>
                </label>
                <input type="password" name="password" placeholder="Choose a password" required minlength="6" />
            </div>

            <button class="submit-btn" type="submit">Create account</button>
        </form>

        <div class="hint-text">
            Secure area. Do not share your credentials.
        </div>
    </div>

    <script>
        // simple tab switcher
        const tabLogin = document.getElementById('tab-login');
        const tabSignup = document.getElementById('tab-signup');
        const loginForm = document.getElementById('login-form');
        const signupForm = document.getElementById('signup-form');

        (function() {
            const body = document.body;
            const toggle = document.getElementById('themeToggle');
            const modeEmoji = document.getElementById('modeEmoji');
            const modeLabel = document.getElementById('modeLabel');

            // load saved mode
            const saved = localStorage.getItem('theme');
            if (saved === 'dark') {
                body.classList.add('dark');
                modeEmoji.textContent = '☀';
                modeLabel.textContent = 'Light';
            }

            toggle.addEventListener('click', () => {
                body.classList.toggle('dark');
                const darkNow = body.classList.contains('dark');
                localStorage.setItem('theme', darkNow ? 'dark' : 'light');
                modeEmoji.textContent = darkNow ? '☀' : '🌙';
                modeLabel.textContent = darkNow ? 'Light' : 'Dark';
            });
        })();

        function activate(tab) {
            if (tab === 'login') {
                tabLogin.classList.add('active');
                tabSignup.classList.remove('active');
                loginForm.classList.remove('hidden');
                signupForm.classList.add('hidden');
            } else {
                tabSignup.classList.add('active');
                tabLogin.classList.remove('active');
                signupForm.classList.remove('hidden');
                loginForm.classList.add('hidden');
            }
        }

        tabLogin.addEventListener('click', () => activate('login'));
        tabSignup.addEventListener('click', () => activate('signup'));
    </script>

</body>

</html>