<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$comments = $conn->query("SELECT c.id, c.comment, u.username, r.comment AS review_text 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    JOIN reviews r ON c.review_id = r.id 
    ORDER BY c.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" type="text/css" href="../css/style.css">
</head>
<body>
<div class="container">
    <h2>Admin Dashboard - Moderasi Komentar</h2>
    <p>Halo, <?= htmlspecialchars($_SESSION['admin']['username']) ?> | 
        <a href="../logout.php">Logout</a>
    </p>
    <table border="1" cellpadding="10" cellspacing="0">
        <tr>
            <th>Review</th>
            <th>Komentar</th>
            <th>Oleh</th>
            <th>Aksi</th>
        </tr>
        <?php while($row = $comments->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars(substr($row['review_text'], 0, 50)) ?>...</td>
            <td><?= htmlspecialchars($row['comment']) ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><a href="delete_comment.php?id=<?= $row['id'] ?>" onclick="return confirm('Yakin mau hapus?')">Hapus</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
