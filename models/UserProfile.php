<?php
class UserProfile {
    private $conn;
    private $table = "users";

    public $id;
    public $name;
    public $email;
    public $phone;
    public $current_password;
    public $new_password;
    public $confirm_password;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get user profile by ID
    public function getProfile($user_id) {
        $query = "SELECT id, name, email, phone, role, created_at 
                  FROM " . $this->table . " 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update user profile (name, email, phone)
    public function updateProfile() {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name, email = :email, phone = :phone 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // Verify current password
    public function verifyCurrentPassword($user_id) {
        $query = "SELECT password FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return password_verify($this->current_password, $row['password']);
        }
        return false;
    }

    // Change password
    public function changePassword() {
        $hashed_password = password_hash($this->new_password, PASSWORD_DEFAULT);
        
        $query = "UPDATE " . $this->table . " 
                  SET password = :password 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // Check if email already exists (for other users)
    public function isEmailUnique($email, $current_user_id) {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE email = :email AND id != :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":id", $current_user_id);
        $stmt->execute();
        
        return $stmt->rowCount() == 0;
    }
}
?>