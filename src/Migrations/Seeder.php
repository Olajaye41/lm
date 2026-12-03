<?php

namespace App\Migrations;

use PDO;
use App\Config;

class Seeder
{
    private static function executeInsertIgnore(PDO $db, string $driver, string $table, array $columns, string $valuesSql): void
    {
        $cols = implode(', ', $columns);
        if ($driver === 'mysql') {
            $sql = "INSERT IGNORE INTO {$table} ({$cols}) VALUES {$valuesSql}";
        } elseif ($driver === 'pgsql') {
            $sql = "INSERT INTO {$table} ({$cols}) VALUES {$valuesSql} ON CONFLICT DO NOTHING";
        } else {
            $sql = "INSERT OR IGNORE INTO {$table} ({$cols}) VALUES {$valuesSql}";
        }
        $db->exec($sql);
    }

    public static function seed(PDO $db): void
    {
        $driver = Config::get('DB_CONNECTION', 'sqlite');

        // 1. Cohorts
        self::executeInsertIgnore($db, $driver, 'cohorts', ['id', 'name', 'idnumber', 'description'], "
            (1, 'Engineering Dept Cohort', 'ENG-2026', 'Engineering faculty students and staff'),
            (2, 'Computer Science Majors', 'CS-2026', 'Computer Science undergraduate cohort')
        ");

        // 2. Users (password for all demo accounts: "password")
        $pw = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $db->prepare(
            "INSERT OR IGNORE INTO users (id, username, password_hash, fullname, email, department, cohort_ids) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ([
            [1, 'alice.learner',    $pw, 'Alice Chen',       'alice@university.edu',  'Computer Science', '[1, 2]'],
            [2, 'bob.novice',       $pw, 'Bob Martinez',     'bob@university.edu',    'Business',         '[]'],
            [3, 'instructor.davis', $pw, 'Dr. Sarah Davis',  'sdavis@university.edu', 'Computer Science', '[1]'],
        ] as $row) {
            $stmt->execute($row);
        }

        // 2b. User Cohort Memberships (Junction table)
        self::executeInsertIgnore($db, $driver, 'user_cohort_memberships', ['user_id', 'cohort_id'], "
            (1, 1),
            (1, 2),
            (3, 1)
        ");

        // 3. Courses
        $now = time();
        self::executeInsertIgnore($db, $driver, 'courses', ['id', 'fullname', 'shortname', 'format', 'summary', 'startdate', 'enddate', 'coursedisplay', 'singleactivity_type', 'enablecompletion'], "
            (1, 'Modern Software Engineering & Distributed Systems', 'CS501', 'topics', 'A comprehensive course demonstrating hierarchical subsections, conditional availability, SCORM, H5P, and LTI 1.3.', {$now}, 0, 0, '', 1),
            (2, 'Weekly Project Lab & Practicum', 'CS502-LAB', 'weeks', 'Structured in weekly increments with automated time-based release gates.', {$now}, 0, 0, '', 1),
            (3, 'Computer Science Community & Discussion Space', 'CS-COMMUNITY', 'social', 'A community-first social format course centered around collaborative interaction.', {$now}, 0, 0, '', 1),
            (4, 'Interactive H5P Safety Microlearning', 'SAFE-101', 'singleactivity', 'A dedicated course focused entirely on a single interactive H5P learning package.', {$now}, 0, 0, 'h5pactivity', 1),
            (5, '7-Day Web Engineering & Full-Stack Mastery Bootcamp', 'WEB701', 'weeks', 'An intensive 7-day course featuring YouTube video lectures, section quizzes, sequential availability release gates, and a comprehensive end-of-week general exam.', {$now}, 0, 0, '', 1)
        ");

        // 4. Sections & Subsections for Course 1
        self::executeInsertIgnore($db, $driver, 'course_sections', ['id', 'course_id', 'section_num', 'name', 'summary', 'parent_section_id', 'visible', 'availability'], "
            (1, 1, 0, 'General & Course Orientation', 'Welcome to the course. Start here to review syllabi and prerequisites.', NULL, 1, NULL),
            (2, 1, 1, 'Module 1: Architecture Fundamentals', 'Core principles of software systems design.', NULL, 1, NULL),
            (3, 1, 2, 'Module 2: Advanced Distributed Systems', 'Prerequisite: You must complete Module 1 and score at least 80% on the Quiz.', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"completion\",\"cm\":2,\"e\":1},{\"type\":\"grade\",\"cm\":3,\"min\":80}],\"showc\":[true,true]}'),
            (4, 1, 3, 'Subsection 1.1: Microservices Deep-Dive', 'Specialized deep-dive section nested hierarchically within Architecture Fundamentals.', 2, 1, NULL),
            (5, 1, 4, 'Subsection 1.1.A: Event-Driven Architectures', 'Sub-branch for event streaming and message brokers.', 4, 1, NULL)
        ");

        // Sections for Course 2 (Weeks)
        $week1 = date('j F - j F', $now);
        $week2 = date('j F - j F', $now + 7 * 86400);
        $week3 = date('j F - j F', $now + 14 * 86400);
        self::executeInsertIgnore($db, $driver, 'course_sections', ['id', 'course_id', 'section_num', 'name', 'summary', 'parent_section_id', 'visible', 'availability'], "
            (6, 2, 0, 'General Information', 'Course lab guidelines and grading criteria.', NULL, 1, NULL),
            (7, 2, 1, 'Week 1: Environment Setup ({$week1})', 'Install dev tools and configure environment.', NULL, 1, NULL),
            (8, 2, 2, 'Week 2: Component Testing ({$week2})', 'Unit tests, mock objects, and CI pipelines.', NULL, 1, NULL),
            (9, 2, 3, 'Week 3: Final Delivery ({$week3})', 'Packaging and staging deployment.', NULL, 1, NULL)
        ");

        // Sections for Course 3 (Social) & Course 4 (Single Activity)
        self::executeInsertIgnore($db, $driver, 'course_sections', ['id', 'course_id', 'section_num', 'name', 'summary', 'parent_section_id', 'visible', 'availability'], "
            (10, 3, 0, 'Social Forum & Announcements', 'The primary social wall for discussion and collaboration.', NULL, 1, NULL),
            (11, 4, 0, 'Single Activity Workspace', 'Holds the primary interactive H5P learning package.', NULL, 1, NULL)
        ");

        // Sections for Course 5 (7-Day Web Engineering Bootcamp)
        self::executeInsertIgnore($db, $driver, 'course_sections', ['id', 'course_id', 'section_num', 'name', 'summary', 'parent_section_id', 'visible', 'availability'], "
            (12, 5, 0, 'Course Overview & Prerequisites', 'Welcome to the 7-Day Intensive Web Engineering Bootcamp.', NULL, 1, NULL),
            (13, 5, 1, 'Day 1: HTML5 & Modern Web Semantics', 'Master modern HTML5 semantics, accessibility, and DOM structure.', NULL, 1, NULL),
            (14, 5, 2, 'Day 2: CSS3 Flexbox, Grid & Responsive Design', 'Prerequisite: Pass Day 1 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":10,\"min\":80}],\"showc\":[true]}'),
            (15, 5, 3, 'Day 3: Modern JavaScript ES6+ & Async Programming', 'Prerequisite: Pass Day 2 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":12,\"min\":80}],\"showc\":[true]}'),
            (16, 5, 4, 'Day 4: DOM Manipulation & Event Architecture', 'Prerequisite: Pass Day 3 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":14,\"min\":80}],\"showc\":[true]}'),
            (17, 5, 5, 'Day 5: Node.js, Express & RESTful API Services', 'Prerequisite: Pass Day 4 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":16,\"min\":80}],\"showc\":[true]}'),
            (18, 5, 6, 'Day 6: Relational Database Design & PostgreSQL', 'Prerequisite: Pass Day 5 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":18,\"min\":80}],\"showc\":[true]}'),
            (19, 5, 7, 'Day 7: Authentication, JWT & Web Security', 'Prerequisite: Pass Day 6 Quiz (score >= 80%).', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":20,\"min\":80}],\"showc\":[true]}'),
            (20, 5, 8, 'Week 1 Culmination: Comprehensive Final Exam', 'Prerequisite: Pass Day 7 Quiz (score >= 80%). Encompasses all 7 sections.', NULL, 1, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":22,\"min\":80}],\"showc\":[true]}')
        ");

        // 5. Course Modules
        self::executeInsertIgnore($db, $driver, 'course_modules', ['id', 'course_id', 'section_id', 'modname', 'instance_id', 'name', 'intro', 'visible', 'completion', 'completionview', 'completiongrade', 'passinggrade', 'availability', 'sortorder', 'extra_data'], "
            (1, 1, 1, 'page', 1, 'Course Welcome & Orientation Guide', 'Essential guidelines and software tools for the semester.', 1, 1, 0, 0, 0, NULL, 1, '{\"content\":\"<h1>Welcome to CS501</h1><p>This course demonstrates Moodle Learning Delivery features.</p>\"}'),
            (2, 1, 2, 'resource', 2, 'System Architecture Overview Video & Slides', 'Foundations of scalable, fault-tolerant system design.', 1, 2, 1, 0, 0, NULL, 2, '{\"video_url\":\"https://sample-videos.com/video123.mp4\",\"duration\":\"15 mins\"}'),
            (3, 1, 2, 'quiz', 3, 'Module 1 Architecture Mastery Assessment', 'Test your knowledge on CAP theorem and microservice boundaries.', 1, 2, 1, 1, 80.0, NULL, 3, '{\"max_grade\":100, \"questions_count\":10}'),
            (4, 1, 4, 'scorm', 4, 'SCORM Standard: Microservice Patterns & Anti-patterns', 'Interactive e-learning package compliant with SCORM 1.2 & SCORM 2004 CMI data model.', 1, 2, 1, 1, 75.0, NULL, 1, '{\"package_type\":\"scorm_12\",\"manifest\":\"imsmanifest.xml\",\"version\":\"1.2\"}'),
            (5, 1, 5, 'h5pactivity', 1, 'H5P Interactive Scenario: Designing a Real-Time Event Bus', 'Simulate failure cascades and partition tolerance in an interactive branching scenario.', 1, 2, 1, 1, 70.0, NULL, 1, '{\"content_id\":1,\"h5p_type\":\"H5P.BranchingScenario\"}'),
            (6, 1, 3, 'lti', 1, 'LTI 1.3 Advantage: Cloud Sandbox Lab', 'Integrated third-party virtual cloud lab launched with OpenID Connect 1.3 JWT tokens.', 1, 2, 1, 0, 0, '{\"op\":\"&\",\"c\":[{\"type\":\"cohort\",\"id\":1},{\"type\":\"profile\",\"sf\":\"department\",\"op\":\"isequalto\",\"v\":\"Computer Science\"}],\"showc\":[true,true]}', 1, '{\"launch_url\":\"/lti/launch/sandbox\",\"registration_id\":1}'),
            (7, 1, 3, 'imscp', 1, 'IMS Content Package: Distributed Computing Reference Manual', 'Multi-chapter offline standard package with hierarchical navigation tree.', 1, 1, 0, 0, 0, NULL, 2, '{\"package_file\":\"distributed_manual.zip\",\"chapters\":[\"1. Consensus Algorithms\",\"2. Raft Protocol\",\"3. Paxos Decoded\"]}'),
            (8, 4, 11, 'h5pactivity', 2, 'Interactive Flashcards: Laboratory Safety & Security Protocols', 'Master lab safety rules with interactive flip cards and immediate recall scoring.', 1, 2, 1, 1, 80.0, NULL, 1, '{\"content_id\":2,\"h5p_type\":\"H5P.Flashcards\"}'),
            
            (9, 5, 13, 'resource', 9, 'Video Lesson: HTML5 & Modern Web Semantics', 'Master modern HTML5 layout landmarks and document outline.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/kUMe1FH4CHE\",\"content\":\"<p>In this lecture, we cover modern HTML5 tags including <code>&lt;header&gt;</code>, <code>&lt;main&gt;</code>, <code>&lt;article&gt;</code>, <code>&lt;section&gt;</code>, and ARIA accessibility standards.</p>\"}'),
            (10, 5, 13, 'quiz', 10, 'Day 1 Section Assessment: HTML5 Semantics', 'Test your understanding of semantic markup.', 1, 2, 1, 1, 80.0, NULL, 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (11, 5, 14, 'resource', 11, 'Video Lesson: CSS3 Flexbox & Grid Layouts', 'Learn 2D responsive page layout with CSS Grid and Flexbox.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/3YW65K655X8\",\"content\":\"<p>Explore CSS Grid properties like <code>grid-template-columns</code>, <code>gap</code>, <code>minmax()</code>, and <code>flex-direction</code>.</p>\"}'),
            (12, 5, 14, 'quiz', 12, 'Day 2 Section Assessment: CSS Flexbox & Grid', 'Test your CSS layout knowledge.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":10,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (13, 5, 15, 'resource', 13, 'Video Lesson: JavaScript Promises & Async/Await', 'Master async execution, promises, and the event loop.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/PoRJizFvM7s\",\"content\":\"<p>Deep-dive into microtask queues, non-blocking I/O, promise chaining, and error handling with try/catch.</p>\"}'),
            (14, 5, 15, 'quiz', 14, 'Day 3 Section Assessment: Async JavaScript', 'Validate your asynchronous programming mastery.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":12,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (15, 5, 16, 'resource', 15, 'Video Lesson: DOM Manipulation & Web Events', 'Learn DOM tree traversal and event delegation.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/y17RuWkWdn8\",\"content\":\"<p>Understand event bubbling, event target delegation, dynamic element creation, and performance optimization.</p>\"}'),
            (16, 5, 16, 'quiz', 16, 'Day 4 Section Assessment: DOM Operations', 'Assess your DOM manipulation skills.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":14,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (17, 5, 17, 'resource', 17, 'Video Lesson: Building RESTful APIs with Node.js & Express', 'Build scalable REST microservices.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/L72fhGm1TFE\",\"content\":\"<p>Learn Express routing, custom middleware pipelines, request parsing, and HTTP status codes.</p>\"}'),
            (18, 5, 17, 'quiz', 18, 'Day 5 Section Assessment: REST API Design', 'Evaluate your REST API knowledge.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":16,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (19, 5, 18, 'resource', 19, 'Video Lesson: Relational Data Modeling & PostgreSQL', 'Design normalized schemas and write SQL queries.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/qw--VYLpxG4\",\"content\":\"<p>Master primary/foreign keys, joins, indexes, transactions, and ACID properties.</p>\"}'),
            (20, 5, 18, 'quiz', 20, 'Day 6 Section Assessment: Databases & SQL', 'Validate your SQL & database design skills.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":18,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (21, 5, 19, 'resource', 21, 'Video Lesson: Authentication, JWT & Security Fundamentals', 'Secure web applications against vulnerabilities.', 1, 2, 1, 0, 0, NULL, 1, '{\"video_url\":\"https://www.youtube.com/embed/mbsmsi7l3r4\",\"content\":\"<p>Implement bcrypt password hashing, RS256 JWT tokens, XSS sanitation, and CSRF tokens.</p>\"}'),
            (22, 5, 19, 'quiz', 22, 'Day 7 Section Assessment: Web Security & Auth', 'Test your web security understanding.', 1, 2, 1, 1, 80.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":20,\"min\":80}],\"showc\":[true]}', 2, '{\"max_grade\":100, \"questions_count\":5}'),
            (23, 5, 20, 'quiz', 23, 'General Comprehensive Weekly Exam (Sections 1-7)', 'Encompasses topics from all 7 daily sections of Week 1.', 1, 2, 1, 1, 85.0, '{\"op\":\"&\",\"c\":[{\"type\":\"grade\",\"cm\":22,\"min\":80}],\"showc\":[true]}', 1, '{\"max_grade\":100, \"questions_count\":25}')
        ");

        // 6. Content Bank
        $flashcardsConfig = json_encode([
            'title' => 'Laboratory Safety & Security Protocols',
            'cards' => [
                ['question' => 'What is the first step in case of a chemical spill?', 'answer' => 'Alert everyone nearby and notify lab safety officer immediately.'],
                ['question' => 'Where should solvent waste containers be stored?', 'answer' => 'Inside a dedicated fire-rated flammable storage cabinet.'],
                ['question' => 'What PPE is mandatory in wet laboratory areas?', 'answer' => 'ANSI-approved safety goggles, chemical-resistant gloves, and lab coat.']
            ]
        ]);

        $scenarioConfig = json_encode([
            'title' => 'Designing a Real-Time Event Bus',
            'nodes' => [
                [
                    'id' => 'start',
                    'title' => 'System Under High Load',
                    'text' => 'Your message queue broker is experiencing a sudden 5x spike in ingestion rate. Unprocessed message backlog is growing rapidly.',
                    'choices' => [
                        ['text' => 'Scale consumer workers horizontally across nodes', 'next' => 'good_scaling', 'score' => 50],
                        ['text' => 'Drop old messages immediately without dead-letter queue', 'next' => 'data_loss', 'score' => 0]
                    ]
                ],
                [
                    'id' => 'good_scaling',
                    'title' => 'Partition Rebalancing',
                    'text' => 'Consumers scaled successfully. However, partition rebalance caused a temporary 5-second pause. How will you prevent this?',
                    'choices' => [
                        ['text' => 'Implement cooperative sticky partition assignor', 'next' => 'success', 'score' => 50],
                        ['text' => 'Switch to a single synchronous HTTP request queue', 'next' => 'bottleneck', 'score' => 10]
                    ]
                ],
                [
                    'id' => 'data_loss',
                    'title' => 'Unrecoverable Data Loss!',
                    'text' => 'Critical transaction records were lost permanently.',
                    'choices' => []
                ],
                [
                    'id' => 'bottleneck',
                    'title' => 'System Bottlenecked',
                    'text' => 'Synchronous HTTP collapsed under backpressure.',
                    'choices' => []
                ],
                [
                    'id' => 'success',
                    'title' => 'Resilient Architecture Achieved!',
                    'text' => 'Cooperative rebalancing eliminated consumer lag spikes without disruption.',
                    'choices' => []
                ]
            ]
        ]);

        $interactiveVideoConfig = json_encode([
            'title' => 'Interactive Video: Distributed Consensus & Raft Protocol',
            'video_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
            'interactions' => [
                [
                    'timestamp' => 5,
                    'type' => 'question',
                    'title' => 'Leader Election Checkpoint',
                    'question' => 'What trigger initiates a new election term in Raft?',
                    'options' => ['Heartbeat timeout from the current leader', 'User manually clicks restart', 'Random CPU spike'],
                    'correct' => 0
                ]
            ]
        ]);

        self::executeInsertIgnore($db, $driver, 'content_bank', ['id', 'user_id', 'name', 'contenttype', 'contenttype_plugin', 'visibility', 'config_json', 'version'], "
            (1, 3, 'Designing a Real-Time Event Bus', 'h5p', 'H5P.BranchingScenario', 1, '{$scenarioConfig}', 1),
            (2, 3, 'Laboratory Safety & Security Protocols', 'h5p', 'H5P.Flashcards', 1, '{$flashcardsConfig}', 1),
            (3, 3, 'Distributed Consensus & Raft Protocol', 'h5p', 'H5P.InteractiveVideo', 1, '{$interactiveVideoConfig}', 1)
        ");

        // 7. LTI Registrations
        self::executeInsertIgnore($db, $driver, 'lti_registrations', ['id', 'name', 'client_id', 'deployment_id', 'platform_id', 'auth_login_url', 'auth_token_url', 'key_set_url', 'tool_url', 'is_provider'], "
            (1, 'Cloud Sandbox Virtual Lab (External Tool)', 'client-sandbox-7890', 'dep-2026-01', 'http://localhost:8080', '/lti/oidc/login', '/lti/token', '/lti/jwks', 'http://localhost:8080/lti/tool-endpoint', 0),
            (2, 'Moodle Standalone LMS as LTI 1.3 Provider', 'moodle-provider-1234', 'dep-moodle-01', 'http://localhost:8080', '/lti/provider/login', '/lti/provider/token', '/lti/provider/jwks', '/lti/provider/launch', 1)
        ");

        // 8. Initial Completions for Alice
        self::executeInsertIgnore($db, $driver, 'course_completions', ['user_id', 'cm_id', 'completion_state', 'grade', 'viewed', 'timemodified'], "
            (1, 1, 1, NULL, 1, {$now}),
            (1, 2, 1, NULL, 1, {$now}),
            (1, 3, 2, 92.5, 1, {$now}),
            (2, 1, 1, NULL, 1, {$now})
        ");

        // 9. Social Forum Discussions for Course 3
        $t1 = $now - 7200;   // 2 hours ago
        $t2 = $now - 86400;  // yesterday
        $t3 = $now - 259200; // 3 days ago
        self::executeInsertIgnore($db, $driver, 'course_discussions',
            ['id', 'course_id', 'user_id', 'subject', 'body', 'reply_count', 'created_at', 'updated_at'], "
            (1, 3, 3, 'Welcome everyone! Introduce yourselves and your research interests',
             'Please share a brief background and what you hope to achieve in this community.', 14, {$t1}, {$t1}),
            (2, 3, 1, 'Group Study Session: CAP Theorem & Consistency Models',
             'Proposing a virtual study group this weekend to work through the CAP theorem exercises.', 6, {$t2}, {$t2}),
            (3, 3, 2, 'Resource sharing: Best visualizers for consensus algorithms',
             'Found some great Raft and Paxos visualizers — sharing links in the replies.', 3, {$t3}, {$t3})
        ");
    }
}
