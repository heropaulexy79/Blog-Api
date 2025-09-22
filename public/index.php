<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Content-Type: application/json");

// Database connection
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$path = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));

// Helper: read JSON input safely
function getJsonInput() {
    $raw = file_get_contents("php://input");
    if (!$raw) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ==================== AUTH ROUTES ====================

// Register
if ($path[0] === 'register' && $method === 'POST') {
    $data = getJsonInput();

    if (empty($data['username']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(["error" => "username and password are required"]);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->execute([$data['username'], password_hash($data['password'], PASSWORD_BCRYPT)]);

    echo json_encode(["message" => "User registered"]);
    exit;
}

// Login
if ($path[0] === 'login' && $method === 'POST') {
    $data = getJsonInput();

    if (empty($data['username']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(["error" => "username and password are required"]);
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($data['password'], $user['password'])) {
        $secret = parse_ini_file(__DIR__ . '/../.env')['JWT_SECRET'];
        $payload = [
            "sub" => $user['id'],
            "username" => $user['username'],
            "iat" => time()
        ];
        $jwt = JWT::encode($payload, $secret, 'HS256');
        echo json_encode(["token" => $jwt]);
    } else {
        http_response_code(401);
        echo json_encode(["error" => "Invalid credentials"]);
    }
    exit;
}

// ==================== POSTS ROUTES ====================

if ($path[0] === 'posts') {
    // Public GET
    if ($method === 'GET') {
        if (isset($path[1]) && is_numeric($path[1])) {
            $stmt = $db->prepare("SELECT * FROM posts WHERE id=?");
            $stmt->execute([$path[1]]);
            $post = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($post) {
                echo json_encode($post);
            } else {
                http_response_code(404);
                echo json_encode(["error" => "Post not found"]);
            }
        } else {
            $stmt = $db->query("SELECT * FROM posts ORDER BY created_at DESC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        exit;
    }

    // Auth required for POST, PUT, DELETE
    $headers = getallheaders();
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(["error" => "Authorization header required"]);
        exit;
    }

    $secret = parse_ini_file(__DIR__ . '/../.env')['JWT_SECRET'];
    $token = str_replace('Bearer ', '', $headers['Authorization']);
    try {
        $decoded = JWT::decode($token, new Key($secret, 'HS256'));
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(["error" => "Invalid token"]);
        exit;
    }

    // Create Post
    if ($method === 'POST') {
        $data = getJsonInput();
        if (empty($data['title']) || empty($data['body'])) {
            http_response_code(400);
            echo json_encode(["error" => "title and body are required"]);
            exit;
        }
        $stmt = $db->prepare("INSERT INTO posts (user_id, title, body) VALUES (?, ?, ?)");
        $stmt->execute([$decoded->sub, $data['title'], $data['body']]);
        echo json_encode(["message" => "Post created"]);
    }
    // Update Post
    elseif ($method === 'PUT' && isset($path[1])) {
        $data = getJsonInput();
        if (empty($data['title']) || empty($data['body'])) {
            http_response_code(400);
            echo json_encode(["error" => "title and body are required"]);
            exit;
        }
        $stmt = $db->prepare("UPDATE posts SET title=?, body=? WHERE id=? AND user_id=?");
        $stmt->execute([$data['title'], $data['body'], $path[1], $decoded->sub]);
        echo json_encode(["message" => "Post updated"]);
    }
    // Delete Post
    elseif ($method === 'DELETE' && isset($path[1])) {
        $stmt = $db->prepare("DELETE FROM posts WHERE id=? AND user_id=?");
        $stmt->execute([$path[1], $decoded->sub]);
        echo json_encode(["message" => "Post deleted"]);
    }
    exit;
}

// ==================== FALLBACK ====================
http_response_code(404);
echo json_encode(["error" => "Route not found"]);
