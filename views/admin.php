<?php
require __DIR__ . '/layout/header.php';
?>

<div class="container-fluid py-4 px-md-5" id="nexus-admin-spa">
    <!-- Admin Header Banner -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center bg-white p-4 rounded-3 border shadow-sm mb-4">
        <div>
            <span class="badge bg-primary-soft text-primary fw-semibold px-3 py-1 mb-2">
                <i class="fa-solid fa-sliders me-1"></i> Administration
            </span>
            <h1 class="h3 fw-bold mb-1">Mane LMS Administration</h1>
            <p class="text-muted small mb-0">Manage courses, sections, subsections, activities, users, and availability rules.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" data-admin-action="open-course">
                <i class="fa-solid fa-plus"></i> New Course
            </button>
            <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" data-admin-action="refresh-data">
                <i class="fa-solid fa-rotate me-1"></i> Refresh Data
            </button>
        </div>
    </div>

    <!-- Navigation Pills -->
    <ul class="nav admin-nav-pills mb-4 border-bottom pb-2 gap-2" id="adminTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="tab-overview" data-bs-toggle="tab" data-bs-target="#pane-overview" type="button">
                <i class="fa-solid fa-chart-line me-1"></i> Dashboard Overview
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-courses" data-bs-toggle="tab" data-bs-target="#pane-courses" type="button">
                <i class="fa-solid fa-book-bookmark me-1"></i> Courses (<span id="badge-course-count">0</span>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-sections" data-bs-toggle="tab" data-bs-target="#pane-sections" type="button">
                <i class="fa-solid fa-folder-tree me-1"></i> Sections & Subsections (<span id="badge-section-count">0</span>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-activities" data-bs-toggle="tab" data-bs-target="#pane-activities" type="button">
                <i class="fa-solid fa-cubes me-1"></i> Activities & Modules (<span id="badge-activity-count">0</span>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-contentbank" data-bs-toggle="tab" data-bs-target="#pane-contentbank" type="button">
                <i class="fa-solid fa-bolt me-1 text-warning"></i> Content Bank (<span id="badge-contentbank-count">0</span>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-users" data-bs-toggle="tab" data-bs-target="#pane-users" type="button">
                <i class="fa-solid fa-users me-1"></i> Users & Cohorts (<span id="badge-user-count">0</span>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-availability" data-bs-toggle="tab" data-bs-target="#pane-availability" type="button">
                <i class="fa-solid fa-lock me-1"></i> Availability Builder
            </button>
        </li>
    </ul>

    <!-- Tab Content Panes -->
    <div class="tab-content" id="adminTabContent">

        <!-- 1. DASHBOARD OVERVIEW -->
        <div class="tab-pane fade show active" id="pane-overview">
            <div class="row g-4 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="admin-card p-4 d-flex align-items-center gap-3">
                        <div class="stat-icon-wrapper bg-primary-soft">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Total Courses</div>
                            <div class="h3 fw-bold mb-0" id="stat-courses">0</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="admin-card p-4 d-flex align-items-center gap-3">
                        <div class="stat-icon-wrapper bg-info-soft">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Course Sections</div>
                            <div class="h3 fw-bold mb-0" id="stat-sections">0</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="admin-card p-4 d-flex align-items-center gap-3">
                        <div class="stat-icon-wrapper bg-purple-soft">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Active Activities</div>
                            <div class="h3 fw-bold mb-0" id="stat-activities">0</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="admin-card p-4 d-flex align-items-center gap-3">
                        <div class="stat-icon-wrapper bg-success-soft">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Enrolled Personas</div>
                            <div class="h3 fw-bold mb-0" id="stat-users">0</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Action Cards -->
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="admin-card p-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-circle-plus text-primary fs-4"></i>
                            <h5 class="fw-bold mb-0">Quick Course Creation</h5>
                        </div>
                        <p class="text-muted small">Create a new course with customized format (Topics, Weeks, Social, or Single Activity).</p>
                        <button class="btn btn-sm btn-primary w-100 mt-2" data-admin-action="open-course">
                            <i class="fa-solid fa-plus me-1"></i> Add New Course
                        </button>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="admin-card p-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-folder-plus text-info fs-4"></i>
                            <h5 class="fw-bold mb-0">Create Section / Subsection</h5>
                        </div>
                        <p class="text-muted small">Add hierarchical sections or child sub-sections to any active course format.</p>
                        <button class="btn btn-sm btn-info text-white w-100 mt-2" data-admin-action="open-section">
                            <i class="fa-solid fa-plus me-1"></i> Add Section
                        </button>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="admin-card p-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-cube text-warning fs-4"></i>
                            <h5 class="fw-bold mb-0">Add Learning Module</h5>
                        </div>
                        <p class="text-muted small">Instantiate SCORM, H5P, Quiz, LTI 1.3, or Page activities into sections.</p>
                        <button class="btn btn-sm btn-warning text-dark w-100 mt-2" data-open-activity>
                            <i class="fa-solid fa-plus me-1"></i> Add Activity
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. COURSES MANAGEMENT -->
        <div class="tab-pane fade" id="pane-courses">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-book text-primary me-2"></i> All Registered Courses</h5>
                    <button class="btn btn-sm btn-primary" data-admin-action="open-course">
                        <i class="fa-solid fa-plus me-1"></i> New Course
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nexus" id="table-courses">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Course Title</th>
                                <th>Shortname</th>
                                <th>Format</th>
                                <th>Completion</th>
                                <th>Share link</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-courses">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Loading courses...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. SECTIONS MANAGEMENT -->
        <div class="tab-pane fade" id="pane-sections">
            <div class="admin-card p-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-folder-tree text-info me-2"></i> Course Sections & Hierarchical Subsections</h5>
                    <div class="d-flex gap-2">
                        <select id="filter-section-course" class="form-select form-select-sm" data-admin-change="filter-sections">
                            <option value="0">All Courses</option>
                        </select>
                        <button class="btn btn-sm btn-info text-white text-nowrap" data-admin-action="open-section">
                            <i class="fa-solid fa-plus me-1"></i> Add Section
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nexus">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Course</th>
                                <th>Section Num</th>
                                <th>Title</th>
                                <th>Type / Level</th>
                                <th>Availability Rule</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-sections">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Loading sections...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. ACTIVITIES MANAGEMENT -->
        <div class="tab-pane fade" id="pane-activities">
            <div class="admin-card p-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-cubes text-warning me-2"></i> Course Activities & Content Modules</h5>
                    <div class="d-flex gap-2">
                        <select id="filter-activity-course" class="form-select form-select-sm" data-admin-change="filter-activities">
                            <option value="0">All Courses</option>
                        </select>
                        <button class="btn btn-sm btn-warning text-dark text-nowrap" data-open-activity>
                            <i class="fa-solid fa-plus me-1"></i> Add Activity
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nexus">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Activity Name</th>
                                <th>Module Type</th>
                                <th>Completion Rule</th>
                                <th>Passing Grade</th>
                                <th>Availability Rule</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-activities">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Loading activities...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 5. CONTENT BANK MANAGEMENT (Admin UI) -->
        <div class="tab-pane fade" id="pane-contentbank">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-1"><i class="fa-solid fa-bolt text-warning me-2"></i> Content Bank Repository</h5>
                        <p class="text-muted small mb-0">Centralized H5P package management for course creators and administrators.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-warning text-dark" data-admin-action="open-content-bank">
                            <i class="fa-solid fa-plus me-1"></i> Add H5P Item
                        </button>
                        <a href="/contentbank" target="_blank" class="btn btn-sm btn-outline-warning">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Repository View
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nexus">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Type / Plugin</th>
                                <th>Version</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-contentbank">
                            <tr><td colspan="6" class="text-center py-4 text-muted">Loading Content Bank items...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 6. USERS MANAGEMENT -->
        <div class="tab-pane fade" id="pane-users">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-users text-success me-2"></i> Users & Cohorts</h5>
                    <button class="btn btn-sm btn-success" data-admin-action="open-user">
                        <i class="fa-solid fa-user-plus me-1"></i> Add User
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nexus">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Cohort IDs</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-users">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Loading users...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 6. AVAILABILITY REFERENCE -->
        <div class="tab-pane fade" id="pane-availability">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-lock text-primary me-2"></i> Access Conditions Reference</h5>
                <p class="text-muted small mb-4">Conditions control who can see a section or activity. Add them directly inside the section or activity form. All conditions must be met (AND logic).</p>
                <div class="row g-3">
                    <?php foreach ([
                        ['fa-check-circle', 'text-success', 'Must complete activity', 'Unlocks once the student has completed a specific activity (viewed, passed, or manually marked).'],
                        ['fa-star-half-stroke', 'text-warning', 'Minimum score on activity', 'Requires a minimum percentage grade on a quiz or graded activity before this becomes visible.'],
                        ['fa-calendar-day', 'text-info', 'Available from date', 'Hides the content until a specific date — useful for weekly release schedules.'],
                        ['fa-users', 'text-primary', 'Cohort membership', 'Only students who belong to a specific cohort can see this content.'],
                        ['fa-building', 'text-secondary', 'Department equals', 'Restricts visibility to students whose department profile field matches a given value.'],
                    ] as [$icon, $color, $title, $desc]): ?>
                        <div class="col-md-6">
                            <div class="d-flex gap-3 p-3 border rounded-3">
                                <div class="flex-shrink-0 pt-1">
                                    <i class="fa-solid <?= $icon ?> <?= $color ?> fa-lg"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold small"><?= $title ?></div>
                                    <div class="text-muted" style="font-size:.8rem"><?= $desc ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>


    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container" style="z-index:9999"></div>

<!-- ================= MODALS ================= -->

<!-- Course Modal -->
<div class="modal fade" id="modalCourse" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="course-editor-form">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCourseTitle">Add New Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="course-id" value="0">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Course Full Name</label>
                    <input type="text" id="course-fullname" class="form-control" required placeholder="e.g. Artificial Intelligence & Machine Learning">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Short Name / Code</label>
                    <input type="text" id="course-shortname" class="form-control" required placeholder="e.g. CS601">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Format</label>
                    <select id="course-format" class="form-select">
                        <option value="topics">Topics Format</option>
                        <option value="weeks">Weekly Format</option>
                        <option value="social">Social Forum Format</option>
                        <option value="singleactivity">Single Activity Format</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Summary / Description</label>
                    <textarea id="course-summary" class="form-control" rows="3"></textarea>
                </div>
                <div class="border rounded-3 p-3 bg-light">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="course-public-access" data-admin-change="public-access">
                        <label class="form-check-label fw-semibold" for="course-public-access">Enable public share link</label>
                    </div>
                    <p class="small text-muted mb-2">Anyone with this private link can view the course without signing in. Progress is not saved.</p>
                    <div id="course-public-link-controls" hidden>
                        <label class="form-label small fw-semibold" for="course-public-url">Share URL</label>
                        <div class="input-group input-group-sm">
                            <input id="course-public-url" class="form-control" readonly>
                            <button class="btn btn-outline-secondary" type="button" data-admin-action="copy-share-link">Copy</button>
                        </div>
                        <div class="d-flex gap-2 mt-2">
                            <button class="btn btn-sm btn-outline-warning" type="button" data-admin-action="change-public-access" data-public-access-action="rotate">Rotate link</button>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-admin-action="change-public-access" data-public-access-action="disable">Disable link</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Course</button>
            </div>
        </form>
    </div>
</div>

<!-- Section Modal -->
<div class="modal fade" id="modalSection" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="section-editor-form">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalSectionTitle">Add Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="section-id" value="0">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Target Course</label>
                    <select id="section-course-id" class="form-select" required></select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Section Name</label>
                    <input type="text" id="section-name" class="form-control" required placeholder="e.g. Module 3: Microservice Architecture">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Parent Section (For Subsections)</label>
                    <select id="section-parent-id" class="form-select">
                        <option value="">None (Top-Level Section)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Summary</label>
                    <textarea id="section-summary" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Access Conditions
                        <span class="text-muted fw-normal small ms-1">— who can see this section</span>
                    </label>
                    <div id="section-conditions-list" class="mb-2"></div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-sm-4">
                                <label class="form-label small mb-1 fw-semibold">Condition type</label>
                                <select id="section-cond-type" class="form-select form-select-sm" data-admin-change="condition-type" data-condition-prefix="section">
                                    <option value="">— Choose —</option>
                                    <option value="completion">Must complete activity</option>
                                    <option value="grade">Minimum score on activity</option>
                                    <option value="date">Available from date</option>
                                    <option value="cohort">Cohort membership</option>
                                    <option value="profile">Department equals</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-5" id="section-cond-fields"></div>
                            <div class="col-12 col-sm-3">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" data-admin-action="add-condition" data-condition-prefix="section">
                                    <i class="fa-solid fa-plus me-1"></i> Add
                                </button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="section-availability">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-info text-white">Save Section</button>
            </div>
        </form>
    </div>
</div>

<!-- Activity Modal -->
<div class="modal fade" id="modalActivity" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="activity-editor-form">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalActivityTitle">Add Activity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="activity-id" value="0">
                <input type="hidden" id="activity-request-key" value="">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Activity Title</label>
                    <input type="text" id="activity-name" class="form-control" required placeholder="e.g. Distributed Systems Lab Quiz">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Target Section</label>
                    <select id="activity-section-id" class="form-select" required></select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Module Type</label>
                    <select id="activity-modname" class="form-select">
                        <option value="url">YouTube / URL Embed</option>
                        <option value="quiz">Mastery Quiz</option>
                        <option value="page">Page Document</option>
                        <option value="resource">Video / File Resource</option>
                        <option value="scorm">SCORM Package (1.2/2004)</option>
                        <option value="h5pactivity">H5P Interactive Package</option>
                        <option value="lti">LTI 1.3 Tool Launch</option>
                        <option value="imscp">IMS Content Package</option>
                    </select>
                </div>
                <div class="mb-3" id="youtube-url-group">
                    <label class="form-label fw-semibold">YouTube URL</label>
                    <input type="url" id="activity-youtube-url" class="form-control" placeholder="https://youtube.com/watch?v=... or embed URL">
                    <div class="form-text" id="activity-youtube-feedback"></div>
                </div>

                <div class="mb-3" id="page-content-group" style="display:none">
                    <label class="form-label fw-semibold">Page Content <span class="text-muted fw-normal small">(HTML allowed)</span></label>
                    <textarea id="activity-page-content" class="form-control font-monospace" rows="5" placeholder="<p>Enter your page content here…</p>"></textarea>
                </div>

                <div class="mb-3" id="resource-group" style="display:none">
                    <label class="form-label fw-semibold">Resource Type</label>
                    <div class="d-flex gap-3 mb-2">
                        <div class="form-check"><input class="form-check-input" type="radio" name="res-type-radio" id="res-type-youtube" value="youtube" checked data-admin-change="resource-type"><label class="form-check-label" for="res-type-youtube">YouTube</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="res-type-radio" id="res-type-url" value="url" data-admin-change="resource-type"><label class="form-check-label" for="res-type-url">External URL</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="res-type-radio" id="res-type-content" value="content" data-admin-change="resource-type"><label class="form-check-label" for="res-type-content">HTML Content</label></div>
                    </div>
                    <div id="res-youtube-field"><input type="url" id="activity-resource-youtube" class="form-control" placeholder="https://youtube.com/watch?v=..."></div>
                    <div id="res-url-field" style="display:none"><input type="url" id="activity-resource-url" class="form-control" placeholder="https://example.com/resource.pdf"></div>
                    <div id="res-content-field" style="display:none"><textarea id="activity-resource-content" class="form-control font-monospace" rows="3" placeholder="<p>Resource HTML content…</p>"></textarea></div>
                </div>

                <div class="mb-3" id="h5p-group" style="display:none">
                    <label class="form-label fw-semibold">H5P Content Item</label>
                    <select id="activity-h5p-content-id" class="form-select">
                        <option value="">— Select H5P item from Content Bank —</option>
                    </select>
                    <div class="form-text">Select an H5P item from the Content Bank.</div>
                </div>

                <div class="mb-3" id="scorm-group" style="display:none">
                    <label class="form-label fw-semibold">SCORM Entry URL <span class="text-muted fw-normal small">(optional)</span></label>
                    <input type="url" id="activity-scorm-launch-url" class="form-control" placeholder="https://cdn.example.com/scorm/index.html">
                    <div class="form-text">External URL to the SCO entry point. Leave blank to use the built-in simulated player.</div>
                </div>

                <div id="lti-group" style="display:none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tool Launch URL</label>
                        <input type="url" id="activity-lti-launch-url" class="form-control" placeholder="https://tool.example.com/lti/launch">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Client ID</label>
                        <input type="text" id="activity-lti-client-id" class="form-control" placeholder="client-sandbox-7890">
                        <div class="form-text">LTI 1.3 Client ID registered with this platform.</div>
                    </div>
                </div>

                <div class="mb-3" id="imscp-group" style="display:none">
                    <label class="form-label fw-semibold">Chapters</label>
                    <div id="imscp-chapters-list" class="mb-2"></div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-admin-action="add-imscp-chapter">
                        <i class="fa-solid fa-plus me-1"></i> Add Chapter
                    </button>
                </div>

                <div class="mb-3" id="quiz-group" style="display:none">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Time limit</label>
                            <div class="input-group input-group-sm">
                                <input type="number" id="activity-quiz-time-limit" class="form-control" min="0" placeholder="0 = unlimited">
                                <span class="input-group-text">min</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Max attempts</label>
                            <input type="number" id="activity-quiz-max-attempts" class="form-control form-control-sm" min="0" placeholder="0 = unlimited">
                        </div>
                    </div>
                    <label class="form-label fw-semibold">Questions</label>
                    <details class="border rounded-3 p-3 mb-3">
                        <summary class="fw-semibold">Bulk import questions</summary>
                        <p class="small text-muted mt-2" id="quiz-import-help">Upload UTF-8 CSV or JSON, up to 1 MB and 500 questions. Each question needs 2–10 options and one correct answer. CSV answer numbers start at 1; JSON answer indexes start at 0. Blank trailing CSV options are allowed.</p>
                        <p class="small"><a href="/templates/quiz-import.csv" download>Download CSV template</a> &middot; <a href="/templates/quiz-import.json" download>Download JSON template</a></p>
                        <label for="quiz-import-file" class="form-label small">Question file</label>
                        <input id="quiz-import-file" type="file" accept=".csv,.json" class="form-control form-control-sm" aria-describedby="quiz-import-help">
                        <button type="button" id="quiz-import-preview-button" class="btn btn-outline-primary btn-sm mt-2">Validate and preview</button>
                        <p id="quiz-import-status" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
                        <div id="quiz-import-preview" class="mt-2" hidden>
                            <div id="quiz-import-preview-list" class="overflow-auto border rounded p-2" style="max-height:240px"></div>
                            <p class="small text-muted mt-2">These questions will be appended to the editor. Save the activity to keep them.</p>
                            <button type="button" id="quiz-import-apply" class="btn btn-primary btn-sm">Add questions to quiz</button>
                            <button type="button" id="quiz-import-cancel" class="btn btn-outline-secondary btn-sm">Discard preview</button>
                        </div>
                    </details>
                    <div id="quiz-questions-list" class="mb-2"></div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="quiz-add-question">
                        <i class="fa-solid fa-plus me-1"></i> Add Question
                    </button>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Description / Intro</label>
                    <textarea id="activity-intro" class="form-control" rows="2" placeholder="Brief description shown to learners…"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Completion tracking</label>
                    <select id="activity-completion" class="form-select" data-admin-change="completion">
                        <option value="0">None — not tracked</option>
                        <option value="1" selected>Manual — student marks done</option>
                        <option value="2">Automatic — based on criteria</option>
                    </select>
                </div>
                <div id="completion-criteria-group" style="display:none" class="border rounded-3 p-3 mb-3 bg-light">
                    <p class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing:.04em">Automatic criteria</p>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="activity-completionview">
                        <label class="form-check-label fw-semibold" for="activity-completionview">
                            Complete when viewed
                            <span class="text-muted fw-normal small ms-1">— triggers on page open</span>
                        </label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="activity-completiongrade" data-admin-change="completion">
                        <label class="form-check-label fw-semibold" for="activity-completiongrade">
                            Require a passing grade
                            <span class="text-muted fw-normal small ms-1">— for quiz, H5P, LTI activities</span>
                        </label>
                    </div>
                    <div id="passing-grade-row" style="display:none" class="mt-2 ms-4" style="max-width:200px">
                        <label class="form-label fw-semibold small">Passing grade</label>
                        <div class="input-group input-group-sm" style="max-width:160px">
                            <input type="number" step="1" min="0" max="100" id="activity-passinggrade" class="form-control" value="70">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Access Conditions
                        <span class="text-muted fw-normal small ms-1">— who can see this activity</span>
                    </label>
                    <div id="activity-conditions-list" class="mb-2"></div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-sm-4">
                                <label class="form-label small mb-1 fw-semibold">Condition type</label>
                                <select id="activity-cond-type" class="form-select form-select-sm" data-admin-change="condition-type" data-condition-prefix="activity">
                                    <option value="">— Choose —</option>
                                    <option value="completion">Must complete activity</option>
                                    <option value="grade">Minimum score on activity</option>
                                    <option value="date">Available from date</option>
                                    <option value="cohort">Cohort membership</option>
                                    <option value="profile">Department equals</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-5" id="activity-cond-fields"></div>
                            <div class="col-12 col-sm-3">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" data-admin-action="add-condition" data-condition-prefix="activity">
                                    <i class="fa-solid fa-plus me-1"></i> Add
                                </button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="activity-availability">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning text-dark" id="activity-save-button">Save Activity</button>
            </div>
        </form>
    </div>
</div>

<!-- Content Bank Modal -->
<div class="modal fade" id="modalContentBank" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="content-bank-editor-form">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCBTitle">Add H5P Content Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cb-id" value="0">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Title</label>
                    <input type="text" id="cb-name" class="form-control" required placeholder="e.g. Product Safety Flashcards">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">H5P Type</label>
                    <select id="cb-plugin" class="form-select" data-admin-change="h5p-type">
                        <option value="H5P.Flashcards">Flashcards</option>
                        <option value="H5P.InteractiveVideo">Interactive Video</option>
                        <option value="H5P.BranchingScenario">Branching Scenario</option>
                    </select>
                </div>

                <!-- Flashcards builder -->
                <div id="cb-flashcards-group">
                    <label class="form-label fw-semibold">Cards</label>
                    <div id="cb-cards-list" class="mb-2"></div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-admin-action="add-flashcard">
                        <i class="fa-solid fa-plus me-1"></i> Add Card
                    </button>
                </div>

                <!-- Interactive Video builder -->
                <div id="cb-video-group" style="display:none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Video URL</label>
                        <input type="url" id="cb-video-url" class="form-control" placeholder="https://example.com/video.mp4">
                        <div class="form-text">Direct video file URL or YouTube embed URL.</div>
                    </div>
                    <label class="form-label fw-semibold">Checkpoints</label>
                    <div id="cb-checkpoints-list" class="mb-2"></div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-admin-action="add-video-checkpoint">
                        <i class="fa-solid fa-plus me-1"></i> Add Checkpoint
                    </button>
                </div>

                <!-- Branching Scenario builder -->
                <div id="cb-branching-group" style="display:none">
                    <div class="alert alert-light border small mb-3 py-2">
                        Each node needs a unique <strong>ID</strong>. The first node must have id <code>start</code>. Each choice points to another node by its ID. Leave choices empty to end the scenario.
                    </div>
                    <label class="form-label fw-semibold">Nodes</label>
                    <div id="cb-nodes-list" class="mb-2"></div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-admin-action="add-branching-node">
                        <i class="fa-solid fa-plus me-1"></i> Add Node
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning text-dark">Save Content Item</button>
            </div>
        </form>
    </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="modalUser" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="user-editor-form">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalUserTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="user-id" value="0">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text" id="user-username" class="form-control" required placeholder="e.g. john.doe">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name</label>
                    <input type="text" id="user-fullname" class="form-control" required placeholder="e.g. John Doe">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" id="user-email" class="form-control" required placeholder="john@university.edu">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Department</label>
                    <input type="text" id="user-department" class="form-control" placeholder="Computer Science">
                </div>
                <div class="alert alert-info py-2 small mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    New users are created with the default password <code>password</code>. Ask them to change it after first login.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Save User</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Middleware\SecurityHeadersMiddleware::getNonce() ?>">
let state = { courses: [], sections: [], activities: [], contentbank: [], users: [], cohorts: [] };
const conditionState = { section: [], activity: [] };
const conditionRoots = { section: { op: '&' }, activity: { op: '&' } };

document.addEventListener('DOMContentLoaded', () => {
    loadAllAdminData();
    renderConditions('section');
    renderConditions('activity');
    togglePassingGrade();
    onModtypeChange();

    document.getElementById('course-editor-form')?.addEventListener('submit', saveCourse);
    document.getElementById('section-editor-form')?.addEventListener('submit', saveSection);
    document.getElementById('content-bank-editor-form')?.addEventListener('submit', saveContentBankItem);
    document.getElementById('user-editor-form')?.addEventListener('submit', saveUser);
});

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-admin-action]');
    if (!trigger) return;

    const index = Number(trigger.dataset.index);
    const action = trigger.dataset.adminAction;
    const actions = {
        'open-course': () => openCourseModal(),
        'refresh-data': () => loadAllAdminData(),
        'open-section': () => openSectionModal(),
        'open-content-bank': () => openContentBankModal(),
        'open-user': () => openUserModal(),
        'copy-share-link': () => copyPublicShareLink(),
        'change-public-access': () => changePublicAccess(trigger.dataset.publicAccessAction),
        'add-condition': () => addCondition(trigger.dataset.conditionPrefix),
        'remove-condition': () => removeCondition(trigger.dataset.conditionPrefix, index),
        'add-imscp-chapter': () => addImscpChapter(),
        'remove-imscp-chapter': () => removeImscpChapter(index),
        'add-flashcard': () => addFlashcard(),
        'remove-flashcard': () => removeCbCard(index),
        'add-video-checkpoint': () => addVideoCheckpoint(),
        'remove-video-checkpoint': () => removeCbCheckpoint(index),
        'add-video-option': () => addCbCpOpt(index),
        'remove-video-option': () => removeCbCpOpt(index, Number(trigger.dataset.optionIndex)),
        'add-branching-node': () => addBranchingNode(),
        'remove-branching-node': () => removeBranchingNode(index),
        'add-node-choice': () => addNodeChoice(index),
        'remove-node-choice': () => removeNodeChoice(index, Number(trigger.dataset.choiceIndex)),
        'edit-content-bank': () => editContentBankItem(Number(trigger.dataset.id)),
        'delete-content-bank': () => deleteContentBankItem(Number(trigger.dataset.id)),
        'edit-course': () => editCourse(Number(trigger.dataset.id)),
        'edit-section': () => editSection(Number(trigger.dataset.id)),
        'delete': () => confirmDelete(trigger, trigger.dataset.kind, Number(trigger.dataset.id))
    };

    actions[action]?.();
});

document.addEventListener('change', event => {
    const action = event.target.dataset.adminChange;
    const actions = {
        'filter-sections': () => renderSectionsTable(),
        'filter-activities': () => renderActivitiesTable(),
        'public-access': () => refreshPublicShareControls(),
        'condition-type': () => updateConditionFields(event.target.dataset.conditionPrefix),
        'resource-type': () => onResourceTypeChange(),
        'completion': () => onCompletionChange(),
        'h5p-type': () => onH5PTypeChange()
    };

    actions[action]?.();
});

function getCsrfHeader() {
    return {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF_TOKEN || ''
    };
}

// ── Toast Notifications ──────────────────────────────────────
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const id = 'toast-' + Date.now();
    const icon = type === 'success'
        ? '<i class="fa-solid fa-check-circle text-success me-2"></i>'
        : '<i class="fa-solid fa-circle-exclamation text-danger me-2"></i>';
    container.insertAdjacentHTML('beforeend', `
        <div id="${id}" class="toast align-items-center border shadow-sm" role="alert">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center">${icon}${escapeHtml(message)}</div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>`);
    const el = document.getElementById(id);
    new bootstrap.Toast(el, { delay: 4000 }).show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
}

// ── Condition Builder ─────────────────────────────────────────
function activityOptions(gradeOnly = false) {
    return state.activities
        .filter(a => parseInt(a.completion) > 0 && (!gradeOnly || parseInt(a.completiongrade) === 1))
        .map(a => `<option value="${a.id}">${escapeHtml(a.name)}</option>`).join('');
}
function cohortOptions() {
    return state.cohorts.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
}

function updateConditionFields(prefix) {
    const type = document.getElementById(`${prefix}-cond-type`).value;
    const fields = document.getElementById(`${prefix}-cond-fields`);
    if (type === 'completion') {
        fields.innerHTML = `<label class="form-label small mb-1 fw-semibold">Activity</label>
            <select id="${prefix}-cond-cm" class="form-select form-select-sm">${activityOptions()}</select>`;
    } else if (type === 'grade') {
        fields.innerHTML = `<label class="form-label small mb-1 fw-semibold">Activity &amp; minimum score</label>
            <div class="d-flex gap-2">
                <select id="${prefix}-cond-cm" class="form-select form-select-sm">${activityOptions(true)}</select>
                <div class="input-group input-group-sm" style="width:110px;flex-shrink:0">
                    <input type="number" id="${prefix}-cond-min" class="form-control" placeholder="70" min="0" max="100" value="70">
                    <span class="input-group-text">%</span>
                </div>
            </div>`;
    } else if (type === 'date') {
        fields.innerHTML = `<label class="form-label small mb-1 fw-semibold">Available from</label>
            <input type="date" id="${prefix}-cond-date" class="form-control form-control-sm">`;
    } else if (type === 'cohort') {
        fields.innerHTML = `<label class="form-label small mb-1 fw-semibold">Cohort</label>
            <select id="${prefix}-cond-cohort" class="form-select form-select-sm">${cohortOptions()}</select>`;
    } else if (type === 'profile') {
        fields.innerHTML = `<label class="form-label small mb-1 fw-semibold">Department equals</label>
            <input type="text" id="${prefix}-cond-dept" class="form-control form-control-sm" placeholder="e.g. Computer Science">`;
    } else {
        fields.innerHTML = '';
    }
}

function addCondition(prefix) {
    const type = document.getElementById(`${prefix}-cond-type`).value;
    if (!type) { showToast('Please choose a condition type first.', 'error'); return; }

    let label, condition;
    if (type === 'completion') {
        const cm = document.getElementById(`${prefix}-cond-cm`);
        if (!cm || !cm.value) { showToast('No activities available to pick from.', 'error'); return; }
        const act = state.activities.find(a => parseInt(a.id) === parseInt(cm.value));
        label = `Must complete: ${act?.name || 'Activity #' + cm.value}`;
        condition = { type: 'completion', cm: parseInt(cm.value), e: 1 };
    } else if (type === 'grade') {
        const cm = document.getElementById(`${prefix}-cond-cm`);
        const minEl = document.getElementById(`${prefix}-cond-min`);
        if (!cm || !cm.value) { showToast('No activities available to pick from.', 'error'); return; }
        const min = parseFloat(minEl?.value || 70);
        const act = state.activities.find(a => parseInt(a.id) === parseInt(cm.value));
        label = `Score ≥ ${min}% on: ${act?.name || 'Activity #' + cm.value}`;
        condition = { type: 'grade', cm: parseInt(cm.value), min };
    } else if (type === 'date') {
        const d = document.getElementById(`${prefix}-cond-date`)?.value;
        if (!d) { showToast('Please pick a date.', 'error'); return; }
        label = `Available from: ${new Date(d).toLocaleDateString(undefined, { dateStyle: 'medium' })}`;
        condition = { type: 'date', d: '>=', t: Math.floor(new Date(d).getTime() / 1000) };
    } else if (type === 'cohort') {
        const el = document.getElementById(`${prefix}-cond-cohort`);
        if (!el || !el.value) { showToast('No cohorts available.', 'error'); return; }
        const cohort = state.cohorts.find(c => parseInt(c.id) === parseInt(el.value));
        label = `Cohort: ${cohort?.name || el.value}`;
        condition = { type: 'cohort', id: parseInt(el.value) };
    } else if (type === 'profile') {
        const dept = document.getElementById(`${prefix}-cond-dept`)?.value?.trim();
        if (!dept) { showToast('Please enter a department name.', 'error'); return; }
        label = `Department: ${dept}`;
        condition = { type: 'profile', sf: 'department', op: 'isequalto', v: dept };
    }

    conditionState[prefix].push({ label, condition, show: true });
    renderConditions(prefix);
    serializeConditions(prefix);
    document.getElementById(`${prefix}-cond-type`).value = '';
    document.getElementById(`${prefix}-cond-fields`).innerHTML = '';
}

function removeCondition(prefix, index) {
    conditionState[prefix].splice(index, 1);
    renderConditions(prefix);
    serializeConditions(prefix);
}

function renderConditions(prefix) {
    const list = document.getElementById(`${prefix}-conditions-list`);
    if (!list) return;
    if (!conditionState[prefix] || conditionState[prefix].length === 0) {
        list.innerHTML = '<p class="text-muted small fst-italic mb-0">No conditions set — visible to all enrolled students.</p>';
        return;
    }
    list.innerHTML = conditionState[prefix].map((c, i) => `
        <span class="badge bg-white text-dark border d-inline-flex align-items-center gap-2 fw-normal px-3 py-2 me-1 mb-1 rounded-pill shadow-sm">
            <i class="fa-solid fa-lock text-warning" style="font-size:.7rem"></i>
            ${escapeHtml(c.label)}
            <button type="button" data-admin-action="remove-condition" data-condition-prefix="${prefix}" data-index="${i}"
                style="background:none;border:none;padding:0;line-height:1;cursor:pointer;font-size:.85rem;opacity:.5"
                title="Remove condition">✕</button>
        </span>`).join('');
}

function serializeConditions(prefix) {
    const input = document.getElementById(`${prefix}-availability`);
    if (!input) return;
    const conds = conditionState[prefix];
    if (!conds.length) {
        input.value = '';
        return;
    }
    input.value = JSON.stringify({
        ...conditionRoots[prefix],
        op: conditionRoots[prefix]?.op || '&',
        c: conds.map(c => c.condition),
        showc: conds.map(c => c.show !== false)
    });
}

function loadConditions(prefix, jsonStr) {
    conditionState[prefix] = [];
    conditionRoots[prefix] = { op: '&' };
    if (jsonStr) {
        try {
            const parsed = JSON.parse(jsonStr);
            conditionRoots[prefix] = parsed && typeof parsed === 'object' ? { ...parsed } : { op: '&' };
            delete conditionRoots[prefix].c;
            delete conditionRoots[prefix].showc;
            (parsed.c || []).forEach((c, index) => {
                let label = 'Condition';
                if (c.type === 'completion') {
                    const act = state.activities.find(a => parseInt(a.id) === parseInt(c.cm));
                    label = `Must complete: ${act?.name || 'Activity #' + c.cm}`;
                } else if (c.type === 'grade') {
                    const act = state.activities.find(a => parseInt(a.id) === parseInt(c.cm));
                    label = `Score ≥ ${c.min}% on: ${act?.name || 'Activity #' + c.cm}`;
                } else if (c.type === 'date') {
                    label = `Available from: ${new Date(c.t * 1000).toLocaleDateString(undefined, { dateStyle: 'medium' })}`;
                } else if (c.type === 'cohort') {
                    const cohort = state.cohorts.find(co => parseInt(co.id) === parseInt(c.id));
                    label = `Cohort: ${cohort?.name || 'Cohort #' + c.id}`;
                } else if (c.type === 'profile') {
                    label = `Department: ${c.v}`;
                }
                conditionState[prefix].push({ label, condition: c, show: parsed.showc?.[index] !== false });
            });
        } catch(e) {}
    }
    renderConditions(prefix);
    const input = document.getElementById(`${prefix}-availability`);
    if (input) input.value = jsonStr || '';
}

// ── Completion criteria visibility ───────────────────────────
function onCompletionChange() {
    const mode = document.getElementById('activity-completion')?.value;
    const criteriaGroup = document.getElementById('completion-criteria-group');
    if (criteriaGroup) criteriaGroup.style.display = mode === '2' ? '' : 'none';
    const gradeChecked = document.getElementById('activity-completiongrade')?.checked;
    const gradeRow = document.getElementById('passing-grade-row');
    if (gradeRow) gradeRow.style.display = (mode === '2' && gradeChecked) ? '' : 'none';
}

function togglePassingGrade() { onCompletionChange(); }

// ── Module-type-specific fields ────────────────────────────────
const MOD_GROUPS = {
    url: 'youtube-url-group',
    page: 'page-content-group',
    resource: 'resource-group',
    h5pactivity: 'h5p-group',
    scorm: 'scorm-group',
    lti: 'lti-group',
    imscp: 'imscp-group',
    quiz: 'quiz-group'
};

function onModtypeChange(applyDefaults = false) {
    const mod = document.getElementById('activity-modname')?.value;
    Object.values(MOD_GROUPS).forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
    if (MOD_GROUPS[mod]) {
        const el = document.getElementById(MOD_GROUPS[mod]);
        if (el) el.style.display = '';
    }
    if (mod === 'h5pactivity') populateH5PSelect();
    // Auto-suggest completion defaults per module type
    if (applyDefaults) {
        const compSel = document.getElementById('activity-completion');
        const viewCheck = document.getElementById('activity-completionview');
        const gradeCheck = document.getElementById('activity-completiongrade');
        if (mod === 'quiz' || mod === 'lti') {
            if (compSel) compSel.value = '2';
            if (viewCheck) viewCheck.checked = false;
            if (gradeCheck) gradeCheck.checked = true;
        } else if (mod === 'h5pactivity' || mod === 'scorm') {
            if (compSel) compSel.value = '2';
            if (viewCheck) viewCheck.checked = true;
            if (gradeCheck) gradeCheck.checked = true;
        } else {
            if (compSel) compSel.value = '2';
            if (viewCheck) viewCheck.checked = true;
            if (gradeCheck) gradeCheck.checked = false;
        }
    }
    onCompletionChange();
}

function populateH5PSelect(selectedId) {
    const sel = document.getElementById('activity-h5p-content-id');
    if (!sel) return;
    const items = (state.contentbank || []).filter(cb => cb.contenttype_plugin && cb.contenttype_plugin.startsWith('h5p'));
    sel.innerHTML = '<option value="">— Select H5P item from Content Bank —</option>' +
        items.map(cb => `<option value="${cb.id}"${parseInt(cb.id) === parseInt(selectedId) ? ' selected' : ''}>${escapeHtml(cb.name)}</option>`).join('');
}

function onResourceTypeChange() {
    const val = document.querySelector('input[name="res-type-radio"]:checked')?.value || 'youtube';
    document.getElementById('res-youtube-field').style.display = val === 'youtube' ? '' : 'none';
    document.getElementById('res-url-field').style.display = val === 'url' ? '' : 'none';
    document.getElementById('res-content-field').style.display = val === 'content' ? '' : 'none';
}

let quizQuestionCount = 0;
function addQuizQuestion(q) {
    quizQuestionCount++;
    const qi = quizQuestionCount;
    const text = q?.q || '';
    const opts = (q?.opts && q.opts.length >= 2) ? q.opts : ['', ''];
    const correct = q?.a ?? q?.correct ?? 0;
    const div = document.createElement('div');
    div.className = 'border rounded-3 p-3 mb-2 bg-light';
    div.id = `quiz-q-${qi}`;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">Question ${qi}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-quiz-remove="${qi}" aria-label="Remove question"><i class="fa-solid fa-times"></i></button>
        </div>
        <textarea id="quiz-q-text-${qi}" class="form-control form-control-sm mb-2" rows="2" placeholder="Question text…" aria-label="Question ${qi} text"></textarea>
        <div id="quiz-opts-${qi}">
            ${opts.map((o, oi) => quizOptionHtml(qi, oi, oi === correct)).join('')}
        </div>
        <button type="button" class="btn btn-sm btn-link p-0 mt-1 text-decoration-none" data-quiz-add-option="${qi}"><i class="fa-solid fa-plus me-1"></i>Add option</button>
    `;
    div.querySelector(`#quiz-q-text-${qi}`).value = text;
    opts.forEach((option, oi) => { div.querySelector(`#quiz-q-${qi}-opt-text-${oi}`).value = option; });
    document.getElementById('quiz-questions-list').appendChild(div);
}
function quizOptionHtml(qi, oi, isCorrect) {
    return `<div class="d-flex gap-2 align-items-start mb-1" id="quiz-q-${qi}-opt-${oi}">
        <input class="form-check-input mt-2 flex-shrink-0" type="radio" name="quiz-correct-${qi}" value="${oi}" ${isCorrect ? 'checked' : ''} title="Mark as correct answer" aria-label="Mark option ${oi + 1} as correct">
        <textarea rows="2" class="form-control form-control-sm" id="quiz-q-${qi}-opt-text-${oi}" placeholder="Option ${oi + 1}" aria-label="Question ${qi}, option ${oi + 1}"></textarea>
        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" data-quiz-remove-option="${qi},${oi}" aria-label="Remove option"><i class="fa-solid fa-times"></i></button>
    </div>`;
}
function addQuizOption(qi) {
    const container = document.getElementById(`quiz-opts-${qi}`);
    if (!container) return;
    const oi = Math.max(-1, ...Array.from(container.querySelectorAll('input[type="radio"]'), input => Number(input.value))) + 1;
    container.insertAdjacentHTML('beforeend', quizOptionHtml(qi, oi, false));
}
function removeQuizOption(qi, oi) { document.getElementById(`quiz-q-${qi}-opt-${oi}`)?.remove(); }
function removeQuizQuestion(qi) { document.getElementById(`quiz-q-${qi}`)?.remove(); }
function collectQuizData() {
    const questions = [];
    document.querySelectorAll('#quiz-questions-list > div[id^="quiz-q-"]').forEach(qDiv => {
        const qi = qDiv.id.replace('quiz-q-', '');
        const text = document.getElementById(`quiz-q-text-${qi}`)?.value?.trim() || '';
        const opts = [];
        qDiv.querySelectorAll(`[id^="quiz-q-${qi}-opt-text-"]`).forEach(inp => opts.push(inp.value.trim()));
        const correctRadio = qDiv.querySelector(`input[name="quiz-correct-${qi}"]:checked`);
        const radios = Array.from(qDiv.querySelectorAll('input[type="radio"]'));
        questions.push({ q: text, opts, a: correctRadio ? radios.indexOf(correctRadio) : -1 });
    });
    return questions;
}

let imscpChapterCount = 0;
function addImscpChapter(ch) {
    imscpChapterCount++;
    const ci = imscpChapterCount;
    const div = document.createElement('div');
    div.className = 'border rounded-3 p-3 mb-2 bg-light';
    div.id = `imscp-ch-${ci}`;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">Chapter ${ci}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-admin-action="remove-imscp-chapter" data-index="${ci}"><i class="fa-solid fa-times"></i></button>
        </div>
        <input type="text" id="imscp-ch-title-${ci}" class="form-control form-control-sm mb-2" placeholder="Chapter title…" value="${escapeHtml(ch?.title || '')}">
        <textarea id="imscp-ch-content-${ci}" class="form-control form-control-sm font-monospace" rows="3" placeholder="Chapter content HTML…">${escapeHtml(ch?.content || '')}</textarea>
    `;
    document.getElementById('imscp-chapters-list').appendChild(div);
}
function removeImscpChapter(ci) { document.getElementById(`imscp-ch-${ci}`)?.remove(); }
function collectImscpData() {
    const chapters = [];
    document.querySelectorAll('#imscp-chapters-list > div[id^="imscp-ch-"]').forEach(div => {
        const ci = div.id.replace('imscp-ch-', '');
        const title = document.getElementById(`imscp-ch-title-${ci}`)?.value?.trim() || '';
        const content = document.getElementById(`imscp-ch-content-${ci}`)?.value || '';
        if (title) chapters.push({ title, content });
    });
    return chapters;
}

function resetActivityTypeFields() {
    document.getElementById('activity-youtube-url').value = '';
    document.getElementById('activity-youtube-feedback').textContent = '';
    document.getElementById('activity-page-content').value = '';
    document.getElementById('res-type-youtube').checked = true;
    document.getElementById('activity-resource-youtube').value = '';
    document.getElementById('activity-resource-url').value = '';
    document.getElementById('activity-resource-content').value = '';
    onResourceTypeChange();
    document.getElementById('activity-h5p-content-id').innerHTML = '<option value="">— Select H5P item from Content Bank —</option>';
    document.getElementById('activity-scorm-launch-url').value = '';
    document.getElementById('activity-lti-launch-url').value = '';
    document.getElementById('activity-lti-client-id').value = '';
    document.getElementById('imscp-chapters-list').innerHTML = '';
    imscpChapterCount = 0;
    document.getElementById('activity-quiz-time-limit').value = '';
    document.getElementById('activity-quiz-max-attempts').value = '';
    document.getElementById('quiz-questions-list').innerHTML = '';
    quizQuestionCount = 0;
    resetQuizImport();
}

// ── Content Bank H5P Authoring ─────────────────────────────────

const CB_GROUPS = {
    'H5P.Flashcards': 'cb-flashcards-group',
    'H5P.InteractiveVideo': 'cb-video-group',
    'H5P.BranchingScenario': 'cb-branching-group'
};

function onH5PTypeChange() {
    const type = document.getElementById('cb-plugin')?.value;
    Object.values(CB_GROUPS).forEach(id => { const el = document.getElementById(id); if (el) el.style.display = 'none'; });
    if (CB_GROUPS[type]) { const el = document.getElementById(CB_GROUPS[type]); if (el) el.style.display = ''; }
}

// --- Flashcards ---
let cbCardCount = 0;
function addFlashcard(card) {
    cbCardCount++;
    const ci = cbCardCount;
    const div = document.createElement('div');
    div.className = 'border rounded-3 p-3 mb-2 bg-light';
    div.id = `cb-card-${ci}`;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">Card ${ci}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-admin-action="remove-flashcard" data-index="${ci}"><i class="fa-solid fa-times"></i></button>
        </div>
        <input type="text" id="cb-card-q-${ci}" class="form-control form-control-sm mb-2" placeholder="Question…" value="${escapeHtml(card?.question || '')}">
        <textarea id="cb-card-a-${ci}" class="form-control form-control-sm" rows="2" placeholder="Answer…">${escapeHtml(card?.answer || '')}</textarea>
    `;
    document.getElementById('cb-cards-list').appendChild(div);
}
function removeCbCard(ci) { document.getElementById(`cb-card-${ci}`)?.remove(); }
function collectFlashcardsData() {
    const cards = [];
    document.querySelectorAll('#cb-cards-list > div[id^="cb-card-"]').forEach(div => {
        const ci = div.id.replace('cb-card-', '');
        const q = document.getElementById(`cb-card-q-${ci}`)?.value?.trim();
        const a = document.getElementById(`cb-card-a-${ci}`)?.value?.trim();
        if (q) cards.push({ question: q, answer: a || '' });
    });
    return cards;
}

// --- Interactive Video ---
let cbCheckpointCount = 0;
function addVideoCheckpoint(cp) {
    cbCheckpointCount++;
    const ci = cbCheckpointCount;
    const opts = cp?.options || ['', ''];
    const correct = cp?.correct ?? 0;
    const div = document.createElement('div');
    div.className = 'border rounded-3 p-3 mb-2 bg-light';
    div.id = `cb-cp-${ci}`;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">Checkpoint ${ci}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-admin-action="remove-video-checkpoint" data-index="${ci}"><i class="fa-solid fa-times"></i></button>
        </div>
        <input type="text" id="cb-cp-title-${ci}" class="form-control form-control-sm mb-2" placeholder="Checkpoint title…" value="${escapeHtml(cp?.title || '')}">
        <input type="text" id="cb-cp-q-${ci}" class="form-control form-control-sm mb-2" placeholder="Question text…" value="${escapeHtml(cp?.question || '')}">
        <div id="cb-cp-opts-${ci}">
            ${opts.map((o, oi) => cbCpOptHtml(ci, oi, o, oi === correct)).join('')}
        </div>
        <button type="button" class="btn btn-sm btn-link p-0 mt-1 text-decoration-none" data-admin-action="add-video-option" data-index="${ci}"><i class="fa-solid fa-plus me-1"></i>Add option</button>
    `;
    document.getElementById('cb-checkpoints-list').appendChild(div);
}
function cbCpOptHtml(ci, oi, val, isCorrect) {
    return `<div class="d-flex gap-2 align-items-center mb-1" id="cb-cp-${ci}-opt-${oi}">
        <input class="form-check-input mt-0 flex-shrink-0" type="radio" name="cb-cp-correct-${ci}" value="${oi}" ${isCorrect ? 'checked' : ''} title="Mark as correct">
        <input type="text" class="form-control form-control-sm" id="cb-cp-${ci}-opt-text-${oi}" placeholder="Option ${oi + 1}" value="${escapeHtml(val)}">
        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" data-admin-action="remove-video-option" data-index="${ci}" data-option-index="${oi}"><i class="fa-solid fa-times"></i></button>
    </div>`;
}
function addCbCpOpt(ci) {
    const container = document.getElementById(`cb-cp-opts-${ci}`);
    if (!container) return;
    const oi = container.children.length;
    container.insertAdjacentHTML('beforeend', cbCpOptHtml(ci, oi, '', false));
}
function removeCbCpOpt(ci, oi) { document.getElementById(`cb-cp-${ci}-opt-${oi}`)?.remove(); }
function removeCbCheckpoint(ci) { document.getElementById(`cb-cp-${ci}`)?.remove(); }
function collectVideoData() {
    const videoUrl = document.getElementById('cb-video-url')?.value?.trim() || '';
    const interactions = [];
    document.querySelectorAll('#cb-checkpoints-list > div[id^="cb-cp-"]').forEach(div => {
        const ci = div.id.replace('cb-cp-', '');
        const title = document.getElementById(`cb-cp-title-${ci}`)?.value?.trim() || '';
        const question = document.getElementById(`cb-cp-q-${ci}`)?.value?.trim() || '';
        if (!question) return;
        const opts = [];
        div.querySelectorAll(`input[id^="cb-cp-${ci}-opt-text-"]`).forEach(inp => opts.push(inp.value.trim()));
        const correctRadio = div.querySelector(`input[name="cb-cp-correct-${ci}"]:checked`);
        interactions.push({ title, question, options: opts, correct: correctRadio ? parseInt(correctRadio.value) : 0 });
    });
    return { video_url: videoUrl, interactions };
}

// --- Branching Scenario ---
let cbNodeCount = 0;
function addBranchingNode(node) {
    cbNodeCount++;
    const ni = cbNodeCount;
    const defaultId = ni === 1 ? 'start' : `node_${ni}`;
    const choices = node?.choices || [];
    const div = document.createElement('div');
    div.className = 'border rounded-3 p-3 mb-2 bg-light';
    div.id = `cb-node-${ni}`;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">Node ${ni}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-admin-action="remove-branching-node" data-index="${ni}"><i class="fa-solid fa-times"></i></button>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-4"><input type="text" id="cb-node-id-${ni}" class="form-control form-control-sm" placeholder="id (e.g. start)" value="${escapeHtml(node?.id || defaultId)}"></div>
            <div class="col-8"><input type="text" id="cb-node-title-${ni}" class="form-control form-control-sm" placeholder="Title…" value="${escapeHtml(node?.title || '')}"></div>
        </div>
        <textarea id="cb-node-text-${ni}" class="form-control form-control-sm mb-2" rows="2" placeholder="Node body text…">${escapeHtml(node?.text || '')}</textarea>
        <label class="form-label fw-semibold small mb-1">Choices <span class="text-muted fw-normal">(leave empty for an ending node)</span></label>
        <div id="cb-node-choices-${ni}">
            ${choices.map((c, ci) => cbNodeChoiceHtml(ni, ci, c)).join('')}
        </div>
        <button type="button" class="btn btn-sm btn-link p-0 mt-1 text-decoration-none" data-admin-action="add-node-choice" data-index="${ni}"><i class="fa-solid fa-plus me-1"></i>Add choice</button>
    `;
    document.getElementById('cb-nodes-list').appendChild(div);
}
function cbNodeChoiceHtml(ni, ci, choice) {
    return `<div class="d-flex gap-2 align-items-center mb-1" id="cb-node-${ni}-choice-${ci}">
        <input type="text" class="form-control form-control-sm" id="cb-node-${ni}-choice-text-${ci}" placeholder="Choice text…" value="${escapeHtml(choice?.text || '')}">
        <input type="text" class="form-control form-control-sm" style="max-width:120px" id="cb-node-${ni}-choice-next-${ci}" placeholder="→ node id" value="${escapeHtml(choice?.next || '')}">
        <input type="number" class="form-control form-control-sm" style="max-width:70px" id="cb-node-${ni}-choice-score-${ci}" placeholder="Score" min="0" max="100" value="${choice?.score ?? ''}">
        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" data-admin-action="remove-node-choice" data-index="${ni}" data-choice-index="${ci}"><i class="fa-solid fa-times"></i></button>
    </div>`;
}
function addNodeChoice(ni) {
    const container = document.getElementById(`cb-node-choices-${ni}`);
    if (!container) return;
    const ci = container.children.length;
    container.insertAdjacentHTML('beforeend', cbNodeChoiceHtml(ni, ci, {}));
}
function removeNodeChoice(ni, ci) { document.getElementById(`cb-node-${ni}-choice-${ci}`)?.remove(); }
function removeBranchingNode(ni) { document.getElementById(`cb-node-${ni}`)?.remove(); }
function collectBranchingData() {
    const nodes = [];
    document.querySelectorAll('#cb-nodes-list > div[id^="cb-node-"]').forEach(div => {
        const ni = div.id.replace('cb-node-', '');
        const id = document.getElementById(`cb-node-id-${ni}`)?.value?.trim() || `node_${ni}`;
        const title = document.getElementById(`cb-node-title-${ni}`)?.value?.trim() || '';
        const text = document.getElementById(`cb-node-text-${ni}`)?.value?.trim() || '';
        const choices = [];
        div.querySelectorAll(`div[id^="cb-node-${ni}-choice-"]`).forEach(cDiv => {
            const ci = cDiv.id.replace(`cb-node-${ni}-choice-`, '');
            const text_ = document.getElementById(`cb-node-${ni}-choice-text-${ci}`)?.value?.trim() || '';
            const next = document.getElementById(`cb-node-${ni}-choice-next-${ci}`)?.value?.trim() || '';
            const score = parseInt(document.getElementById(`cb-node-${ni}-choice-score-${ci}`)?.value) || 0;
            if (text_) choices.push({ text: text_, next, score });
        });
        nodes.push({ id, title, text, choices });
    });
    return nodes;
}

// --- CB Modal control ---
function resetCBFields() {
    document.getElementById('cb-name').value = '';
    document.getElementById('cb-plugin').value = 'H5P.Flashcards';
    document.getElementById('cb-cards-list').innerHTML = '';
    cbCardCount = 0;
    document.getElementById('cb-video-url').value = '';
    document.getElementById('cb-checkpoints-list').innerHTML = '';
    cbCheckpointCount = 0;
    document.getElementById('cb-nodes-list').innerHTML = '';
    cbNodeCount = 0;
    onH5PTypeChange();
}

function openContentBankModal() {
    document.getElementById('modalCBTitle').textContent = 'Add H5P Content Item';
    document.getElementById('cb-id').value = '0';
    resetCBFields();
    new bootstrap.Modal(document.getElementById('modalContentBank')).show();
}

function editContentBankItem(id) {
    const cb = state.contentbank.find(x => parseInt(x.id) === id);
    if (!cb) return;
    document.getElementById('modalCBTitle').textContent = 'Edit H5P Content Item';
    document.getElementById('cb-id').value = cb.id;
    resetCBFields();
    document.getElementById('cb-name').value = cb.name;
    document.getElementById('cb-plugin').value = cb.contenttype_plugin;
    onH5PTypeChange();
    let cfg = {};
    try { cfg = typeof cb.config_json === 'string' ? JSON.parse(cb.config_json) : (cb.config_json || {}); } catch(e) {}
    if (cb.contenttype_plugin === 'H5P.Flashcards') {
        (cfg.cards || []).forEach(c => addFlashcard(c));
    } else if (cb.contenttype_plugin === 'H5P.InteractiveVideo') {
        if (cfg.video_url) document.getElementById('cb-video-url').value = cfg.video_url;
        (cfg.interactions || []).forEach(cp => addVideoCheckpoint(cp));
    } else if (cb.contenttype_plugin === 'H5P.BranchingScenario') {
        (cfg.nodes || []).forEach(n => addBranchingNode(n));
    }
    new bootstrap.Modal(document.getElementById('modalContentBank')).show();
}

async function saveContentBankItem(e) {
    e.preventDefault();
    const plugin = document.getElementById('cb-plugin').value;
    let config = {};
    if (plugin === 'H5P.Flashcards') {
        config = { title: document.getElementById('cb-name').value.trim(), cards: collectFlashcardsData() };
    } else if (plugin === 'H5P.InteractiveVideo') {
        config = Object.assign({ title: document.getElementById('cb-name').value.trim() }, collectVideoData());
    } else if (plugin === 'H5P.BranchingScenario') {
        config = { title: document.getElementById('cb-name').value.trim(), nodes: collectBranchingData() };
    }
    const data = {
        id: document.getElementById('cb-id').value,
        name: document.getElementById('cb-name').value.trim(),
        contenttype_plugin: plugin,
        config_json: config
    };
    try {
        const res = await fetch('/api/admin/contentbank', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify(data) }).then(r => r.json());
        if (res.error) { showToast(res.error, 'error'); return; }
        bootstrap.Modal.getInstance(document.getElementById('modalContentBank')).hide();
        showToast(res.message || 'Content item saved.');
        loadAllAdminData();
    } catch(e) { showToast('Failed to save content item.', 'error'); }
}

