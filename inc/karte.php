<?php
/** Produktkarte. Erwartet $p (Zeile aus product). */
$istPulver = (int) ($p['category_id'] ?? 0) === 1;
$link = 'produkt.php?id=' . (int) $p['product_id'];
?>
<article class="karte">
  <a class="karte-bild" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true"><?= produktBild($p) ?></a>
  <?php if ((int) $p['alcohol'] === 1): ?>
    <span class="badge alk"><?= (float) $p['alcohol_content'] > 0 ? e(prozent($p['alcohol_content'])) : 'mit Alkohol' ?></span>
  <?php elseif ($istPulver): ?>
    <span class="badge frei">0 %</span>
  <?php endif; ?>
  <div class="karte-text">
    <h3><a href="<?= e($link) ?>"><?= e($istPulver ? basisName($p['name']) : $p['name']) ?></a></h3>
    <?php if ($istPulver): ?>
      <p class="variante"><?= (int) $p['alcohol'] === 1 ? 'mit Alkohol' : 'ohne Alkohol' ?></p>
    <?php endif; ?>
  </div>
  <div class="karte-fuss">
    <span class="preis"><?= chf($p['price']) ?></span>
    <a class="karte-knopf" href="<?= e($link) ?>" aria-label="<?= e($p['name']) ?> ansehen">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </a>
  </div>
</article>
