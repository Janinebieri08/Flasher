<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F1 + F2: Tabelle aller Produkte mit Kategorie (JOIN) und Bild, filterbar
$f = produktFilter($_GET);
[$produkte, $total] = produkteLaden($f);
$geschmack = geschmackVon(array_column($produkte, 'product_id'));

$titel = 'Produkte verwalten';
$aktiv = 'verwaltung';
require __DIR__ . '/inc/header.php';
?>
<section class="seiten-kopf">
  <h1 class="neon-titel">Produkte verwalten</h1>
  <p><?= $total ?> Produkte. Neue Produkte erfassen, Preise und Lager anpassen oder Produkte löschen.</p>
</section>
<?= meldung() ?>

<form class="leiste" method="get" action="verwaltung.php">
  <label class="sr" for="v-suche">Suche</label>
  <input type="search" id="v-suche" name="suche" value="<?= e($f['suche']) ?>" placeholder="Name suchen …">
  <label class="sr" for="v-kat">Kategorie</label>
  <select id="v-kat" name="kategorie">
    <option value="">Alle Kategorien</option>
    <?php foreach (KATEGORIEN as $slug => $k): ?>
      <option value="<?= e($slug) ?>"<?= $f['kat'] === [$slug] ? ' selected' : '' ?>><?= e($k['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="sr" for="v-alk">Alkohol</label>
  <select id="v-alk" name="alk[]">
    <option value="">Alkohol egal</option>
    <option value="mit"<?= $f['alk'] === ['mit'] ? ' selected' : '' ?>>Mit Alkohol</option>
    <option value="ohne"<?= $f['alk'] === ['ohne'] ? ' selected' : '' ?>>Ohne Alkohol</option>
  </select>
  <button class="knopf klein" type="submit">Filtern</button>
  <a class="link-leise" href="verwaltung.php">Zurücksetzen</a>
  <a class="knopf klein rechts" href="produkt_formular.php">+ Neues Produkt</a>
</form>

<div class="tabelle-rahmen">
<table class="tabelle">
  <thead>
    <tr>
      <th scope="col">Bild</th>
      <th scope="col">ID</th>
      <th scope="col">Name</th>
      <th scope="col">Kategorie</th>
      <th scope="col" class="zahl">Preis</th>
      <th scope="col">Alkohol</th>
      <th scope="col">Geschmack</th>
      <th scope="col" class="zahl">Lager</th>
      <th scope="col"><span class="sr">Aktionen</span></th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($produkte as $p): ?>
    <tr>
      <td><?= produktBild($p, 'mini') ?></td>
      <td><?= (int) $p['product_id'] ?></td>
      <td><a href="produkt.php?id=<?= (int) $p['product_id'] ?>"><?= e($p['name']) ?></a></td>
      <td><?= e($p['category_name'] ?? '–') ?></td>
      <td class="zahl"><?= chf($p['price']) ?></td>
      <td><?= (int) $p['alcohol'] === 1 ? 'ja (' . e(prozent($p['alcohol_content'])) . ')' : 'nein' ?></td>
      <td><?= e(implode(', ', $geschmack[(int) $p['product_id']] ?? [])) ?></td>
      <td class="zahl<?= (int) $p['stock_quantity'] < 20 ? ' knapp' : '' ?>"><?= (int) $p['stock_quantity'] ?></td>
      <td class="aktionen">
        <a href="produkt_formular.php?id=<?= (int) $p['product_id'] ?>">Bearbeiten</a>
        <a class="gefahr" href="produkt_loeschen.php?id=<?= (int) $p['product_id'] ?>">Löschen</a>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$produkte): ?>
    <tr><td colspan="9" class="leer">Keine Produkte gefunden.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
