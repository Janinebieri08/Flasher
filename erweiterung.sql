-- Flasher: kleine Ergänzung für die Datenbank isabel-gaechter_
-- In phpMyAdmin: Datenbank wählen > Reiter SQL > alles einfügen > OK.
SET NAMES utf8mb4;

-- 1) Geschmack braucht einen Namen, damit die Webseite ihn anzeigen kann.
--    Die Zuordnung 1-8 habe ich aus euren Daten in product_flavor abgeleitet
--    (z. B. 8 bei Espresso Martini und White Russian = Kaffee). Bitte prüfen und bei Bedarf anpassen.
ALTER TABLE flavor ADD COLUMN name VARCHAR(50) NULL AFTER flavor_id;

UPDATE flavor SET name = 'fruchtig' WHERE flavor_id = 1;
UPDATE flavor SET name = 'süss'     WHERE flavor_id = 2;
UPDATE flavor SET name = 'sauer'    WHERE flavor_id = 3;
UPDATE flavor SET name = 'cremig'   WHERE flavor_id = 4;
UPDATE flavor SET name = 'herb'     WHERE flavor_id = 5;
UPDATE flavor SET name = 'würzig'   WHERE flavor_id = 6;
UPDATE flavor SET name = 'frisch'   WHERE flavor_id = 7;
UPDATE flavor SET name = 'Kaffee'   WHERE flavor_id = 8;

-- 2) Geschenkboxen der Kategorie 4 (Geschenkbox) zuordnen. Bisher steht dort NULL.
UPDATE product SET category_id = 4 WHERE category_id IS NULL AND product_id BETWEEN 401 AND 499;

-- 3) Optional: Geschmack für alle Cocktails und Liquids ergänzen, damit der Filter überall greift.
--    Bestehende Einträge bleiben, schon vorhandene Kombinationen werden übersprungen.
INSERT INTO product_flavor (product_id, flavor_id)
SELECT x.product_id, x.flavor_id FROM (
SELECT product_id AS product_id, 1 AS flavor_id FROM product WHERE category_id = 1 AND name LIKE 'Pornstar Martini (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Pornstar Martini (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Pornstar Martini (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Sex on the Beach (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Sex on the Beach (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Sex on the Beach (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Blue Lagoon (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Blue Lagoon (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Blue Lagoon (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Blue Lagoon (%'
UNION ALL SELECT product_id, 4 FROM product WHERE category_id = 1 AND name LIKE 'White Russian (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'White Russian (%'
UNION ALL SELECT product_id, 8 FROM product WHERE category_id = 1 AND name LIKE 'White Russian (%'
UNION ALL SELECT product_id, 8 FROM product WHERE category_id = 1 AND name LIKE 'Espresso Martini (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Espresso Martini (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Espresso Martini (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Margarita (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Margarita (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Margarita (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Negroni (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Negroni (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Mojito (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Mojito (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Mojito (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Black Widow (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Black Widow (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Poison Apple Martini (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Poison Apple Martini (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Poison Apple Martini (%'
UNION ALL SELECT product_id, 4 FROM product WHERE category_id = 1 AND name LIKE 'Piña Colada (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Piña Colada (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Piña Colada (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Cuba Libre (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Cuba Libre (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Cuba Libre (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Cosmopolitan (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Cosmopolitan (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Cosmopolitan (%'
UNION ALL SELECT product_id, 6 FROM product WHERE category_id = 1 AND name LIKE 'Bloody Mary (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Long Island Iced Tea (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Long Island Iced Tea (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Woo Woo (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Woo Woo (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Woo Woo (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Salty Dog (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Salty Dog (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Salty Dog (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'El Niño (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'El Niño (%'
UNION ALL SELECT product_id, 1 FROM product WHERE category_id = 1 AND name LIKE 'Tequila Sunrise (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Tequila Sunrise (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Amaretto Sour (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'Amaretto Sour (%'
UNION ALL SELECT product_id, 6 FROM product WHERE category_id = 1 AND name LIKE 'Manhattan (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Manhattan (%'
UNION ALL SELECT product_id, 5 FROM product WHERE category_id = 1 AND name LIKE 'Manhattan (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'Moscow Mule (%'
UNION ALL SELECT product_id, 6 FROM product WHERE category_id = 1 AND name LIKE 'Moscow Mule (%'
UNION ALL SELECT product_id, 7 FROM product WHERE category_id = 1 AND name LIKE 'White Lady (%'
UNION ALL SELECT product_id, 3 FROM product WHERE category_id = 1 AND name LIKE 'White Lady (%'
UNION ALL SELECT product_id, 8 FROM product WHERE category_id = 1 AND name LIKE 'Black Russian (%'
UNION ALL SELECT product_id, 2 FROM product WHERE category_id = 1 AND name LIKE 'Black Russian (%'
UNION ALL SELECT product_id, 1 FROM product WHERE product_id = 311
UNION ALL SELECT product_id, 2 FROM product WHERE product_id = 312
UNION ALL SELECT product_id, 4 FROM product WHERE product_id = 312
UNION ALL SELECT product_id, 3 FROM product WHERE product_id = 313
UNION ALL SELECT product_id, 7 FROM product WHERE product_id = 313
UNION ALL SELECT product_id, 6 FROM product WHERE product_id = 314
UNION ALL SELECT product_id, 2 FROM product WHERE product_id = 315
UNION ALL SELECT product_id, 1 FROM product WHERE product_id = 315
) AS x
WHERE NOT EXISTS (SELECT 1 FROM product_flavor pf WHERE pf.product_id = x.product_id AND pf.flavor_id = x.flavor_id);
