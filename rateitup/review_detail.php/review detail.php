<?php
include 'db.php';
if (!isset($_GET['id'])) {
    echo "Review tidak ditemukan.";
    exit();
}
$id = $_GET['id'];
$stmt = $conn->prepare("SELECT r.rating, r.comment, u.username, r.created_at FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "Review tidak ditemukan.";
    exit();
}
$review = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Detail Review</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body>
<div class="container">
    <h2>Detail Review</h2>
    <p><strong>Rating:</strong> <?= $review['rating']; ?></p>
    <p><strong>Ulasan:</strong> <?= $review['comment']; ?></p>
    <p><strong>Oleh:</strong> <?= $review['username']; ?></p>
    <p><strong>Tanggal:</strong> <?= $review['created_at']; ?></p>
    <a href="dashboard.php">Kembali</a>
</div>
</body>
</html>