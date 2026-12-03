<?php
/** @var App\Models\User $currentUser */
/** @var App\Models\Course $currentCourse */
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce();
$csrfToken = \App\Auth::getCsrfToken();
$isAdmin = \App\Auth::isAdmin($currentUser ?? null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#063321">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title><?= htmlspecialchars($currentCourse->fullname ?? 'Mane LMS') ?> | Mane LMS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Mane LMS Brand & Boost Styles -->
    <link rel="stylesheet" href="/css/moodle-boost.css">
    <link rel="stylesheet" href="/css/mane-brand.css">
    <script nonce="<?= $nonce ?>">
        window.CSRF_TOKEN = "<?= $csrfToken ?>";
    </script>
</head>
<body id="page-course-view-<?= htmlspecialchars($currentCourse->format ?? 'topics') ?>">

    <!-- 1. PRIMARY TOP NAVBAR -->
    <header class="navbar-boost">
        <div class="navbar-boost-left">
            <?php if (!empty($hasCourseDrawer)): ?>
                <button class="drawer-toggle-btn" id="drawer-toggle" aria-label="Toggle course index drawer" title="Toggle course index">
                    <i class="fa-solid fa-bars"></i>
                </button>
            <?php else: ?>
                <div class="dropdown d-md-none">
                    <button class="drawer-toggle-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Open navigation menu" title="Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item <?= $currentUri === '/' ? 'active' : '' ?>" href="/">
                                <i class="fa-solid fa-book-open me-2"></i> My Courses
                            </a>
                        </li>
                        <?php if ($isAdmin): ?>
                            <li>
                                <a class="dropdown-item <?= $currentUri === '/admin' ? 'active' : '' ?>" href="/admin">
                                    <i class="fa-solid fa-sliders me-2"></i> Admin
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <a href="/" class="site-name-brand">
                <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo">
                <span>Mane LMS</span>
            </a>

            <ul class="primary-nav-links d-none d-md-flex">
                <li class="primary-nav-item <?= $currentUri === '/' ? 'active' : '' ?>">
                    <a href="/"><i class="fa-solid fa-book-open me-1"></i> My Courses</a>
                </li>
                <?php if ($isAdmin): ?>
                    <li class="primary-nav-item <?= $currentUri === '/admin' ? 'active' : '' ?>">
                        <a href="/admin"><i class="fa-solid fa-sliders me-1"></i> Admin</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="navbar-boost-right">
            <?php if (isset($currentCourse)): ?>
                <div class="d-flex align-items-center gap-1">
                    <label for="header-course-select" class="small text-muted d-none d-lg-inline">Course:</label>
                    <select id="header-course-select" class="course-switcher-select">
                        <?php foreach (\App\Models\Course::all() as $c): ?>
                            <option value="<?= $c->id ?>" <?= ($currentCourse->id === $c->id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c->shortname) ?> — <?= htmlspecialchars($c->fullname) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Authenticated Session Persona Badge -->
            <div class="d-flex align-items-center gap-2 ms-2">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small lh-1"><?= htmlspecialchars($currentUser->fullname ?? 'Guest') ?></div>
                    <span class="badge <?= $isAdmin ? 'bg-danger' : 'bg-secondary' ?> p-1" style="font-size: 0.65rem;">
                        <?= $isAdmin ? 'Instructor' : 'Student' ?>
                    </span>
                </div>

                <div class="user-avatar-badge ms-1" title="<?= htmlspecialchars($currentUser->fullname ?? 'User') ?>">
                    <?= strtoupper(substr($currentUser->fullname ?? 'U', 0, 1)) ?>
                </div>

                <a href="/logout" class="btn btn-sm btn-outline-secondary ms-1" title="Sign out">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </header>

    <script nonce="<?= $nonce ?>">
        document.getElementById('header-course-select')?.addEventListener('change', event => {
            window.location.href = '/?course_id=' + encodeURIComponent(event.currentTarget.value);
        });
    </script>


