/*
Filtrowanie listy turniejów na żywo przez Fetch API (GET, odpowiedź JSON).
Zmiana filtra od razu pobiera wyniki i podmienia karty turniejów bez przeładowania strony.
Bez JavaScriptu formularz działa jak zwykły GET z przyciskiem "Filtruj".
 */
const form = document.querySelector('form.filter-bar[data-live]');
const results = document.getElementById('tournaments-results');
const list = document.getElementById('tournaments-list');
const empty = document.getElementById('tournaments-empty');
const status = document.getElementById('tournaments-status');

// Odczekujemy chwilę po ostatnim znaku, żeby nie wysyłać żądania na każdą literę
const SEARCH_DELAY_MS = 300;

let activeRequest = null;
let searchTimer = null;

// Ikony na kartach – stałe znaczniki SVG, bez danych z serwera
const ICON_CALENDAR = '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>';
const ICON_PIN = '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>';

if (form && results && list && empty && status) {
    form.querySelector('button[type="submit"]').hidden = true;

    form.addEventListener('change', (event) => {
        if (event.target.tagName === 'SELECT' || event.target.type === 'radio') {
            load();
        }
    });

    form.addEventListener('input', (event) => {
        if (event.target.type === 'search') {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(load, SEARCH_DELAY_MS);
        }
    });

    // Enter w polu wyszukiwania – szukamy od razu, bez przeładowania strony
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);
        load();
    });
}

function buildUrl() {
    const params = new URLSearchParams();

    for (const [name, value] of new FormData(form)) {
        if (value.trim() !== '') {
            params.set(name, value.trim());
        }
    }

    const query = params.toString();

    return form.getAttribute('action') + (query !== '' ? '?' + query : '');
}

async function load() {
    const url = buildUrl();

    // Starsze żądanie przestaje być potrzebne – przerywamy je, żeby jego
    // spóźniona odpowiedź nie nadpisała nowszych wyników
    activeRequest?.abort();
    const request = new AbortController();
    activeRequest = request;

    results.setAttribute('aria-busy', 'true');
    status.textContent = form.dataset.labelLoading;

    let response;
    let data = null;

    try {
        response = await fetch(url, {
            headers: { 'Accept': 'application/json' },
            signal: request.signal,
        });

        if ((response.headers.get('Content-Type') ?? '').includes('application/json')) {
            data = await response.json();
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            finish(request, form.dataset.errorLoad);
        }
        return;
    }

    if (!response.ok || data === null || !Array.isArray(data.tournaments)) {
        finish(request, data?.message ?? form.dataset.errorLoad);
        return;
    }

    render(data.tournaments);
    history.replaceState(null, '', url);
    finish(request, form.dataset.labelResults.replace('{count}', String(data.count)));
}

function finish(request, message) {
    if (request !== activeRequest) {
        return;
    }

    results.removeAttribute('aria-busy');
    status.textContent = message;
}

function render(tournaments) {
    list.replaceChildren(...tournaments.map(createCard));
    list.hidden = tournaments.length === 0;
    empty.hidden = tournaments.length > 0;
    updateKpis(tournaments);
}

/** Liczniki w nagłówku strony liczone z aktualnie wyświetlanej listy. */
function updateKpis(tournaments) {
    const values = {
        total: tournaments.length,
        open: tournaments.filter((tournament) => tournament.status === 'open').length,
        players: tournaments.reduce((sum, tournament) => sum + Number(tournament.registeredPlayers), 0),
    };

    for (const [name, value] of Object.entries(values)) {
        const element = document.querySelector(`[data-kpi="${name}"]`);
        if (element) {
            element.textContent = String(value);
        }
    }
}

/**
 * Karta ma taką samą strukturę jak partial tournament-card.html.php.
 * Tekst wstawiamy przez textContent, więc dane z serwera nie są interpretowane jako HTML.
 */
function createCard(tournament) {
    const card = createElement('article', 'tournament-card');

    const top = createElement('div', 'tournament-card__top');
    top.append(
        createElement('span', 'tag', tournament.format),
        createElement('span', 'badge badge--status-' + String(tournament.status).replace(/[^a-z]/g, ''), tournament.statusLabel),
    );

    const title = createElement('h3', 'tournament-card__title');
    title.append(createLink(tournament.url, tournament.name));

    const time = createElement('time', '', tournament.date);
    time.dateTime = tournament.datetime;
    const meta = createElement('ul', 'tournament-card__meta');
    const locationItem = createMetaItem(ICON_PIN, createElement('span', '', tournament.location));
    locationItem.append(createMapLink(tournament.mapUrl));
    meta.append(createMetaItem(ICON_CALENDAR, time), locationItem);

    const registered = Number(tournament.registeredPlayers);
    const max = Number(tournament.maxPlayers);
    const percent = max > 0 ? Math.min(100, Math.round(registered / max * 100)) : 0;

    const capacityLabel = createElement('div', 'tournament-card__capacity-label');
    capacityLabel.append(
        createElement('span', '', form.dataset.labelRegistrations),
        createElement('strong', '', `${registered} / ${max}`),
    );
    const bar = createElement('div', 'progress__bar');
    bar.style.setProperty('--progress', percent + '%');
    const progress = createElement('div', registered >= max ? 'progress progress--full' : 'progress');
    progress.setAttribute('role', 'presentation');
    progress.append(bar);
    const capacity = createElement('div', 'tournament-card__capacity');
    capacity.append(capacityLabel, progress);

    const details = createLink(tournament.url, form.dataset.labelDetails);
    details.className = 'btn btn--secondary btn--block tournament-card__action';

    card.append(top, title, meta, capacity, details);

    return card;
}

/** Link do Map Google otwierany w nowej karcie (z informacją dla czytników ekranu). */
function createMapLink(url) {
    const link = createLink(url, form.dataset.labelMap);
    link.className = 'tournament-card__map';
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.append(createElement('span', 'sr-only', ' ' + form.dataset.labelNewTab));

    return link;
}

function createMetaItem(iconMarkup, content) {
    const item = document.createElement('li');
    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    icon.setAttribute('class', 'icon');
    icon.setAttribute('viewBox', '0 0 24 24');
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = iconMarkup;
    item.append(icon, content);

    return item;
}

function createElement(tag, className, text = null) {
    const element = document.createElement(tag);
    if (className !== '') {
        element.className = className;
    }
    if (text !== null) {
        element.textContent = text;
    }

    return element;
}

function createLink(href, text) {
    const link = document.createElement('a');
    link.href = href;
    link.textContent = text;

    return link;
}
