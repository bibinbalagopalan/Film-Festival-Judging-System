<?php
class Score {
    private $conn;
    private $table = "scores";

    public $id;
    public $judge_id;
    public $film_id;
    public $presentation_style;
    public $social_relevance;
    public $aesthetic_pleasure;
    public $technical_quality;
    public $general_considerations;
    public $total_score;
    public $comments;
    public $submitted_at;
    public $last_edited_at;
    public $is_edited;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function submit() {
        $this->calculateTotal();
        
        $query = "INSERT INTO " . $this->table . " 
                  SET judge_id=:judge_id, film_id=:film_id, 
                  presentation_style=:presentation_style, social_relevance=:social_relevance,
                  aesthetic_pleasure=:aesthetic_pleasure, technical_quality=:technical_quality,
                  general_considerations=:general_considerations, total_score=:total_score,
                  comments=:comments, submitted_at=NOW()";
        
        $stmt = $this->conn->prepare($query);
        
        // Comments are now optional, so handle empty case
        $this->comments = $this->comments ? htmlspecialchars(strip_tags($this->comments)) : '';
        
        $stmt->bindParam(":judge_id", $this->judge_id);
        $stmt->bindParam(":film_id", $this->film_id);
        $stmt->bindParam(":presentation_style", $this->presentation_style);
        $stmt->bindParam(":social_relevance", $this->social_relevance);
        $stmt->bindParam(":aesthetic_pleasure", $this->aesthetic_pleasure);
        $stmt->bindParam(":technical_quality", $this->technical_quality);
        $stmt->bindParam(":general_considerations", $this->general_considerations);
        $stmt->bindParam(":total_score", $this->total_score);
        $stmt->bindParam(":comments", $this->comments);

        return $stmt->execute();
    }

    public function update() {
        $this->calculateTotal();
        
        // Save current version to history before updating
        $this->saveToHistory();
        
        $query = "UPDATE " . $this->table . " 
                  SET presentation_style=:presentation_style, social_relevance=:social_relevance,
                  aesthetic_pleasure=:aesthetic_pleasure, technical_quality=:technical_quality,
                  general_considerations=:general_considerations, total_score=:total_score,
                  comments=:comments, last_edited_at=NOW(), is_edited=1
                  WHERE judge_id=:judge_id AND film_id=:film_id";
        
        $stmt = $this->conn->prepare($query);
        
        // Comments are now optional, so handle empty case
        $this->comments = $this->comments ? htmlspecialchars(strip_tags($this->comments)) : '';
        
        $stmt->bindParam(":judge_id", $this->judge_id);
        $stmt->bindParam(":film_id", $this->film_id);
        $stmt->bindParam(":presentation_style", $this->presentation_style);
        $stmt->bindParam(":social_relevance", $this->social_relevance);
        $stmt->bindParam(":aesthetic_pleasure", $this->aesthetic_pleasure);
        $stmt->bindParam(":technical_quality", $this->technical_quality);
        $stmt->bindParam(":general_considerations", $this->general_considerations);
        $stmt->bindParam(":total_score", $this->total_score);
        $stmt->bindParam(":comments", $this->comments);

        return $stmt->execute();
    }

    private function calculateTotal() {
        $this->total_score = 
            $this->presentation_style + 
            $this->social_relevance + 
            $this->aesthetic_pleasure + 
            $this->technical_quality + 
            $this->general_considerations;
    }

    private function saveToHistory() {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE judge_id = :judge_id AND film_id = :film_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $this->judge_id);
        $stmt->bindParam(":film_id", $this->film_id);
        $stmt->execute();
        
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $history_query = "INSERT INTO score_history 
                             (score_id, presentation_style, social_relevance, aesthetic_pleasure, 
                              technical_quality, general_considerations, total_score, comments) 
                             VALUES (:score_id, :ps, :sr, :ap, :tq, :gc, :total, :comments)";
            
            $history_stmt = $this->conn->prepare($history_query);
            $history_stmt->bindParam(":score_id", $row['id']);
            $history_stmt->bindParam(":ps", $row['presentation_style']);
            $history_stmt->bindParam(":sr", $row['social_relevance']);
            $history_stmt->bindParam(":ap", $row['aesthetic_pleasure']);
            $history_stmt->bindParam(":tq", $row['technical_quality']);
            $history_stmt->bindParam(":gc", $row['general_considerations']);
            $history_stmt->bindParam(":total", $row['total_score']);
            $history_stmt->bindParam(":comments", $row['comments']);
            $history_stmt->execute();
        }
    }

    public function getJudgeScores($judge_id) {
        $query = "SELECT s.*, f.title, f.directors, f.watch_link 
                  FROM " . $this->table . " s
                  JOIN films f ON s.film_id = f.id
                  WHERE s.judge_id = :judge_id
                  ORDER BY s.submitted_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        $stmt->execute();
        return $stmt;
    }

    public function getFilmScores($film_id) {
        $query = "SELECT s.*, u.name as judge_name 
                  FROM " . $this->table . " s
                  JOIN users u ON s.judge_id = u.id
                  WHERE s.film_id = :film_id
                  ORDER BY s.total_score DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":film_id", $film_id);
        $stmt->execute();
        return $stmt;
    }

    public function getScoreHistory($score_id) {
        $query = "SELECT * FROM score_history 
                  WHERE score_id = :score_id 
                  ORDER BY edited_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":score_id", $score_id);
        $stmt->execute();
        return $stmt;
    }
}
?>