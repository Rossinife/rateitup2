<?php include 'db.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Rate It Up – Review Publik</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<h2>Ulasan Kuliner Terbaru 🍜</h2>

<?php
$result = $conn->query("
    SELECT r.review_id, u.username, res.name AS restaurant, r.comment, r.rating, r.created_at
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    JOIN restaurants res ON r.restaurants_id = res.restaurants_id
    ORDER BY r.created_at DESC
");

if (!$result) {
    die("Query gagal: " . $conn->error);
}
?>

<div class="review-list">
<?php while ($row = $result->fetch_assoc()): ?>
    <div class="review-box">
        <h3><?= htmlspecialchars($row['restaurant']); ?> (<?= $row['rating']; ?>/5)</h3>
        <p><strong>Oleh:</strong> <?= htmlspecialchars($row['username']); ?> | <?= $row['created_at']; ?></p>
        <p><?= nl2br(htmlspecialchars($row['comment'])); ?></p>
        <a href="review_detail.php?id=<?= $row['review_id']; ?>">💬 Lihat Komentar</a>
    </div>
<?php endwhile; ?>
</div>

</body>
</html>
