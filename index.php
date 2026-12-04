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
    LEFT JOIN `category` c ON p.category_id = c.category_id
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

$sql .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<section class="hero">
    <h1>PULVER REIN, SCHÜTTELN, FERTIG.</h1>
    <p>Alle Produkte direkt aus eurer Datenbank – mit Kategorie-JOIN, Filter und Bildern.</p>
</section>

<form class="filter-box" method="get" action="index.php">
    <input type="text" name="search" placeholder="Name suchen..." value="<?= htmlspecialchars($searchFilter) ?>">

    <select name="category">
        <option value="">Alle Kategorien</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['category_id'] ?>" <?= ($categoryFilter === (string)$cat['category_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="alcohol">
        <option value="">Alkohol egal</option>
        <option value="1" <?= ($alcoholFilter === '1') ? 'selected' : '' ?>>Mit Alkohol</option>
        <option value="0" <?= ($alcoholFilter === '0') ? 'selected' : '' ?>>Ohne Alkohol</option>
    </select>

    <button type="submit">Filtern</button>
    <a class="btn btn-secondary" href="index.php">Zurücksetzen</a>
</form>

<p><?= count($products) ?> Produkte gefunden</p>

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
        <?php foreach ($products as $p): ?>
            <tr>
                <td>
                    <img class="prod-img" src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                </td>
                <td><?= (int)$p['product_id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($p['name']) ?></strong><br>
                    <small><?= htmlspecialchars($p['description']) ?></small>
                </td>
                <td><?= htmlspecialchars($p['category_name'] ?? '–') ?></td>
                <td>
                    <?php if (!empty($p['alcohol'])): ?>
                        ja (<?= htmlspecialchars($p['alcohol_content']) ?> %)
                    <?php else: ?>
                        nein
                    <?php endif; ?>
                </td>
                <td><?= (int)$p['stock_quantity'] ?></td>
                <td>CHF <?= number_format((float)$p['price'], 2, '.', '') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</main>
</body>

</html>