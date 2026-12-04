<?php
// Flasher – Prüfseite bei «Error 500».
// Absichtlich in altem PHP geschrieben, damit sie auch auf alten Servern läuft.
// Nach der Fehlersuche wieder vom Server löschen!
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ergebnisse = array();
function pruefung(&$liste, $ok, $titel, $hinweis)
{
    $liste[] = array($ok, $titel, $hinweis);
    return $ok;
}

// 1) PHP-Version
$version = PHP_VERSION;
pruefung($ergebnisse, version_compare($version, '8.1.0', '>='), 'PHP-Version ' . $version,
    'Die Seite braucht PHP 8.1 oder neuer. In Plesk unter «PHP-Einstellungen» (bei der Domain) eine neuere Version wählen.');

// 2) PDO MySQL
$pdoOk = pruefung($ergebnisse, extension_loaded('pdo_mysql'), 'PHP-Erweiterung pdo_mysql',
    'pdo_mysql ist nicht aktiv. In Plesk unter «PHP-Einstellungen» aktivieren oder die Lehrperson fragen.');

// 3) Dateien vorhanden
$dateien = array('config.php', 'inc/db.php', 'inc/header.php', 'inc/footer.php', 'inc/karte.php', 'css/style.css', 'js/script.js', 'images/logo.png');
$fehlend = array();
foreach ($dateien as $d) {
    if (!is_file(__DIR__ . '/' . $d)) {
        $fehlend[] = $d;
    }
}
pruefung($ergebnisse, count($fehlend) === 0, 'Alle Dateien hochgeladen',
    'Es fehlen: ' . implode(', ', $fehlend) . '. Die Ordner inc, css, js und images müssen mit hochgeladen werden.');

// 4) Verbindung zur Datenbank
$pdo = null;
if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if ($pdoOk && defined('DB_HOST')) {
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, defined('DB_PASS') ? DB_PASS : '',
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
        pruefung($ergebnisse, true, 'Verbindung zur Datenbank «' . DB_NAME . '»', '');
    } catch (Exception $ex) {
        pruefung($ergebnisse, false, 'Verbindung zur Datenbank «' . DB_NAME . '»',
            'Fehlermeldung: ' . $ex->getMessage() . ' — Benutzer, Passwort und Datenbankname in config.php prüfen.');
    }
} else {
    pruefung($ergebnisse, false, 'config.php gefunden', 'config.php fehlt oder enthält keine Zugangsdaten.');
}

// 5) Tabellen und Spalten
if ($pdo) {
    $erwartet = array(
        'product'        => array('product_id', 'name', 'price', 'description', 'image_url', 'alcohol', 'alcohol_content', 'stock_quantity', 'category_id'),
        'category'       => array('category_id', 'name'),
        'flavor'         => array('flavor_id', 'name'),
        'product_flavor' => array('product_id', 'flavor_id'),
        'customer'       => array('customer_id', 'first_name', 'last_name', 'email', 'city', 'postal_code', 'address'),
        'order'          => array('order_id', 'order_date', 'status', 'customer_id'),
        'order_item'     => array('order_id', 'product_id', 'quantity'),
        'event'          => array('event_id', 'name', 'event_date', 'city', 'postal_code', 'address', 'max_participants'),
        'event_product'  => array('event_id', 'product_id'),
        'registration'   => array('customer_id', 'event_id'),
    );
    foreach ($erwartet as $tabelle => $spalten) {
        try {
            $vorhanden = array();
            foreach ($pdo->query('SHOW COLUMNS FROM `' . $tabelle . '`') as $zeile) {
                $vorhanden[] = $zeile['Field'];
            }
            $fehlt = array_diff($spalten, $vorhanden);
            $hinweis = 'Es fehlt: ' . implode(', ', $fehlt) . '.';
            if ($tabelle === 'flavor' && in_array('name', $fehlt)) {
                $hinweis .= ' erweiterung.sql in phpMyAdmin ausführen.';
            }
            pruefung($ergebnisse, count($fehlt) === 0, 'Tabelle ' . $tabelle, $hinweis);
        } catch (Exception $ex) {
            pruefung($ergebnisse, false, 'Tabelle ' . $tabelle, 'Tabelle nicht gefunden: ' . $ex->getMessage());
        }
    }
}

// 6) Startseite testweise laden, um den genauen PHP-Fehler zu sehen
$alleOk = true;
foreach ($ergebnisse as $e) {
    $alleOk = $alleOk && $e[0];
}
?><!DOCTYPE html>
<html lang="de-CH">
<head><meta charset="utf-8"><title>Flasher Prüfung</title>
<style>
body { font: 16px/1.5 system-ui, sans-serif; background: #0a070e; color: #f4eff8; max-width: 860px; margin: 2rem auto; padding: 0 1rem; }
h1 { color: #ff2fa6; }
li { margin: .6rem 0; list-style: none; }
.ok::before { content: "OK  "; color: #c8f53a; font-weight: 700; }
.nein::before { content: "FEHLER  "; color: #ff5470; font-weight: 700; }
.hinweis { display: block; color: #a79db3; font-size: .9rem; margin-left: 1.5rem; }
pre { background: #1b1523; padding: 1rem; border-radius: 8px; white-space: pre-wrap; }
</style></head>
<body>
<h1>Flasher Prüfung</h1>
<ul>
<?php foreach ($ergebnisse as $e): ?>
  <li class="<?php echo $e[0] ? 'ok' : 'nein'; ?>"><?php echo htmlspecialchars($e[1]); ?>
    <?php if (!$e[0]): ?><span class="hinweis"><?php echo htmlspecialchars($e[2]); ?></span><?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
<?php if ($alleOk): ?>
  <h2>Startseite testweise laden</h2>
  <p>Alles oben ist in Ordnung. Falls hier unten eine Fehlermeldung steht, schick sie mir:</p>
  <pre><?php
    ob_start();
    try {
        include __DIR__ . '/index.php';
        ob_end_clean();
        echo 'Die Startseite lädt ohne Fehler. Öffne jetzt index.php.';
    } catch (Throwable $ex) {
        ob_end_clean();
        echo htmlspecialchars(get_class($ex) . ': ' . $ex->getMessage() . "\nin " . $ex->getFile() . ' Zeile ' . $ex->getLine());
    }
  ?></pre>
<?php endif; ?>
<p><small>Diese Datei nach der Fehlersuche vom Server löschen.</small></p>
</body></html>
