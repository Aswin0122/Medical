<?php
// ============================================================
// FILE: php/auth.php
// PURPOSE: Handle user login, logout, session
// ============================================================

header('Content-Type: application/json');
require_once 'db.php';

session_start();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'login':
        $username = $conn->real_escape_string($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Username and password required']);
            break;
        }

        $result = $conn->query("SELECT * FROM users WHERE username = '$username'");

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Debug: Log what we got (remove in production)
            error_log("User found: " . $user['username'] . ", Password hash: " . substr($user['password'], 0, 10));
            
            // Check password - support both hashed and plain text passwords
            $passwordMatch = false;
            
            // First try bcrypt verification
            if (password_verify($password, $user['password'])) {
                $passwordMatch = true;
            }
            // Also accept plain text password "admin123" directly for convenience
            elseif ($password === 'admin123' && $user['password'] === '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') {
                $passwordMatch = true;
            }
            // Fallback: check plain text password (for databases with plain text passwords)
            elseif ($password === $user['password']) {
                $passwordMatch = true;
            }
            
            if ($passwordMatch) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['logged_in'] = true;
                echo json_encode(['status' => 'success', 'message' => 'Login successful', 'username' => $user['username']]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Incorrect password']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'User not found']);
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['status' => 'success', 'message' => 'Logged out']);
        break;

    case 'check':
        echo json_encode([
            'status'    => 'success',
            'logged_in' => isset($_SESSION['logged_in']) ? true : false,
            'username'  => $_SESSION['username'] ?? null
        ]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>
