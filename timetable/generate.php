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
            <form id="generate-form" method="post" action="<?= e(url('api/timetable.php')) ?>" data-view-url="<?= e(url('timetable/view.php')) ?>">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label" for="academic_year_id">Academic year</label>
                    <select class="form-select" id="academic_year_id" name="academic_year_id" required>
                        <?php foreach ($years as $year): ?><option value="<?= (int)$year['id'] ?>"><?= e($year['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label" for="department_id">Department</label>
                    <select class="form-select" id="department_id" name="department_id" required>
                        <?php foreach ($departments as $department): ?><option value="<?= (int)$department['id'] ?>"><?= e($department['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label" for="semester_id">Semester</label>
                    <select class="form-select" id="semester_id" name="semester_id" required>
                        <?php foreach ($semesters as $semester): ?><option value="<?= (int)$semester['id'] ?>" data-year="<?= (int)$semester['academic_year_id'] ?>" data-department="<?= (int)$semester['department_id'] ?>"><?= e($semester['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <p class="form-text mb-3" id="generate-scope-hint" aria-live="polite"></p>
                <button class="btn btn-primary" id="generate-button" type="submit" disabled><span class="spinner-border spinner-border-sm d-none me-2" aria-hidden="true"></span><span data-generate-label>Generate timetable</span></button>
            </form>
            <noscript><p class="alert alert-warning mt-3">Enable JavaScript to generate timetables.</p></noscript>
            <div id="generate-result" role="status" aria-live="polite"></div>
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
