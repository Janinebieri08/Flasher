<?php
/** @var string $titel  Seitentitel */
/** @var string $aktiv  aktiver Menüpunkt */
$titel = $titel ?? 'Flasher';
$aktiv = $aktiv ?? '';
$nav = [
    'home'           => ['index.php', 'Home'],
    'cocktailpulver' => ['produkte.php?kategorie=cocktailpulver', 'Cocktailpulver'],
    'zubehoer'       => ['produkte.php?kategorie=zubehoer', 'Zubehör'],
    'liquid'         => ['produkte.php?kategorie=liquid', 'Liquid'],
    'geschenkboxen'  => ['produkte.php?kategorie=geschenkboxen', 'Geschenkboxen'],
    'events'         => ['events.php', 'Events'],
];
?><!DOCTYPE html>
<html lang="de-CH">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titel) ?> | Flasher</title>
<meta name="description" content="Flasher Cocktailpulver: Cocktails in Sekunden, mit oder ohne Alkohol.">
<link rel="icon" href="images/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@600;800;900&amp;family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<script src="js/script.js" defer></script>
</head>
<body>
<header class="kopf">
  <div class="kopf-innen">
    <a class="logo" href="index.php"><img src="images/logo.png" alt="Flasher Startseite" width="160" height="48"></a>
    <button class="menu-knopf" type="button" aria-expanded="false" aria-controls="hauptnav">
      <span class="sr">Menü</span><span class="striche" aria-hidden="true"></span>
    </button>
    <nav id="hauptnav" class="hauptnav" aria-label="Hauptnavigation">
      <ul>
        <?php foreach ($nav as $key => [$href, $label]): ?>
          <li><a href="<?= e($href) ?>"<?= $aktiv === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <a class="icon-link" href="produkte.php#suche" title="Produkte durchsuchen">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
      <span class="sr">Suche</span>
    </a>
  </div>
</header>
<main class="inhalt">
