<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/timetable_service.php';
login_required();

$db = db();
$versions = fetch_all($db, 'SELECT t.id, CONCAT(ay.name, \' / \', s.name, \' / v\', t.version_number, \' / \', t.status) AS label FROM timetables t JOIN academic_years ay ON ay.id=t.academic_year_id JOIN semesters s ON s.id=t.semester_id ORDER BY t.generated_at DESC, t.id DESC');
$timetableId = filter_input(INPUT_GET, 'timetable_id', FILTER_VALIDATE_INT);
if (!in_array($timetableId, array_map('intval', array_column($versions, 'id')), true)) {
    $timetableId = (int)($versions[0]['id'] ?? 0);
}
if (!$timetableId) {
    $pageTitle = 'View Timetable';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="card"><div class="card-body workflow-card">
        <h2 class="section-heading">No timetables yet</h2>
        <p class="text-muted">Generate a draft to see the weekly schedule by section, teacher, or classroom.</p>
        <a class="btn btn-primary" href="generate.php">Generate timetable</a>
    </div></div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$scope = timetable_scope($db, $timetableId);
$mode = in_array($_GET['mode'] ?? 'section', ['section','teacher','classroom'], true) ? ($_GET['mode'] ?? 'section') : 'section';

if ($mode === 'section') {
    $resources = fetch_all($db, 'SELECT id, name AS label FROM sections WHERE semester_id=? ORDER BY name', [(int)$scope['semester_id']]);
} elseif ($mode === 'teacher') {
    $resources = fetch_all($db, 'SELECT DISTINCT t.id, t.name AS label FROM teachers t JOIN timetable_entries te ON te.teacher_id=t.id WHERE te.timetable_id=? ORDER BY t.name', [$timetableId]);
} else {
    $resources = fetch_all($db, 'SELECT DISTINCT c.id, c.name AS label FROM classrooms c JOIN timetable_entries te ON te.classroom_id=c.id WHERE te.timetable_id=? ORDER BY c.name', [$timetableId]);
}
$resourceId = filter_input(INPUT_GET, 'resource_id', FILTER_VALIDATE_INT);
if (!in_array($resourceId, array_map('intval', array_column($resources, 'id')), true)) {
    $resourceId = (int)($resources[0]['id'] ?? 0);
}

[$scope, $days, $slots, $cells] = timetable_grid($db, $timetableId, $mode, $resourceId);
$pageTitle = 'View Timetable';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
    <form class="card card-body" method="get" data-timetable-filters>
        <div class="row g-3 align-items-end">
            <div class="col-md-5"><label class="form-label" for="timetable-select">Version</label>
                <select class="form-select" id="timetable-select" name="timetable_id">
                    <?= option_list($versions, $timetableId) ?>
                </select>
            </div>
            <div class="col-6 col-md-2"><label class="form-label" for="timetable-mode">View by</label>
                <select class="form-select" id="timetable-mode" name="mode">
                    <option value="section" <?= $mode === 'section' ? 'selected' : '' ?>>Section</option>
                    <option value="teacher" <?= $mode === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="classroom" <?= $mode === 'classroom' ? 'selected' : '' ?>>Classroom</option>
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="form-label" for="timetable-resource"><?= e(ucfirst($mode)) ?></label>
                <select class="form-select" id="timetable-resource" name="resource_id"><?= option_list($resources, $resourceId) ?></select>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Apply</button></div>
        </div>
    </form>
</div>
<div class="timetable-card">
<div class="schedule-heading">
    <div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <h2 class="section-heading mb-0"><?= e($scope['semester']) ?> · v<?= (int)$scope['version_number'] ?></h2>
            <span class="badge status-<?= e(strtolower($scope['status'])) ?>"><?= e(ucfirst(strtolower($scope['status']))) ?></span>
        </div>
        <p class="text-muted small mb-0 mt-2"><?= e($scope['department'] . ' · ' . $scope['academic_year']) ?> · Quality score <?= (int)$scope['quality_score'] ?>/100</p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a class="btn btn-sm btn-outline-secondary" href="validate.php?timetable_id=<?= $timetableId ?>">Validate</a>
        <a class="btn btn-sm btn-outline-secondary" href="export.php?timetable_id=<?= $timetableId ?>&amp;mode=<?= e($mode) ?>&amp;resource_id=<?= $resourceId ?>&amp;format=print">Print</a>
        <a class="btn btn-sm btn-primary" href="export.php?timetable_id=<?= $timetableId ?>&amp;mode=<?= e($mode) ?>&amp;resource_id=<?= $resourceId ?>&amp;format=pdf"><i class="bi bi-download" aria-hidden="true"></i> Download PDF</a>
    </div>
</div>
<?php if ($days): ?>
<div class="day-control no-print" hidden>
    <label for="schedule-day" class="form-label">Day</label>
    <select id="schedule-day" class="form-select" aria-controls="weekly-schedule">
        <?php foreach ($days as $day): ?><option value="<?= (int)$day['id'] ?>"><?= e($day['day_name']) ?></option><?php endforeach; ?>
    </select>
</div>
<?php endif; ?>
<div class="table-responsive" tabindex="0" role="region" aria-label="Weekly timetable grid">
<table class="timetable-table" id="weekly-schedule">
<thead><tr><th scope="col">Time</th><?php foreach ($days as $day): ?><th scope="col" data-day="<?= (int)$day['id'] ?>"><?= e($day['day_name']) ?></th><?php endforeach; ?></tr></thead>
<tbody>
<?php foreach ($slots as $slot): ?>
<tr>
    <th scope="row"><?= e($slot['label']) ?><div class="text-muted small"><?= e(date('g:i A', strtotime($slot['start_time']))) ?> – <?= e(date('g:i A', strtotime($slot['end_time']))) ?></div></th>
    <?php foreach ($days as $day): ?>
        <?php if ((int)$slot['is_break'] === 1): ?>
            <td class="timetable-break" data-day="<?= (int)$day['id'] ?>">Break</td>
        <?php else: $items = $cells[(int)$day['id']][(int)$slot['id']] ?? []; ?>
            <td data-day="<?= (int)$day['id'] ?>">
                <?php if (!$items): ?><span class="timetable-empty">Free</span><?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <div class="schedule-entry<?= (int)$item['is_practical'] ? ' timetable-practical' : '' ?>">
                        <a class="timetable-cell-subject" href="edit.php?timetable_id=<?= $timetableId ?>&amp;entry_id=<?= (int)$item['timetable_entry_id'] ?>" aria-label="<?= e('Edit ' . $item['subject_name']) ?>"><?= e($item['subject_name']) ?></a>
                        <div class="timetable-cell-meta">
                            <?= e($item['teacher_name']) ?><br>
                            <?= e($item['room_name']) ?><?php if ($mode !== 'section'): ?> &middot; <?= e($item['section_name']) ?><?php endif; ?>
                            <?php if ($item['is_practical']): ?><br><strong>Practical</strong><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </td>
        <?php endif; ?>
    <?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
