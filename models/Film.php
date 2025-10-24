<?php
class Film {
    private $conn;
    private $table = "films";

    public $id;
    public $title;
    public $directors;
    public $duration;
    public $synopsis;
    public $watch_link;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  SET title=:title, directors=:directors, duration=:duration, 
                  synopsis=:synopsis, watch_link=:watch_link";
        
        $stmt = $this->conn->prepare($query);
        
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->directors = htmlspecialchars(strip_tags($this->directors));
        $this->duration = htmlspecialchars(strip_tags($this->duration));
        $this->synopsis = htmlspecialchars(strip_tags($this->synopsis));
        $this->watch_link = htmlspecialchars(strip_tags($this->watch_link));
        
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":directors", $this->directors);
        $stmt->bindParam(":duration", $this->duration);
        $stmt->bindParam(":synopsis", $this->synopsis);
        $stmt->bindParam(":watch_link", $this->watch_link);

        return $stmt->execute();
    }

    public function read() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY title";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET title=:title, directors=:directors, duration=:duration, 
                  synopsis=:synopsis, watch_link=:watch_link 
                  WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->directors = htmlspecialchars(strip_tags($this->directors));
        $this->duration = htmlspecialchars(strip_tags($this->duration));
        $this->synopsis = htmlspecialchars(strip_tags($this->synopsis));
        $this->watch_link = htmlspecialchars(strip_tags($this->watch_link));
        
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":directors", $this->directors);
        $stmt->bindParam(":duration", $this->duration);
        $stmt->bindParam(":synopsis", $this->synopsis);
        $stmt->bindParam(":watch_link", $this->watch_link);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        return $stmt->execute();
    }

    public function getFilmsWithScores() {
        $query = "
            SELECT f.*, 
                   AVG(s.total_score) as average_score,
                   COUNT(s.id) as judges_scored,
                   (SELECT COUNT(*) FROM judge_assignments WHERE film_id = f.id) as total_judges
            FROM films f
            LEFT JOIN scores s ON f.id = s.film_id
            GROUP BY f.id
            ORDER BY average_score DESC
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public static function calculateGrade($score) {
        if ($score >= 81) return 'A';
        if ($score >= 71) return 'B';
        if ($score >= 61) return 'C';
        if ($score >= 51) return 'D';
        return 'E';
    }
}
?>