async function deleteContentBankItem(id) {
    if (!confirm('Delete this H5P content item? Activities using it will lose their content.')) return;
    try {
        const res = await fetch('/api/admin/contentbank/delete', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify({ id }) }).then(r => r.json());
        showToast(res.message || 'Deleted.');
        loadAllAdminData();
    } catch(e) { showToast('Failed to delete content item.', 'error'); }
}

function extractYouTubeId(url) {
    if (!url) return null;
    const patterns = [
        /[?&]v=([a-zA-Z0-9_-]{11})/,
        /youtu\.be\/([a-zA-Z0-9_-]{11})/,
        /youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/,
        /^([a-zA-Z0-9_-]{11})$/
    ];
    for (const p of patterns) { const m = url.match(p); if (m) return m[1]; }
    return null;
}

async function loadAllAdminData() {
    try {
        const statsRes = await fetch('/api/admin/stats').then(r => r.json());
        if (statsRes.status === 'success') {
            document.getElementById('stat-courses').textContent = statsRes.counts.courses;
            document.getElementById('stat-sections').textContent = statsRes.counts.sections;
            document.getElementById('stat-activities').textContent = statsRes.counts.activities;
            document.getElementById('stat-users').textContent = statsRes.counts.users;

            document.getElementById('badge-course-count').textContent = statsRes.counts.courses;
            document.getElementById('badge-section-count').textContent = statsRes.counts.sections;
            document.getElementById('badge-activity-count').textContent = statsRes.counts.activities;
            document.getElementById('badge-user-count').textContent = statsRes.counts.users;
            if (document.getElementById('badge-contentbank-count')) {
                document.getElementById('badge-contentbank-count').textContent = statsRes.counts.contentbank || 0;
            }
        }

        const [coursesData, sectionsData, activitiesData, cbData, usersData] = await Promise.all([
            fetch('/api/admin/courses').then(r => r.json()),
            fetch('/api/admin/sections').then(r => r.json()),
            fetch('/api/admin/activities').then(r => r.json()),
            fetch('/api/admin/contentbank').then(r => r.json()),
            fetch('/api/admin/users').then(r => r.json())
        ]);

        state.courses = coursesData.data || [];
        state.sections = sectionsData.data || [];
        state.activities = activitiesData.data || [];
        state.contentbank = cbData.data || [];
        state.users = usersData.users || [];
        state.cohorts = usersData.cohorts || [];

        renderCoursesTable();
        renderSectionsTable();
        renderActivitiesTable();
        renderContentBankTable();
        renderUsersTable();
        populateDropdowns();
    } catch (e) {
        console.error('Error loading admin data:', e);
        showToast('Failed to load data. Please refresh.', 'error');
    }
}

