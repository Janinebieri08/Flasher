</main>
<footer class="fuss">
  <div class="fuss-innen">
    <div>
      <img src="images/logo.png" alt="Flasher" width="130" height="39">
      <p class="klein">Cocktailpulver für blitzschnellen Genuss, mit oder ohne Alkohol.</p>
    </div>
    <nav aria-label="Shop">
      <h2>Shop</h2>
      <ul>
        <?php foreach (KATEGORIEN as $slug => $k): ?>
          <li><a href="produkte.php?kategorie=<?= e($slug) ?>"><?= e($k['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="produkte.php">Alle Produkte</a></li>
      </ul>
    </nav>
    <nav aria-label="Flasher">
      <h2>Flasher</h2>
      <ul>
        <li><a href="events.php">Testing-Events</a></li>
        <li><a href="index.php#story">Unsere Story</a></li>
      </ul>
    </nav>
    <nav aria-label="Verwaltung">
      <h2>Verwaltung</h2>
      <ul>
        <li><a href="verwaltung.php">Produkte verwalten</a></li>
        <li><a href="bestellungen.php">Bestellungen</a></li>
      </ul>
    </nav>
  </div>
  <p class="fuss-zeile klein">Projektarbeit Modul 290. Kein echter Shop, keine Bezahlung. Alkoholische Produkte erst ab 18 Jahren.</p>
</footer>
</body>
</html>
