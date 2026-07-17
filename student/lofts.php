<?php
session_start();
require("config.php");

$data = json_decode(file_get_contents('php://input'), true);
    $time_spent = isset($data['time_spent']) ? ($data['time_spent'] || $_POST["time_spent"]) : 0;
    
      $userId = $_SESSION['student_id'];
    $weightedScore = $time_spent/60;
   
    try {
        $stmt = $conn->prepare("
            INSERT INTO activity_scores (user_id, activity_date, raw_score, weighted_score)
            VALUES (:user_id, DATE('now'), :raw, :weighted)
            ON CONFLICT(user_id, activity_date) 
            DO UPDATE SET 
                raw_score = raw_score + :raw,
                weighted_score = weighted_score + :weighted,
                updated_at = CURRENT_TIMESTAMP
        ");
        
        $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
        $stmt->bindValue(':raw', $weightedScore*6, SQLITE3_FLOAT);
        $stmt->bindValue(':weighted', $weightedScore, SQLITE3_FLOAT);
        
        $result = $stmt->execute();
        
        return $result !== false;
        
    } catch (Exception $e) {
        error_log("Error adding activity points: " . $e->getMessage());
        return false;
    }

?>