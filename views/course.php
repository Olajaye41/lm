<?php
$hasCourseDrawer = true;
require __DIR__ . '/layout/header.php';

function getModLabel(string $modname): string {
    return match($modname) {
        'url'         => 'Video',
        'resource'    => 'Resource',
        'page'        => 'Page',
        'quiz'        => 'Quiz',
        'scorm'       => 'SCORM',
        'h5pactivity' => 'H5P',
        'lti'         => 'LTI Tool',
        'imscp'       => 'Content Pkg',
        default       => strtoupper($modname)
    };
}

function getModIconClass(string $modname): string {
    return match($modname) {
        'url'         => 'fa-circle-play',
        'resource'    => 'fa-video',
        'page'        => 'fa-file-lines',
        'quiz'        => 'fa-square-check',
        'scorm'       => 'fa-box-open',
        'h5pactivity' => 'fa-bolt',
        'lti'         => 'fa-network-wired',
        'imscp'       => 'fa-book-open',
        default       => 'fa-file'
    };
}

function renderCourseIndexRecursive(array $sectionNode): void {
    if ($sectionNode['hidden'] ?? false) return;
    $sec = $sectionNode['section'];
    $isSub = $sectionNode['is_subsection'];
    $depth = $sectionNode['depth'];
    ?>
    <li class="courseindex-section">
        <a href="#section-<?= $sec->id ?>" class="courseindex-section-title <?= $isSub ? 'ps-' . ($depth * 3 + 2) : '' ?>">
            <i class="fa-solid fa-angle-right small text-muted"></i>
            <span><?= htmlspecialchars($sec->name) ?></span>
        </a>

        <?php if (!empty($sectionNode['modules'])): ?>
            <ul class="list-unstyled mb-1">
                <?php foreach ($sectionNode['modules'] as $modItem):
                    if ($modItem['hidden'] ?? false) continue;
                    $act = $modItem['activity'];
                    $comp = $modItem['completion'];
                ?>
                    <li>
                        <a href="#activity-<?= $act->id ?>" class="courseindex-item <?= $isSub ? ($depth > 1 ? 'is-subsection-nested' : 'is-subsection') : '' ?>">
                            <span class="text-truncate" style="max-width: 220px;"><?= htmlspecialchars($act->name) ?></span>
                            <span class="courseindex-bullet <?= $comp['is_complete'] ? 'complete' : '' ?>" title="<?= $comp['is_complete'] ? 'Completed' : 'Not completed' ?>"></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($sectionNode['subsections'])): ?>
            <ul class="list-unstyled">
                <?php foreach ($sectionNode['subsections'] as $sub): ?>
                    <?php renderCourseIndexRecursive($sub); ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </li>
    <?php
}

