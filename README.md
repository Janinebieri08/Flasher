# Flasher Webshop (M290)

Webshop für Cocktailpulver mit PHP und MySQL. Läuft auf der Datenbank `isabel-gaechter_` (bbzwinf.ch).

## Einrichten

1. In phpMyAdmin die Datenbank `isabel-gaechter_` wählen, Reiter **SQL**, den Inhalt von `erweiterung.sql` einfügen und ausführen. Das Skript
   - gibt der Tabelle `flavor` eine Spalte `name` (fruchtig, süss, sauer, cremig, herb, würzig, frisch, Kaffee),
   - ordnet die Geschenkboxen (401–410) der Kategorie 4 zu,
   - ergänzt optional die Geschmäcker für alle Cocktails und Liquids in `product_flavor`.
2. In `config.php` Benutzer und Passwort der Datenbank eintragen.
3. Alle Dateien auf den Webserver hochladen. PHP 8.1 oder neuer ist nötig.

Verwendete Tabellen: `product`, `category`, `flavor`, `product_flavor`, `customer`, `order`, `order_item`, `event`, `event_product`, `registration`.

## Produktbilder

Die Spalte `image_url` enthält Pfade wie `images/mojito_alc.jpg`. Fotos mit genau diesem Namen in den Ordner `images/` legen.
Solange ein Bild fehlt, zeigt die Seite einen gestalteten Platzhalter (Beutel, Box oder Neon-Kreis).

## Seiten und Anforderungen

| Datei | Inhalt | Anforderung |
|---|---|---|
| `index.php` | Startseite mit Hero, beliebtesten Cocktails, Geschenkboxen, Story | |
| `produkte.php` | Shop mit Kategorien, Filtern (Kategorie, Alkohol, Geschmack, Preis), Suche, Sortierung, Seiten | F1, F2 |
| `produkt.php` | Produktdetail mit Variante mit/ohne Alkohol, Geschmack, Events | |
| `events.php` | Events, Anmeldung und Liste der Anmeldungen | F7, F8 |
| `verwaltung.php` | Tabelle aller Produkte mit Kategorie (JOIN) und Bild | F1, F2 |
| `produkt_formular.php` | Produkt hinzufügen (INSERT) und ändern (UPDATE) | F4, F5, F8 |
| `produkt_loeschen.php` | Produkt löschen (DELETE) mit Bestätigung | F6 |
| `bestellungen.php` | Bestellungen mit Kunde und Produkten (JOIN über 4 Tabellen) | F3 |

Eingaben werden im Browser (`js/script.js`) und auf dem Server (PHP) geprüft.
Alle Abfragen laufen über PDO mit Prepared Statements, Ausgaben über `htmlspecialchars` (Funktion `e()`).

## Ordner

```
config.php            Zugangsdaten
erweiterung.sql       Ergänzung der Datenbank (einmal ausführen)
inc/                  db.php (Verbindung, Filter, Hilfsfunktionen), header.php, footer.php, karte.php
css/style.css         Design (Neon, Pink, Lime, Chrom)
js/script.js          Menü, Karussell, Tabs, Filter, Eingabeprüfung
images/               logo.png und Produktbilder
```
