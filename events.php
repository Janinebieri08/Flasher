<?php
require_once 'db.php';
require_once 'header.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register_event') {
    $firstName  = trim($_POST['first_name'] ?? '');
    $lastName   = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $address    = trim($_POST['address'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $city       = trim($_POST['city'] ?? '');
    $eventId    = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

    // F8: Eingabeprüfung
    if ($firstName === '' || $lastName === '') {
        $errors[] = "Bitte Vor- und Nachnamen angeben.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Bitte eine gültige E-Mail-Adresse angeben.";
    }
    if ($address === '' || $postalCode === '' || $city === '') {
        $errors[] = "Bitte Adresse, PLZ und Ort vollständig angeben.";
    }
    if (!$eventId) {
        $errors[] = "Bitte ein Event auswählen.";
    }

    if (empty($errors)) {
        $stmtEvent = $pdo->prepare("SELECT event_id, name, max_participants FROM `event` WHERE event_id = :event_id");
        $stmtEvent->execute([':event_id' => $eventId]);
        $eventRow = $stmtEvent->fetch();

        if (!$eventRow) {
            $errors[] = "Ausgewähltes Event wurde nicht gefunden.";
        } else {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `registration` WHERE event_id = :event_id");
            $stmtCount->execute([':event_id' => $eventId]);
            $currentCount = (int)$stmtCount->fetch()['cnt'];

            if ($currentCount >= (int)$eventRow['max_participants']) {
                $errors[] = "Dieses Event ist bereits ausgebucht.";
            }
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmtCust = $pdo->prepare("SELECT customer_id FROM `customer` WHERE email = :email LIMIT 1");
            $stmtCust->execute([':email' => $email]);
            $existingCustomer = $stmtCust->fetch();

            if ($existingCustomer) {
                $customerId = (int)$existingCustomer['customer_id'];
            } else {
                $stmtInsCust = $pdo->prepare("
                    INSERT INTO `customer` (first_name, last_name, email, address, postal_code, city)
                    VALUES (:first_name, :last_name, :email, :address, :postal_code, :city)
                ");
                $stmtInsCust->execute([
                    ':first_name'  => $firstName,
                    ':last_name'   => $lastName,
                    ':email'       => $email,
                    ':address'     => $address,
                    ':postal_code' => $postalCode,
                    ':city'        => $city,
                ]);
                $customerId = (int)$pdo->lastInsertId();
            }

            $stmtDup = $pdo->prepare("SELECT 1 FROM `registration` WHERE customer_id = :cid AND event_id = :eid");
            $stmtDup->execute([':cid' => $customerId, ':eid' => $eventId]);
            if ($stmtDup->fetch()) {
                $pdo->rollBack();
                $errors[] = "Diese Person ist bereits für dieses Event angemeldet.";
            } else {
                $stmtReg = $pdo->prepare("INSERT INTO `registration` (customer_id, event_id) VALUES (:cid, :eid)");
                $stmtReg->execute([':cid' => $customerId, ':eid' => $eventId]);
                $pdo->commit();
                $success = "Anmeldung für «" . htmlspecialchars((string)$eventRow['name']) . "» wurde gespeichert.";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Anmeldung konnte nicht gespeichert werden.";
        }
    }
}

$events = $pdo->query("
    SELECT
        e.event_id,
        e.name,
        e.event_date,
        e.city,
        e.postal_code,
        e.address,
        e.max_participants,
        COUNT(DISTINCT r.customer_id) AS booked_count,
        GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ') AS featured_products
    FROM `event` e
    LEFT JOIN `registration` r ON e.event_id = r.event_id
    LEFT JOIN `event_product` ep ON e.event_id = ep.event_id
    LEFT JOIN `product` p ON ep.product_id = p.product_id
    GROUP BY e.event_id, e.name, e.event_date, e.city, e.postal_code, e.address, e.max_participants
    ORDER BY e.event_date ASC
")->fetchAll();

$registrations = $pdo->query("
    SELECT
        e.event_id,
        e.name AS event_name,
        e.event_date,
        c.first_name,
        c.last_name,
        c.email,
        c.city
    FROM `registration` r
    INNER JOIN `customer` c ON r.customer_id = c.customer_id
    INNER JOIN `event` e ON r.event_id = e.event_id
    ORDER BY e.event_date ASC, c.last_name ASC
")->fetchAll();
?>

<section class="hero">
    <h1>FLASHER EVENTS</h1>
    <p class="subtitle">Testing-Events entdecken, direkt anmelden und bestehende Anmeldungen einsehen.</p>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert-error">
        <strong>Bitte Eingaben prüfen:</strong>
        <ul style="margin: 6px 0 0 18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 32px;">
    <div>
        <h2 style="margin-top: 0;">Nächste Events</h2>
        <?php foreach ($events as $ev): ?>
            <div class="panel">
                <strong><?= htmlspecialchars((string)$ev['name']) ?></strong><br>
                <span style="color: #cbbde6; font-size: 0.9rem;">
                    <?= htmlspecialchars((string)$ev['event_date']) ?> · <?= htmlspecialchars((string)$ev['address']) ?>, <?= htmlspecialchars((string)$ev['postal_code']) ?> <?= htmlspecialchars((string)$ev['city']) ?>
                </span>
                <?php if (!empty($ev['featured_products'])): ?>
                    <br><span style="color: var(--neon-cyan); font-size: 0.85rem;">
                        Line-up: <?= htmlspecialchars((string)$ev['featured_products']) ?>
                    </span>
                <?php endif; ?>
                <br>
                <span class="badge" style="margin-top: 8px;">
                    <?= (int)$ev['booked_count'] ?> von <?= (int)$ev['max_participants'] ?> Plätzen belegt
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <div>
        <h2 style="margin-top: 0;">Für Event anmelden</h2>
        <form class="panel form-grid" method="post" action="events.php" data-validate="true" novalidate>
            <input type="hidden" name="action" value="register_event">

            <input type="text" name="first_name" placeholder="Vorname *" data-required="true" style="flex: 1 1 140px;"
                value="<?= htmlspecialchars((string)($_POST['first_name'] ?? '')) ?>">
            <input type="text" name="last_name" placeholder="Nachname *" data-required="true" style="flex: 1 1 140px;"
                value="<?= htmlspecialchars((string)($_POST['last_name'] ?? '')) ?>">

            <input type="email" name="email" placeholder="E-Mail *" data-required="true" style="width: 100%;"
                value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>">

            <input type="text" name="address" placeholder="Adresse *" data-required="true" style="width: 100%;"
                value="<?= htmlspecialchars((string)($_POST['address'] ?? '')) ?>">

            <input type="text" name="postal_code" placeholder="PLZ *" data-required="true" style="flex: 0 1 110px;"
                value="<?= htmlspecialchars((string)($_POST['postal_code'] ?? '')) ?>">
            <input type="text" name="city" placeholder="Ort *" data-required="true" style="flex: 1 1 160px;"
                value="<?= htmlspecialchars((string)($_POST['city'] ?? '')) ?>">

            <select name="event_id" data-required="true" style="width: 100%;" aria-label="Event auswählen">
                <option value="">Event auswählen *</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= (int)$ev['event_id'] ?>" <?= ((string)($_POST['event_id'] ?? '') === (string)$ev['event_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$ev['name']) ?> (<?= htmlspecialchars((string)$ev['event_date']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn" style="width: 100%;">Jetzt anmelden</button>
        </form>
    </div>
</div>

<h2>Aktuelle Event-Anmeldungen</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Event</th>
                <th>Datum</th>
                <th>Teilnehmer/in</th>
                <th>E-Mail</th>
                <th>Ort</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registrations)): ?>
                <tr>
                    <td colspan="5">Noch keine Anmeldungen vorhanden.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($registrations as $reg): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)$reg['event_name']) ?></strong></td>
                        <td><?= htmlspecialchars((string)$reg['event_date']) ?></td>
                        <td><?= htmlspecialchars(trim((string)($reg['first_name'] ?? '') . ' ' . (string)($reg['last_name'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars((string)$reg['email']) ?></td>
                        <td><?= htmlspecialchars((string)$reg['city']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>