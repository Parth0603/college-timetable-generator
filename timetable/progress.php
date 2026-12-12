<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lecture_progress.php';
account_required();
if (current_teacher_id()) {
    http_response_code(403);
    exit('Open your dashboard to view your assigned timetable.');
}

$db = db();
$admin = is_admin();
$timetableId = query_int('timetable_id', 0);
$timetable = fetch_one($db, 'SELECT t.status, t.semester_id, s.name AS semester, ay.start_date, ay.end_date
    FROM timetables t JOIN semesters s ON s.id=t.semester_id
    JOIN academic_years ay ON ay.id=t.academic_year_id WHERE t.id=?', [$timetableId]);
if (!$timetable || (!$admin && $timetable['status'] !== 'PUBLISHED')) {
    http_response_code(404);
    exit('Timetable not found.');
}

$sections = fetch_all($db, 'SELECT id, name AS label FROM sections WHERE semester_id=? ORDER BY name', [$timetable['semester_id']]);
$sectionId = query_int('section_id', 0);
if (!in_array($sectionId, array_map('intval', array_column($sections, 'id')), true)) {
    $sectionId = (int)($sections[0]['id'] ?? 0);
}
$timezone = new DateTimeZone('Asia/Kolkata');
$now = new DateTimeImmutable('now', $timezone);
$defaultDate = max($timetable['start_date'], min($timetable['end_date'], $now->format('Y-m-d')));
$dateString = $_GET['date'] ?? $defaultDate;
$date = is_string($dateString) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateString)
    ? DateTimeImmutable::createFromFormat('!Y-m-d', $dateString, $timezone)
    : false;
if (!$date || $date->format('Y-m-d') !== $dateString || $dateString < $timetable['start_date'] || $dateString > $timetable['end_date']) {
    http_response_code(400);
    exit('Choose a valid date within the timetable’s academic year.');
}

$canRecord = $admin && $timetable['status'] === 'PUBLISHED';
$pageUrl = url('timetable/progress.php');
$returnUrl = $pageUrl . '?' . http_build_query(['timetable_id' => $timetableId, 'section_id' => $sectionId, 'date' => $dateString]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    login_required();
    require_csrf();
    try {
        $seconds = record_completed_lecture($db, $timetableId, $sectionId, post_int('entry_id', 0), $date, $now);
        redirect_with_flash($returnUrl, 'Lecture recorded. ' . teaching_hours($seconds) . ' hours added.');
    } catch (DomainException $exception) {
        redirect_with_flash($returnUrl, $exception->getMessage(), 'warning');
    }
}

$progress = section_teaching_progress($db, $sectionId);
$lectures = $admin ? scheduled_lectures($db, $timetableId, $sectionId, $date) : [];
$pageTitle = 'Teaching Progress';
$backToSchedule = url('dashboard.php') . '?' . http_build_query([
    'spread' => 'timetable', 'timetable_id' => $timetableId, 'resource_id' => $sectionId,
]);
require __DIR__ . '/../includes/header.php';
?>
<p class="leaf-intro"><?= e($timetable['semester']) ?> · Teaching hours by section</p>
<?php if (!$sections): ?>
    <p>No sections are available for this semester.</p>
<?php else: ?>
    <form action="<?= e($pageUrl) ?>" method="get" class="d-flex gap-3 align-items-end flex-wrap mb-4">
        <input type="hidden" name="timetable_id" value="<?= $timetableId ?>">
        <label>Section
            <select name="section_id" class="form-select"><?= option_list($sections, $sectionId) ?></select>
        </label>
        <?php if ($admin): ?>
            <label>Lecture date
                <input name="date" type="date" class="form-control" value="<?= e($dateString) ?>"
                    min="<?= e($timetable['start_date']) ?>" max="<?= e($timetable['end_date']) ?>" required>
            </label>
        <?php endif; ?>
        <button type="submit" class="btn btn-outline-primary">Apply</button>
    </form>

    <div class="row g-4">
        <section class="<?= $admin ? 'col-xl-5' : 'col-12' ?>" aria-labelledby="subject-totals">
            <h2 id="subject-totals" class="h5">Hours completed</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">Subject</th><th scope="col">Completed / Target</th></tr></thead>
                    <tbody>
                    <?php foreach ($progress as $subject): ?>
                        <tr>
                            <td><strong><?= e($subject['code']) ?></strong> · <?= e($subject['name']) ?></td>
                            <td><?= e(teaching_hours((int)$subject['completed_seconds'])) ?> h /
                                <?= $subject['semester_hours'] === null ? 'Target pending' : (int)$subject['semester_hours'] . ' h' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$progress): ?><tr><td colspan="2">No subjects assigned to this section.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php if ($admin): ?>
            <section class="col-xl-7" aria-labelledby="scheduled-lectures">
                <h2 id="scheduled-lectures" class="h5"><?= e($date->format('l, j M Y')) ?> · Scheduled sessions</h2>
                <p class="leaf-intro">
                    <?php if ($canRecord): ?>Mark lectures or labs complete once they finish. Times are shown in IST.
                    <?php else: ?>Use a published timetable to record completed sessions.<?php endif; ?>
                </p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th scope="col">Time (IST)</th><th scope="col">Subject</th><th scope="col">Hours</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($lectures as $lecture): ?>
                            <tr>
                                <td><?= e(substr($lecture['start_time'], 0, 5) . '–' . substr($lecture['end_time'], 0, 5)) ?></td>
                                <td><?= e($lecture['code']) ?></td>
                                <td><?= e(teaching_hours((int)$lecture['duration_seconds'])) ?></td>
                                <td>
                                    <?php if ($lecture['already_recorded']): ?>
                                        <span class="text-success">Recorded</span>
                                    <?php elseif (!$canRecord): ?>
                                        <span class="text-muted">Unavailable</span>
                                    <?php elseif ($dateString . ' ' . $lecture['end_time'] > $now->format('Y-m-d H:i:s')): ?>
                                        <span class="text-muted">Pending</span>
                                    <?php else: ?>
                                        <form method="post" action="<?= e($returnUrl) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="entry_id" value="<?= (int)$lecture['id'] ?>">
                                            <button class="btn btn-sm btn-primary" type="submit">Mark complete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$lectures): ?><tr><td colspan="4">No sessions scheduled for this date.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
