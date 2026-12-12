const menuButton = document.querySelector('.sidebar-toggle');

if (menuButton) {
  const sidebar = document.getElementById('app-sidebar');
  const closeButton = sidebar.querySelector('.sidebar-close');
  const overlay = document.querySelector('.sidebar-overlay');
  const main = document.querySelector('.app-main');
  const mobile = window.matchMedia('(max-width: 991px)');

  function setMenu(open, moveFocus = true) {
    document.body.classList.toggle('sidebar-open', open);
    menuButton.setAttribute('aria-expanded', String(open));
    overlay.hidden = !open;
    sidebar.inert = mobile.matches && !open;
    main.inert = open;
    if (moveFocus && open) closeButton.focus();
    if (moveFocus && !open && mobile.matches) menuButton.focus();
  }

  setMenu(false, false);
  menuButton.addEventListener('click', () => setMenu(true));
  closeButton.addEventListener('click', () => setMenu(false));
  overlay.addEventListener('click', () => setMenu(false));
  mobile.addEventListener('change', () => setMenu(false, false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
      setMenu(false);
    }
  });
}

document.addEventListener('submit', (event) => {
  const prompt = event.target.dataset.confirm;
  if (prompt && !window.confirm(prompt)) event.preventDefault();
});

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const availabilityStatus = document.getElementById('availability-status');
document.querySelectorAll('.toggle-availability').forEach((checkbox) => {
  checkbox.addEventListener('change', async () => {
    const available = checkbox.checked;
    checkbox.disabled = true;
    availabilityStatus.textContent = 'Saving availability…';
    try {
      const response = await fetch(window.location.href, {
        method: 'POST',
        headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf},
        body: new URLSearchParams({
          action: 'toggle',
          availability_id: checkbox.dataset.id,
          is_available: available ? '1' : '0',
        }),
      });
      if (!response.ok || !(await response.json()).success) throw new Error();
      availabilityStatus.textContent = 'Availability saved.';
    } catch {
      checkbox.checked = !available;
      availabilityStatus.textContent = 'Availability could not be saved. Try again.';
    } finally {
      checkbox.disabled = false;
    }
  });
});

const generateForm = document.getElementById('generate-form');
if (generateForm) {
  const {academic_year_id: year, department_id: department, semester_id: semester} = generateForm.elements;
  const allSemesters = Array.from(semester.options);
  const button = document.getElementById('generate-button');
  const spinner = button.querySelector('.spinner-border');
  const label = button.querySelector('[data-generate-label]');
  const idleLabel = label.textContent;
  const hint = document.getElementById('generate-scope-hint');
  const result = document.getElementById('generate-result');

  function updateSemesters() {
    const selected = semester.value;
    const matching = allSemesters.filter((option) =>
      option.dataset.year === year.value && option.dataset.department === department.value);
    semester.replaceChildren(...matching);
    if (matching.some((option) => option.value === selected)) semester.value = selected;
    semester.disabled = matching.length === 0;
    button.disabled = semester.disabled;
    hint.textContent = semester.disabled ? 'No semester is set up for this academic year and department.' : '';
  }

  function showResult(type, message) {
    const alert = document.createElement('p');
    alert.className = 'alert alert-' + type + ' mt-3 mb-0';
    alert.textContent = message;
    result.replaceChildren(alert);
  }

  year.addEventListener('change', updateSemesters);
  department.addEventListener('change', updateSemesters);
  updateSemesters();
  generateForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    const data = {
      action: 'generate',
      academic_year_id: Number(year.value),
      department_id: Number(department.value),
      semester_id: Number(semester.value),
    };
    button.disabled = year.disabled = department.disabled = semester.disabled = true;
    spinner.classList.remove('d-none');
    label.textContent = 'Generating…';
    showResult('info', 'Finding a schedule. This may take a few seconds.');
    try {
      const response = await fetch(generateForm.action, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify(data),
      });
      if (response.redirected || response.status === 419) {
        showResult('warning', 'Your session expired. Reload the page and sign in if prompted.');
        return;
      }
      const payload = await response.json();
      if (!response.ok || !payload.success) {
        showResult('danger', payload.message || 'Could not generate a timetable.');
        return;
      }
      showResult('success', 'Draft generated. Quality score: ' + payload.quality_score + '/100.');
      const link = document.createElement('a');
      link.className = 'btn btn-primary mt-3';
      const viewUrl = new URL(generateForm.dataset.viewUrl, window.location.href);
      viewUrl.searchParams.set('timetable_id', payload.timetable_id);
      link.href = viewUrl.href;
      link.textContent = 'Open timetable';
      result.append(link);
      link.dispatchEvent(new CustomEvent('timetable:generated', {bubbles: true, detail: viewUrl}));
      link.focus();
    } catch {
      showResult('danger', 'Could not reach the scheduler. Please try again.');
    } finally {
      year.disabled = department.disabled = false;
      spinner.classList.add('d-none');
      label.textContent = idleLabel;
      updateSemesters();
    }
  });
}

const timetableFilters = document.querySelector('[data-timetable-filters]');
if (timetableFilters) {
  const {mode, timetable_id: version, resource_id: resource} = timetableFilters.elements;
  for (const filter of [mode, version]) {
    filter.addEventListener('change', () => {
      resource.disabled = true;
      timetableFilters.requestSubmit();
    });
  }
}

const daySelect = document.getElementById('schedule-day');
if (daySelect) {
  const grid = document.getElementById('weekly-schedule');
  const dayCells = grid.querySelectorAll('[data-day]');
  const showDay = () => dayCells.forEach((cell) =>
    cell.classList.toggle('schedule-day-inactive', cell.dataset.day !== daySelect.value));
  grid.classList.add('has-day-filter');
  daySelect.closest('.day-control').hidden = false;
  daySelect.addEventListener('change', showDay);
  showDay();
}
