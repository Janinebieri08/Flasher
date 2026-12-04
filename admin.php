<?php
require_once 'db.php';
require_once 'header.php';

$errors = [];
$success = '';

$categories = $pdo->query("SELECT category_id, name FROM `category` ORDER BY category_id ASC")->fetchAll();

// F6: Produkt löschen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    if ($deleteId) {
        try {
            $stmt = $pdo->prepare("DELETE FROM `product` WHERE product_id = :id");
            $stmt->execute([':id' => $deleteId]);
            $success = "Produkt #$deleteId wurde gelöscht.";
        } catch (PDOException $e) {
            $errors[] = "Produkt #$deleteId konnte nicht gelöscht werden (ggf. noch in Bestellungen oder Verknüpfungen verwendet).";
        }
    } else {
        $errors[] = "Ungültige Produkt-ID.";
    }
}

// F4 & F5: Produkt hinzufügen oder bearbeiten
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create', 'update'], true)) {
    $action        = $_POST['action'];
    $editId        = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $name          = trim($_POST['name'] ?? '');
    $priceRaw      = str_replace(',', '.', trim($_POST['price'] ?? ''));
    $categoryId    = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $alcohol       = (($_POST['alcohol'] ?? '0') === '1') ? 1 : 0;
    $alcContentRaw = str_replace(',', '.', trim($_POST['alcohol_content'] ?? '0'));
    $stockRaw      = trim($_POST['stock_quantity'] ?? '');
    $imageUrl      = trim($_POST['image_url'] ?? '');
    $description   = trim($_POST['description'] ?? '');

    // F8: Serverseitige Eingabeprüfung
    if ($name === '') {
        $errors[] = "Name ist ein Pflichtfeld.";
    }
    if ($priceRaw === '' || !is_numeric($priceRaw) || (float)$priceRaw < 0) {
        $errors[] = "Preis muss eine gültige Zahl ab 0 sein.";
    }
    if (!$categoryId) {
        $errors[] = "Bitte eine Kategorie wählen.";
    }
    if ($stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
        $errors[] = "Lagerbestand muss eine Ganzzahl ab 0 sein.";
    }
    if ($alcohol === 1) {
        if ($alcContentRaw === '' || !is_numeric($alcContentRaw) || (float)$alcContentRaw < 0 || (float)$alcContentRaw > 100) {
            $errors[] = "Alkoholgehalt muss zwischen 0 und 100 % liegen.";
        }
    } else {
        $alcContentRaw = '0';
    }

    if (empty($errors)) {
        $price      = round((float)$priceRaw, 2);
        $stock      = (int)$stockRaw;
        $alcContent = round((float)$alcContentRaw, 2);

        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO `product`
                    (name, price, description, image_url, alcohol, alcohol_content, stock_quantity, category_id)
                VALUES
                    (:name, :price, :description, :image_url, :alcohol, :alcohol_content, :stock_quantity, :category_id)
            ");
            $stmt->execute([
                ':name'            => $name,
                ':price'           => $price,
                ':description'     => $description,
                ':image_url'       => $imageUrl,
                ':alcohol'         => $alcohol,
                ':alcohol_content' => $alcContent,
                ':stock_quantity'  => $stock,
                ':category_id'     => $categoryId,
            ]);
            $success = "Produkt «" . htmlspecialchars($name) . "» wurde hinzugefügt.";
        } elseif ($action === 'update' && $editId) {
            $stmt = $pdo->prepare("
                UPDATE `product`
                SET
                    name = :name,
                    price = :price,
                    description = :description,
                    image_url = :image_url,
                    alcohol = :alcohol,
                    alcohol_content = :alcohol_content,
                    stock_quantity = :stock_quantity,
                    category_id = :category_id
                WHERE product_id = :id
            ");
            $stmt->execute([
                ':name'            => $name,
                ':price'           => $price,
                ':description'     => $description,
                ':image_url'       => $imageUrl,
                ':alcohol'         => $alcohol,
                ':alcohol_content' => $alcContent,
                ':stock_quantity'  => $stock,
                ':category_id'     => $categoryId,
                ':id'              => $editId,
            ]);
            $success = "Produkt #$editId wurde aktualisiert.";
        }
    }
}

$editProduct = null;
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM `product` WHERE product_id = :id");
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editProduct = $stmt->fetch();
}

$products = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM `product` p
    INNER JOIN `category` c ON p.category_id = c.category_id
    ORDER BY p.product_id DESC
")->fetchAll();
?>