function renderContentBankTable() {
    const tbody = document.getElementById('tbody-contentbank');
    if (!tbody) return;

    if (state.contentbank.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No Content Bank items found.</td></tr>';
        return;
    }

    tbody.innerHTML = state.contentbank.map(cb => `
        <tr>
            <td><strong>#${cb.id}</strong></td>
            <td><a href="/contentbank/${cb.id}/view" target="_blank" class="fw-bold text-decoration-none text-dark">${escapeHtml(cb.name)}</a></td>
            <td><span class="badge bg-warning text-dark">${escapeHtml(cb.contenttype_plugin)}</span></td>
            <td><span class="badge bg-light text-secondary border">v${cb.version}</span></td>
            <td><small class="text-muted">${escapeHtml(cb.updated_at || cb.created_at)}</small></td>
            <td class="d-flex gap-1">
                <a href="/contentbank/${cb.id}/view" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-play"></i></a>
                <button class="btn btn-sm btn-outline-secondary" data-admin-action="edit-content-bank" data-id="${cb.id}"><i class="fa-solid fa-pen"></i></button>
                <button class="btn btn-sm btn-outline-danger" data-admin-action="delete-content-bank" data-id="${cb.id}"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>
    `).join('');
}

function renderCoursesTable() {
    const tbody = document.getElementById('tbody-courses');
    if (state.courses.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No courses found.</td></tr>';
        return;
    }

    tbody.innerHTML = state.courses.map(c => `
        <tr>
            <td><strong>#${c.id}</strong></td>
            <td>
                <a href="/?course_id=${c.id}" class="fw-bold text-decoration-none text-dark">${escapeHtml(c.fullname)}</a>
            </td>
            <td><code>${escapeHtml(c.shortname)}</code></td>
            <td><span class="badge-nexus-format">${escapeHtml(c.format.toUpperCase())}</span></td>
            <td>${c.enablecompletion ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>'}</td>
            <td>${parseInt(c.public_access_enabled) === 1 ? '<span class="badge bg-primary">Link enabled</span>' : '<span class="badge bg-secondary">Private</span>'}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" data-admin-action="edit-course" data-id="${c.id}"><i class="fa-solid fa-pen"></i> Edit</button>
                <button class="btn btn-sm btn-outline-danger" data-admin-action="delete" data-kind="course" data-id="${c.id}"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>
    `).join('');
}

