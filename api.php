<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

function normalizeCoverName(string $name): string
{
    $name = preg_replace('/\.[^.]+$/', '', $name) ?? $name;
    $name = mb_strtolower($name, 'UTF-8');
    $name = str_replace(['_', '-'], ' ', $name);
    $name = preg_replace('/[^a-z0-9äöüß]+/iu', '', $name) ?? '';

    return $name;
}

function findCover(string $title): ?string
{
    static $covers = null;

    if ($covers === null) {
        $covers = [];
        foreach (glob(__DIR__ . '/bilder/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $path) {
            $name = pathinfo($path, PATHINFO_FILENAME);
            $covers[normalizeCoverName($name)] = 'bilder/' . rawurlencode(basename($path));
        }
    }

    $normalizedTitle = normalizeCoverName($title);
    if (isset($covers[$normalizedTitle])) {
        return $covers[$normalizedTitle];
    }

    foreach ($covers as $normalizedName => $coverUrl) {
        if (
            str_starts_with($normalizedName, $normalizedTitle)
            || str_starts_with($normalizedTitle, $normalizedName)
        ) {
            return $coverUrl;
        }

        $distance = levenshtein($normalizedTitle, $normalizedName);
        if ($distance <= 2) {
            return $coverUrl;
        }
    }

    return null;
}

try {
    $pdo = getDatabaseConnection();
    $action = (string)($_GET['action'] ?? 'search');

    if ($action === 'filters') {
        $categories = $pdo->query(
            'SELECT kategorie_id, name FROM kategorie ORDER BY name'
        )->fetchAll();

        $publishers = $pdo->query(
            'SELECT verlag_id, name FROM verlag ORDER BY name'
        )->fetchAll();

        echo json_encode([
            'categories' => $categories,
            'publishers' => $publishers,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'detail') {
        $bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$bookId || $bookId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Ungültige Buch-ID.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $sql = <<<'SQL'
            SELECT b.buch_id, b.isbn, b.titel, b.beschreibung, b.autor,
                   b.erscheinungsjahr, b.status, b.anschaffungspreis,
                   k.name AS kategorie, v.name AS verlag
            FROM buch b
            LEFT JOIN kategorie k ON k.kategorie_id = b.kategorie_id
            LEFT JOIN verlag v ON v.verlag_id = b.verlag_id
            WHERE b.buch_id = :id
              AND b.status <> 'ausgeschieden'
            SQL;

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $bookId]);
        $book = $stmt->fetch();

        if (!$book) {
            http_response_code(404);
            echo json_encode(['error' => 'Buch nicht gefunden.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $loanStmt = $pdo->prepare(
            "SELECT 1 FROM ausleihe
             WHERE buch_id = :id
               AND status = 'offen'
               AND rueckgabedatum IS NULL
             LIMIT 1"
        );
        $loanStmt->execute(['id' => $bookId]);

        $book['available'] = $loanStmt->fetch() ? false : true;
        $book['anschaffungspreis'] = $book['anschaffungspreis'] !== null
            ? (float)$book['anschaffungspreis']
            : null;
        $book['cover'] = findCover((string)$book['titel']);

        echo json_encode(['book' => $book], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $search = trim((string)($_GET['q'] ?? ''));
    $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
    $publisherId = filter_input(INPUT_GET, 'publisher', FILTER_VALIDATE_INT);

    $sql = <<<'SQL'
        SELECT b.buch_id, b.isbn, b.titel, b.beschreibung, b.autor,
               b.erscheinungsjahr, b.status,
               k.name AS kategorie, v.name AS verlag,
               CASE WHEN EXISTS (
                   SELECT 1
                   FROM ausleihe a
                   WHERE a.buch_id = b.buch_id
                     AND a.status = 'offen'
                     AND a.rueckgabedatum IS NULL
               ) THEN 0 ELSE 1 END AS available
        FROM buch b
        LEFT JOIN kategorie k ON k.kategorie_id = b.kategorie_id
        LEFT JOIN verlag v ON v.verlag_id = b.verlag_id
        WHERE b.status <> 'ausgeschieden'
        SQL;

    $parameters = [];

    if ($search !== '') {
        $sql .= ' AND (b.titel LIKE :title_search OR b.beschreibung LIKE :description_search)';
        $searchTerm = '%' . $search . '%';
        $parameters['title_search'] = $searchTerm;
        $parameters['description_search'] = $searchTerm;
    }

    if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
        $sql .= ' AND b.kategorie_id = :category';
        $parameters['category'] = $categoryId;
    }

    if ($publisherId !== false && $publisherId !== null && $publisherId > 0) {
        $sql .= ' AND b.verlag_id = :publisher';
        $parameters['publisher'] = $publisherId;
    }

    $sql .= ' ORDER BY b.titel ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameters);

    $books = $stmt->fetchAll();
    foreach ($books as &$book) {
        $book['cover'] = findCover((string)$book['titel']);
    }
    unset($book);

    echo json_encode([
        'books' => $books,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Datenbankfehler. Bitte Verbindungsdaten prüfen.',
    ], JSON_UNESCAPED_UNICODE);
}
