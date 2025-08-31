<?php
session_start();

// Setup SQLite DB
$db = new PDO("sqlite:rateitup.db");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Setup table (sekali jalan)
$db->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT, email TEXT, password TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS reviews (id INTEGER PRIMARY KEY, user_id INTEGER, tempat TEXT, review TEXT, rating INTEGER)");

// Handle Register
if (isset($_POST['register'])) {
    $username = $_POST['reg_username'];
    $email = $_POST['reg_email'];
    $password = password_hash($_POST['reg_password'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute([$username, $email, $password]);
    echo "<script>alert('Registrasi berhasil! Silakan login.');</script>";
}

// Handle Login
if (isset($_POST['login'])) {
    $email = $_POST['login_email'];
    $pass = $_POST['login_password'];
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user'] = $user;
    } else {
        echo "<script>alert('Login gagal');</script>";
    }
}

// Handle Tambah Review
if (isset($_POST['submit_review']) && isset($_SESSION['user'])) {
    $tempat = $_POST['tempat'];
    $review = $_POST['review'];
    $rating = $_POST['rating'];
    $stmt = $db->prepare("INSERT INTO reviews (user_id, tempat, review, rating) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user']['id'], $tempat, $review, $rating]);
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rate it Up - All in One</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        form { margin-bottom: 20px; }
        input, textarea, select { display: block; margin-bottom: 10px; width: 300px; }
        .card { border: 1px solid #ccc; padding: 10px; margin-bottom: 10px; border-radius: 5px; background: #f9f9f9; }
    </style>
</head>
<body>

<h1>🍴 Rate it Up - Kuliner Indonesia</h1>

<?php if (!isset($_SESSION['user'])): ?>
    <h2>Daftar</h2>
    <form method="POST">
        <input name="reg_username" placeholder="Username" required>
        <input name="reg_email" type="email" placeholder="Email" required>
        <input name="reg_password" type="password" placeholder="Password" required>
        <button type="submit" name="register">Register</button>
    </form>

    <h2>Login</h2>
    <form method="POST">
        <input name="login_email" type="email" placeholder="Email" required>
        <input name="login_password" type="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>

<?php else: ?>
    <h2>Selamat datang, <?= htmlspecialchars($_SESSIO_