function renderSectionsTable() {
    const courseId = parseInt(document.getElementById('filter-section-course').value || '0');
    const filtered = courseId > 0 ? state.sections.filter(s => parseInt(s.course_id) === courseId) : state.sections;
    const tbody = document.getElementById('tbody-sections');

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No sections found.</td></tr>';
        return;
    }

    tbody.innerHTML = filtered.map(s => {
        const isSub = s.parent_section_id !== null && parseInt(s.parent_section_id) > 0;
        const crs = state.courses.find(c => parseInt(c.id) === parseInt(s.course_id));
        return `
            <tr>
                <td>#${s.id}</td>
                <td><small class="fw-semibold text-muted">${crs ? escapeHtml(crs.shortname) : 'Course #' + s.course_id}</small></td>
                <td>Sec #${s.section_num}</td>
                <td class="${isSub ? 'ps-4' : 'fw-bold'}">
                    ${isSub ? '<i class="fa-regular fa-folder-open text-info me-1"></i> Sub: ' : '<i class="fa-solid fa-folder text-warning me-1"></i> '}
                    ${escapeHtml(s.name)}
                </td>
                <td>${isSub ? '<span class="badge bg-info text-white">Subsection</span>' : '<span class="badge bg-light text-dark border">Top Section</span>'}</td>
                <td>${(() => { try { const n = JSON.parse(s.availability || '{}').c?.length || 0; return n > 0 ? `<span class="badge bg-warning text-dark"><i class="fa-solid fa-lock me-1"></i>${n} condition${n > 1 ? 's' : ''}</span>` : '<span class="text-muted small">None</span>'; } catch { return '<span class="text-muted small">None</span>'; } })()}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" data-admin-action="edit-section" data-id="${s.id}"><i class="fa-solid fa-pen"></i></button>
                    <button class="btn btn-sm btn-outline-danger" data-admin-action="delete" data-kind="section" data-id="${s.id}"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>
        `;
    }).join('');
}

