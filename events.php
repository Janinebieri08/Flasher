<?php
declare(strict_types=1);
require __DIR__ . '/inc/db.php';

// F7: Kunde für ein Event anmelden und Anmeldungen anzeigen
$events = db()->query('SELECT e.event_id, e.name, e.event_date, e.city, e.postal_code, e.address, e.max_participants,
                              COUNT(r.customer_id) AS angemeldet
                       FROM event e
                       LEFT JOIN registration r ON r.event_id = e.event_id
                       WHERE e.event_date >= CURDATE()
                       GROUP BY e.event_id, e.name, e.event_date, e.city, e.postal_code, e.address, e.max_participants
                       ORDER BY e.event_date')->fetchAll();
$eventsNachId = array_column($events, null, 'event_id');

$felder = ['event_id', 'first_name', 'last_name', 'email', 'address', 'postal_code', 'city'];
$werte = array_fill_keys($felder, '');
$werte['event_id'] = isset($_GET['event']) && is_string($_GET['event']) ? $_GET['event'] : '';
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($felder as $feld) {
        $werte[$feld] = trim((string) ($_POST[$feld] ?? ''));
    }

    // F8: Eingaben prüfen
    $ev = $eventsNachId[(int) $werte['event_id']] ?? null;
    if (!$ev) {
        $fehler['event_id'] = 'Bitte ein Event wählen.';
    } elseif ((int) $ev['angemeldet'] >= (int) $ev['max_participants']) {
        $fehler['event_id'] = 'Dieses Event ist leider ausgebucht.';
    }
    $pflicht = ['first_name' => ['Vorname', 50], 'last_name' => ['Nachname', 50], 'address' => ['Adresse', 100], 'city' => ['Ort', 50]];
    foreach ($pflicht as $feld => [$label, $max]) {
        if ($werte[$feld] === '') {
            $fehler[$feld] = "Bitte $label eingeben.";
        } elseif (mb_strlen($werte[$feld]) > $max) {
            $fehler[$feld] = "$label ist zu lang.";
        }
    }
    if (!filter_var($werte['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($werte['email']) > 100) {
        $fehler['email'] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
    }
    if (!preg_match('/^\d{4}$/', $werte['postal_code'])) {
        $fehler['postal_code'] = 'Die PLZ hat 4 Ziffern.';
    }

    if (!$fehler) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Kunde über E-Mail suchen, sonst neu anlegen
            $stmt = $pdo->prepare('SELECT customer_id FROM customer WHERE email = ?');
            $stmt->execute([$werte['email']]);
            $kundeId = $stmt->fetchColumn();
            if ($kundeId === false) {
                $kundeId = (int) $pdo->query('SELECT COALESCE(MAX(customer_id), 0) + 1 FROM customer')->fetchColumn();
                $pdo->prepare('INSERT INTO customer (customer_id, first_name, last_name, email, city, postal_code, address)
                               VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kundeId, $werte['first_name'], $werte['last_name'], $werte['email'],
                               $werte['city'], $werte['postal_code'], $werte['address']]);
            }

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM registration WHERE customer_id = ? AND event_id = ?');
            $stmt->execute([(int) $kundeId, (int) $werte['event_id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                $fehler['email'] = 'Mit dieser E-Mail-Adresse bist du schon für dieses Event angemeldet.';
            } else {
                $pdo->prepare('INSERT INTO registration (customer_id, event_id) VALUES (?, ?)')
                    ->execute([(int) $kundeId, (int) $werte['event_id']]);
                $pdo->commit();
                weiterleiten('events.php?meldung=angemeldet#event-' . (int) $werte['event_id']);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

// Angemeldete Personen pro Event
$teilnehmer = [];
foreach (db()->query('SELECT r.event_id, c.first_name, c.last_name, c.email, c.city
                      FROM registration r
                      INNER JOIN customer c ON c.customer_id = r.customer_id
                      ORDER BY c.last_name, c.first_name')->fetchAll() as $t) {
    $teilnehmer[(int) $t['event_id']][] = $t;
}

// Getestete Produkte pro Event
$eventProdukte = [];
foreach (db()->query('SELECT ep.event_id, p.name
                      FROM event_product ep
                      INNER JOIN product p ON p.product_id = ep.product_id
                      ORDER BY p.name')->fetchAll() as $r) {
    $eventProdukte[(int) $r['event_id']][] = $r['name'];
}

function feldFehler(array $fehler, string $feld): string
{
    return isset($fehler[$feld]) ? '<p class="feld-fehler" id="fehler-' . e($feld) . '">' . e($fehler[$feld]) . '</p>' : '';
}
function feldAttr(array $fehler, string $feld): string
{
    return isset($fehler[$feld]) ? ' aria-invalid="true" aria-describedby="fehler-' . e($feld) . '"' : '';
}

$monate = ['Jan.', 'Feb.', 'März', 'April', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'];
$titel = 'Flasher Events';
$aktiv = 'events';
require __DIR__ . '/inc/header.php';
?>
<section class="seiten-kopf event-kopf">
  <h1 class="neon-titel">Flasher Events</h1>
  <p>Teste unsere neuen Kreationen vor allen anderen. An unseren Tastings mixen wir die Pulver live, mit und ohne Alkohol. Die Teilnahme ist gratis, die Plätze sind beschränkt.</p>
  <?= stern('stern kopf-stern') ?>
</section>
<?= meldung() ?>

<div class="event-layout">
  <section aria-labelledby="t-naechste">
    <h2 id="t-naechste" class="unter-titel">Nächste Events</h2>
    <?php if (!$events): ?><p class="leer">Im Moment sind keine Events geplant.</p><?php endif; ?>
    <div class="event-liste">
    <?php foreach ($events as $i => $ev):
        $eid = (int) $ev['event_id'];
        $zeit = strtotime($ev['event_date']);
        $voll = (int) $ev['angemeldet'] >= (int) $ev['max_participants'];
        $prozent = min(100, round((int) $ev['angemeldet'] / max(1, (int) $ev['max_participants']) * 100));
    ?>
      <article class="event" id="event-<?= $eid ?>">
        <div class="event-bild ev<?= $i % 3 ?>" aria-hidden="true">
          <span class="tag-zahl"><?= e(date('d', $zeit)) ?></span>
          <span><?= e($monate[(int) date('n', $zeit) - 1]) ?></span>
        </div>
        <div class="event-text">
          <h3><?= e($ev['name']) ?></h3>
          <p><?= e(date('d.m.Y', $zeit)) ?> · <?= e($ev['address']) ?>, <?= e($ev['postal_code'] . ' ' . $ev['city']) ?></p>
          <?php if (!empty($eventProdukte[$eid])): ?>
            <p class="klein">Im Glas: <?= e(implode(', ', array_unique(array_map('basisName', $eventProdukte[$eid])))) ?></p>
          <?php endif; ?>
          <div class="balken" role="img" aria-label="<?= (int) $ev['angemeldet'] ?> von <?= (int) $ev['max_participants'] ?> Plätzen belegt"><span style="width: <?= $prozent ?>%"></span></div>
          <p class="klein"><?= (int) $ev['angemeldet'] ?> von <?= (int) $ev['max_participants'] ?> Plätzen belegt<?= $voll ? ' · ausgebucht' : '' ?></p>
          <details>
            <summary>Anmeldungen anzeigen (<?= count($teilnehmer[$eid] ?? []) ?>)</summary>
            <?php if (empty($teilnehmer[$eid])): ?>
              <p class="klein">Noch niemand angemeldet.</p>
            <?php else: ?>
              <table class="tabelle kompakt">
                <thead><tr><th scope="col">Name</th><th scope="col">Ort</th><th scope="col">E-Mail</th></tr></thead>
                <tbody>
                <?php foreach ($teilnehmer[$eid] as $t): ?>
                  <tr><td><?= e($t['first_name'] . ' ' . $t['last_name']) ?></td><td><?= e($t['city']) ?></td><td><?= e($t['email']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </details>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </section>

  <section class="anmelde-box" id="anmelden" aria-labelledby="t-anmelden">
    <h2 id="t-anmelden" class="unter-titel">Für Events anmelden</h2>
    <?php if ($fehler): ?><p class="meldung fehler" role="alert">Bitte die markierten Felder korrigieren.</p><?php endif; ?>
    <form class="formular eng" method="post" action="events.php#anmelden" novalidate data-pruefen>
      <div class="feld">
        <label for="first_name">Vorname</label>
        <input type="text" id="first_name" name="first_name" maxlength="50" required autocomplete="given-name" value="<?= e($werte['first_name']) ?>"<?= feldAttr($fehler, 'first_name') ?>>
        <?= feldFehler($fehler, 'first_name') ?>
      </div>
      <div class="feld">
        <label for="last_name">Nachname</label>
        <input type="text" id="last_name" name="last_name" maxlength="50" required autocomplete="family-name" value="<?= e($werte['last_name']) ?>"<?= feldAttr($fehler, 'last_name') ?>>
        <?= feldFehler($fehler, 'last_name') ?>
      </div>
      <div class="feld breit">
        <label for="email">E-Mail-Adresse</label>
        <input type="email" id="email" name="email" maxlength="100" required autocomplete="email" value="<?= e($werte['email']) ?>"<?= feldAttr($fehler, 'email') ?>>
        <?= feldFehler($fehler, 'email') ?>
      </div>
      <div class="feld breit">
        <label for="address">Adresse</label>
        <input type="text" id="address" name="address" maxlength="100" required autocomplete="street-address" value="<?= e($werte['address']) ?>"<?= feldAttr($fehler, 'address') ?>>
        <?= feldFehler($fehler, 'address') ?>
      </div>
      <div class="feld">
        <label for="postal_code">PLZ</label>
        <input type="text" id="postal_code" name="postal_code" inputmode="numeric" maxlength="4" pattern="\d{4}" required autocomplete="postal-code" value="<?= e($werte['postal_code']) ?>"<?= feldAttr($fehler, 'postal_code') ?>>
        <?= feldFehler($fehler, 'postal_code') ?>
      </div>
      <div class="feld">
        <label for="city">Ort</label>
        <input type="text" id="city" name="city" maxlength="50" required autocomplete="address-level2" value="<?= e($werte['city']) ?>"<?= feldAttr($fehler, 'city') ?>>
        <?= feldFehler($fehler, 'city') ?>
      </div>
      <div class="feld breit">
        <label for="event_id">Event</label>
        <select id="event_id" name="event_id" required<?= feldAttr($fehler, 'event_id') ?>>
          <option value="">Event auswählen</option>
          <?php foreach ($events as $ev): $voll = (int) $ev['angemeldet'] >= (int) $ev['max_participants']; ?>
            <option value="<?= (int) $ev['event_id'] ?>"<?= $werte['event_id'] === (string) $ev['event_id'] ? ' selected' : '' ?><?= $voll ? ' disabled' : '' ?>><?= e($ev['name'] . ', ' . date('d.m.Y', strtotime($ev['event_date']))) ?><?= $voll ? ' (ausgebucht)' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <?= feldFehler($fehler, 'event_id') ?>
      </div>
      <div class="feld breit"><button class="knopf breit" type="submit">Jetzt anmelden <span aria-hidden="true">→</span></button></div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
