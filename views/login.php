<?php
/** @var App\Models\User|null $currentUser */
$nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#063321">
    <title>Sign In | Mane LMS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/mane-brand.css">
    <style>
        body { background: #f4f8f5; }
        .login-card { max-width: 420px; width: 100%; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="login-card px-3">
        <!-- Logo & title -->
        <div class="text-center mb-4">
            <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-login-logo mb-3">
            <h1 class="h4 fw-bold text-dark mb-1">Sign in to Mane LMS</h1>
            <p class="text-muted small mb-0">Enter your credentials to access your account</p>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-4 p-md-5">

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 py-2 mb-4 small" role="alert">
                        <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                        <div>
                            <?php if ($_GET['error'] === 'admin_required'): ?>
                                You need instructor or admin privileges to access that page.
                            <?php else: ?>
                                Invalid username or password. Please try again.
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn-close btn-close-sm ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($currentUser): ?>
                    <div class="alert alert-info d-flex justify-content-between align-items-center py-3 mb-4">
                        <div>
                            <div class="small text-muted mb-1">Signed in as</div>
                            <strong><?= htmlspecialchars($currentUser->fullname) ?></strong>
                        </div>
                        <a href="<?= \App\Auth::isAdmin($currentUser) ? '/admin' : '/' ?>" class="btn btn-sm btn-primary">
                            Continue <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login" autocomplete="on">
                    <input type="hidden" name="_csrf" value="<?= \App\Auth::getCsrfToken() ?>">

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="fa-regular fa-user"></i>
                            </span>
                            <input type="text" name="username" id="username"
                                   class="form-control border-start-0 ps-0"
                                   placeholder="Enter your username"
                                   autocomplete="username" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label fw-semibold small mb-0">Password</label>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" name="password" id="password"
                                   class="form-control border-start-0 border-end-0 ps-0"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" required>
                            <button type="button" class="input-group-text bg-white border-start-0 text-muted"
                                    id="password-visibility-toggle" title="Show/hide password">
                                <i class="fa-regular fa-eye" id="pw-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 d-flex justify-content-center align-items-center gap-2 py-2">
                        <i class="fa-solid fa-right-to-bracket"></i> Sign In
                    </button>
                </form>
            </div>
        </div>

        <p class="text-center text-muted small mt-4 mb-0">
            <i class="fa-solid fa-shield-halved text-success me-1"></i>
            Protected by session-based authentication
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= $nonce ?>">
        document.getElementById('password-visibility-toggle').addEventListener('click', () => {
            const input = document.getElementById('password');
            const icon = document.getElementById('pw-eye');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-regular fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fa-regular fa-eye';
            }
        });
    </script>
</body>
</html>