function renderActivitiesTable() {
    const courseId = parseInt(document.getElementById('filter-activity-course').value || '0');
    const filtered = courseId > 0 ? state.activities.filter(a => parseInt(a.course_id) === courseId) : state.activities;
    const tbody = document.getElementById('tbody-activities');

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No activities found.</td></tr>';
        return;
    }

    const modLabels = { url:'Video', page:'Page', resource:'Resource', quiz:'Quiz', scorm:'SCORM', h5pactivity:'H5P', lti:'LTI 1.3', imscp:'IMS CP' };
    const compLabels = { '0':'None', '1':'Manual', '2':'Auto' };
    const compColors = { '0':'bg-secondary', '1':'bg-primary', '2':'bg-success' };

    tbody.innerHTML = filtered.map(a => {
        const condCount = (() => { try { return JSON.parse(a.availability || '{}').c?.length || 0; } catch { return 0; } })();
        return `
        <tr>
            <td class="text-muted small">#${a.id}</td>
            <td><strong>${escapeHtml(a.name)}</strong></td>
            <td><span class="badge bg-warning text-dark">${modLabels[a.modname] || escapeHtml(a.modname)}</span></td>
            <td><span class="badge ${compColors[a.completion] || 'bg-secondary'}">${compLabels[a.completion] || a.completion}</span></td>
            <td>${a.completion == 2 ? a.passinggrade + '%' : '<span class="text-muted small">—</span>'}</td>
            <td>${condCount > 0
                ? `<span class="badge bg-warning text-dark"><i class="fa-solid fa-lock me-1"></i>${condCount} condition${condCount > 1 ? 's' : ''}</span>`
                : '<span class="text-muted small">None</span>'}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" data-edit-activity="${a.id}" title="Edit activity"><i class="fa-solid fa-pen"></i></button>
                <button class="btn btn-sm btn-outline-danger" data-admin-action="delete" data-kind="activity" data-id="${a.id}" title="Delete activity"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>`}).join('');
}