<section class="hero">
    <h1>PRODUKTE VERWALTEN</h1>
    <p class="subtitle">Produkte hinzufügen (INSERT), bearbeiten (UPDATE) und löschen (DELETE).</p>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert-error">
        <strong>Bitte Eingaben prüfen:</strong>
        <ul style="margin: 6px 0 0 18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form class="panel form-grid" method="post" action="admin.php<?= $editProduct ? '?edit=' . (int)$editProduct['product_id'] : '' ?>" data-validate="true" novalidate>
    <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
    <?php if ($editProduct): ?>
        <input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>">
    <?php endif; ?>

    <div style="width: 100%; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="margin: 0; font-size: 1.15rem;">
            <?= $editProduct ? 'Produkt #' . (int)$editProduct['product_id'] . ' bearbeiten' : 'Neues Produkt hinzufügen' ?>
        </h2>
        <?php if ($editProduct): ?>
            <a class="btn btn-secondary" href="admin.php">Abbrechen</a>
        <?php endif; ?>
    </div>

    <input type="text" name="name" placeholder="Name *" data-required="true"
        value="<?= htmlspecialchars((string)($editProduct['name'] ?? ($_POST['name'] ?? ''))) ?>">

    <input type="number" step="0.05" min="0" name="price" placeholder="Preis in CHF *" data-required="true" data-number="true"
        value="<?= htmlspecialchars((string)($editProduct['price'] ?? ($_POST['price'] ?? ''))) ?>">

    <select name="category_id" data-required="true" aria-label="Kategorie">
        <option value="">Kategorie wählen *</option>
        <?php
        $selectedCat = $editProduct['category_id'] ?? ($_POST['category_id'] ?? '');
        foreach ($categories as $cat):
        ?>
            <option value="<?= (int)$cat['category_id'] ?>" <?= ((string)$selectedCat === (string)$cat['category_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars((string)$cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <?php $isAlc = isset($editProduct['alcohol']) ? (int)$editProduct['alcohol'] : (isset($_POST['alcohol']) ? (int)$_POST['alcohol'] : 0); ?>
    <select name="alcohol" aria-label="Alkohol">
        <option value="0" <?= $isAlc === 0 ? 'selected' : '' ?>>Ohne Alkohol</option>
        <option value="1" <?= $isAlc === 1 ? 'selected' : '' ?>>Mit Alkohol</option>
    </select>

    <input type="number" step="0.5" min="0" max="100" name="alcohol_content" placeholder="Alkoholgehalt %"
        value="<?= htmlspecialchars((string)($editProduct['alcohol_content'] ?? ($_POST['alcohol_content'] ?? '0'))) ?>">

    <input type="number" step="1" min="0" name="stock_quantity" placeholder="Lagerbestand *" data-required="true" data-number="true"
        value="<?= htmlspecialchars((string)($editProduct['stock_quantity'] ?? ($_POST['stock_quantity'] ?? '25'))) ?>">

    <input type="text" name="image_url" placeholder="Bildpfad (z. B. images/mojito_alc.jpg)" style="flex: 1 1 200px;"
        value="<?= htmlspecialchars((string)($editProduct['image_url'] ?? ($_POST['image_url'] ?? ''))) ?>">

    <input type="text" name="description" placeholder="Beschreibung" style="flex: 1 1 220px;"
        value="<?= htmlspecialchars((string)($editProduct['description'] ?? ($_POST['description'] ?? ''))) ?>">

    <button type="submit" class="btn"><?= $editProduct ? 'Änderungen speichern' : 'Produkt speichern' ?></button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Kategorie</th>
                <th>Alkohol</th>
                <th>Lager</th>
                <th>Preis</th>
                <th>Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int)$p['product_id'] ?></td>
                    <td><strong><?= htmlspecialchars((string)$p['name']) ?></strong></td>
                    <td><?= htmlspecialchars((string)$p['category_name']) ?></td>
                    <td><?= !empty($p['alcohol']) ? 'ja (' . htmlspecialchars((string)$p['alcohol_content']) . '%)' : 'nein' ?></td>
                    <td><?= (int)($p['stock_quantity'] ?? 0) ?></td>
                    <td>CHF <?= number_format((float)($p['price'] ?? 0), 2, '.', '') ?></td>
                    <td style="white-space: nowrap;">
                        <a class="btn btn-secondary" href="admin.php?edit=<?= (int)$p['product_id'] ?>">Bearbeiten</a>
                        <form method="post" action="admin.php" style="display: inline;" onsubmit="return confirm('Produkt wirklich löschen?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                            <button type="submit" class="btn btn-danger">Löschen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>