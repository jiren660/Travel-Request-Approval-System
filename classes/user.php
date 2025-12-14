<?php
require_once "database.php";

class User {
    public $id;
    public $first_name;
    public $middle_name;
    public $last_name;
    public $email;
    public $username;
    public $password;
    public $role_id = 2; // default: user
    public $department_id = null;

    protected $db;

    public function __construct() {
        $this->db = new Database();
    }

    //  Register a new user
    public function register() {
        $conn = $this->db->connect();

        // Validate required fields
        if (empty($this->first_name) || empty($this->last_name) || empty($this->email) || empty($this->username) || empty($this->password)) {
            throw new Exception("All required fields must be filled.");
        }

        // Hash password
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        try {
            $stmt = $conn->prepare(
                "INSERT INTO users (first_name, middle_name, last_name, email, username, password, role_id, department_id) 
                 VALUES (:first_name, :middle_name, :last_name, :email, :username, :password, :role_id, :department_id)"
            );
            $stmt->bindParam(":first_name", $this->first_name);
            $stmt->bindParam(":middle_name", $this->middle_name);
            $stmt->bindParam(":last_name", $this->last_name);
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":role_id", $this->role_id, PDO::PARAM_INT);
            $stmt->bindParam(":department_id", $this->department_id, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                throw new Exception("Email or username already exists.");
            }
            throw new Exception($e->getMessage());
        }
    }

    // Login using email
    public function login($email, $password) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare(
            "SELECT u.*, r.name AS role_name, d.name AS department_name 
             FROM users u
             JOIN roles r ON u.role_id = r.id
             LEFT JOIN departments d ON u.department_id = d.id
             WHERE u.email = :email LIMIT 1"
        );
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            return $user; // login successful
        } else {
            return false; // login failed
        }
    }

    // Get user by ID
    public function getUserById($id) {
        $conn = $this->db->connect();
        $stmt = $conn->prepare(
            "SELECT u.*, r.name AS role_name, d.name AS department_name
             FROM users u
             JOIN roles r ON u.role_id = r.id
             LEFT JOIN departments d ON u.department_id = d.id
             WHERE u.id = :id"
        );
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all users (optional utility)
    public function getAllUsers() {
        $conn = $this->db->connect();
        $stmt = $conn->prepare(
            "SELECT u.*, r.name AS role_name, d.name AS department_name
             FROM users u
             JOIN roles r ON u.role_id = r.id
             LEFT JOIN departments d ON u.department_id = d.id
             ORDER BY u.id ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