function renderUsersTable() {
    const tbody = document.getElementById('tbody-users');
    tbody.innerHTML = state.users.map(u => `
        <tr>
            <td>#${u.id}</td>
            <td><code>${escapeHtml(u.username)}</code></td>
            <td><strong>${escapeHtml(u.fullname)}</strong></td>
            <td>${escapeHtml(u.email)}</td>
            <td><span class="badge bg-light text-dark border">${escapeHtml(u.department || 'General')}</span></td>
            <td><small>${escapeHtml(u.cohort_ids || '[]')}</small></td>
            <td>
                <button class="btn btn-sm btn-outline-danger" data-admin-action="delete" data-kind="user" data-id="${u.id}"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>
    `).join('');
}

function populateDropdowns() {
    const secCourseFilter = document.getElementById('filter-section-course');
    const actCourseFilter = document.getElementById('filter-activity-course');
    const secCourseModal = document.getElementById('section-course-id');
    const secParentModal = document.getElementById('section-parent-id');
    const actSecModal = document.getElementById('activity-section-id');

    const courseOptions = state.courses.map(c => `<option value="${c.id}">${escapeHtml(c.shortname)}: ${escapeHtml(c.fullname)}</option>`).join('');
    
    secCourseFilter.innerHTML = '<option value="0">All Courses</option>' + courseOptions;
    actCourseFilter.innerHTML = '<option value="0">All Courses</option>' + courseOptions;
    secCourseModal.innerHTML = courseOptions;

    secParentModal.innerHTML = '<option value="">None (Top-Level Section)</option>' + 
        state.sections.map(s => `<option value="${s.id}">Sec #${s.section_num}: ${escapeHtml(s.name)}</option>`).join('');

    actSecModal.innerHTML = state.sections.map(s => `<option value="${s.id}">Sec #${s.section_num}: ${escapeHtml(s.name)}</option>`).join('');
}

