<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F6: Produkt löschen (DELETE) mit Bestätigung
$id = isset($_REQUEST['id']) && ctype_digit((string) $_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$produkt = produktLaden($id);
if (!$produkt) {
    weiterleiten('verwaltung.php?meldung=nicht_gefunden');
}

$stmt = db()->prepare('SELECT COUNT(*) FROM order_item WHERE product_id = ?');
$stmt->execute([$id]);
$inBestellungen = (int) $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($inBestellungen > 0) {
        weiterleiten('verwaltung.php?meldung=nicht_geloescht');
    }
    try {
        $pdo = db();
        $pdo->beginTransaction();
        // n:m-Einträge zuerst entfernen (falls keine ON DELETE CASCADE gesetzt ist)
        $pdo->prepare('DELETE FROM product_flavor WHERE product_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM event_product WHERE product_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM product WHERE product_id = ?')->execute([$id]);
        $pdo->commit();
    } catch (PDOException $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        if ($ex->getCode() === '23000') { // Fremdschlüssel verhindert das Löschen
            weiterleiten('verwaltung.php?meldung=nicht_geloescht');
        }
        throw $ex;
    }
    weiterleiten('verwaltung.php?meldung=geloescht');
}

$titel = 'Produkt löschen';
$aktiv = 'verwaltung';
require __DIR__ . '/inc/header.php';
?>
<nav class="brotkrumen" aria-label="Pfad"><a href="verwaltung.php">Produkte verwalten</a> <span aria-hidden="true">›</span> <span aria-current="page">Löschen</span></nav>
<h1 class="neon-titel">Produkt löschen</h1>

<div class="loeschen-box">
  <?= produktBild($produkt) ?>
  <div>
    <h2><?= e($produkt['name']) ?></h2>
    <p><?= e($produkt['category_name'] ?? '') ?> · <?= chf($produkt['price']) ?> · Lager: <?= (int) $produkt['stock_quantity'] ?></p>
    <?php if ($inBestellungen > 0): ?>
      <p class="meldung fehler">Dieses Produkt kommt in <?= $inBestellungen ?> Bestellung(en) vor und kann deshalb nicht gelöscht werden. Setze den Lagerbestand stattdessen auf 0.</p>
      <a class="knopf rand" href="produkt_formular.php?id=<?= $id ?>">Produkt bearbeiten</a>
    <?php else: ?>
      <p>Willst du dieses Produkt wirklich löschen? Das lässt sich nicht rückgängig machen.</p>
      <form method="post" action="produkt_loeschen.php" class="knoepfe">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="knopf gefahr" type="submit">Endgültig löschen</button>
        <a class="knopf rand" href="verwaltung.php">Abbrechen</a>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
