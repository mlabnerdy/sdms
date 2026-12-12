<?php
/**
 * Login page (rendered by App\Controllers\AuthController::login).
 *
 * Variables: $error (string), $timeout (bool - session expired notice)
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Sta. Elena Integrated School Data Management System">
    <title>Login - Sta. Elena Integrated School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="assets/style.css" rel="stylesheet">
    <link href="assets/login.css" rel="stylesheet">
</head>

<body class="login-page">

<div class="login-wrapper">

    <!-- =====================================================
         LEFT SIDE - SCHOOL INFORMATION
         ===================================================== -->
    <section class="school-section">
        <div class="school-overlay"></div>

        <div class="school-content">

            <div class="school-brand">
                <div class="school-logo">
                    <img src="assets/logo/SFNHS.png"
                         alt="San Felipe National High School Logo"
                         loading="eager">
                </div>

                <div>
                    <span class="school-kicker">ESTABLISHED 1989</span>
                    <h1 class="school-name">San Felipe<br>National High School</h1>
                    <p class="school-location">
                        <i class="bi bi-geo-alt-fill"></i>
                        San Felipe, Basud, Philippines, 4608
                    </p>
                </div>
            </div>

            <div class="school-intro">
                <span class="section-label">OUR STORY</span>
                <h2>Rooted in History.<br>Focused on the Future.</h2>
                <p>
                    From a small elementary school established in 1989,
                    San Felipe National High School has grown into a community
                    committed to providing meaningful and inclusive education
                    for every learner.
                </p>
            </div>


            <!-- CORE VALUES -->
            <div class="values-section">
                <div class="card-heading compact-heading">
                    <div class="heading-icon"><i class="bi bi-stars"></i></div>
                    <div>
                        <span class="section-label">DEPED CORE VALUES</span>
                        <h3>Values We Live By</h3>
                    </div>
                </div>

                <div class="values-grid">
                    <div class="value-item">
                        <i class="bi bi-heart-fill"></i>
                        <span>Maka-Diyos</span>
                    </div>
                    <div class="value-item">
                        <i class="bi bi-people-fill"></i>
                        <span>Maka-tao</span>
                    </div>
                    <div class="value-item">
                        <i class="bi bi-leaf-fill"></i>
                        <span>Makakalikasan</span>
                    </div>
                    <div class="value-item">
                        <i class="bi bi-flag-fill"></i>
                        <span>Makabansa</span>
                    </div>
                </div>
            </div>

            <!-- MISSION / VISION -->
            <div class="mission-vision-grid">
                <article class="mv-card">
                    <div class="mv-icon"><i class="bi bi-bullseye"></i></div>
                    <span class="section-label">DEPED MISSION</span>
                    <p>
                        To protect and promote the right of every Filipino to quality,
                        equitable, culture-based, and complete basic education where
                        students learn in a child-friendly, gender-sensitive, safe,
                        and motivating environment.
                    </p>
                    <p>
                        Teachers facilitate learning and constantly nurture every learner;
                        administrators and staff ensure an enabling and supportive environment;
                        and families, communities, and stakeholders share responsibility
                        for developing lifelong learners.
                    </p>
                </article>

                <article class="mv-card">
                    <div class="mv-icon"><i class="bi bi-eye-fill"></i></div>
                    <span class="section-label">DEPED VISION</span>
                    <p>
                        We dream of Filipinos who passionately love their country and
                        whose values and competencies enable them to realize their full
                        potential and contribute meaningfully to building the nation.
                    </p>
                    <p>
                        As a learner-centered public institution, the Department of Education
                        continuously commits itself to better serve its stakeholders.
                    </p>
                </article>
            </div>

            <div class="school-footer">
                <span>
                    <i class="bi bi-geo-alt-fill"></i>
                    San Felipe, Basud, Camarines Norte, Philippines, 4608
                </span>
                <span>
                    <i class="bi bi-telephone-fill"></i>
                    0949-996-6438 / 054-731-0003 / 054-885-3228
                </span>
            </div>

        </div>
    </section>

    <!-- =====================================================
         RIGHT SIDE - LOGIN
         ===================================================== -->
    <section class="login-section">
        <div class="login-card">

            <div class="login-logo">
                <div class="login-logo-ring">
                    <img src="assets/logo/logo2.png" alt="School Logo" loading="eager">
                </div>
            </div>

            <div class="login-header">
                <span class="login-kicker">SCHOOL DATA MANAGEMENT SYSTEM</span>
                <h2 class="login-title">Welcome</h2>
                <p class="login-subtitle">
                    Sign in to securely manage school records and information.
                </p>
            </div>

            <?php if (!empty($timeout)): ?>
                <div class="alert alert-warning login-alert" role="alert">
                    <i class="bi bi-clock-history"></i>
                    <span>
                        Your session has expired because you were inactive for a specific
                        period of time. Please log in again.
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger login-alert" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="on" class="login-form">
                <?= csrf_field() ?>

                <div class="form-field">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group login-input">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text"
                               id="username"
                               name="username"
                               class="form-control"
                               placeholder="Enter your username"
                               autocomplete="username"
                               required
                               autofocus>
                    </div>
                </div>

                <div class="form-field password-field">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group login-input">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control"
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="btn password-toggle"
                                id="togglePassword"
                                aria-label="Show password">
                            <i class="bi bi-eye" id="passwordIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn login-btn w-100">
                    <span>Sign In</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <div class="login-help">
                <div class="help-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <strong>Authorized Access</strong>
                    <span>Use your registered school account to continue.</span>
                </div>
            </div>

            <div class="login-footer">
                <span>Sta. Elena Integrated School</span>
                <span class="footer-dot">•</span>
                <span>School Data Management System</span>
            </div>

        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    const passwordIcon = document.getElementById('passwordIcon');

    if (!togglePassword || !password || !passwordIcon) return;

    togglePassword.addEventListener('click', function () {
        const isPassword = password.getAttribute('type') === 'password';

        password.setAttribute('type', isPassword ? 'text' : 'password');

        passwordIcon.classList.toggle('bi-eye', !isPassword);
        passwordIcon.classList.toggle('bi-eye-slash', isPassword);

        togglePassword.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );
    });
});
</script>

</body>
</html>
