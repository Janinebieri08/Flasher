<?php
require_once 'db.php';
require_once 'header.php';

$categories = $pdo->query("SELECT category_id, name FROM `category` ORDER BY category_id ASC")->fetchAll();

$categoryFilter = $_GET['category'] ?? '';
$alcoholFilter  = $_GET['alcohol'] ?? '';
$searchFilter   = trim($_GET['search'] ?? '');

$categoryNamesById = [];
foreach ($categories as $cat) {
    $categoryNamesById[(string)$cat['category_id']] = (string)$cat['name'];
}

/**
 * Prüft, ob für eine Kategorie ein Alkohol-Filter sinnvoll ist.
 * Geschenkboxen und Zubehör haben keinen Mit-/Ohne-Alkohol-Status.
 */
function categorySupportsAlcoholFilter(string $categoryName): bool
{
    $normalized = mb_strtolower(trim($categoryName), 'UTF-8');
    if ($normalized === '') {
        return true;
    }

    $nonAlcoholKeywords = [
        'geschenk',
        'box',
        'zubehör',
        'zubehoer',
        'accessoire',
    ];

    foreach ($nonAlcoholKeywords as $keyword) {
        if (str_contains($normalized, $keyword)) {
            return false;
        }
    }

    return true;
}

$selectedCategoryName = ($categoryFilter !== '' && isset($categoryNamesById[$categoryFilter]))
    ? $categoryNamesById[$categoryFilter]
    : '';
$showAlcoholFilter = categorySupportsAlcoholFilter($selectedCategoryName);

if (!$showAlcoholFilter) {
    $alcoholFilter = '';
}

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

if ($showAlcoholFilter && ($alcoholFilter === '1' || $alcoholFilter === '0')) {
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

<form class="panel form-grid" method="get" action="index.php" id="filterForm">
    <input type="text" name="search" placeholder="Produktname suchen..." value="<?= htmlspecialchars($searchFilter) ?>">

    <select name="category" id="categorySelect" aria-label="Kategorie">
        <option value="">Alle Kategorien</option>
        <?php foreach ($categories as $cat): ?>
            <?php $supportsAlc = categorySupportsAlcoholFilter((string)$cat['name']) ? '1' : '0'; ?>
            <option value="<?= (int)$cat['category_id'] ?>"
                data-supports-alcohol="<?= $supportsAlc ?>"
                <?= ($categoryFilter === (string)$cat['category_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="alcohol" id="alcoholSelect" aria-label="Alkohol"
        <?= !$showAlcoholFilter ? 'style="display:none;" disabled' : '' ?>>
        <option value="">Alkohol egal</option>
        <option value="1" <?= ($alcoholFilter === '1') ? 'selected' : '' ?>>Mit Alkohol</option>
        <option value="0" <?= ($alcoholFilter === '0') ? 'selected' : '' ?>>Ohne Alkohol</option>
    </select>

    <button type="submit" class="btn">Filtern</button>
    <a class="btn btn-secondary" href="index.php">Zurücksetzen</a>
</form>

<p><?= count($products) ?> Produkte gefunden</p>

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
                    $catName = (string)($p['category_name'] ?? '');
                    $supportsAlcoholCol = categorySupportsAlcoholFilter($catName);
                    $hasAlc = ((int)($p['alcohol'] ?? 0)) === 1;
                    $alcVal = number_format((float)($p['alcohol_content'] ?? 0), 2, '.', '');
                    ?>
                    <tr>
                        <td>
                            <?php if ($imgSrc !== ''): ?>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars((string)$p['name']) ?>"
                                    style="width: 68px; height: 92px; object-fit: contain; background-color: var(--bg-card); border: 1px solid var(--border); border-radius: 6px; display: block;"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                <span class="img-placeholder" style="display: none; width: 68px; height: 92px;">Bild</span>
                            <?php else: ?>
                                <span class="img-placeholder" style="width: 68px; height: 92px;">Bild</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$p['product_id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars((string)$p['name']) ?></strong>
                            <?php if (!empty($p['description'])): ?>
                                <br><span style="color: var(--text-muted); font-size: 0.85rem;"><?= htmlspecialchars((string)$p['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?= htmlspecialchars($catName) ?></span></td>
                        <td>
                            <?php if (!$supportsAlcoholCol): ?>
                                –
                            <?php else: ?>
                                <?= $hasAlc ? 'ja (' . htmlspecialchars($alcVal) . '%)' : 'nein' ?>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)($p['stock_quantity'] ?? 0) ?></td>
                        <td>CHF <?= number_format((float)($p['price'] ?? 0), 2, '.', '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    (function() {
        const categorySelect = document.getElementById('categorySelect');
        const alcoholSelect = document.getElementById('alcoholSelect');
        if (!categorySelect || !alcoholSelect) return;

        function syncAlcoholFilter() {
            const selectedOption = categorySelect.options[categorySelect.selectedIndex];
            const supportsAlcohol = selectedOption ?
                selectedOption.getAttribute('data-supports-alcohol') !== '0' :
                true;

            alcoholSelect.disabled = !supportsAlcohol;
            alcoholSelect.style.display = supportsAlcohol ? '' : 'none';
            if (!supportsAlcohol) {
                alcoholSelect.value = '';
            }
        }

        categorySelect.addEventListener('change', syncAlcoholFilter);
        syncAlcoholFilter();
    })();
</script>

<?php require_once 'footer.php'; ?>