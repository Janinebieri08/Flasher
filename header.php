<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flasher – Cocktails in einem Flash</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background-color: #12071f;
            color: #ffffff;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 32px;
            background-color: #1a0b2e;
            border-bottom: 1px solid #381861;
        }

        .brand {
            font-weight: bold;
            font-size: 1.2rem;
            letter-spacing: 1px;
            color: #e5e9f0;
            text-decoration: none;
        }

        nav a {
            color: #d8d0e8;
            text-decoration: none;
            margin-left: 20px;
            font-size: 0.95rem;
        }

        nav a:hover,
        nav a.active {
            color: #ff2fb3;
        }

        main {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 20px;
        }

        .hero {
            background: radial-gradient(circle at top right, rgba(255, 47, 179, 0.25), rgba(36, 14, 66, 0.95));
            border: 1px solid #3c1a66;
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 28px;
        }

        h1 {
            margin: 0 0 10px 0;
            color: #ff2fb3;
            font-size: 2rem;
        }

        .filter-box {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            background-color: #1e0d36;
            border: 1px solid #381861;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }

        select,
        input,
        button {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid #53278a;
            background-color: #140824;
            color: #ffffff;
            font-size: 0.95rem;
        }

        button,
        .btn {
            background-color: #ff2fb3;
            border: none;
            color: #ffffff;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
        }

        .btn-secondary {
            background-color: #2d144d;
            border: 1px solid #53278a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #1b0b30;
            border-radius: 12px;
            overflow: hidden;
        }

        th,
        td {
            padding: 12px 14px;
            border-bottom: 1px solid #311554;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background-color: #271045;
            color: #c7b8e6;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        img.prod-img {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 8px;
            background-color: #2d144d;
        }
    </style>
</head>

<body>
    <header>
        <a class="brand" href="index.php">FLASHER</a>
        <nav>
            <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Alle Produkte</a>
            <a href="index.php?category=1" class="<?= (($_GET['category'] ?? '') === '1') ? 'active' : '' ?>">Cocktailpulver</a>
            <a href="index.php?category=2" class="<?= (($_GET['category'] ?? '') === '2') ? 'active' : '' ?>">Zubehör</a>
            <a href="index.php?category=3" class="<?= (($_GET['category'] ?? '') === '3') ? 'active' : '' ?>">Liquid</a>
            <a href="index.php?category=4" class="<?= (($_GET['category'] ?? '') === '4') ? 'active' : '' ?>">Geschenkboxen</a>
            <a href="events.php" class="<?= $currentPage === 'events.php' ? 'active' : '' ?>">Events</a>
            <a href="admin.php" class="<?= $currentPage === 'admin.php' ? 'active' : '' ?>">Verwalten</a>
            <a href="orders.php" class="<?= $currentPage === 'orders.php' ? 'active' : '' ?>">Bestellungen</a>
        </nav>
    </header>
    <main>