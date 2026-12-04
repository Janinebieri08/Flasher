<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$activeCat = $_GET['category'] ?? '';
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flasher – Cocktailpulver &amp; Zubehör</title>
    <style>
        :root {
            --bg-dark: #10061c;
            --bg-panel: #1b0b30;
            --bg-card: #24103f;
            --border: #3d1b69;
            --neon-pink: #ff2fb3;
            --neon-cyan: #38f8ff;
            --text-main: #ffffff;
            --text-muted: #cbbde6;
            --chrome: linear-gradient(135deg, #f3f6fa 0%, #9aa5b8 45%, #ffffff 60%, #7d8799 100%);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-main);
            line-height: 1.5;
        }

        header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 28px;
            background-color: #170929;
            border-bottom: 1px solid var(--border);
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #ffffff;
            font-weight: bold;
            letter-spacing: 0.08em;
        }

        .brand img {
            height: 52px;
            width: auto;
            max-width: 190px;
            display: block;
            object-fit: contain;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            align-items: center;
        }

        nav a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.95rem;
            padding-bottom: 3px;
        }

        nav a:hover,
        nav a.active {
            color: var(--neon-pink);
            border-bottom: 2px solid var(--neon-pink);
        }

        main {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 20px;
        }

        .hero {
            background: radial-gradient(circle at top right, rgba(255, 47, 179, 0.22), rgba(56, 248, 255, 0.08), rgba(27, 11, 48, 0.95));
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 24px;
        }

        h1 {
            margin: 0 0 8px 0;
            font-size: 2rem;
            background: var(--chrome);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .subtitle {
            margin: 0;
            color: var(--text-muted);
        }

        .panel {
            background-color: var(--bg-panel);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 24px;
        }

        .form-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        input,
        select,
        button {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid #572a8f;
            background-color: #120720;
            color: var(--text-main);
            font-size: 0.95rem;
        }

        input:focus,
        select:focus {
            outline: 2px solid var(--neon-cyan);
            border-color: var(--neon-cyan);
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
            border: none;
            background-color: var(--neon-pink);
            color: #ffffff;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            font-size: 0.92rem;
        }

        .btn:hover {
            opacity: 0.92;
        }

        .btn-secondary {
            background-color: var(--bg-card);
            border: 1px solid #572a8f;
            color: var(--text-main);
        }

        .btn-danger {
            background-color: #4a1226;
            border: 1px solid #ff4d6d;
            color: #ff9eb0;
        }

        .alert-error {
            background-color: #3d0e22;
            border: 1px solid #ff4d6d;
            color: #ffd1da;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #0e3329;
            border: 1px solid #2ee59d;
            color: #c6ffe8;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }

        .table-wrap {
            overflow-x: auto;
            background-color: var(--bg-panel);
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 14px;
            border-bottom: 1px solid #2f1452;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background-color: #250f42;
            color: var(--neon-cyan);
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .img-placeholder {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 44px;
            border-radius: 6px;
            background-color: var(--bg-card);
            border: 1px dashed #6a3ab0;
            color: var(--text-muted);
            font-size: 0.75rem;
        }

        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.8rem;
            background-color: var(--bg-card);
            border: 1px solid #572a8f;
        }

        .brand img {
            height: 100px;
            width: auto;
            max-width: 600px;
            display: block;
            object-fit: contain;
        }
    </style>
</head>

<body>
    <header>
        <a class="brand" href="index.php">
            <img src="flasher/images/logo.png" alt="Flasher Logo">
        </a>
        <nav aria-label="Hauptnavigation">
            <a href="index.php" class="<?= ($currentPage === 'index.php' && $activeCat === '') ? 'active' : '' ?>">Alle Produkte</a>
            <a href="index.php?category=1" class="<?= ($currentPage === 'index.php' && $activeCat === '1') ? 'active' : '' ?>">Cocktailpulver</a>
            <a href="index.php?category=2" class="<?= ($currentPage === 'index.php' && $activeCat === '2') ? 'active' : '' ?>">Zubehör</a>
            <a href="index.php?category=3" class="<?= ($currentPage === 'index.php' && $activeCat === '3') ? 'active' : '' ?>">Liquid</a>
            <a href="index.php?category=4" class="<?= ($currentPage === 'index.php' && $activeCat === '4') ? 'active' : '' ?>">Geschenkboxen</a>
            <a href="events.php" class="<?= $currentPage === 'events.php' ? 'active' : '' ?>">Events</a>
            <a href="admin.php" class="<?= $currentPage === 'admin.php' ? 'active' : '' ?>">Verwalten</a>
            <a href="orders.php" class="<?= $currentPage === 'orders.php' ? 'active' : '' ?>">Bestellungen</a>
        </nav>
    </header>
    <main>