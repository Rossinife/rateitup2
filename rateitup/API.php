<?php
// api.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'db_connect.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'get_reviews':
        getReviews();
        break;
    case 'add_review':
        addReview();
        break;
    case 'get_comments':
        getComments();
        break;
    case 'add_comment':
        addComment();
        break;
    case 'check_in':
        addCheckIn();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}

function handleLogin() {
    global $conn;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $conn->prepare("SELECT user_id, username, email, role FROM users WHERE username = ? AND password_hash = ?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password'
        ]);
    }
}

function handleLogout() {
    session_unset();
    session_destroy();
    echo json_encode(['success' => true]);
}

function getReviews() {
    global $conn;
    
    $query = "SELECT r.review_id, res.name as place_name, r.rating, r.comment, 
              u.username as author, r.created_at, 
              (SELECT COUNT(*) FROM check_in WHERE restaurants_id = r.restaurants_id) as checkin_count
              FROM reviews r
              JOIN restaurants res ON r.restaurants_id = res.restaurants_id
              JOIN users u ON r.user_id = u.user_id
              ORDER BY r.created_at DESC";
    
    $result = $conn->query($query);
    $reviews = [];
    
    while ($row = $result->fetch_assoc()) {
        $reviews[] = $row;
    }
    
    echo json_encode($reviews);
}

function addReview() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $placeName = $data['placeName'] ?? '';
    $reviewText = $data['reviewText'] ?? '';
    $rating = $data['rating'] ?? 0;
    $address = $data['address'] ?? '';
    $city = $data['city'] ?? '';
    $description = $data['description'] ?? '';
    
    // First, check if restaurant exists
    $stmt = $conn->prepare("SELECT restaurants_id FROM restaurants WHERE name = ?");
    $stmt->bind_param("s", $placeName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $restaurant = $result->fetch_assoc();
        $restaurantId = $restaurant['restaurants_id'];
    } else {
        // Create new restaurant
        $stmt = $conn->prepare("INSERT INTO restaurants (name, address, city, description, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $placeName, $address, $city, $description, $_SESSION['user_id']);
        $stmt->execute();
        $restaurantId = $stmt->insert_id;
    }
    
    // Add review
    $stmt = $conn->prepare("INSERT INTO reviews (restaurants_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $restaurantId, $_SESSION['user_id'], $rating, $reviewText);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'review_id' => $stmt->insert_id]);
}

function getComments() {
    global $conn;
    
    $reviewId = $_GET['review_id'] ?? 0;
    
    $query = "SELECT rc.comments_id, rc.comment, u.username as author, rc.created_at, rc.status 
              FROM review_comments rc
              JOIN users u ON rc.user_id = u.user_id
              WHERE rc.review_id = ? AND rc.status = 'approve'
              ORDER BY rc.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $reviewId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
    
    // Also get check-ins for the associated restaurant
    $checkIns = [];
    $restaurantId = getRestaurantIdFromReview($reviewId);
    if ($restaurantId) {
        $query = "SELECT ci.checkin_id, u.username, ci.checkin_time 
                  FROM check_in ci
                  JOIN users u ON ci.user_id = u.user_id
                  WHERE ci.restaurants_id = ?
                  ORDER BY ci.checkin_time DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $checkIns[] = [
                'type' => 'checkin',
                'id' => $row['checkin_id'],
                'text' => 'Checked in at this location',
                'author' => $row['username'],
                'date' => $row['checkin_time']
            ];
        }
    }
    
    // Combine comments and check-ins, sorted by date
    $combined = array_merge($comments, $checkIns);
    usort($combined, function($a, $b) {
        return strtotime($b['date'] ?? $b['created_at']) - strtotime($a['date'] ?? $a['created_at']);
    });
    
    echo json_encode($combined);
}

function addComment() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $reviewId = $data['reviewId'] ?? 0;
    $comment = $data['comment'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO review_comments (review_id, user_id, comment, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("iis", $reviewId, $_SESSION['user_id'], $comment);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'comment_id' => $stmt->insert_id]);
}

function addCheckIn() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $restaurantId = $data['restaurantId'] ?? 0;
    
    $stmt = $conn->prepare("INSERT INTO check_in (restaurants_id, user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $restaurantId, $_SESSION['user_id']);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'checkin_id' => $stmt->insert_id]);
}

function getRestaurantIdFromReview($reviewId) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT restaurants_id FROM reviews WHERE review_id = ?");
    $stmt->bind_param("i", $reviewId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['restaurants_id'];
    }
    return null;
}

// db_connect.php would contain the database connection code
?>