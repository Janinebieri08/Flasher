<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F4 (INSERT), F5 (UPDATE) und F8 (Eingaben prüfen) in einem Formular
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : null;
$istNeu = $id === null;

$werte = [
    'name' => '', 'price' => '', 'description' => '', 'image_url' => '',
    'alcohol' => '0', 'alcohol_content' => '', 'stock_quantity' => '0', 'category_id' => '',
    'flavor' => [],
];
$fehler = [];

if (!$istNeu) {
    $produkt = produktLaden($id);
    if (!$produkt) {
        weiterleiten('verwaltung.php?meldung=nicht_gefunden');
    }
    foreach ($werte as $feld => $_) {
        if (array_key_exists($feld, $produkt)) {
            $werte[$feld] = $produkt[$feld] === null ? '' : (string) $produkt[$feld];
        }
    }
    $werte['alcohol_content'] = (float) $werte['alcohol_content'] > 0 ? (string) (float) $werte['alcohol_content'] : '';
    $stmt = db()->prepare('SELECT flavor_id FROM product_flavor WHERE product_id = ?');
    $stmt->execute([$id]);
    $werte['flavor'] = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$kategorieIds = array_map(fn($k) => (string) $k['id'], array_values(KATEGORIEN));
$alleGeschmaecker = geschmaecker();
$geschmackIds = array_map(fn($g) => (string) $g['flavor_id'], $alleGeschmaecker);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name', 'price', 'description', 'image_url', 'alcohol', 'alcohol_content', 'stock_quantity', 'category_id'] as $feld) {
        $werte[$feld] = trim((string) ($_POST[$feld] ?? ''));
    }
    $werte['flavor'] = array_values(array_intersect((array) ($_POST['flavor'] ?? []), $geschmackIds));
    $werte['price'] = str_replace(',', '.', $werte['price']);
    $werte['alcohol_content'] = str_replace(',', '.', $werte['alcohol_content']);

    // --- F8: Validierung auf dem Server (gilt auch ohne JavaScript) ---
    if ($werte['name'] === '') {
        $fehler['name'] = 'Bitte einen Namen eingeben.';
    } elseif (mb_strlen($werte['name']) > 100) {
        $fehler['name'] = 'Der Name darf höchstens 100 Zeichen lang sein.';
    }
    if ($werte['price'] === '') {
        $fehler['price'] = 'Bitte einen Preis eingeben.';
    } elseif (!is_numeric($werte['price']) || (float) $werte['price'] < 0) {
        $fehler['price'] = 'Der Preis muss eine Zahl sein, z. B. 12.90.';
    } elseif ((float) $werte['price'] > 9999) {
        $fehler['price'] = 'Der Preis ist zu hoch.';
    }
    if (!in_array($werte['category_id'], $kategorieIds, true)) {
        $fehler['category_id'] = 'Bitte eine Kategorie wählen.';
    }
    if (!in_array($werte['alcohol'], ['0', '1'], true)) {
        $fehler['alcohol'] = 'Bitte angeben, ob das Produkt Alkohol enthält.';
    }
    if ($werte['stock_quantity'] === '' || !ctype_digit($werte['stock_quantity'])) {
        $fehler['stock_quantity'] = 'Der Lagerbestand muss eine ganze Zahl ab 0 sein.';
    }
    if ($werte['alcohol'] === '1') {
        if ($werte['alcohol_content'] === '') {
            $fehler['alcohol_content'] = 'Bitte den Alkoholgehalt angeben.';
        } elseif (!is_numeric($werte['alcohol_content']) || (float) $werte['alcohol_content'] <= 0 || (float) $werte['alcohol_content'] > 100) {
            $fehler['alcohol_content'] = 'Der Alkoholgehalt muss zwischen 0 und 100 liegen.';
        }
    } else {
        $werte['alcohol_content'] = '';
    }
    if ($werte['image_url'] !== '' && !preg_match('#^(images/)?[A-Za-z0-9._-]+\.(jpe?g|png|webp|gif)$#i', $werte['image_url'])) {
        $fehler['image_url'] = 'Nur ein Dateiname wie images/mojito_alc.jpg (ohne Leerzeichen).';
    }

    if (!$fehler) {
        $bild = $werte['image_url'];
        if ($bild !== '' && !str_starts_with($bild, 'images/')) {
            $bild = 'images/' . $bild;
        }
        $daten = [
            ':name'            => $werte['name'],
            ':price'           => round((float) $werte['price'], 2),
            ':description'     => $werte['description'] !== '' ? $werte['description'] : null,
            ':image_url'       => $bild !== '' ? $bild : null,
            ':alcohol'         => (int) $werte['alcohol'],
            ':alcohol_content' => $werte['alcohol_content'] !== '' ? round((float) $werte['alcohol_content'], 2) : 0,
            ':stock_quantity'  => (int) $werte['stock_quantity'],
            ':category_id'     => (int) $werte['category_id'],
        ];

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($istNeu) {
                // Nächste freie ID (funktioniert mit und ohne AUTO_INCREMENT)
                $id = (int) $pdo->query('SELECT COALESCE(MAX(product_id), 0) + 1 FROM product')->fetchColumn();
                $stmt = $pdo->prepare('INSERT INTO product (product_id, name, price, description, image_url, alcohol, alcohol_content, stock_quantity, category_id)
                                       VALUES (:id, :name, :price, :description, :image_url, :alcohol, :alcohol_content, :stock_quantity, :category_id)');
                $stmt->execute($daten + [':id' => $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE product SET name = :name, price = :price, description = :description,
                                         image_url = :image_url, alcohol = :alcohol, alcohol_content = :alcohol_content,
                                         stock_quantity = :stock_quantity, category_id = :category_id
                                       WHERE product_id = :id');
                $stmt->execute($daten + [':id' => $id]);
                $pdo->prepare('DELETE FROM product_flavor WHERE product_id = ?')->execute([$id]);
            }
            $ins = $pdo->prepare('INSERT INTO product_flavor (product_id, flavor_id) VALUES (?, ?)');
            foreach ($werte['flavor'] as $gid) {
                $ins->execute([$id, (int) $gid]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        weiterleiten('verwaltung.php?meldung=' . ($istNeu ? 'neu' : 'geaendert'));
    }
}

function fehlerText(array $fehler, string $feld): string
{
    return isset($fehler[$feld]) ? '<p class="feld-fehler" id="fehler-' . e($feld) . '">' . e($fehler[$feld]) . '</p>' : '';
}
function fehlerAttr(array $fehler, string $feld): string
{
    return isset($fehler[$feld]) ? ' aria-invalid="true" aria-describedby="fehler-' . e($feld) . '"' : '';
}

$titel = $istNeu ? 'Neues Produkt' : 'Produkt bearbeiten';
$aktiv = 'verwaltung';
require __DIR__ . '/inc/header.php';
?>
<nav class="brotkrumen" aria-label="Pfad"><a href="verwaltung.php">Produkte verwalten</a> <span aria-hidden="true">›</span> <span aria-current="page"><?= e($titel) ?></span></nav>
<h1 class="neon-titel"><?= e($titel) ?></h1>

<?php if ($fehler): ?>
  <p class="meldung fehler" role="alert">Bitte die markierten Felder korrigieren.</p>
<?php endif; ?>

<form class="formular" method="post" action="produkt_formular.php<?= $istNeu ? '' : '?id=' . (int) $id ?>" novalidate data-pruefen>
  <div class="feld breit">
    <label for="name">Name *</label>
    <input type="text" id="name" name="name" maxlength="100" required placeholder="z. B. Mojito (mit Alkohol)" value="<?= e($werte['name']) ?>"<?= fehlerAttr($fehler, 'name') ?>>
    <?= fehlerText($fehler, 'name') ?>
  </div>

  <div class="feld">
    <label for="price">Preis in CHF *</label>
    <input type="text" id="price" name="price" inputmode="decimal" required placeholder="13.00" value="<?= e($werte['price']) ?>" data-zahl<?= fehlerAttr($fehler, 'price') ?>>
    <?= fehlerText($fehler, 'price') ?>
  </div>

  <div class="feld">
    <label for="category_id">Kategorie *</label>
    <select id="category_id" name="category_id" required<?= fehlerAttr($fehler, 'category_id') ?>>
      <option value="">Bitte wählen</option>
      <?php foreach (KATEGORIEN as $k): ?>
        <option value="<?= (int) $k['id'] ?>"<?= $werte['category_id'] === (string) $k['id'] ? ' selected' : '' ?>><?= e($k['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?= fehlerText($fehler, 'category_id') ?>
  </div>

  <fieldset class="feld segment">
    <legend>Alkohol *</legend>
    <label><input type="radio" name="alcohol" value="0"<?= $werte['alcohol'] !== '1' ? ' checked' : '' ?>><span>Nein</span></label>
    <label><input type="radio" name="alcohol" value="1"<?= $werte['alcohol'] === '1' ? ' checked' : '' ?>><span>Ja</span></label>
    <?= fehlerText($fehler, 'alcohol') ?>
  </fieldset>

  <div class="feld">
    <label for="alcohol_content">Alkoholgehalt in %</label>
    <input type="text" id="alcohol_content" name="alcohol_content" inputmode="decimal" placeholder="15" value="<?= e($werte['alcohol_content']) ?>" data-zahl<?= fehlerAttr($fehler, 'alcohol_content') ?>>
    <?= fehlerText($fehler, 'alcohol_content') ?>
  </div>

  <div class="feld">
    <label for="stock_quantity">Lagerbestand *</label>
    <input type="number" id="stock_quantity" name="stock_quantity" min="0" step="1" required value="<?= e($werte['stock_quantity']) ?>"<?= fehlerAttr($fehler, 'stock_quantity') ?>>
    <?= fehlerText($fehler, 'stock_quantity') ?>
  </div>

  <div class="feld">
    <label for="image_url">Bild</label>
    <input type="text" id="image_url" name="image_url" maxlength="255" placeholder="images/mojito_alc.jpg" value="<?= e($werte['image_url']) ?>"<?= fehlerAttr($fehler, 'image_url') ?>>
    <?= fehlerText($fehler, 'image_url') ?>
  </div>

  <div class="feld breit">
    <label for="description">Beschreibung</label>
    <textarea id="description" name="description" rows="4"><?= e($werte['description']) ?></textarea>
  </div>

  <fieldset class="feld breit chips-auswahl">
    <legend>Geschmack</legend>
    <?php foreach ($alleGeschmaecker as $g): ?>
      <label><input type="checkbox" name="flavor[]" value="<?= (int) $g['flavor_id'] ?>"<?= in_array((string) $g['flavor_id'], $werte['flavor'], true) ? ' checked' : '' ?>><span><?= e($g['name']) ?></span></label>
    <?php endforeach; ?>
  </fieldset>

  <div class="feld breit knoepfe">
    <button class="knopf" type="submit"><?= $istNeu ? 'Produkt hinzufügen' : 'Änderungen speichern' ?></button>
    <a class="knopf rand" href="verwaltung.php">Abbrechen</a>
  </div>
  <p class="breit klein">* Pflichtfeld</p>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
