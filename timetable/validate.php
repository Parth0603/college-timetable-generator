<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/timetable_service.php';
login_required();

$db = db();
$timetableId = query_int('timetable_id', (int)$db->query('SELECT id FROM timetables ORDER BY generated_at DESC LIMIT 1')->fetchColumn());
$scope = $timetableId ? timetable_scope($db, $timetableId) : null;
[$checks, $issues] = $scope
    ? timetable_checks($db, $timetableId, (int)$scope['semester_id'])
    : [[['Timetable data', 'No timetable available']], []];
$pageTitle = 'Validate Timetable';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
<div class="col-xl-5"><div class="card"><div class="card-header"><strong>Hard constraint checks</strong></div><div class="card-body">
<?php foreach ($checks as $check): ?>
<div class="d-flex justify-content-between border-bottom py-2"><span><?= e($check[0]) ?></span><strong class="<?= $check[1] === 'Passed' ? 'text-success' : 'text-danger' ?>"><?= e($check[1]) ?></strong></div>
<?php endforeach; ?>
</div></div></div>
<div class="col-xl-7"><div class="card"><div class="card-header"><strong>Detected issues</strong></div><div class="card-body">
<?php if (!$issues): ?><div class="alert alert-success mb-0">No double-booking issues detected.</div><?php else: ?>
<table class="table"><thead><tr><th>Type</th><th>Day</th><th>Slot</th><th>Count</th></tr></thead><tbody>
<?php foreach ($issues as $issue): ?>
<tr><td>Occupancy conflict</td><td><?= (int)$issue['working_day_id'] ?></td><td><?= (int)$issue['time_slot_id'] ?></td><td><?= (int)$issue['total'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
