<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F1/F2: Produktübersicht mit Filtern über GET
$f = produktFilter($_GET);
$proSeite = 12;
[$produkte, $total] = produkteLaden($f, $proSeite);
$seiten = max(1, (int) ceil($total / $proSeite));

// Eine einzelne Kategorie aus dem Menü gewählt?
$einzel = count($f['kat']) === 1 ? $f['kat'][0] : null;
$schlicht = in_array($einzel, ['zubehoer', 'liquid', 'geschenkboxen'], true)
    && $f['alk'] === [] && $f['g'] === [] && $f['min'] === '' && $f['max'] === '' && $f['suche'] === '';

$ueberschrift = $einzel ? KATEGORIEN[$einzel]['name'] : 'Produkte';
$einleitung = $einzel ? KATEGORIEN[$einzel]['text'] : 'Entdecke unsere grosse Auswahl an Cocktailpulvern, Liquids und Zubehör. Schnell, einfach und garantiert ein Genuss.';

$titel = $ueberschrift;
$aktiv = $einzel ?? 'alle';
require __DIR__ . '/inc/header.php';

/** Seitenzahlen 1 2 3 … 6 */
function seitenLinks(int $aktuell, int $seiten): array
{
    $liste = [];
    for ($i = 1; $i <= $seiten; $i++) {
        if ($i === 1 || $i === $seiten || abs($i - $aktuell) <= 1) {
            $liste[] = $i;
        } elseif (end($liste) !== '…') {
            $liste[] = '…';
        }
    }
    return $liste;
}
?>
<section class="seiten-kopf<?= $einzel ? ' kat-' . e($einzel) : '' ?>">
  <h1 class="neon-titel"><?= e($ueberschrift) ?></h1>
  <p><?= e($einleitung) ?></p>
  <?= stern('stern kopf-stern') ?>
</section>

<?php if ($schlicht): ?>
  <div class="raster vier">
    <?php foreach ($produkte as $p): ?>
      <?php require __DIR__ . '/inc/karte.php'; ?>
    <?php endforeach; ?>
  </div>
  <?php if (!$produkte): ?><p class="leer">In dieser Kategorie gibt es noch keine Produkte.</p><?php endif; ?>

<?php else: ?>
  <nav class="chips" aria-label="Kategorien">
    <a href="produkte.php"<?= !$f['kat'] ? ' aria-current="page"' : '' ?>>Alle</a>
    <?php foreach (KATEGORIEN as $slug => $k): ?>
      <a href="produkte.php?kategorie=<?= e($slug) ?>"<?= $einzel === $slug ? ' aria-current="page"' : '' ?>><?= e($k['name']) ?></a>
    <?php endforeach; ?>
  </nav>

  <form class="shop" method="get" action="produkte.php" data-auto>
    <aside class="seitenleiste" aria-label="Filter">
      <fieldset>
        <legend>Kategorie</legend>
        <?php foreach (KATEGORIEN as $slug => $k): ?>
          <label class="check"><input type="checkbox" name="kat[]" value="<?= e($slug) ?>"<?= in_array($slug, $f['kat'], true) ? ' checked' : '' ?>><span><?= e($k['name']) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <fieldset>
        <legend>Alkohol</legend>
        <label class="check"><input type="checkbox" name="alk[]" value="mit"<?= in_array('mit', $f['alk'], true) ? ' checked' : '' ?>><span>Mit Alkohol</span></label>
        <label class="check"><input type="checkbox" name="alk[]" value="ohne"<?= in_array('ohne', $f['alk'], true) ? ' checked' : '' ?>><span>Ohne Alkohol</span></label>
      </fieldset>
      <fieldset>
        <legend>Geschmack</legend>
        <?php foreach (geschmaecker() as $g): ?>
          <label class="check"><input type="checkbox" name="g[]" value="<?= (int) $g['flavor_id'] ?>"<?= in_array((int) $g['flavor_id'], $f['g'], true) ? ' checked' : '' ?>><span><?= e($g['name']) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <fieldset>
        <legend>Preis (CHF)</legend>
        <div class="preis-felder">
          <label><span class="sr">Preis von</span><input type="number" name="min" min="0" step="1" placeholder="0" value="<?= e($f['min']) ?>"></label>
          <span aria-hidden="true">–</span>
          <label><span class="sr">Preis bis</span><input type="number" name="max" min="0" step="1" placeholder="70" value="<?= e($f['max']) ?>"></label>
        </div>
      </fieldset>
      <div class="leiste-knoepfe">
        <button class="knopf klein" type="submit">Filter anwenden</button>
        <a class="link-leise" href="produkte.php">Zurücksetzen</a>
      </div>
    </aside>

    <div class="shop-inhalt">
      <div class="werkzeuge">
        <label class="suchfeld">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
          <span class="sr">Produkte suchen</span>
          <input type="search" id="suche" name="suche" value="<?= e($f['suche']) ?>" placeholder="Produkte suchen …">
        </label>
        <p class="anzahl"><?= $total ?> Produkte</p>
        <label class="sortieren">
          <span class="sr">Sortieren</span>
          <select name="sort">
            <option value="name"<?= $f['sort'] === 'name' ? ' selected' : '' ?>>Name A–Z</option>
            <option value="preis_auf"<?= $f['sort'] === 'preis_auf' ? ' selected' : '' ?>>Preis aufsteigend</option>
            <option value="preis_ab"<?= $f['sort'] === 'preis_ab' ? ' selected' : '' ?>>Preis absteigend</option>
          </select>
        </label>
      </div>

      <?php if (!$produkte): ?>
        <p class="leer">Keine Produkte gefunden. Probier einen anderen Filter.</p>
      <?php else: ?>
        <div class="raster drei">
          <?php foreach ($produkte as $p): ?>
            <?php require __DIR__ . '/inc/karte.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($seiten > 1): ?>
        <nav class="seiten" aria-label="Seiten">
          <?php if ($f['seite'] > 1): ?><a href="<?= e(urlMit(['seite' => $f['seite'] - 1])) ?>" aria-label="Vorherige Seite">‹</a><?php endif; ?>
          <?php foreach (seitenLinks($f['seite'], $seiten) as $s): ?>
            <?php if ($s === '…'): ?><span>…</span>
            <?php else: ?><a href="<?= e(urlMit(['seite' => $s])) ?>"<?= $s === $f['seite'] ? ' aria-current="page"' : '' ?>><?= $s ?></a><?php endif; ?>
          <?php endforeach; ?>
          <?php if ($f['seite'] < $seiten): ?><a href="<?= e(urlMit(['seite' => $f['seite'] + 1])) ?>" aria-label="Nächste Seite">›</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </div>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
