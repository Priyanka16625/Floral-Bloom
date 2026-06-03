<?php
session_start();
require_once 'config/database.php';

if ($_POST) {
    $database = new Database();
    $db = $database->getConnection();
    
    if (isset($_POST['register_btn'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        
        // Check if email exists
        $check_query = "SELECT id FROM users WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $_SESSION['register_error'] = "Email already registered!";
            $_SESSION['active_form'] = 'register';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, password, role, phone, address) VALUES (:name, :email, :password, :role, :phone, :address)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $hashed_password,
                ':role' => $role,
                ':phone' => $phone,
                ':address' => $address
            ])) {
                $_SESSION['user_id'] = $db->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $role;
                $_SESSION['login_success'] = "Welcome, $name!";
                
                if ($role === 'admin') {
                    header("Location: admins/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        }
    }
    
    if (isset($_POST['login_btn'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['login_success'] = "Welcome back, " . $user['name'] . "!";
                
                if ($user['role'] === 'admin') {
                    header("Location: admins/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        }
        $_SESSION['login_error'] = "Invalid email or password!";
        $_SESSION['active_form'] = 'login';
    }
}

header("Location: index.php");
exit;
?>