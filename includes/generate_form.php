<form class="ledger-form" id="generate-form" method="post" action="<?= e(url('api/timetable.php')) ?>" data-view-url="<?= e($generateViewUrl ?? url('timetable/view.php')) ?>">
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
    <button class="btn btn-primary ink-button" id="generate-button" type="submit" disabled><span class="spinner-border spinner-border-sm d-none me-2" aria-hidden="true"></span><span data-generate-label>Generate draft</span></button>
</form>
<noscript><p class="alert alert-warning mt-3">Enable JavaScript to generate timetables.</p></noscript>
<div id="generate-result" role="status" aria-live="polite"></div>
