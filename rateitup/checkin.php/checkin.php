<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurant = $_POST['restaurant'];
    $user_id = $_SESSION['user']['id'];

    $stmt = $conn->prepare("INSERT INTO checkins (user_id, restaurant) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $restaurant);
    $stmt->execute();
    echo "Check-in berhasil! <a href='dashboard.php'>Kembali</a>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check-In</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="container">
<h2>Check-In</h2>
<form method="POST" action="checkin.php">
    <label>Nama Restoran:</label>
    <input type="text" name="restaurant" required>

    <input type="submit" value="Check-In">
</form>
</div>
</body>
</html>
