<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/** Liefert eine (einmalige) PDO-Verbindung. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            // Fehlt DB_PASS in config.php, gilt ein leeres Passwort
            $passwort = defined('DB_PASS') ? DB_PASS : '';
            $pdo = new PDO($dsn, DB_USER, $passwort, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<!DOCTYPE html><html lang="de-CH"><head><meta charset="utf-8"><title>Flasher</title></head>'
               . '<body style="font-family:sans-serif;background:#0a070e;color:#f4eff8;padding:2rem">'
               . '<h1 style="color:#ff2fa6">Keine Verbindung zur Datenbank</h1>'
               . '<p>Bitte Benutzer und Passwort in config.php prüfen. Details zeigt diagnose.php.</p></body></html>';
            exit;
        }
    }
    return $pdo;
}

/** HTML-sicher ausgeben. */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function chf(float|string $betrag): string
{
    return 'CHF ' . number_format((float) $betrag, 2, '.', "'");
}

function weiterleiten(string $ziel): never
{
    header('Location: ' . $ziel);
    exit;
}

/*
 * Kategorien wie in der Tabelle category (category_id).
 * Schlüssel = Kurzname in der URL, z. B. produkte.php?kategorie=liquid
 */
const KATEGORIEN = [
    'cocktailpulver' => ['id' => 1,    'name' => 'Cocktailpulver', 'text' => 'Entdecke unsere grosse Auswahl an Cocktailpulvern. Schnell, einfach und garantiert ein Genuss.'],
    'zubehoer'       => ['id' => 2,    'name' => 'Zubehör',        'text' => 'Alles, was du für die perfekte Cocktail-Zubereitung brauchst.'],
    'liquid'         => ['id' => 3,    'name' => 'Liquid',         'text' => 'Liquids und Konzentrate, abgestimmt auf unsere Cocktailpulver.'],
    'geschenkboxen'  => ['id' => 4,    'name' => 'Geschenkboxen',  'text' => 'Fertig zusammengestellte Boxen zum Verschenken oder selber Geniessen.'],
];

function kategorieSlug(?int $categoryId): string
{
    foreach (KATEGORIEN as $slug => $k) {
        if ($k['id'] === $categoryId) {
            return $slug;
        }
    }
    return 'geschenkboxen';
}

function kategorieName(?int $categoryId): string
{
    return KATEGORIEN[kategorieSlug($categoryId)]['name'];
}

/** «Mojito (mit Alkohol)» → «Mojito» */
function basisName(string $name): string
{
    return trim(preg_replace('/\s*\((mit|ohne) Alkohol\)\s*$/iu', '', $name));
}

function prozent(float|string $wert): string
{
    return rtrim(rtrim(number_format((float) $wert, 1, '.', ''), '0'), '.') . ' %';
}

