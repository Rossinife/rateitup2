<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurant = $_POST['restaurant'];
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];
    $user_id = $_SESSION['user']['id'];

    $stmt = $conn->prepare("INSERT INTO reviews (restaurants_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siis", $restaurant, $user_id, $rating, $comment);
    if ($stmt->execute()) {
        echo "Review berhasil ditambahkan! <a href='dashboard.php'>Kembali</a>";
    } else {
        echo "Gagal: " . $stmt->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tambah Review</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="container">
<h2>Tambah Review</h2>
<form method="POST" action="add-review.php">
    <label>Restoran:</label>
    <input type="text" name="restaurant" required>

    <label>Rating (1–5):</label>
    <select name="rating">
        <option>1</option>
        <option>2</option>
        <option>3</option>
        <option>4</option>
        <option>5</option>
    </select>

    <label>Ulasan:</label>
    <textarea name="comment" rows="4" required></textarea>

    <input type="submit" value="Kirim Review">
</form>
</div>
</body>
</html>
