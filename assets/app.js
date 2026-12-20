const searchForm = document.getElementById('searchForm');
const searchInput = document.getElementById('searchInput');
const categoryFilter = document.getElementById('categoryFilter');
const publisherFilter = document.getElementById('publisherFilter');
const resetButton = document.getElementById('resetButton');
const filterToggle = document.getElementById('filterToggle');
const filterPanel = document.getElementById('filterPanel');
const bookGrid = document.getElementById('bookGrid');
const resultCount = document.getElementById('resultCount');
const bookModal = new bootstrap.Modal(document.getElementById('bookModal'));

function escapeHtml(value) {
    const element = document.createElement('div');
    element.textContent = value == null ? '' : String(value);
    return element.innerHTML;
}

function coverPlaceholder(title = '', cover = null) {
    if (cover) {
        return `<div class="book-cover book-cover-image" aria-label="Cover von ${escapeHtml(title)}">
            <img src="${escapeHtml(cover)}" alt="Cover von ${escapeHtml(title)}" loading="lazy">
        </div>`;
    }

    return `<div class="book-cover" aria-label="Kein Buchcover vorhanden">
        <svg viewBox="0 0 64 64" aria-hidden="true">
            <path d="M10 9h32a12 12 0 0 1 12 12v34H22A12 12 0 0 1 10 43V9Z"></path>
            <path d="M22 55V21a12 12 0 0 1 12-12M22 43h32"></path>
        </svg>
    </div>`;
}

async function loadFilters() {
    try {
        const response = await fetch('api.php?action=filters');
        if (!response.ok) throw new Error('Filter konnten nicht geladen werden.');
        const data = await response.json();

        data.categories.forEach((category) => {
            categoryFilter.add(new Option(category.name, category.kategorie_id));
        });

        data.publishers.forEach((publisher) => {
            publisherFilter.add(new Option(publisher.name, publisher.verlag_id));
        });
    } catch (error) {
        showMessage(error.message);
    }
}

function showMessage(message) {
    bookGrid.innerHTML = `<div class="message-box">${escapeHtml(message)}</div>`;
    resultCount.textContent = '';
}

function showEmptyState() {
    const hasFilters = searchInput.value.trim() !== ''
        || categoryFilter.value !== ''
        || publisherFilter.value !== '';
    const title = hasFilters
        ? 'Keine passenden Bücher gefunden'
        : 'Der Bücherbestand ist noch leer';
    const description = hasFilters
        ? 'Passe deine Suche oder Filter an und versuche es erneut.'
        : 'Sobald Bücher in der Datenbank eingetragen sind, werden sie hier angezeigt.';

    bookGrid.innerHTML = `
        <div class="message-box">
            <svg class="empty-state-icon" viewBox="0 0 48 48" aria-hidden="true">
                <path d="M7 9h23a8 8 0 0 1 8 8v24H15a8 8 0 0 1-8-8V9Z"></path>
                <path d="M15 41V17a8 8 0 0 1 8-8M15 33h23"></path>
            </svg>
            <p class="empty-state-title">${title}</p>
            <p class="empty-state-description">${description}</p>
        </div>
    `;
    resultCount.textContent = '';
}

async function loadBooks() {
    const params = new URLSearchParams({
        action: 'search',
        q: searchInput.value.trim(),
        category: categoryFilter.value,
        publisher: publisherFilter.value,
    });

    showMessage('Bücher werden geladen...');

    try {
        const response = await fetch(`api.php?${params.toString()}`);
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || 'Die Bücher konnten nicht geladen werden.');
        }

        if (data.books.length === 0) {
            showEmptyState();
            return;
        }

        resultCount.textContent = `${data.books.length} ${data.books.length === 1 ? 'Buch' : 'Bücher'} gefunden`;
        bookGrid.innerHTML = data.books.map((book) => `
            <article class="book-card" tabindex="0" role="button"
                     aria-label="Details zu ${escapeHtml(book.titel)}"
                     data-book-id="${book.buch_id}">
                ${coverPlaceholder(book.titel, book.cover)}
                <div class="book-card-body">
                    <h3>${escapeHtml(book.titel)}</h3>
                    <p class="book-author">${book.autor ? escapeHtml(book.autor) : 'Autor nicht angegeben'}</p>
                    <p class="book-meta">
                        ${escapeHtml(book.kategorie || 'Kategorie nicht angegeben')}<br>
                        ${escapeHtml(book.verlag || 'Verlag nicht angegeben')}
                    </p>
                    <span class="availability ${book.available ? 'available' : 'unavailable'}">
                        ${book.available ? 'Verfügbar' : 'Ausgeliehen'}
                    </span>
                </div>
            </article>
        `).join('');
    } catch (error) {
        showMessage(error.message);
    }
}

async function openBookDetail(bookId) {
    const body = document.getElementById('bookModalBody');
    body.innerHTML = '<p class="text-center mb-0">Details werden geladen...</p>';
    bookModal.show();

    try {
        const response = await fetch(`api.php?action=detail&id=${encodeURIComponent(bookId)}`);
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Details konnten nicht geladen werden.');

        const book = data.book;
        document.getElementById('bookModalTitle').textContent = book.titel;
        body.innerHTML = `
            <div class="row g-4">
                <div class="col-md-4">${coverPlaceholder(book.titel, book.cover).replace('book-cover', 'book-cover detail-cover')}</div>
                <div class="col-md-8">
                    <dl class="detail-list">
                        <dt>Titel</dt><dd>${escapeHtml(book.titel)}</dd>
                        <dt>Autor</dt><dd>${escapeHtml(book.autor || 'Nicht angegeben')}</dd>
                        <dt>Beschreibung</dt><dd>${escapeHtml(book.beschreibung || 'Keine Beschreibung vorhanden')}</dd>
                        <dt>ISBN</dt><dd>${escapeHtml(book.isbn || 'Nicht angegeben')}</dd>
                        <dt>Verlag</dt><dd>${escapeHtml(book.verlag || 'Nicht angegeben')}</dd>
                        <dt>Kategorie</dt><dd>${escapeHtml(book.kategorie || 'Nicht angegeben')}</dd>
                        <dt>Erscheinungsjahr</dt><dd>${escapeHtml(book.erscheinungsjahr || 'Nicht angegeben')}</dd>
                        <dt>Verfügbarkeit</dt>
                        <dd><span class="availability ${book.available ? 'available' : 'unavailable'}">${book.available ? 'Verfügbar' : 'Ausgeliehen'}</span></dd>
                    </dl>
                </div>
            </div>
        `;
    } catch (error) {
        body.innerHTML = `<p class="text-danger mb-0">${escapeHtml(error.message)}</p>`;
    }
}

searchForm.addEventListener('submit', (event) => {
    event.preventDefault();
    loadBooks();
});

categoryFilter.addEventListener('change', loadBooks);
publisherFilter.addEventListener('change', loadBooks);

resetButton.addEventListener('click', () => {
    searchInput.value = '';
    categoryFilter.value = '';
    publisherFilter.value = '';
    loadBooks();
});

filterToggle.addEventListener('click', () => {
    const isExpanded = filterToggle.getAttribute('aria-expanded') === 'true';
    filterToggle.setAttribute('aria-expanded', String(!isExpanded));
    filterPanel.hidden = isExpanded;
});

bookGrid.addEventListener('click', (event) => {
    const card = event.target.closest('.book-card');
    if (card) openBookDetail(card.dataset.bookId);
});

bookGrid.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const card = event.target.closest('.book-card');
    if (card) {
        event.preventDefault();
        openBookDetail(card.dataset.bookId);
    }
});

loadFilters();
loadBooks();
