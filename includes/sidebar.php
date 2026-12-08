<?php
$currentPath = substr($_SERVER['SCRIPT_NAME'] ?? '', strlen(BASE_PATH) + 1);
$navigation = [
    'Workspace' => [
        'Dashboard' => 'dashboard.php',
        'Generate timetable' => 'timetable/generate.php',
        'View timetable' => 'timetable/view.php',
        'Version history' => 'timetable/history.php',
    ],
    'Academics' => [
        'Academic years' => 'modules/academic-years/index.php',
        'Departments' => 'modules/departments/index.php',
        'Semesters' => 'modules/semesters/index.php',
        'Sections' => 'modules/sections/index.php',
    ],
    'Resources' => [
        'Teachers' => 'modules/teachers/index.php',
        'Subjects' => 'modules/subjects/index.php',
        'Teacher assignments' => 'modules/teacher-subjects/index.php',
        'Classrooms & labs' => 'modules/classrooms/index.php',
    ],
    'Scheduling rules' => [
        'Working days' => 'modules/working-days/index.php',
        'Time slots' => 'modules/time-slots/index.php',
        'Teacher availability' => 'modules/availability/index.php',
        'Weekly requirements' => 'modules/requirements/index.php',
    ],
];
if (in_array($currentPath, ['timetable/edit.php', 'timetable/validate.php'], true)) {
    $currentPath = 'timetable/view.php';
}
?>
<aside class="sidebar" id="app-sidebar" aria-label="Application sidebar">
    <a class="brand" href="<?= e(url('dashboard.php')) ?>">
        <span class="brand-mark" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
        <span><strong>Timetable</strong><small>College scheduling</small></span>
    </a>
    <button class="sidebar-close icon-button" type="button" aria-label="Close navigation"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    <nav class="sidebar-nav" aria-label="Main navigation">
        <?php foreach ($navigation as $group => $links): ?>
            <section class="nav-group" aria-label="<?= e($group) ?>">
                <h2 class="sidebar-heading"><?= e($group) ?></h2>
                <?php foreach ($links as $label => $path): ?>
                    <a class="nav-link<?= $currentPath === $path ? ' active' : '' ?>" href="<?= e(url($path)) ?>" <?= $currentPath === $path ? 'aria-current="page"' : '' ?>>
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </nav>
</aside>
<button class="sidebar-overlay" type="button" aria-label="Close navigation" tabindex="-1" hidden></button>
