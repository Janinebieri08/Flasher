<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// Beliebteste Cocktails (Auswahl, jeweils die Variante mit Alkohol)
$auswahl = [101, 105, 108, 111, 106, 102, 103, 113];
$platzhalter = implode(',', array_fill(0, count($auswahl), '?'));
$stmt = db()->prepare('SELECT ' . SPALTEN . PRODUKT_FROM . '
                       WHERE p.product_id IN (' . $platzhalter . ')
                       ORDER BY FIELD(p.product_id, ' . $platzhalter . ')');
$stmt->execute([...$auswahl, ...$auswahl]);
$beliebt = $stmt->fetchAll();

// Ein paar Geschenkboxen für den Teaser
$boxen = db()->query('SELECT ' . SPALTEN . PRODUKT_FROM . ' WHERE p.category_id = 4 OR p.category_id IS NULL ORDER BY p.price LIMIT 4')->fetchAll();

$titel = 'Cocktails in Seconds';
$aktiv = 'home';
require __DIR__ . '/inc/header.php';
?>
<section class="hero">
  <div class="hero-text">
    <img class="hero-logo" src="images/logo.png" alt="" width="320" height="95">
    <h1><span class="pink">Cocktails</span> <span class="lime">in Seconds</span></h1>
    <p>Hochwertiges Cocktailpulver für blitzschnellen Genuss, mit oder ohne Alkohol. Alle Zutaten sind dabei, Vorwissen brauchst du keines.</p>
    <div class="knoepfe">
      <a class="knopf" href="produkte.php?kategorie=cocktailpulver">Jetzt entdecken <span aria-hidden="true">→</span></a>
      <a class="knopf rand" href="#story">Unsere Story</a>
    </div>
  </div>
  <div class="hero-glas" aria-hidden="true">
    <?= stern('stern s1') ?><?= stern('stern s2') ?><?= stern('stern s3') ?>
    <svg class="martini" viewBox="0 0 300 360">
      <defs>
        <linearGradient id="drink" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#ff5fb8"/>
          <stop offset="1" stop-color="#ff2fa0" stop-opacity=".55"/>
        </linearGradient>
        <filter id="glow" x="-50%" y="-50%" width="200%" height="200%">
          <feGaussianBlur stdDeviation="4" result="b"/>
          <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
        </filter>
      </defs>
      <path d="M58 86 H242 L150 176 Z" fill="url(#drink)"/>
      <path d="M58 86 H242" stroke="#fff" stroke-opacity=".55" stroke-width="3" fill="none"/>
      <g filter="url(#glow)" fill="none" stroke-linecap="round" stroke-linejoin="round">
        <path d="M28 62 H272 L150 192 Z" stroke="#ff4fc4" stroke-width="4"/>
        <path d="M150 192 V312" stroke="#ff4fc4" stroke-width="4"/>
        <ellipse cx="150" cy="320" rx="66" ry="11" stroke="#ff4fc4" stroke-width="4"/>
        <circle cx="236" cy="58" r="36" stroke="#d4ff3a" stroke-width="4"/>
        <circle cx="236" cy="58" r="26" stroke="#ffb13a" stroke-width="3"/>
        <path d="M236 32 V84 M210 58 H262 M218 40 L254 76 M254 40 L218 76" stroke="#ffb13a" stroke-width="2" stroke-opacity=".8"/>
        <path d="M96 20 L136 120" stroke="#2ef2ff" stroke-width="4"/>
      </g>
    </svg>
  </div>
</section>

<section class="vorteile" aria-label="Vorteile">
  <div class="vorteil">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>
    <h2>Einfach zubereiten</h2>
    <p>Kein Vorwissen nötig</p>
  </div>
  <div class="vorteil">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-9 5-14 15-15-1 10-6 15-15 15Z"/><path d="M5 19 14 10"/></svg>
    <h2>Mit oder ohne Alkohol</h2>
    <p>Jeder Cocktail in zwei Varianten</p>
  </div>
  <div class="vorteil">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M15 14.5c3 0 6 1.8 6 5.5"/></svg>
    <h2>Alles dabei</h2>
    <p>Pulver, Zutaten und Zubehör</p>
  </div>
</section>

<section class="abschnitt" aria-labelledby="t-beliebt">
  <div class="abschnitt-kopf">
    <h2 id="t-beliebt" class="neon-titel">Unsere beliebtesten Cocktails</h2>
    <a class="mehr" href="produkte.php">Alle Produkte <span aria-hidden="true">→</span></a>
  </div>
  <div class="karussell" data-karussell>
    <button class="karussell-pfeil zurueck" type="button" aria-label="Zurück"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
    <div class="karussell-spur">
      <?php foreach ($beliebt as $p): ?>
        <?php require __DIR__ . '/inc/karte.php'; ?>
      <?php endforeach; ?>
    </div>
    <button class="karussell-pfeil vor" type="button" aria-label="Weiter"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
  </div>
</section>

<section class="banner" aria-labelledby="t-boxen">
  <div class="banner-text">
    <?= stern('stern banner-stern') ?>
    <h2 id="t-boxen" class="neon-titel">Perfect together</h2>
    <p>Unsere Geschenkboxen kombinieren passende Cocktails mit Zubehör. Ideal für einen Abend mit Freunden oder als Geschenk.</p>
    <a class="knopf" href="produkte.php?kategorie=geschenkboxen">Alle Boxen ansehen <span aria-hidden="true">→</span></a>
  </div>
  <div class="banner-raster">
    <?php foreach ($boxen as $p): ?>
      <?php require __DIR__ . '/inc/karte.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="story" id="story" aria-labelledby="t-story">
  <h2 id="t-story" class="neon-titel">Unsere Story</h2>
  <div class="story-spalten">
    <p><strong>Flasher</strong> steht für blitzschnellen Genuss. Der Name kommt vom englischen «flash» und steht für Tempo, Energie und Spontanität. Genau so soll sich ein Cocktail mit unserem Pulver anfühlen.</p>
    <p>In jedem Beutel steckt alles, was der Drink braucht. Du musst nichts dazukaufen und kein Barkeeper sein. Pulver ins Glas, Flüssigkeit dazu, schütteln, fertig. Jeden Cocktail gibt es mit und ohne Alkohol.</p>
  </div>
  <a class="knopf rand" href="events.php">An einem Testing-Event probieren <span aria-hidden="true">→</span></a>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
