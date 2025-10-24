<?php
class JudgeAssignment {
    private $conn;
    private $table = "judge_assignments";

    public $id;
    public $judge_id;
    public $film_id;
    public $assigned_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function assign() {
        $query = "INSERT IGNORE INTO " . $this->table . " 
                  (judge_id, film_id) 
                  VALUES (:judge_id, :film_id)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $this->judge_id);
        $stmt->bindParam(":film_id", $this->film_id);
        
        return $stmt->execute();
    }

    // Automatically assign all films to a new judge
    public function assignAllFilmsToJudge($judge_id) {
        $query = "INSERT IGNORE INTO " . $this->table . " (judge_id, film_id)
                  SELECT :judge_id, id FROM films";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        return $stmt->execute();
    }

    // Automatically assign a new film to all judges
    public function assignFilmToAllJudges($film_id) {
        $query = "INSERT IGNORE INTO " . $this->table . " (judge_id, film_id)
                  SELECT id, :film_id FROM users WHERE role = 'judge' AND is_active = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        return $stmt->execute();
    }

    // Get unassigned films for a judge
    public function getUnassignedFilms($judge_id) {
        $query = "SELECT f.* FROM films f
                  WHERE f.id NOT IN (
                      SELECT film_id FROM judge_assignments WHERE judge_id = :judge_id
                  )";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        $stmt->execute();
        return $stmt;
    }

    public function getAssignedFilms($judge_id) {
        $query = "SELECT f.* 
                  FROM films f
                  JOIN judge_assignments ja ON f.id = ja.film_id
                  WHERE ja.judge_id = :judge_id
                  ORDER BY f.title";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        $stmt->execute();
        return $stmt;
    }

    public function getFilmJudges($film_id) {
        $query = "SELECT u.* 
                  FROM users u
                  JOIN judge_assignments ja ON u.id = ja.judge_id
                  WHERE ja.film_id = :film_id AND u.is_active = 1
                  ORDER BY u.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        $stmt->execute();
        return $stmt;
    }

    // Get assignment statistics
    public function getAssignmentStats() {
        $query = "SELECT 
                    COUNT(DISTINCT judge_id) as total_judges,
                    COUNT(DISTINCT film_id) as total_films,
                    COUNT(*) as total_assignments,
                    (SELECT COUNT(*) FROM films) as possible_films,
                    (SELECT COUNT(*) FROM users WHERE role = 'judge' AND is_active = 1) as possible_judges
                  FROM judge_assignments";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Check if all films are assigned to all judges
    public function isFullyAssigned() {
        $stats = $this->getAssignmentStats();
        $expected_assignments = $stats['possible_judges'] * $stats['possible_films'];
        return $stats['total_assignments'] == $expected_assignments;
    }
}
?>