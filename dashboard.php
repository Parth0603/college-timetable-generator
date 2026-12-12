<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/timetable_service.php';
account_required();

$db = db();
$admin = is_admin();
$teacherId = current_teacher_id();
$opening = !empty($_SESSION['book_opening']);
unset($_SESSION['book_opening']);
$spread = $admin && ($_GET['spread'] ?? '') !== 'timetable' ? 'setup' : 'timetable';
$bookUrl = url('dashboard.php');
$scheduleUrl = $bookUrl . '?spread=timetable';
$setup = [
    'Academic structure' => ['Academic years' => 'academic-years', 'Departments' => 'departments', 'Semesters' => 'semesters', 'Sections' => 'sections'],
    'Teaching resources' => ['Teachers' => 'teachers', 'Subjects' => 'subjects', 'Teacher assignments' => 'teacher-subjects', 'Classrooms & labs' => 'classrooms'],
    'Scheduling rules' => ['Working days' => 'working-days', 'Time slots' => 'time-slots', 'Teacher availability' => 'availability', 'Weekly requirements' => 'requirements'],
];
if ($admin) {
    $years = fetch_all($db, 'SELECT id, name FROM academic_years ORDER BY is_active DESC, start_date DESC');
    $departments = fetch_all($db, 'SELECT id, name FROM departments ORDER BY name');
    $semesters = fetch_all($db, 'SELECT id, name, academic_year_id, department_id FROM semesters ORDER BY semester_number');
    $generateViewUrl = $scheduleUrl;
}
$publicationFilter = $admin ? '' : "WHERE t.status='PUBLISHED'";
if ($teacherId) {
    $publicationFilter .= ' AND EXISTS (SELECT 1 FROM timetable_entries te WHERE te.timetable_id=t.id AND te.teacher_id=?)';
}
$versions = fetch_all($db, "SELECT t.id, CONCAT(s.name, ' / v', t.version_number, ' / ', t.status) AS label
    FROM timetables t JOIN semesters s ON s.id=t.semester_id $publicationFilter ORDER BY t.generated_at DESC, t.id DESC",
    $teacherId ? [$teacherId] : []);
$timetableId = (int)($versions[0]['id'] ?? 0);
$requestedId = filter_input(INPUT_GET, 'timetable_id', FILTER_VALIDATE_INT);
if (in_array($requestedId, array_map('intval', array_column($versions, 'id')), true)) $timetableId = $requestedId;
$modeLabels = ['section' => 'Section', 'teacher' => 'Teacher', 'classroom' => 'Room'];
$mode = $teacherId ? 'teacher' : ($_GET['mode'] ?? 'section');
if (!is_string($mode) || !isset($modeLabels[$mode])) $mode = 'section';

