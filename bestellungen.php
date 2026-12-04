<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F3: Bestellungen mit Kundenname und Produkten (JOIN über 4 Tabellen)
$statusWerte = db()->query('SELECT DISTINCT status FROM `order` ORDER BY status')->fetchAll(PDO::FETCH_COLUMN);
$status = isset($_GET['status']) && in_array($_GET['status'], $statusWerte, true) ? $_GET['status'] : '';

$sql = 'SELECT o.order_id, o.order_date, o.status,
               c.first_name, c.last_name, c.city,
               p.name AS produkt, p.price, oi.quantity
        FROM `order` o
        INNER JOIN customer c    ON c.customer_id = o.customer_id
        LEFT JOIN order_item oi  ON oi.order_id = o.order_id
        LEFT JOIN product p      ON p.product_id = oi.product_id'
     . ($status !== '' ? ' WHERE o.status = :status' : '')
     . ' ORDER BY o.order_date DESC, o.order_id DESC, p.name';
$stmt = db()->prepare($sql);
$stmt->execute($status !== '' ? [':status' => $status] : []);

// Zeilen pro Bestellung gruppieren
$bestellungen = [];
foreach ($stmt->fetchAll() as $z) {
    $bid = (int) $z['order_id'];
    $bestellungen[$bid] ??= [
        'id' => $bid, 'datum' => $z['order_date'], 'status' => $z['status'],
        'kunde' => $z['first_name'] . ' ' . $z['last_name'], 'ort' => $z['city'],
        'positionen' => [], 'total' => 0.0,
    ];
    if ($z['produkt'] !== null) {
        $bestellungen[$bid]['positionen'][] = $z;
        $bestellungen[$bid]['total'] += (float) $z['price'] * (int) $z['quantity'];
    }
}

$titel = 'Bestellungen';
$aktiv = 'verwaltung';
require __DIR__ . '/inc/header.php';
?>
<section class="seiten-kopf">
  <h1 class="neon-titel">Bestellungen</h1>
  <p><?= count($bestellungen) ?> Bestellungen mit Kunde und Produkten.</p>
</section>

<form class="leiste" method="get" action="bestellungen.php">
  <label for="status">Status</label>
  <select id="status" name="status">
    <option value="">Alle</option>
    <?php foreach ($statusWerte as $s): ?>
      <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="knopf klein" type="submit">Filtern</button>
  <a class="link-leise" href="verwaltung.php">Zu den Produkten</a>
</form>

<?php if (!$bestellungen): ?><p class="leer">Keine Bestellungen gefunden.</p><?php endif; ?>

<div class="bestell-liste">
<?php foreach ($bestellungen as $b): ?>
  <article class="bestellung">
    <header>
      <h2>Bestellung #<?= $b['id'] ?></h2>
      <span class="status s-<?= e(mb_strtolower($b['status'])) ?>"><?= e($b['status']) ?></span>
    </header>
    <p class="bestell-meta"><?= e($b['kunde']) ?>, <?= e($b['ort']) ?> · <?= e(date('d.m.Y', strtotime($b['datum']))) ?></p>
    <?php if (!$b['positionen']): ?>
      <p class="klein">Noch keine Positionen erfasst.</p>
    <?php else: ?>
    <table class="tabelle kompakt">
      <thead><tr><th scope="col">Produkt</th><th scope="col" class="zahl">Menge</th><th scope="col" class="zahl">Preis</th><th scope="col" class="zahl">Betrag</th></tr></thead>
      <tbody>
      <?php foreach ($b['positionen'] as $pos): ?>
        <tr>
          <td><?= e($pos['produkt']) ?></td>
          <td class="zahl"><?= (int) $pos['quantity'] ?></td>
          <td class="zahl"><?= chf($pos['price']) ?></td>
          <td class="zahl"><?= chf((float) $pos['price'] * (int) $pos['quantity']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th scope="row" colspan="3">Total</th><td class="zahl"><strong><?= chf($b['total']) ?></strong></td></tr></tfoot>
    </table>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