const SPALTEN = 'p.product_id, p.name, p.price, p.description, p.image_url, p.alcohol,
                 p.alcohol_content, p.stock_quantity, p.category_id,
                 COALESCE(c.name, \'Geschenkbox\') AS category_name';

/** F1: product immer mit category verbinden (JOIN) */
const PRODUKT_FROM = ' FROM product p LEFT JOIN category c ON c.category_id = p.category_id';

/** Alle Geschmacksrichtungen */
function geschmaecker(): array
{
    return db()->query('SELECT flavor_id, name FROM flavor ORDER BY flavor_id')->fetchAll();
}

/** Geschmäcker pro Produkt-ID: [id => ['fruchtig', ...]] */
function geschmackVon(array $produktIds): array
{
    if (!$produktIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($produktIds), '?'));
    $stmt = db()->prepare('SELECT DISTINCT pf.product_id, f.name FROM product_flavor pf
                           INNER JOIN flavor f ON f.flavor_id = pf.flavor_id
                           WHERE pf.product_id IN (' . $in . ') ORDER BY f.name');
    $stmt->execute(array_values(array_map('intval', $produktIds)));
    $liste = [];
    foreach ($stmt->fetchAll() as $r) {
        $liste[(int) $r['product_id']][] = $r['name'];
    }
    return $liste;
}

/**
 * Filter aus den GET-Parametern (F2).
 * kat[]  = Kategorie-Kurznamen, alk[] = mit/ohne, min/max = Preis,
 * suche = Text, sort = name|preis_auf|preis_ab, seite = Seitenzahl
 */
function produktFilter(array $get): array
{
    $f = ['kat' => [], 'alk' => [], 'g' => [], 'min' => '', 'max' => '', 'suche' => '', 'sort' => 'name', 'seite' => 1];

    $kat = $get['kat'] ?? ($get['kategorie'] ?? []);
    foreach ((array) $kat as $slug) {
        if (is_string($slug) && isset(KATEGORIEN[$slug])) {
            $f['kat'][] = $slug;
        }
    }
    foreach ((array) ($get['alk'] ?? []) as $a) {
        if ($a === 'mit' || $a === 'ohne') {
            $f['alk'][] = $a;
        }
    }
    foreach ((array) ($get['g'] ?? []) as $g) {
        if (is_string($g) && ctype_digit($g)) {
            $f['g'][] = (int) $g;
        }
    }
    foreach (['min', 'max'] as $feld) {
        $wert = str_replace(',', '.', trim((string) ($get[$feld] ?? '')));
        if ($wert !== '' && is_numeric($wert) && (float) $wert >= 0) {
            $f[$feld] = $wert;
        }
    }
    if (isset($get['suche']) && is_string($get['suche'])) {
        $f['suche'] = mb_substr(trim($get['suche']), 0, 60);
    }
    if (isset($get['sort']) && in_array($get['sort'], ['name', 'preis_auf', 'preis_ab'], true)) {
        $f['sort'] = $get['sort'];
    }
    if (isset($get['seite']) && ctype_digit((string) $get['seite']) && (int) $get['seite'] > 0) {
        $f['seite'] = (int) $get['seite'];
    }
    return $f;
}

/** Baut WHERE und Parameter zum Filter. */
function filterSql(array $f): array
{
    $where = [];
    $params = [];

    if ($f['kat']) {
        $teile = [];
        foreach ($f['kat'] as $i => $slug) {
            $id = KATEGORIEN[$slug]['id'];
            if ($slug === 'geschenkboxen') {
                // Boxen ohne Kategorie (NULL) zählen auch als Geschenkboxen
                $teile[] = "(p.category_id = :kat$i OR p.category_id IS NULL)";
                $params[":kat$i"] = $id;
            } else {
                $teile[] = "p.category_id = :kat$i";
                $params[":kat$i"] = $id;
            }
        }
        $where[] = '(' . implode(' OR ', $teile) . ')';
    }
    if (count($f['alk']) === 1) {
        $where[] = 'p.alcohol = :alk';
        $params[':alk'] = $f['alk'][0] === 'mit' ? 1 : 0;
    }
    if ($f['g']) {
        // Produkt muss mindestens einen der gewählten Geschmäcker haben
        $teile = [];
        foreach (array_values($f['g']) as $i => $gid) {
            $teile[] = ":g$i";
            $params[":g$i"] = $gid;
        }
        $where[] = 'p.product_id IN (SELECT product_id FROM product_flavor WHERE flavor_id IN (' . implode(',', $teile) . '))';
    }
    if ($f['min'] !== '') {
        $where[] = 'p.price >= :min';
        $params[':min'] = (float) $f['min'];
    }
    if ($f['max'] !== '') {
        $where[] = 'p.price <= :max';
        $params[':max'] = (float) $f['max'];
    }
    if ($f['suche'] !== '') {
        $where[] = '(p.name LIKE :suche1 OR p.description LIKE :suche2)';
        $params[':suche1'] = '%' . $f['suche'] . '%';
        $params[':suche2'] = '%' . $f['suche'] . '%';
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

/** F1/F2: Produkte laden, optional mit Seiten. Gibt [produkte, anzahlTotal] zurück. */
function produkteLaden(array $f, int $proSeite = 0): array
{
    [$where, $params] = filterSql($f);
    $order = [
        'name'      => 'p.name ASC',
        'preis_auf' => 'p.price ASC, p.name ASC',
        'preis_ab'  => 'p.price DESC, p.name ASC',
    ][$f['sort']];

    $stmt = db()->prepare('SELECT COUNT(*)' . PRODUKT_FROM . $where);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $sql = 'SELECT ' . SPALTEN . PRODUKT_FROM . $where . ' ORDER BY ' . $order;
    if ($proSeite > 0) {
        $sql .= ' LIMIT :limit OFFSET :offset';
    }
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    if ($proSeite > 0) {
        $stmt->bindValue(':limit', $proSeite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($f['seite'] - 1) * $proSeite, PDO::PARAM_INT);
    }
    $stmt->execute();
    return [$stmt->fetchAll(), $total];
}

function produktLaden(int $id): ?array
{
    $stmt = db()->prepare('SELECT ' . SPALTEN . PRODUKT_FROM . ' WHERE p.product_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** URL mit geänderten GET-Parametern (für Filter-Links und Seiten). */
function urlMit(array $aenderung, string $seite = 'produkte.php'): string
{
    $q = array_merge($_GET, $aenderung);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== []);
    return $seite . ($q ? '?' . http_build_query($q) : '');
}

/**
 * Produktbild aus image_url (z. B. images/mojito_alc.jpg).
 * Fehlt die Datei, gibt es einen gestalteten Platzhalter im Flasher-Look.
 */
function produktBild(array $p, string $klasse = 'pbild'): string
{
    $pfad = ltrim((string) ($p['image_url'] ?? ''), '/');
    $name = basisName($p['name']);
    if ($pfad !== '' && !str_contains($pfad, '..') && is_file(__DIR__ . '/../' . $pfad)) {
        return '<img class="' . e($klasse) . '" src="' . e($pfad) . '" alt="' . e($p['name']) . '" loading="lazy">';
    }

    $slug = kategorieSlug($p['category_id'] === null ? null : (int) $p['category_id']);
    $farbe = ['pink', 'lime', 'cyan', 'orange'][((int) $p['product_id']) % 4];
    if ($slug === 'cocktailpulver' || $slug === 'geschenkboxen') {
        $art = $slug === 'cocktailpulver' ? 'beutel' : 'box';
        return '<div class="' . e($klasse) . ' ph ph-' . $farbe . '" role="img" aria-label="' . e($p['name']) . '">'
            . '<div class="' . $art . '"><img src="images/logo.png" alt="" width="90" height="27">'
            . '<span>' . e($name) . '</span>'
            . '<small>' . ($slug === 'cocktailpulver' ? 'Cocktail Powder' : 'Gift Box') . '</small></div></div>';
    }
    return '<div class="' . e($klasse) . ' ph ph-' . $farbe . '" role="img" aria-label="' . e($p['name']) . '">'
        . '<div class="objekt"><span>' . e($name) . '</span></div></div>';
}

/** Kurze Meldungen nach Weiterleitungen (?meldung=...). */
function meldung(): string
{
    $texte = [
        'neu'             => ['ok', 'Das Produkt wurde gespeichert.'],
        'geaendert'       => ['ok', 'Die Änderungen wurden gespeichert.'],
        'geloescht'       => ['ok', 'Das Produkt wurde gelöscht.'],
        'nicht_geloescht' => ['fehler', 'Das Produkt ist in Bestellungen enthalten und kann nicht gelöscht werden. Setze den Lagerbestand stattdessen auf 0.'],
        'nicht_gefunden'  => ['fehler', 'Dieses Produkt gibt es nicht.'],
        'angemeldet'      => ['ok', 'Danke! Deine Anmeldung ist eingegangen.'],
    ];
    $key = $_GET['meldung'] ?? '';
    if (!is_string($key) || !isset($texte[$key])) {
        return '';
    }
    [$typ, $text] = $texte[$key];
    return '<p class="meldung ' . $typ . '" role="status">' . e($text) . '</p>';
}

/** Vierzackiger Glitzerstern aus dem Logo, als SVG. */
function stern(string $klasse = 'stern'): string
{
    return '<svg class="' . e($klasse) . '" viewBox="0 0 40 40" aria-hidden="true"><path d="M20 0 C21.5 13 27 18.5 40 20 C27 21.5 21.5 27 20 40 C18.5 27 13 21.5 0 20 C13 18.5 18.5 13 20 0 Z"/></svg>';
}