function renderSectionBoost(array $sectionNode, App\Models\User $currentUser, int $courseId, bool $isWeeks = false): void {
    if ($sectionNode['hidden'] ?? false) return; // showc=false: completely hidden
    $section = $sectionNode['section'];
    $isSubsection = $sectionNode['is_subsection'];
    $depth = $sectionNode['depth'];
    $avail = $sectionNode['availability'];
    $isRestricted = !$avail->isAvailable;
    
    $containerClass = 'course-section-container';
    if ($isSubsection) {
        $containerClass .= ' is-subsection';
        if ($depth > 1) {
            $containerClass .= ' is-subsection-depth-2';
        }
    }
    ?>
    <div class="<?= $containerClass ?>" id="section-<?= $section->id ?>">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <?php if ($isSubsection): ?>
                    <span class="subsection-label-badge mb-1 d-inline-block">
                        <i class="fa-regular fa-folder-open me-1"></i> Subsection (Level <?= $depth ?>)
                    </span>
                <?php endif; ?>

                <h3 class="section-name-heading">
                    <?= htmlspecialchars($section->name) ?>
                    <?php if ($isWeeks && !empty($sectionNode['week_range'])): ?>
                        <span class="badge bg-light text-dark border ms-2 fw-normal">
                            <i class="fa-regular fa-calendar-days text-primary me-1"></i>
                            <?= htmlspecialchars($sectionNode['week_range']) ?>
                            <?= !empty($sectionNode['is_current_week']) ? ' <span class="badge bg-success ms-1">Current</span>' : '' ?>
                        </span>
                    <?php endif; ?>
                </h3>
            </div>

            <span class="badge bg-light text-secondary border">
                <?= count($sectionNode['modules']) ?> activities
            </span>
        </div>

        <?php if (!empty($section->summary)): ?>
            <p class="section-summary-text"><?= htmlspecialchars($section->summary) ?></p>
        <?php endif; ?>

        <!-- Availability Restriction Alert -->
        <?php if ($isRestricted): ?>
            <div class="moodle-availability-info">
                <span class="badge-restricted"><i class="fa-solid fa-lock me-1"></i> Restricted</span>
                <strong>Not available unless:</strong>
                <ul>
                    <?php foreach ($avail->reasons as $reason): ?>
                        <li><?= htmlspecialchars($reason) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Section Activities -->
        <div class="activity-list <?= $isRestricted ? 'opacity-50' : '' ?>">
            <?php foreach ($sectionNode['modules'] as $modItem):
                if ($modItem['hidden'] ?? false) continue; // showc=false: completely hidden
                $act = $modItem['activity'];
                $modAvail = $modItem['availability'];
                $comp = $modItem['completion'];
                $modRestricted = !$modAvail->isAvailable;
            ?>
                <div class="activity-card-item <?= $modRestricted ? 'is-restricted' : '' ?>" id="activity-<?= $act->id ?>">
                    <!-- Activity Icon Squircle -->
                    <div class="activityiconcontainer modicon_<?= $act->modname ?>">
                        <i class="fa-solid <?= getModIconClass($act->modname) ?>"></i>
                    </div>

                    <!-- Main Info -->
                    <div class="activity-main-info">
                        <div>
                            <a href="/activity/<?= $act->id ?>/view" class="activityname-link">
                                <?= htmlspecialchars($act->name) ?>
                            </a>
                            <span class="badge bg-light text-muted border ms-2 small"><?= getModLabel($act->modname) ?></span>
                        </div>

                        <?php if (!empty($act->intro)): ?>
                            <div class="activity-intro-desc"><?= htmlspecialchars($act->intro) ?></div>
                        <?php endif; ?>

                        <!-- Availability Restriction Note -->
                        <?php if ($modRestricted): ?>
                            <div class="moodle-availability-info py-2 px-3 my-2">
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-lock me-1"></i> Prerequisites not met</span>
                                <ul class="mb-0 mt-1 small">
                                    <?php foreach ($modAvail->reasons as $r): ?>
                                        <li><?= htmlspecialchars($r) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- Module Actions -->
                        <div class="d-flex gap-2 mt-2">
                            <?php if ($act->modname === 'url'): ?>
                                <a href="/activity/<?= $act->id ?>/view" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-circle-play me-1"></i> Watch Video
                                </a>
                            <?php elseif ($act->modname === 'quiz'): ?>
                                <a href="/activity/<?= $act->id ?>/view" class="btn btn-sm btn-outline-success">
                                    <i class="fa-solid fa-square-check me-1"></i> Take Quiz
                                </a>
                            <?php elseif ($act->modname === 'scorm'): ?>
                                <a href="/scorm/<?= $act->id ?>/player" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-play me-1"></i> Open SCORM Player
                                </a>
                            <?php elseif ($act->modname === 'h5pactivity'): ?>
                                <a href="/activity/<?= $act->id ?>/view" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-bolt me-1"></i> Open H5P Activity
                                </a>
                            <?php elseif ($act->modname === 'lti'): ?>
                                <a href="/lti/launch/<?= $act->id ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa-solid fa-network-wired me-1"></i> Launch LTI Tool
                                </a>
                            <?php elseif ($act->modname === 'imscp'): ?>
                                <a href="/imscp/<?= $act->id ?>/viewer" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa-solid fa-book-open me-1"></i> View Content Package
                                </a>
                            <?php else: ?>
                                <a href="/activity/<?= $act->id ?>/view" class="btn btn-sm btn-outline-secondary">
                                    Open Activity
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Moodle Completion Column -->
                    <div class="activity-completion-col">
                        <?php if ($act->completion === 1): ?>
                            <!-- Manual Tracking -->
                            <button class="btn-completion-pill <?= $comp['is_complete'] ? 'is-done' : '' ?>"
                                    data-completion-cm-id="<?= $act->id ?>"
                                    title="Click to toggle completion">
                                <?= $comp['is_complete'] ? '<i class="fa-solid fa-check text-success me-1"></i> Done' : 'Mark as done' ?>
                            </button>
                        <?php elseif ($act->completion === 2): ?>
                            <!-- Automatic Tracking -->
                            <?php if ($comp['is_complete']): ?>
                                <span class="btn-completion-pill is-done">
                                    <i class="fa-solid fa-check text-success me-1"></i> Done
                                </span>
                            <?php else: ?>
                                <span class="btn-completion-pill text-muted">
                                    To do
                                </span>
                            <?php endif; ?>

                            <div class="completion-criteria-text">
                                <?php if ($act->completionview): ?>
                                    <div class="<?= $comp['viewed'] ? 'text-success' : '' ?>">
                                        <?= $comp['viewed'] ? '✓' : '○' ?> View
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($act->completiongrade): ?>
                                    <div class="<?= ($comp['state'] === 2) ? 'text-success' : '' ?>">
                                        <?= ($comp['state'] === 2) ? '✓' : '○' ?> Pass grade (≥ <?= $act->passinggrade ?>%)
                                        <?php if ($comp['grade'] !== null): ?>
                                            <span class="badge bg-light text-dark border"><?= $comp['grade'] ?>%</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Child Subsections -->
        <?php if (!empty($sectionNode['subsections'])): ?>
            <?php foreach ($sectionNode['subsections'] as $sub): ?>
                <?php renderSectionBoost($sub, $currentUser, $courseId, $isWeeks); ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php
}
?>