if ($timetableId) {
    $scope = timetable_scope($db, $timetableId);
    $resourceId = $teacherId;
    if (!$teacherId) {
        $resources = timetable_resources($db, $timetableId, (int)$scope['semester_id'], $mode);
        $resourceId = filter_input(INPUT_GET, 'resource_id', FILTER_VALIDATE_INT);
        if (!in_array($resourceId, array_map('intval', array_column($resources, 'id')), true)) $resourceId = (int)($resources[0]['id'] ?? 0);
    }
    [, $days, $slots, $cells] = timetable_grid($db, $timetableId, $mode, $resourceId);
    $checks = $teacherId ? [] : timetable_checks($db, $timetableId, (int)$scope['semester_id'])[0];
    $sessionQuery = 'SELECT COUNT(*) AS sessions, COALESCE(SUM(periods_count), 0) AS periods FROM timetable_entries WHERE timetable_id=?';
    $sessions = $teacherId
        ? fetch_one($db, $sessionQuery . ' AND teacher_id=?', [$timetableId, $teacherId])
        : fetch_one($db, $sessionQuery, [$timetableId]);
    $pdfUrl = url('timetable/export.php') . '?' . http_build_query([
        'timetable_id' => $timetableId, 'mode' => $mode, 'resource_id' => $resourceId, 'format' => 'pdf',
    ]);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>Campus Ledger · Workspace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(url('assets/css/ledger.css') . '?v=' . filemtime(__DIR__ . '/assets/css/ledger.css')) ?>" rel="stylesheet">
    <script src="<?= e(url('assets/js/ledger.js') . '?v=' . filemtime(__DIR__ . '/assets/js/ledger.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body class="ledger desk">
<main class="desk-shell">
    <h1 class="ledger-sr">Campus Ledger workspace</h1>
    <?php foreach (get_flashes() as $flash): ?><p class="desk-notice" role="status"><?= e($flash['message']) ?></p><?php endforeach; ?>
    <div class="book<?= $opening ? ' book-opening' : '' ?>" id="workspace-book" data-spread="<?= e($spread) ?>">
        <?php if ($admin): ?>
        <div class="book-spread" data-book-spread="setup" <?= $spread !== 'setup' ? 'hidden' : '' ?>>
            <section class="book-leaf left-leaf" aria-labelledby="setup-heading">
                <div class="running-head">Campus Ledger <span>Semester planning</span></div>
                <div class="leaf-content">
                <h2 id="setup-heading" tabindex="-1">Setup</h2>
                <p class="leaf-intro">Manage the records your timetable is built from.</p>
                <div class="setup-index">
                    <?php foreach ($setup as $group => $links): ?>
                        <details>
                            <summary><?= e($group) ?></summary>
                            <ul>
                                <?php foreach ($links as $label => $module): ?>
                                    <li><a href="<?= e(url('modules/' . $module . '/index.php')) ?>"><?= e($label) ?> <span aria-hidden="true">↗</span></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endforeach; ?>
                </div>
                </div>
                <div class="leaf-edge"><a href="<?= e(url('logout.php')) ?>">Sign out</a></div>
            </section>
            <section class="book-leaf right-leaf" aria-labelledby="generate-heading">
                <div class="running-head">Campus Ledger <span>New draft</span></div>
                <div class="leaf-content">
                <h2 id="generate-heading">Generate</h2>
                <p class="leaf-intro">Choose a semester to schedule all its sections together.</p>
                <?php require __DIR__ . '/includes/generate_form.php'; ?>
                </div>
                <div class="leaf-edge edge-right"><a class="turn-link" data-turn="timetable" href="<?= e($scheduleUrl) ?>">Timetable &amp; reports <span aria-hidden="true">→</span></a></div>
            </section>
        </div>
        <?php endif; ?>
        <div class="book-spread" data-book-spread="timetable" <?= $spread !== 'timetable' ? 'hidden' : '' ?>>
            <section class="book-leaf left-leaf" aria-labelledby="timetable-heading">
                <div class="running-head">Campus Ledger <span>Weekly schedule</span></div>
                <div class="leaf-content">
                <h2 id="timetable-heading" tabindex="-1"><?= $teacherId ? 'My timetable' : 'Timetable' ?></h2>
                <?php if ($teacherId): ?><p class="leaf-intro"><?= e($_SESSION['teacher_name']) ?></p><?php endif; ?>
                <?php if ($timetableId): ?>
                    <?php if (!$teacherId): ?>
                    <div class="view-tabs" aria-label="View timetable by">
                        <?php foreach ($modeLabels as $value => $label): ?>
                            <a href="<?= e($scheduleUrl . '&timetable_id=' . $timetableId . '&mode=' . $value) ?>" data-book-update <?= $value === $mode ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <form class="book-filters" action="<?= e($bookUrl) ?>" method="get" data-book-filters>
                        <input type="hidden" name="spread" value="timetable">
                        <input type="hidden" name="mode" value="<?= e($mode) ?>">
                        <label>Version<select name="timetable_id"><?= option_list($versions, $timetableId) ?></select></label>
                        <?php if (!$teacherId): ?><label><?= e($modeLabels[$mode]) ?><select name="resource_id"><?= option_list($resources, $resourceId) ?></select></label><?php endif; ?>
                        <button type="submit">Apply</button>
                    </form>
                    <div class="book-grid" tabindex="0" role="region" aria-label="Weekly schedule grid">
                        <table>
                            <thead><tr><th scope="col">Time</th><?php foreach ($days as $day): ?><th scope="col" title="<?= e($day['day_name']) ?>"><?= e(substr($day['day_name'], 0, 3)) ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                            <?php foreach ($slots as $slot): ?>
                                <tr>
                                    <th scope="row"><?= e(substr($slot['start_time'], 0, 5)) ?></th>
                                    <?php if ((int)$slot['is_break']): ?>
                                        <td class="grid-break" colspan="<?= max(1, count($days)) ?>"><?= e($slot['label'] ?: 'Break') ?></td>
                                    <?php else: ?>
                                        <?php foreach ($days as $day): ?>
                                            <td>
                                                <?php $entries = $cells[(int)$day['id']][(int)$slot['id']] ?? []; ?>
                                                <?php foreach ($entries as $entry): ?>
                                                    <?php $tone = (int)$entry['is_practical'] ? 'grid-entry practical' : 'grid-entry'; ?>
                                                    <?php $detail = $entry['subject_name'] . ' · ' . $entry['teacher_name'] . ' · ' . $entry['room_name'] . ' · ' . $entry['section_name']; ?>
                                                    <?php if ($admin): ?>
                                                        <a class="<?= $tone ?>" title="<?= e($detail) ?>" aria-label="<?= e('Edit ' . $detail) ?>" href="<?= e(url('timetable/edit.php') . '?timetable_id=' . $timetableId . '&entry_id=' . $entry['timetable_entry_id'] . '&from=ledger') ?>"><?= e($entry['code']) ?></a>
                                                    <?php else: ?>
                                                        <span class="<?= $tone ?>" title="<?= e($detail) ?>"><?= e($entry['code']) ?></span>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <?php if (!$entries): ?><span class="grid-free">—<span class="ledger-sr"> Free</span></span><?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="grid-key"><span></span> Practical session<?= $admin ? ' · Select a session to edit it' : '' ?></p>
                <?php else: ?>
                    <p class="leaf-intro"><?= $admin ? 'Generate a draft to view the weekly schedule.' : ($teacherId ? 'Your assigned classes will appear when an administrator publishes a timetable.' : 'Published timetables will appear here.') ?></p>
                <?php endif; ?>
                </div>
                <div class="leaf-edge">
                    <?php if ($admin): ?><a class="turn-link" data-turn="setup" href="<?= e($bookUrl) ?>"><span aria-hidden="true">←</span> Setup &amp; generate</a>
                    <?php else: ?><a href="<?= e(url('logout.php')) ?>">Sign out</a><?php endif; ?>
                </div>
            </section>
            <section class="book-leaf right-leaf" aria-labelledby="reports-heading">
                <div class="running-head">Campus Ledger <span>Checks &amp; export</span></div>
                <div class="leaf-content">
                <h2 id="reports-heading">Reports</h2>
                <?php if ($timetableId): ?>
                    <p class="leaf-intro"><?= e($scope['semester']) ?> · v<?= (int)$scope['version_number'] ?> · <?= e(ucfirst(strtolower($scope['status']))) ?></p>
                    <dl class="report-stats">
                        <div><dt>Sessions</dt><dd><?= (int)$sessions['sessions'] ?></dd></div>
                        <div><dt>Occupied periods</dt><dd><?= (int)$sessions['periods'] ?></dd></div>
                    </dl>
                    <?php if ($checks): ?><ul class="report-checks">
                        <?php foreach ($checks as [$label, $status]): ?>
                            <li><span><?= e($label) ?></span><strong class="<?= $status === 'Passed' ? 'passed' : 'failed' ?>"><?= $status === 'Passed' ? '✓ ' : '' ?><?= e($status) ?></strong></li>
                        <?php endforeach; ?>
                    </ul><?php endif; ?>
                    <a class="ink-button" href="<?= e($pdfUrl) ?>">Download PDF <span aria-hidden="true">↓</span></a>
                    <?php if (!$teacherId): ?>
                    <a class="report-progress-link" href="<?= e(url('timetable/progress.php') . '?' . http_build_query([
                        'timetable_id' => $timetableId,
                        'section_id' => $mode === 'section' ? $resourceId : null,
                    ])) ?>">Teaching progress <span aria-hidden="true">↗</span></a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="leaf-intro">Validation and PDF export will be available when there is a timetable to view.</p>
                <?php endif; ?>
                </div>
                <?php if ($admin): ?><div class="leaf-edge edge-right"><a href="<?= e(url('timetable/history.php')) ?>">Version history <span aria-hidden="true">↗</span></a></div><?php endif; ?>
            </section>
        </div>
        <?php if ($opening): ?><div class="opening-cover" aria-hidden="true"><span class="cover-title">Campus<br><i>Ledger.</i></span></div><?php endif; ?>
    </div>
    <p class="ledger-sr" id="book-status" role="status"></p>
</main>
</body>
</html>
