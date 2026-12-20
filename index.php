<?php
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Schulbibliothek - Technische Fachschule Haslach</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container-fluid">
                <a class="navbar-brand d-flex align-items-center" href="index.php" aria-label="Startseite">
                    <img src="assets/logo.png" alt="Technische Fachschule Haslach" class="brand-logo">
                </a>
                <form class="header-search" id="searchForm" role="search">
                    <label class="visually-hidden" for="searchInput">Nach Titel oder Beschreibung suchen</label>
                    <input type="search" id="searchInput" placeholder="Suche" autocomplete="off">
                    <button type="submit" aria-label="Bücher suchen">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5"></circle>
                            <path d="m15.5 15.5 5 5"></path>
                        </svg>
                    </button>
                </form>
                <div class="header-actions">
                    <a class="header-action" href="#" aria-label="Mein Konto">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"></circle>
                            <path d="M4 21a8 8 0 0 1 16 0"></path>
                        </svg>
                        <span>Mein Konto</span>
                    </a>
                    <button class="header-action filter-toggle" id="filterToggle" type="button" aria-expanded="false" aria-controls="filterPanel">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 6h16M7 12h10m-7 6h4"></path>
                        </svg>
                        <span>Filter</span>
                    </button>
                </div>
            </div>
        </nav>
        <div class="filter-panel" id="filterPanel" hidden>
            <div class="filter-fields">
                <div>
                    <label for="categoryFilter">Kategorie</label>
                    <select class="form-select" id="categoryFilter">
                        <option value="">Alle Kategorien</option>
                    </select>
                </div>
                <div>
                    <label for="publisherFilter">Verlag</label>
                    <select class="form-select" id="publisherFilter">
                        <option value="">Alle Verlage</option>
                    </select>
                </div>
                <button type="button" class="btn reset-button" id="resetButton">Suche zurücksetzen</button>
            </div>
        </div>
    </header>

    <main>
        <section class="welcome-section" aria-labelledby="welcomeTitle">
            <div class="welcome-content">
                <h1 id="welcomeTitle">Willkommen zur<br>Schulbibliothek</h1>
                <p class="welcome-description">Entdecke spannende Bücher und finde dein nächstes Lieblingsbuch.</p>
                <a class="discover-button" href="#searchSection">Bücher entdecken <span aria-hidden="true">↓</span></a>
            </div>
            <div class="book-illustration" aria-hidden="true">
                <span class="decorative-book decorative-book-back"></span>
                <span class="decorative-book decorative-book-middle"></span>
                <span class="decorative-book decorative-book-front"></span>
            </div>
        </section>

        <section class="catalog-section" id="searchSection">
            <div class="catalog-heading">
                    <div>
                        <h2>Unsere Bücher</h2>
                    </div>
                    <p id="resultCount" aria-live="polite"></p>
            </div>
            <div id="bookGrid" class="book-grid"></div>
        </section>
    </main>

    <div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="bookModalTitle">Buchdetails</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
                </div>
                <div class="modal-body" id="bookModalBody"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/app.js"></script>
</body>
</html>
