<?php
require_once 'db.php';
require_once 'header.php';

$sql = "
    SELECT
        o.order_id,
        o.order_date,
        o.status,
        c.first_name,
        c.last_name,
        c.city,
        p.name AS product_name,
        p.price,
        oi.quantity,
        (oi.quantity * p.price) AS line_total
    FROM `order` o
    INNER JOIN `customer` c ON o.customer_id = c.customer_id
    INNER JOIN `order_item` oi ON o.order_id = oi.order_id
    INNER JOIN `product` p ON oi.product_id = p.product_id
    ORDER BY o.order_date DESC, o.order_id DESC, oi.product_id ASC
";

$rows = $pdo->query($sql)->fetchAll();

$totalAmount = 0.0;
foreach ($rows as $r) {
    $totalAmount += (float)($r['line_total'] ?? 0);
}
?>

<section class="hero">
    <h1>BESTELLUNGEN</h1>
    <p class="subtitle">Übersicht über Bestellungen, Kundschaft und bestellte Produkte (JOIN über mehrere Tabellen).</p>
</section>

<p><?= count($rows) ?> Bestellpositionen · Gesamtwert: <strong>CHF <?= number_format($totalAmount, 2, '.', '') ?></strong></p>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Bestell-Nr.</th>
                <th>Datum</th>
                <th>Kunde</th>
                <th>Ort</th>
                <th>Produkt</th>
                <th>Menge</th>
                <th>Zeilensumme</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="8">Keine Bestellungen vorhanden.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>#<?= (int)($r['order_id'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string)($r['order_date'] ?? '')) ?></td>
                        <td><strong><?= htmlspecialchars(trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''))) ?></strong></td>
                        <td><?= htmlspecialchars((string)($r['city'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($r['product_name'] ?? '')) ?></td>
                        <td><?= (int)($r['quantity'] ?? 0) ?></td>
                        <td>CHF <?= number_format((float)($r['line_total'] ?? 0), 2, '.', '') ?></td>
                        <td><span class="badge"><?= htmlspecialchars((string)($r['status'] ?? '')) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>