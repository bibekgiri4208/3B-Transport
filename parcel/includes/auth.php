<?php
session_start();
require_once __DIR__ . '/../config/database.php';

class Auth
{
    private $conn;
    private $table_name = "users";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function register($username, $email, $password, $role, $first_name, $last_name, $phone)
    {
        // Check if user exists
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email OR username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return false; // User exists
        }

        // Insert new user
        $query = "INSERT INTO " . $this->table_name . " 
                 SET username=:username, email=:email, password=:password, role=:role, 
                     first_name=:first_name, last_name=:last_name, phone=:phone";

        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":first_name", $first_name);
        $stmt->bindParam(":last_name", $last_name);
        $stmt->bindParam(":phone", $phone);

        if ($stmt->execute()) {
            // If rider, add to riders table
            if ($role == 'rider') {
                $user_id = $this->conn->lastInsertId();
                $rider_query = "INSERT INTO riders (user_id) VALUES (:user_id)";
                $rider_stmt = $this->conn->prepare($rider_query);
                $rider_stmt->bindParam(":user_id", $user_id);
                $rider_stmt->execute();
            }
            return true;
        }
        return false;
    }

    public function login($email, $password)
    {
        $query = "SELECT id, username, email, password, role, first_name, last_name, is_active 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['first_name'] = $row['first_name'];
                $_SESSION['last_name'] = $row['last_name'];
                return true;
            }
        }
        return false;
    }

    public function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }

    public function redirectBasedOnRole()
    {
        if ($this->isLoggedIn()) {
            $role = $_SESSION['role'];
            switch ($role) {
                case 'admin':
                    header("Location: admin/dashboard.php");
                    break;
                case 'rider':
                    header("Location: rider/dashboard.php");
                    break;
                case 'customer':
                    header("Location: customer/dashboard.php");
                    break;
            }
            exit;
        }
    }

    public function logout()
    {
        $_SESSION = array();
        session_destroy();
        header("Location: ../index.php");
        exit;
    }
}

// Initialize auth
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
