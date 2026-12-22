<?php
require_once 'db.php';
require_once 'header.php';

$categories = $pdo->query("SELECT category_id, name FROM `category` ORDER BY category_id ASC")->fetchAll();

$categoryFilter = $_GET['category'] ?? '';
$alcoholFilter  = $_GET['alcohol'] ?? '';
$searchFilter   = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        p.product_id,
        p.name,
        p.price,
        p.description,
        p.image_url,
        p.alcohol,
        p.alcohol_content,
        p.stock_quantity,
        c.name AS category_name
    FROM `product` p
    INNER JOIN `category` c ON p.category_id = c.category_id
    WHERE 1=1
";
$params = [];

if ($categoryFilter !== '' && ctype_digit($categoryFilter)) {
    $sql .= " AND p.category_id = :category_id";
    $params[':category_id'] = (int)$categoryFilter;
}

if ($alcoholFilter === '1' || $alcoholFilter === '0') {
    $sql .= " AND p.alcohol = :alcohol";
    $params[':alcohol'] = (int)$alcoholFilter;
}

if ($searchFilter !== '') {
    $sql .= " AND p.name LIKE :search";
    $params[':search'] = '%' . $searchFilter . '%';
}

$sql .= " ORDER BY p.product_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

/**
 * Löst Bildpfade aus image_url auf, prüft existierende Dateien auf dem Server
 * und fängt Abweichungen bei flasher/images vs. images sowie Endungen ab.
 */
function resolveProductImageSrc(string $rawImg): string
{
    $clean = ltrim(trim($rawImg), '/');
    if ($clean === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $clean)) {
        return $clean;
    }

    $candidates = [$clean];
    if (str_starts_with($clean, 'images/')) {
        $candidates[] = 'flasher/' . $clean;
    } elseif (str_starts_with($clean, 'flasher/images/')) {
        $candidates[] = substr($clean, strlen('flasher/'));
    }

    $expanded = [];
    foreach ($candidates as $path) {
        $expanded[] = $path;
        $dotPos = strrpos($path, '.');
        if ($dotPos !== false) {
            $base = substr($path, 0, $dotPos);
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $expanded[] = $base . '.' . $ext;
            }
        }
    }

    foreach (array_unique($expanded) as $candidate) {
        if (is_file(__DIR__ . '/' . $candidate)) {
            return $candidate;
        }
    }

    return $clean;
}
?>

<section class="hero">
    <h1>PULVER REIN, SCHÜTTELN, FERTIG.</h1>
    <p class="subtitle">Alle Produkte aus der Datenbank – verknüpft mit der Kategorie und filterbar per GET.</p>
</section>

<form class="panel form-grid" method="get" action="index.php">
    <input type="text" name="search" placeholder="Produktname suchen..." value="<?= htmlspecialchars($searchFilter) ?>">

    <select name="category" aria-label="Kategorie">
        <option value="">Alle Kategorien</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['category_id'] ?>" <?= ($categoryFilter === (string)$cat['category_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="alcohol" aria-label="Alkohol">
        <option value="">Alkohol egal</option>
        <option value="1" <?= ($alcoholFilter === '1') ? 'selected' : '' ?>>Mit Alkohol</option>
        <option value="0" <?= ($alcoholFilter === '0') ? 'selected' : '' ?>>Ohne Alkohol</option>
    </select>

    <button type="submit" class="btn">Filtern</button>
    <a class="btn btn-secondary" href="index.php">Zurücksetzen</a>
</form>

<p><?= count($products) ?> Produkte gefunden</p>

<pre style="background:#000;color:#0f0;padding:10px;font-size:12px;">
Ordner images existiert: <?= is_dir(__DIR__ . '/images') ? 'JA' : 'NEIN' ?>

Ordner flasher/images existiert: <?= is_dir(__DIR__ . '/flasher/images') ? 'JA' : 'NEIN' ?>

Beispiel-DB-Wert (erstes Produkt): <?= htmlspecialchars((string)($products[0]['image_url'] ?? 'leer')) ?>

Dateien in images/: <?= is_dir(__DIR__ . '/images') ? implode(', ', array_slice(scandir(__DIR__ . '/images'), 0, 10)) : '-' ?>

Dateien in flasher/images/: <?= is_dir(__DIR__ . '/flasher/images') ? implode(', ', array_slice(scandir(__DIR__ . '/flasher/images'), 0, 10)) : '-' ?>
</pre>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Bild</th>
                <th>ID</th>
                <th>Name</th>
                <th>Kategorie</th>
                <th>Alkohol</th>
                <th>Lager</th>
                <th>Preis</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="7">Keine passenden Produkte gefunden.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <?php
                    $imgSrc = resolveProductImageSrc((string)($p['image_url'] ?? ''));
                    $hasAlc = ((int)($p['alcohol'] ?? 0)) === 1;
                    $alcVal = number_format((float)($p['alcohol_content'] ?? 0), 2, '.', '');
                    ?>
                    <tr>
                        <td>
                            <?php if ($imgSrc !== ''): ?>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars((string)$p['name']) ?>"
                                    style="width: 64px; height: 44px; object-fit: cover; border-radius: 6px; display: block;"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                <span class="img-placeholder" style="display: none;">Bild</span>
                            <?php else: ?>
                                <span class="img-placeholder">Bild</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$p['product_id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars((string)$p['name']) ?></strong>
                            <?php if (!empty($p['description'])): ?>
                                <br><span style="color: var(--text-muted); font-size: 0.85rem;"><?= htmlspecialchars((string)$p['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?= htmlspecialchars((string)$p['category_name']) ?></span></td>
                        <td><?= $hasAlc ? 'ja (' . htmlspecialchars($alcVal) . '%)' : 'nein' ?></td>
                        <td><?= (int)($p['stock_quantity'] ?? 0) ?></td>
                        <td>CHF <?= number_format((float)($p['price'] ?? 0), 2, '.', '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>