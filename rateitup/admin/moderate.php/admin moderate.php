<?php
session_start();
include "../db.php";

// Pastikan yang akses adalah admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Proses moderasi jika form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $comment_id = $_POST['comment_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE review_comments SET status = ?, update_at = NOW() WHERE comments_id = ?");
    $stmt->bind_param("si", $status, $comment_id);

    if ($stmt->execute()) {
        echo "Status komentar berhasil diupdate.<br><br>";
    } else {
        echo "Gagal update: " . $stmt->error;
    }
}
?>

<h2>Moderasi Komentar (Admin)</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>User</th>
        <th>Review</th>
        <th>Komentar</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>
    <?php
    $query = $conn->query("SELECT rc.comments_id, rc.comment, rc.status, u.username, r.comment AS review_text
                           FROM review_comments rc
                           JOIN users u ON rc.user_id = u.user_id
                           JOIN reviews r ON rc.review_id = r.review_id
                           WHERE rc.status = 'pending'");

    while ($row = $query->fetch_assoc()) {
        echo "<tr>
                <td>{$row['username']}</td>
                <td>{$row['review_text']}</td>
                <td>{$row['comment']}</td>
                <td>{$row['status']}</td>
                <td>
                    <form method='POST'>
                        <input type='hidden' name='comment_id' value='{$row['comments_id']}'>
                        <select name='status'>
                            <option value='approve'>Approve</option>
                            <option value='rejected'>Reject</option>
                        </select>
                        <button type='submit'>Update</button>
                    </form>
                </td>
              </tr>";
    }
    ?>
</table>

<br>
<a href="../dashboard.php">Kembali ke Dashboard</a>
