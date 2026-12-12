const book = document.getElementById('workspace-book');
const statusLine = document.getElementById('book-status');
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const compact = window.matchMedia('(max-width: 670px)');
let busy = false;

function spread(name) {
    return book.querySelector('[data-book-spread="' + name + '"]');
}

function copyLeaf(leaf) {
    const copy = leaf.cloneNode(true);
    copy.removeAttribute('aria-labelledby');
    copy.inert = true;
    copy.setAttribute('aria-hidden', 'true');
    copy.querySelectorAll('[id]').forEach((node) => node.removeAttribute('id'));
    return copy;
}

function reveal(name) {
    for (const page of book.querySelectorAll('[data-book-spread]')) {
        page.hidden = page.dataset.bookSpread !== name;
    }
    book.dataset.spread = name;
}

async function turnPage(name) {
    const previous = spread(book.dataset.spread);
    const next = spread(name);
    if (previous === next) return;
    if (reduced.matches || typeof book.animate !== 'function') {
        reveal(name);
        return;
    }

    if (compact.matches) {
        reveal(name);
        await next.animate([{opacity: .4, transform: 'translateY(8px)'}, {opacity: 1, transform: 'none'}],
            {duration: 260, easing: 'ease-out'}).finished.catch(() => {});
        return;
    }

    const forward = name === 'timetable';
    const movingSide = forward ? '.right-leaf' : '.left-leaf';
    const stationarySide = forward ? '.left-leaf' : '.right-leaf';
    const stationary = copyLeaf(previous.querySelector(stationarySide));
    stationary.classList.add('stationary-sheet');
    const sheet = document.createElement('div');
    sheet.className = 'turn-sheet ' + (forward ? 'forward' : 'reverse');
    sheet.inert = true;
    sheet.setAttribute('aria-hidden', 'true');
    sheet.append(copyLeaf(previous.querySelector(movingSide)), copyLeaf(next.querySelector(stationarySide)));
    book.append(stationary, sheet);
    stationary.querySelector('.leaf-content').scrollTop = previous.querySelector(stationarySide + ' .leaf-content').scrollTop;
    sheet.firstElementChild.querySelector('.leaf-content').scrollTop = previous.querySelector(movingSide + ' .leaf-content').scrollTop;
    reveal(name);

    const direction = forward ? -1 : 1;
    const duration = 780;
    const motion = sheet.animate([
        {transform: 'rotateY(0deg)'},
        {transform: 'rotateY(' + direction * 90 + 'deg) scale(.84)', offset: .5},
        {transform: 'rotateY(' + direction * 180 + 'deg)'},
    ], {duration, easing: 'cubic-bezier(.54,.08,.26,1)'});
    stationary.animate([{opacity: 1}, {opacity: 0}], {duration: 1, delay: duration / 2, fill: 'forwards'});

    try {
        await motion.finished;
    } catch {
        // Keep the new spread visible if the animation is cancelled.
    } finally {
        sheet.remove();
        stationary.remove();
    }
}

async function openBook(url, name, refreshSchedule = false) {
    if (busy) return;
    busy = true;
    try {
        if (refreshSchedule) {
            const response = await fetch(url);
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Could not load the timetable.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = page.querySelector('[data-book-spread="timetable"]');
            if (!incoming) throw new Error('Could not load the timetable.');
            incoming.hidden = book.dataset.spread !== 'timetable';
            spread('timetable').replaceWith(incoming);
        }
        await turnPage(name);
        history.pushState(null, '', url);
        statusLine.textContent = name === 'setup' ? 'Setup and Generate pages' : 'Timetable and Reports pages';
        spread(name).querySelector('h2').focus({preventScroll: true});
        if (compact.matches) book.scrollIntoView({block: 'start'});
    } catch (error) {
        statusLine.textContent = error.message;
        location.assign(url);
    } finally {
        busy = false;
    }
}

book.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-turn], a[data-book-update]');
    if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (link.dataset.turn) {
        const url = new URL(link.href);
        if (link.dataset.turn === 'timetable') {
            const currentFilters = spread('timetable').querySelector('.book-filters');
            if (currentFilters) {
                for (const [key, value] of new FormData(currentFilters)) url.searchParams.set(key, value);
            }
        }
        openBook(url, link.dataset.turn);
    } else {
        openBook(link.href, 'timetable', true);
    }
});

book.addEventListener('change', (event) => {
    const form = event.target.closest('[data-book-filters]');
    if (!form) return;
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form));
    if (event.target.name === 'timetable_id') url.searchParams.delete('resource_id');
    openBook(url, 'timetable', true);
});

book.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-book-filters]')) return;
    event.preventDefault();
    const url = new URL(event.target.action);
    url.search = new URLSearchParams(new FormData(event.target));
    openBook(url, 'timetable', true);
});

book.addEventListener('timetable:generated', (event) => {
    event.target.dataset.bookUpdate = '';
    openBook(event.detail, 'timetable', true);
});

book.addEventListener('keydown', (event) => {
    if (!spread('setup') || event.altKey || event.metaKey || event.ctrlKey) return;
    if (!event.target.closest('h2, a[data-turn]')) return;
    const target = event.key === 'ArrowRight' ? 'timetable' : event.key === 'ArrowLeft' ? 'setup' : '';
    if (!target || target === book.dataset.spread) return;
    event.preventDefault();
    spread(book.dataset.spread).querySelector('a[data-turn]').click();
});

window.addEventListener('popstate', () => location.reload());

const cover = book.querySelector('.opening-cover');
if (cover && !reduced.matches && !compact.matches) {
    book.classList.add('is-opening');
    cover.addEventListener('animationend', () => {
        book.classList.remove('is-opening');
        cover.remove();
    }, {once: true});
}
