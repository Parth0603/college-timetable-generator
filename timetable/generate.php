<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
login_required();

$db = db();
$years = $db->query('SELECT id, name FROM academic_years ORDER BY is_active DESC, start_date DESC')->fetchAll();
$departments = $db->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$semesters = $db->query('SELECT s.id, s.name, s.academic_year_id, s.department_id FROM semesters s ORDER BY s.semester_number')->fetchAll();
$pageTitle = 'Generate Timetable';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card"><div class="card-body workflow-card">
            <h2 class="section-heading">Choose a semester</h2>
            <p class="text-muted">Generate a new draft for all sections in the selected semester.</p>
            <?php require __DIR__ . '/../includes/generate_form.php'; ?>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header"><h2 class="section-heading mb-0">Scheduling setup</h2></div><div class="card-body setup-links">
            <a href="<?= e(url('modules/semesters/index.php')) ?>"><i class="bi bi-mortarboard" aria-hidden="true"></i><span><strong>Semesters</strong><small>Set up the academic year and department.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            <a href="<?= e(url('modules/requirements/index.php')) ?>"><i class="bi bi-list-check" aria-hidden="true"></i><span><strong>Weekly requirements</strong><small>Specify what each section needs to attend.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            <a href="<?= e(url('modules/availability/index.php')) ?>"><i class="bi bi-clock" aria-hidden="true"></i><span><strong>Teacher availability</strong><small>Check who is available for each period.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
