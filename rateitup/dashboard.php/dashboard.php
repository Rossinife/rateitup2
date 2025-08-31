<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="container">
<h2>Selamat datang, <?= $_SESSION['user']['username']; ?>!</h2>
<ul>
    <li><a href="add-review.php">Tambah Review</a></li>
    <li><a href="checkin.php">Check-In</a></li>
    <li><a href="comment.php">Komentar</a></li>
    <li><a href="logout.php">Logout</a></li>
</ul>
</div>
</body>
</html>