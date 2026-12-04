<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$p = produktLaden($id);
if (!$p) {
    http_response_code(404);
    $titel = 'Nicht gefunden';
    require __DIR__ . '/inc/header.php';
    echo '<section class="seiten-kopf"><h1 class="neon-titel">Nicht gefunden</h1><p>Dieses Produkt gibt es nicht (mehr). <a href="produkte.php">Zur Übersicht</a></p></section>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

$slug = kategorieSlug($p['category_id'] === null ? null : (int) $p['category_id']);
$istPulver = $slug === 'cocktailpulver';
$name = $istPulver ? basisName($p['name']) : $p['name'];
$geschmack = geschmackVon([$id])[$id] ?? [];

// Andere Variante (mit / ohne Alkohol) desselben Cocktails
$varianten = [];
if ($istPulver) {
    $stmt = db()->prepare('SELECT product_id, name, alcohol, price FROM product
                           WHERE category_id = 1 AND (name = ? OR name = ?) ORDER BY alcohol');
    $stmt->execute([$name . ' (ohne Alkohol)', $name . ' (mit Alkohol)']);
    $varianten = $stmt->fetchAll();
}

// Events, an denen das Produkt getestet wird (event_product)
$stmt = db()->prepare('SELECT e.event_id, e.name, e.event_date, e.city
                       FROM event_product ep
                       INNER JOIN event e ON e.event_id = ep.event_id
                       WHERE ep.product_id = ? AND e.event_date >= CURDATE()
                       ORDER BY e.event_date');
$stmt->execute([$id]);
$events = $stmt->fetchAll();

// Passt dazu: Liquids und Zubehör (bei Pulver), sonst Cocktailpulver
$dazuKat = $istPulver ? '(2, 3)' : '(1)';
$stmt = db()->prepare('SELECT ' . SPALTEN . PRODUKT_FROM . ' WHERE p.category_id IN ' . $dazuKat . '
                       AND p.product_id <> ? ORDER BY MOD(p.product_id * 7 + ?, 23) LIMIT 4');
$stmt->execute([$id, $id]);
$dazu = $stmt->fetchAll();

$titel = $p['name'];
$aktiv = $slug;
require __DIR__ . '/inc/header.php';
?>
<nav class="brotkrumen" aria-label="Pfad">
  <a href="produkte.php">Produkte</a> <span aria-hidden="true">›</span>
  <a href="produkte.php?kategorie=<?= e($slug) ?>"><?= e($p['category_name'] ?? kategorieName($p['category_id'] === null ? null : (int) $p['category_id'])) ?></a> <span aria-hidden="true">›</span>
  <span aria-current="page"><?= e($name) ?></span>
</nav>

<section class="detail">
  <div class="detail-bild">
    <?= produktBild($p, 'pbild gross') ?>
    <?= stern('stern detail-stern') ?>
  </div>

  <div class="detail-text">
    <p class="kat-label"><?= e($p['category_name'] ?? '') ?></p>
    <h1><?= e($name) ?></h1>
    <p class="detail-preis"><?= chf($p['price']) ?></p>

    <?php if (count($varianten) > 1): ?>
      <div class="varianten" role="group" aria-label="Variante">
        <?php foreach ($varianten as $v): ?>
          <a href="produkt.php?id=<?= (int) $v['product_id'] ?>"<?= (int) $v['product_id'] === $id ? ' aria-current="page"' : '' ?>>
            <?= (int) $v['alcohol'] === 1 ? 'Mit Alkohol' : 'Ohne Alkohol' ?> <small><?= chf($v['price']) ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($p['description']): ?><p class="beschreibung"><?= e($p['description']) ?></p><?php endif; ?>

    <ul class="merkmale">
      <?php if ($istPulver): ?>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-9 5-14 15-15-1 10-6 15-15 15Z"/><path d="M5 19 14 10"/></svg>
          <?= (int) $p['alcohol'] === 1 ? 'Mit Alkohol (' . e(prozent($p['alcohol_content'])) . ' Vol.)' : 'Alkoholfrei' ?></li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg>In 30 Sekunden zubereitet</li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>Alle Zutaten enthalten</li>
      <?php elseif ((int) $p['alcohol'] === 1): ?>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-9 5-14 15-15-1 10-6 15-15 15Z"/><path d="M5 19 14 10"/></svg>Enthält Alkohol<?= (float) $p['alcohol_content'] > 0 ? ' (' . e(prozent($p['alcohol_content'])) . ' Vol.)' : '' ?></li>
      <?php endif; ?>
      <li class="<?= (int) $p['stock_quantity'] > 0 ? 'ok' : 'aus' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10"/></svg>
        <?= (int) $p['stock_quantity'] > 0 ? 'An Lager (' . (int) $p['stock_quantity'] . ' Stück)' : 'Zurzeit ausverkauft' ?>
      </li>
    </ul>

    <?php if ($geschmack): ?>
      <p class="tags"><?php foreach ($geschmack as $g): ?><span class="tag"><?= e($g) ?></span><?php endforeach; ?></p>
    <?php endif; ?>

    <a class="knopf breit" href="events.php">An einem Testing-Event probieren <span aria-hidden="true">→</span></a>
  </div>
</section>

<section class="tabs" data-tabs>
  <div class="tab-leiste" role="tablist" aria-label="Produktinformationen">
    <button type="button" role="tab" id="tab-1" aria-controls="panel-1" aria-selected="true">Beschreibung</button>
    <button type="button" role="tab" id="tab-2" aria-controls="panel-2" aria-selected="false" tabindex="-1">Details</button>
    <button type="button" role="tab" id="tab-3" aria-controls="panel-3" aria-selected="false" tabindex="-1">Events</button>
  </div>
  <div class="tab-panel" role="tabpanel" id="panel-1" aria-labelledby="tab-1">
    <p><?= e($p['description'] ?: 'Für dieses Produkt gibt es noch keine Beschreibung.') ?></p>
    <?php if ($istPulver): ?>
      <p>Im Beutel stecken alle Zutaten für den <?= e($name) ?>. Pulver ins Glas, Flüssigkeit dazu, kurz schütteln und geniessen.</p>
    <?php endif; ?>
  </div>
  <div class="tab-panel" role="tabpanel" id="panel-2" aria-labelledby="tab-2" hidden>
    <dl class="daten">
      <dt>Artikelnummer</dt><dd><?= (int) $p['product_id'] ?></dd>
      <dt>Kategorie</dt><dd><?= e($p['category_name'] ?? '–') ?></dd>
      <dt>Alkohol</dt><dd><?= (int) $p['alcohol'] === 1 ? 'ja, ' . e(prozent($p['alcohol_content'])) : 'nein' ?></dd>
      <dt>Geschmack</dt><dd><?= $geschmack ? e(implode(', ', $geschmack)) : '–' ?></dd>
      <dt>Lagerbestand</dt><dd><?= (int) $p['stock_quantity'] ?></dd>
    </dl>
  </div>
  <div class="tab-panel" role="tabpanel" id="panel-3" aria-labelledby="tab-3" hidden>
    <?php if ($events): ?>
      <ul class="event-mini">
        <?php foreach ($events as $ev): ?>
          <li><strong><?= e($ev['name']) ?></strong> · <?= e(date('d.m.Y', strtotime($ev['event_date']))) ?>, <?= e($ev['city']) ?>
            <a href="events.php?event=<?= (int) $ev['event_id'] ?>#anmelden">Anmelden</a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p>Dieses Produkt ist an keinem kommenden Event dabei. <a href="events.php">Alle Events ansehen</a></p>
    <?php endif; ?>
  </div>
</section>

<?php if ($dazu): ?>
<section class="abschnitt" aria-labelledby="t-dazu">
  <h2 id="t-dazu" class="neon-titel">Passt dazu</h2>
  <div class="raster vier">
    <?php foreach ($dazu as $p): ?>
      <?php require __DIR__ . '/inc/karte.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
