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
    ORDER BY o.order_date DESC, o.order_id DESC
";

$rows = $pdo->query($sql)->fetchAll();
?>

<section class="hero">
    <h1>BESTELLUNGEN</h1>
    <p class="subtitle">Übersicht über Bestellungen, Kundschaft und bestellte Produkte (JOIN über mehrere Tabellen).</p>
</section>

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
                        <td>#<?= (int)$r['order_id'] ?></td>
                        <td><?= htmlspecialchars($r['order_date']) ?></td>
                        <td><strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
                        <td><?= htmlspecialchars($r['city']) ?></td>
                        <td><?= htmlspecialchars($r['product_name']) ?></td>
                        <td><?= (int)$r['quantity'] ?></td>
                        <td>CHF <?= number_format((float)$r['line_total'], 2, '.', '') ?></td>
                        <td><span class="badge"><?= htmlspecialchars($r['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>