// Modal Trigger Functions
function openCourseModal() {
    document.getElementById('modalCourseTitle').textContent = 'Add New Course';
    document.getElementById('course-id').value = '0';
    document.getElementById('course-fullname').value = '';
    document.getElementById('course-shortname').value = '';
    document.getElementById('course-format').value = 'topics';
    document.getElementById('course-summary').value = '';
    document.getElementById('course-public-access').checked = false;
    document.getElementById('course-public-url').value = '';
    refreshPublicShareControls();
    new bootstrap.Modal(document.getElementById('modalCourse')).show();
}

function editCourse(id) {
    const c = state.courses.find(x => parseInt(x.id) === id);
    if (!c) return;
    document.getElementById('modalCourseTitle').textContent = 'Edit Course';
    document.getElementById('course-id').value = c.id;
    document.getElementById('course-fullname').value = c.fullname;
    document.getElementById('course-shortname').value = c.shortname;
    document.getElementById('course-format').value = c.format;
    document.getElementById('course-summary').value = c.summary || '';
    document.getElementById('course-public-access').checked = parseInt(c.public_access_enabled) === 1;
    document.getElementById('course-public-url').value = c.public_access_token ? `${window.location.origin}/share/${c.public_access_token}` : '';
    refreshPublicShareControls();
    new bootstrap.Modal(document.getElementById('modalCourse')).show();
}

function editSection(id) {
    const s = state.sections.find(x => parseInt(x.id) === id);
    if (!s) return;
    document.getElementById('modalSectionTitle').textContent = 'Edit Section';
    document.getElementById('section-id').value = s.id;
    document.getElementById('section-course-id').value = s.course_id;
    document.getElementById('section-name').value = s.name;
    document.getElementById('section-summary').value = s.summary || '';
    document.getElementById('section-parent-id').value = s.parent_section_id || '';
    loadConditions('section', s.availability || '');
    new bootstrap.Modal(document.getElementById('modalSection')).show();
}

function editActivity(id) {
    const a = state.activities.find(x => parseInt(x.id) === id);
    if (!a) return;
    document.getElementById('modalActivityTitle').textContent = 'Edit Activity';
    document.getElementById('activity-id').value = a.id;
    document.getElementById('activity-request-key').value = '';
    document.getElementById('activity-section-id').value = a.section_id;
    document.getElementById('activity-modname').value = a.modname;
    document.getElementById('activity-name').value = a.name;
    document.getElementById('activity-intro').value = a.intro || '';
    document.getElementById('activity-completion').value = a.completion;
    document.getElementById('activity-passinggrade').value = a.passinggrade || 70;
    document.getElementById('activity-completionview').checked = parseInt(a.completionview) === 1;
    document.getElementById('activity-completiongrade').checked = parseInt(a.completiongrade) === 1;
    loadConditions('activity', a.availability || '');
    let ed = {};
    try { ed = JSON.parse(a.extra_data || '{}'); } catch(e) {}
    resetActivityTypeFields();
    if (a.modname === 'url') {
        document.getElementById('activity-youtube-url').value = ed.youtube_url || '';
    } else if (a.modname === 'page') {
        document.getElementById('activity-page-content').value = ed.content || '';
    } else if (a.modname === 'resource') {
        if (ed.youtube_url) {
            document.getElementById('res-type-youtube').checked = true;
            document.getElementById('activity-resource-youtube').value = ed.youtube_url;
        } else if (ed.url) {
            document.getElementById('res-type-url').checked = true;
            document.getElementById('activity-resource-url').value = ed.url;
        } else if (ed.content) {
            document.getElementById('res-type-content').checked = true;
            document.getElementById('activity-resource-content').value = ed.content;
        }
        onResourceTypeChange();
    } else if (a.modname === 'h5pactivity') {
        populateH5PSelect(ed.content_id);
    } else if (a.modname === 'scorm') {
        document.getElementById('activity-scorm-launch-url').value = ed.launch_url || '';
    } else if (a.modname === 'lti') {
        document.getElementById('activity-lti-launch-url').value = ed.launch_url || '';
        document.getElementById('activity-lti-client-id').value = ed.client_id || '';
    } else if (a.modname === 'imscp') {
        (ed.chapters || []).forEach(ch => addImscpChapter(ch));
    } else if (a.modname === 'quiz') {
        document.getElementById('activity-quiz-time-limit').value = ed.time_limit ? Math.round(ed.time_limit / 60) : '';
        document.getElementById('activity-quiz-max-attempts').value = ed.max_attempts || '';
        (ed.questions || []).forEach(q => addQuizQuestion(q));
    }
    onModtypeChange(false);
    new bootstrap.Modal(document.getElementById('modalActivity')).show();
}

function openSectionModal() {
    document.getElementById('modalSectionTitle').textContent = 'Add Section';
    document.getElementById('section-id').value = '0';
    document.getElementById('section-name').value = '';
    document.getElementById('section-summary').value = '';
    document.getElementById('section-cond-type').value = '';
    document.getElementById('section-cond-fields').innerHTML = '';
    loadConditions('section', '');
    new bootstrap.Modal(document.getElementById('modalSection')).show();
}

