<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $review_id = $_POST['review_id'];
    $comment = $_POST['comment'];
    $user_id = $_SESSION['user']['id'];

    $stmt = $conn->prepare("INSERT INTO comments (review_id, user_id, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $review_id, $user_id, $comment);
    if ($stmt->execute()) {
        echo "Komentar berhasil ditambahkan! <a href='dashboard.php'>Kembali</a>";
    } else {
        echo "Gagal: " . $stmt->error;
    }
}

$reviews = $conn->query("SELECT id, comment FROM reviews");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Komentar</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="container">
<h2>Tambah Komentar</h2>
<form method="POST" action="comment.php">
    <label>Pilih Review:</label>
    <select name="review_id">
        <?php while($row = $reviews->fetch_assoc()): ?>
            <option value="<?= $row['id'] ?>"><?= substr($row['comment'], 0, 50) ?>...</option>
        <?php endwhile; ?>
    </select>

    <label>Komentar:</label>
    <textarea name="comment" rows="4" required></textarea>

    <input type="submit" value="Kirim Komentar">
</form>
</div>
</body>
</html>