<div id="page-wrapper">
    <!-- 3. COLLAPSIBLE COURSE INDEX DRAWER (LEFT) -->
    <aside class="drawer-course-index" id="course-index-drawer">
        <div class="courseindex-header">
            <span>Course index</span>
            <i class="fa-solid fa-list-check"></i>
        </div>
        <ul class="courseindex-list">
            <?php foreach ($courseData['sections'] as $secNode): ?>
                <?php renderCourseIndexRecursive($secNode); ?>
            <?php endforeach; ?>
        </ul>
    </aside>

    <!-- 4. MAIN REGION CONTENT -->
    <main id="page-content-wrapper">
        <!-- Breadcrumb -->
        <nav class="course-breadcrumb">
            <a href="/">Home</a> / <a href="/">My courses</a> / <span><?= htmlspecialchars($currentCourse->shortname) ?></span>
        </nav>

        <!-- Course Header Card -->
        <div class="course-header-card">
            <span class="course-format-tag">
                <i class="fa-solid fa-layer-group me-1"></i> Format: <?= strtoupper($currentCourse->format) ?>
            </span>
            <h1 class="course-title-h1"><?= htmlspecialchars($currentCourse->fullname) ?></h1>
            <p class="text-muted mb-3"><?= htmlspecialchars($currentCourse->summary) ?></p>

            <!-- Course Progress Bar -->
            <div class="course-completion-progress-bar">
                <div class="d-flex justify-content-between align-items-center mb-1 small">
                    <span class="fw-bold">Course completion progress:</span>
                    <span><strong><?= $courseData['stats']['progress_percent'] ?>%</strong> (<?= $courseData['stats']['completed_activities'] ?>/<?= $courseData['stats']['total_activities'] ?> completed)</span>
                </div>
                <?php $pct = (int)$courseData['stats']['progress_percent']; ?>
                <div class="progress" style="height: 8px;" role="progressbar"
                     aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"
                     aria-label="Course completion: <?= $pct ?>%">
                    <div class="progress-bar bg-success" style="width: <?= $pct ?>%;"></div>
                </div>
            </div>
        </div>

        <!-- Course Format Specific Views -->
        <?php if ($currentCourse->format === 'singleactivity' && !empty($courseData['primary_activity'])): 
            $primAct = $courseData['primary_activity']['activity'];
        ?>
            <div class="card p-3 mb-4">
                <div class="alert alert-info py-2 mb-3">
                    <i class="fa-solid fa-info-circle me-1"></i> <strong>Single Activity Course Format:</strong> Directly displaying the primary interactive package.
                </div>
                <iframe src="/activity/<?= $primAct->id ?>/view" style="width: 100%; height: 600px; border: 1px solid #dee2e6; border-radius: 8px;"></iframe>
            </div>
        <?php elseif ($currentCourse->format === 'social'): ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                            <h5 class="mb-0"><i class="fa-regular fa-comments text-primary me-2"></i> Community Forum Discussions</h5>
                            <button class="btn btn-sm btn-primary" data-social-discussion>+ Add discussion topic</button>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($courseData['social_discussions'] as $post): ?>
                                <div class="list-group-item d-flex gap-3 align-items-start py-3">
                                    <div class="user-avatar-badge" style="width: 38px; height: 38px; flex-shrink: 0;">
                                        <?= strtoupper(substr($post['author'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><a href="#" class="text-decoration-none text-dark fw-bold"><?= htmlspecialchars($post['subject']) ?></a></h6>
                                        <div class="small text-muted">
                                            Started by <strong><?= htmlspecialchars($post['author']) ?></strong> • <?= $post['replies'] ?> replies • <?= $post['last_post'] ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <h5 class="mb-3 text-muted">Course Resources</h5>
                    <?php foreach ($courseData['sections'] as $secNode): ?>
                        <?php renderSectionBoost($secNode, $currentUser, $currentCourse->id, false); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Topics & Weeks Format -->
            <div>
                <?php foreach ($courseData['sections'] as $secNode): ?>
                    <?php renderSectionBoost($secNode, $currentUser, $currentCourse->id, ($currentCourse->format === 'weeks')); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