function openActivityModal() {
    document.getElementById('modalActivityTitle').textContent = 'Add Activity';
    document.getElementById('activity-id').value = '0';
    document.getElementById('activity-request-key').value = createActivityRequestKey();
    document.getElementById('activity-name').value = '';
    document.getElementById('activity-intro').value = '';
    document.getElementById('activity-modname').value = 'url';
    document.getElementById('activity-completion').value = '1';
    document.getElementById('activity-passinggrade').value = '70';
    document.getElementById('activity-completionview').checked = true;
    document.getElementById('activity-completiongrade').checked = false;
    document.getElementById('activity-cond-type').value = '';
    document.getElementById('activity-cond-fields').innerHTML = '';
    loadConditions('activity', '');
    resetActivityTypeFields();
    onModtypeChange(true);
    new bootstrap.Modal(document.getElementById('modalActivity')).show();
}

function openUserModal() {
    document.getElementById('modalUserTitle').textContent = 'Add User';
    document.getElementById('user-id').value = '0';
    document.getElementById('user-username').value = '';
    document.getElementById('user-fullname').value = '';
    document.getElementById('user-email').value = '';
    document.getElementById('user-department').value = '';
    new bootstrap.Modal(document.getElementById('modalUser')).show();
}

// CRUD Save Handlers
async function saveCourse(e) {
    e.preventDefault();
    const data = {
        id: document.getElementById('course-id').value,
        fullname: document.getElementById('course-fullname').value,
        shortname: document.getElementById('course-shortname').value,
        format: document.getElementById('course-format').value,
        summary: document.getElementById('course-summary').value,
        public_access_enabled: document.getElementById('course-public-access').checked ? 1 : 0
    };
    try {
        const res = await fetch('/api/admin/courses', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify(data) }).then(r => r.json());
        bootstrap.Modal.getInstance(document.getElementById('modalCourse')).hide();
        showToast(res.message || 'Course saved.');
        loadAllAdminData();
    } catch(e) { showToast('Failed to save course.', 'error'); }
}

function refreshPublicShareControls() {
    const existingCourse = parseInt(document.getElementById('course-id').value || '0') > 0;
    const enabled = document.getElementById('course-public-access').checked;
    document.getElementById('course-public-link-controls').hidden = !existingCourse || !enabled;
}

async function copyPublicShareLink() {
    const url = document.getElementById('course-public-url').value;
    if (!url) return;
    await navigator.clipboard.writeText(url);
    showToast('Public share link copied.');
}

async function changePublicAccess(action) {
    const id = document.getElementById('course-id').value;
    if (!id || !confirm(action === 'rotate' ? 'Rotate this share link? Existing copies will stop working.' : 'Disable this share link immediately?')) return;
    try {
        const res = await fetch('/api/admin/courses/public-access', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify({ id, action }) }).then(r => r.json());
        if (!res.data) throw new Error(res.error || 'Could not update share link.');
        await loadAllAdminData();
        if (action === 'disable') {
            bootstrap.Modal.getInstance(document.getElementById('modalCourse')).hide();
        } else {
            editCourse(parseInt(id));
        }
        showToast(res.message || 'Public share link updated.');
    } catch (e) { showToast(e.message || 'Failed to update public share link.', 'error'); }
}

async function saveSection(e) {
    e.preventDefault();
    const secId = document.getElementById('section-id').value;
    const existingSec = state.sections.find(s => parseInt(s.id) === parseInt(secId));
    const data = {
        id: secId,
        course_id: document.getElementById('section-course-id').value,
        name: document.getElementById('section-name').value,
        parent_section_id: document.getElementById('section-parent-id').value,
        summary: document.getElementById('section-summary').value,
        availability: document.getElementById('section-availability').value,
        section_num: existingSec ? existingSec.section_num : undefined
    };
    try {
        const res = await fetch('/api/admin/sections', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify(data) }).then(r => r.json());
        bootstrap.Modal.getInstance(document.getElementById('modalSection')).hide();
        showToast(res.message || 'Section saved.');
        loadAllAdminData();
    } catch(e) { showToast('Failed to save section.', 'error'); }
}

let activitySavePending = false;

function createActivityRequestKey() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
}

async function saveActivity(e) {
    e.preventDefault();
    if (activitySavePending) return;
    const secId = document.getElementById('activity-section-id').value;
    const sec = state.sections.find(s => parseInt(s.id) === parseInt(secId));
    const modname = document.getElementById('activity-modname').value;
    const completionVal = document.getElementById('activity-completion').value;
    const completionview = document.getElementById('activity-completionview').checked ? 1 : 0;
    const completiongrade = (completionVal === '2' && document.getElementById('activity-completiongrade').checked) ? 1 : 0;

    // Build extra_data per module type
    let extraData = '{}';
    if (modname === 'url') {
        const ytUrl = document.getElementById('activity-youtube-url').value.trim();
        const ytId = extractYouTubeId(ytUrl);
        if (!ytId) { showToast('Please enter a valid YouTube URL.', 'error'); return; }
        extraData = JSON.stringify({ youtube_url: `https://www.youtube.com/embed/${ytId}`, youtube_id: ytId, allow_fullscreen: true });
    } else if (modname === 'page') {
        extraData = JSON.stringify({ content: document.getElementById('activity-page-content').value });
    } else if (modname === 'resource') {
        const rType = document.querySelector('input[name="res-type-radio"]:checked')?.value || 'youtube';
        if (rType === 'youtube') {
            const ytUrl = document.getElementById('activity-resource-youtube').value.trim();
            const ytId = extractYouTubeId(ytUrl);
            if (!ytId) { showToast('Please enter a valid YouTube URL.', 'error'); return; }
            extraData = JSON.stringify({ youtube_url: `https://www.youtube.com/embed/${ytId}` });
        } else if (rType === 'url') {
            extraData = JSON.stringify({ url: document.getElementById('activity-resource-url').value.trim() });
        } else {
            extraData = JSON.stringify({ content: document.getElementById('activity-resource-content').value });
        }
    } else if (modname === 'h5pactivity') {
        const cid = parseInt(document.getElementById('activity-h5p-content-id').value) || 0;
        extraData = JSON.stringify({ content_id: cid });
    } else if (modname === 'scorm') {
        const launchUrl = document.getElementById('activity-scorm-launch-url').value.trim();
        extraData = JSON.stringify(launchUrl ? { launch_url: launchUrl } : {});
    } else if (modname === 'lti') {
        extraData = JSON.stringify({
            launch_url: document.getElementById('activity-lti-launch-url').value.trim(),
            client_id: document.getElementById('activity-lti-client-id').value.trim()
        });
    } else if (modname === 'imscp') {
        extraData = JSON.stringify({ chapters: collectImscpData() });
    } else if (modname === 'quiz') {
        const timeLimitMins = parseInt(document.getElementById('activity-quiz-time-limit').value) || 0;
        const maxAttempts = parseInt(document.getElementById('activity-quiz-max-attempts').value) || 0;
        extraData = JSON.stringify({
            questions: collectQuizData(),
            time_limit: timeLimitMins > 0 ? timeLimitMins * 60 : null,
            max_attempts: maxAttempts > 0 ? maxAttempts : null
        });
    }

    const data = {
        id: document.getElementById('activity-id').value,
        request_key: document.getElementById('activity-request-key').value,
        course_id: sec ? sec.course_id : 1,
        section_id: secId,
        modname,
        name: document.getElementById('activity-name').value,
        intro: document.getElementById('activity-intro').value,
        completion: completionVal,
        completionview,
        completiongrade,
        passinggrade: document.getElementById('activity-passinggrade').value,
        availability: document.getElementById('activity-availability').value,
        extra_data: extraData
    };
    const saveButton = document.getElementById('activity-save-button');
    activitySavePending = true;
    saveButton.disabled = true;
    saveButton.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch('/api/admin/activities', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify(data) });
        const res = await response.json();
        if (!response.ok || res.error) { showToast(res.error || 'Failed to save activity.', 'error'); return; }
        document.getElementById('activity-id').value = res.id;
        bootstrap.Modal.getInstance(document.getElementById('modalActivity')).hide();
        showToast(res.message || 'Activity saved.');
        loadAllAdminData();
    } catch(e) {
        showToast('Failed to save activity.', 'error');
    } finally {
        activitySavePending = false;
        saveButton.disabled = false;
        saveButton.removeAttribute('aria-busy');
    }
}

async function saveUser(e) {
    e.preventDefault();
    const data = {
        id: document.getElementById('user-id').value,
        username: document.getElementById('user-username').value,
        fullname: document.getElementById('user-fullname').value,
        email: document.getElementById('user-email').value,
        department: document.getElementById('user-department').value
    };
    try {
        const res = await fetch('/api/admin/users', { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify(data) }).then(r => r.json());
        bootstrap.Modal.getInstance(document.getElementById('modalUser')).hide();
        showToast(res.message || 'User saved.');
        loadAllAdminData();
    } catch(e) { showToast('Failed to save user.', 'error'); }
}

// Inline delete confirmation — transforms button into Confirm/Cancel pair
function confirmDelete(btn, type, id) {
    if (btn.dataset.confirming) return;
    btn.dataset.confirming = '1';
    const original = btn.innerHTML;
    const originalClass = btn.className;
    btn.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> Confirm?';
    btn.className = 'btn btn-sm btn-danger';

    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'btn btn-sm btn-outline-secondary ms-1';
    cancel.textContent = 'Cancel';
    btn.after(cancel);

    const reset = () => {
        btn.innerHTML = original;
        btn.className = originalClass;
        delete btn.dataset.confirming;
        cancel.remove();
    };
    cancel.addEventListener('click', reset);

    btn.addEventListener('click', async () => {
        reset();
        const endpoints = {
            course:   '/api/admin/courses/delete',
            section:  '/api/admin/sections/delete',
            activity: '/api/admin/activities/delete',
            user:     '/api/admin/users/delete',
        };
        const labels = { course: 'Course', section: 'Section', activity: 'Activity', user: 'User' };
        try {
            await fetch(endpoints[type], { method: 'POST', headers: getCsrfHeader(), body: JSON.stringify({ id }) });
            showToast(`${labels[type]} deleted.`);
            loadAllAdminData();
        } catch(e) { showToast(`Failed to delete ${labels[type].toLowerCase()}.`, 'error'); }
    }, { once: true });
}

// Delete Handlers (kept for any direct calls)
async function deleteCourse(id)   { document.querySelector(`[data-delete-course="${id}"]`)?.click(); }
async function deleteSection(id)  { document.querySelector(`[data-delete-section="${id}"]`)?.click(); }
async function deleteActivity(id) { document.querySelector(`[data-delete-activity="${id}"]`)?.click(); }
async function deleteUser(id)     { document.querySelector(`[data-delete-user="${id}"]`)?.click(); }


function escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

</script>
<script src="/js/quiz-import.js"></script>

<?php require __DIR__ . '/layout/footer.php'; ?>
