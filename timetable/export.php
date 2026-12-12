<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/timetable_service.php';
require_once __DIR__ . '/../includes/pdf.php';
account_required();

$timetableId = query_int('timetable_id', 0);
$mode = in_array($_GET['mode'] ?? 'section', ['section','teacher','classroom'], true) ? ($_GET['mode'] ?? 'section') : 'section';
$resourceId = query_int('resource_id', 0);
$format = in_array($_GET['format'] ?? 'print', ['print','pdf','html'], true) ? ($_GET['format'] ?? 'print') : 'print';

$db = db();
$teacherId = current_teacher_id();
if ($teacherId && ($mode !== 'teacher' || $resourceId !== $teacherId)) {
    http_response_code(403);
    exit('Teachers can only export their own timetable.');
}

$version = fetch_one($db, 'SELECT semester_id, status FROM timetables WHERE id=?', [$timetableId]);
if (!$version || (!is_admin() && $version['status'] !== 'PUBLISHED')) {
    http_response_code(404);
    exit('Timetable not found.');
}

$resources = array_column(timetable_resources($db, $timetableId, (int)$version['semester_id'], $mode), 'label', 'id');
if (!isset($resources[$resourceId])) {
    http_response_code(404);
    exit('Timetable resource not found.');
}

[$scope, $days, $slots, $cells] = timetable_grid($db, $timetableId, $mode, $resourceId);
$resourceName = $resources[$resourceId];

if ($format === 'pdf') {
    $pdf = new SimplePdf();
    $left = 28;
    $top = 484;
    $timeWidth = 94;
    $dayWidth = (842 - 2 * $left - $timeWidth) / max(1, count($days));
    $rowHeight = 62;
    $pages = array_chunk($slots, 7) ?: [[]];
    foreach ($pages as $pageNumber => $pageSlots) {
        $pdf->text($left, 555, COLLEGE_NAME, 18, true);
        $pdf->text($left, 535, $scope['department'] . ' | ' . $scope['academic_year'] . ' | ' . $scope['semester'], 10);
        $pdf->text($left, 519, ucfirst($mode) . ' timetable: ' . $resourceName, 11, true);
        $pdf->cell($left, $top, $timeWidth, 25, 'Time', true);
        foreach ($days as $index => $day) {
            $pdf->cell($left + $timeWidth + $index * $dayWidth, $top, $dayWidth, 25, $day['day_name'], true);
        }

        $y = $top - $rowHeight;
        foreach ($pageSlots as $slot) {
            $time = substr($slot['start_time'], 0, 5) . ' - ' . substr($slot['end_time'], 0, 5);
            $pdf->cell($left, $y, $timeWidth, $rowHeight, $time . "\n" . $slot['label']);
            foreach ($days as $index => $day) {
                $entry = $cells[(int)$day['id']][(int)$slot['id']][0] ?? null;
                $text = '-';
                if ((int)$slot['is_break'] === 1) {
                    $text = 'Break';
                } elseif ($entry) {
                    $details = [$entry['code'] . ' ' . $entry['subject_name']];
                    if ($mode !== 'teacher') $details[] = $entry['teacher_name'];
                    if ($mode !== 'classroom') $details[] = $entry['room_name'];
                    if ($mode !== 'section') $details[] = $entry['section_name'];
                    $text = implode("\n", $details);
                }
                $pdf->cell($left + $timeWidth + $index * $dayWidth, $y, $dayWidth, $rowHeight, $text);
            }
            $y -= $rowHeight;
        }
        $pdf->text($left, 27, 'Version v' . $scope['version_number'] . ' | ' . $scope['status'] . ' | Generated: ' . date('d M Y h:i A', strtotime($scope['generated_at'])), 8);
        $pdf->text(751, 27, 'Page ' . ($pageNumber + 1) . ' of ' . count($pages), 8);
        $pdf->finishPage();
    }
    $pdf->output('timetable-' . $mode . '-' . $timetableId . '.pdf');
}

$pageTitle = 'Print Timetable';
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Timetable export · Campus Ledger</title><style>
body{font-family:Arial,Helvetica,sans-serif;background:#0d1726;color:#212936;margin:0;padding:24px}
.sheet{max-width:1120px;margin:auto;padding:clamp(16px,4vw,45px);background:#fbf7ee;border:6px solid #1a2d49;border-radius:8px}
h1{color:#203958}
h1{margin:0;font-size:22px}h2{margin:4px 0 16px;font-size:15px;color:#333}
table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{border:1px solid #333;padding:7px;font-size:11px;vertical-align:top}
th{background:#f0e6d9} .break{background:#fff5e5;text-align:center;font-weight:bold}
.subject{font-weight:bold}.meta{color:#555;font-size:10px}.toolbar{max-width:1120px;margin:0 auto 16px;text-align:right;gap:8px}
.toolbar button{border:0;border-radius:3px;background:#203958;color:#fff;padding:9px 18px;cursor:pointer}
.print-grid{overflow:auto}
.print-grid table{min-width:650px}
@media print{.toolbar{display:none} body{padding:0;background:#fff} .sheet{padding:0;background:#fff;border:0} .print-grid{overflow:visible} .print-grid table{min-width:0}}
</style></head><body>
<div class="toolbar no-print"><button onclick="window.print()">Print</button></div>
<div class="sheet">
<h1><?= e(COLLEGE_NAME) ?></h1>
<h2>Department: <?= e($scope['department']) ?> | Academic Year: <?= e($scope['academic_year']) ?> | Semester: <?= e($scope['semester']) ?> | <?= ucfirst($mode) ?>: <?= e($resourceName) ?></h2>
<div class="print-grid"><table><thead><tr><th style="width:130px">Time</th><?php foreach ($days as $day): ?><th><?= e($day['day_name']) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($slots as $slot): ?><tr><th><?= e($slot['label']) ?><div><?= e(date('h:i A', strtotime($slot['start_time']))) ?></div></th>
<?php foreach ($days as $day): $items = $cells[(int)$day['id']][(int)$slot['id']] ?? []; ?>
<?php if ((int)$slot['is_break']): ?><td class="break">Break</td>
<?php elseif ($items): $first=$items[0]; ?><td><div class="subject"><?= e($first['subject_name']) ?></div><div class="meta"><?= e($first['teacher_name']) ?><br><?= e($first['room_name']) ?><?php if ($mode!=='section'): ?> &middot; <?= e($first['section_name']) ?><?php endif; ?></div></td>
<?php else: ?><td style="text-align:center">?</td><?php endif; ?>
<?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<p style="font-size:10px;color:#555;margin-top:14px">Version v<?= (int)$scope['version_number'] ?> &middot; <?= e($scope['status']) ?> &middot; Generated <?= e(date('d M Y h:i A', strtotime($scope['generated_at']))) ?></p>
</div>
</body></html>
