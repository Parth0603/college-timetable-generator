<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
login_required();

$db = db();
$stats = [
    'teachers' => (int)$db->query('SELECT COUNT(*) FROM teachers')->fetchColumn(),
    'subjects' => (int)$db->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'classrooms' => (int)$db->query("SELECT COUNT(*) FROM classrooms WHERE room_type = 'CLASSROOM' AND is_active = 1")->fetchColumn(),
    'labs' => (int)$db->query("SELECT COUNT(*) FROM classrooms WHERE room_type = 'LABORATORY' AND is_active = 1")->fetchColumn(),
    'sections' => (int)$db->query('SELECT COUNT(*) FROM sections')->fetchColumn(),
    'timetables' => (int)$db->query('SELECT COUNT(*) FROM timetables')->fetchColumn(),
];

$recent = $db->query('SELECT t.id, t.version_number, t.status, t.generated_at, ay.name AS academic_year, d.name AS department, s.name AS semester FROM timetables t JOIN academic_years ay ON ay.id=t.academic_year_id JOIN departments d ON d.id=t.department_id JOIN semesters s ON s.id=t.semester_id ORDER BY t.generated_at DESC LIMIT 5')->fetchAll();

$pageTitle = 'Dashboard';
$customPageHeading = true;
$statLinks = [
    'teachers' => ['Teachers', 'person-video3', 'modules/teachers/index.php'],
    'subjects' => ['Subjects', 'book', 'modules/subjects/index.php'],
    'classrooms' => ['Classrooms', 'door-open', 'modules/classrooms/index.php'],
    'labs' => ['Laboratories', 'pc-display', 'modules/classrooms/index.php'],
    'sections' => ['Sections', 'people', 'modules/sections/index.php'],
    'timetables' => ['Versions', 'calendar3', 'timetable/history.php'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="dashboard-hero" aria-labelledby="dashboard-heading">
    <div class="hero-content">
        <h1 id="dashboard-heading">Plan your college timetable</h1>
        <p>Schedule teachers, rooms, and student sections in one place.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-light" href="<?= e(url('timetable/generate.php')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Generate timetable</a>
            <?php if ($recent): ?>
                <a class="btn hero-secondary" href="<?= e(url('timetable/view.php')) ?>">Open latest timetable <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-calendar" aria-hidden="true">
        <?php for ($i = 0; $i < 20; $i++): ?><span></span><?php endfor; ?>
    </div>
</section>
<h2 class="section-heading">Scheduling resources</h2>
<div class="stat-grid">
    <?php foreach ($stats as $label => $count): ?>
        <?php [$name, $icon, $path] = $statLinks[$label]; ?>
        <a class="stat-card" href="<?= e(url($path)) ?>">
            <span class="stat-icon"><i class="bi bi-<?= e($icon) ?>" aria-hidden="true"></i></span>
            <strong class="stat-value"><?= $count ?></strong>
            <span><?= e($name) ?></span>
        </a>
    <?php endforeach; ?>
</div>
<div class="row g-4 dashboard-details">
    <div class="col-xl-8">
        <section class="card" aria-labelledby="recent-heading"><div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="section-heading mb-0" id="recent-heading">Recent timetables</h2>
            <a class="text-link" href="<?= e(url('timetable/history.php')) ?>">Version history <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Semester</th><th>Version</th><th>Status</th><th>Generated</th><th><span class="visually-hidden">Open</span></th></tr></thead>
                <tbody>
                <?php if (!$recent): ?><tr><td colspan="5" class="text-center text-muted py-4">Your generated timetables will appear here.</td></tr><?php endif; ?>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><strong><?= e($row['semester']) ?></strong><div class="text-muted small"><?= e($row['department'] . ' · ' . $row['academic_year']) ?></div></td>
                        <td>v<?= (int)$row['version_number'] ?></td><td><span class="badge status-<?= e(strtolower($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                        <td><?= e(date('d M Y', strtotime($row['generated_at']))) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('timetable/view.php') . '?timetable_id=' . (int)$row['id']) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card" aria-labelledby="setup-heading">
            <div class="card-header"><h2 class="section-heading mb-0" id="setup-heading">Before you generate</h2></div>
            <div class="card-body setup-links">
                <a href="<?= e(url('modules/teacher-subjects/index.php')) ?>"><i class="bi bi-person-check" aria-hidden="true"></i><span><strong>Assign teachers</strong><small>Choose who can teach each subject.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="<?= e(url('modules/requirements/index.php')) ?>"><i class="bi bi-list-check" aria-hidden="true"></i><span><strong>Set weekly requirements</strong><small>Define sessions and lab lengths by section.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="<?= e(url('modules/availability/index.php')) ?>"><i class="bi bi-clock" aria-hidden="true"></i><span><strong>Set teacher availability</strong><small>Mark when teachers can take classes.</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
