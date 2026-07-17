<?php
header('Content-Type: application/json');
session_start();
require("config.php");

$school_id = $_SESSION["school_id"];
$oldClass = $_POST['oc'];
$newClass = $_POST['nc'];

$classes = $conn->query("SELECT classes FROM schools WHERE school_id = '$school_id'");
$ro = $classes->fetchArray(SQLITE3_ASSOC);
$ro = $ro["classes"];
$classesArray = explode(",", $ro);
$currentClassKey = array_search($oldClass, $classesArray);
$classesArray[$currentClassKey] = "'$newClass'";
$newClassString = implode(",", $classesArray); // Fixed: Added comma separator

// Begin transaction
$conn->exec('BEGIN TRANSACTION');

try {
    // Update schools table****
    $update1 = $conn->prepare("UPDATE schools SET classes = :classes WHERE school_id = :si");
    $update1->bindValue(":classes", $newClassString);
    $update1->bindValue(":si", $school_id);
    $update1->execute();
    
    // Update assignments table*
    $update2 = $conn->prepare("UPDATE assignments SET class_id = :class WHERE class_id = :oc AND school = :si");
    $update2->bindValue(":oc", $oldClass);
    $update2->bindValue(":class", $newClass);
    $update2->bindValue(":si", $school_id);
    $update2->execute();
    
    // Update students table
    $update3 = $conn->prepare("UPDATE students SET grade_level = :class WHERE grade_level = :oc AND school_id = :si");
    $update3->bindValue(":oc", $oldClass);
    $update3->bindValue(":class", $newClass);
    $update3->bindValue(":si", $school_id);
    $update3->execute();
    
    // Update announcements table
    $update4 = $conn->prepare("UPDATE announcements SET class_id = :class WHERE class_id = :oc AND school = :si");
    $update4->bindValue(":oc", $oldClass);
    $update4->bindValue(":class", $newClass);
    $update4->bindValue(":si", $school_id);
    $update4->execute();
    
    // Update timetables table
    $update5 = $conn->prepare("UPDATE timetables SET class_id = :class WHERE class_id = :oc AND school_id = :si");
    $update5->bindValue(":oc", $oldClass);
    $update5->bindValue(":class", $newClass);
    $update5->bindValue(":si", $school_id);
    $update5->execute();
    
    // Update notifications table*
    $update6 = $conn->prepare("UPDATE notifications SET class_id = :class WHERE class_id = :oc AND school_id = :si");
    $update6->bindValue(":oc", $oldClass);
    $update6->bindValue(":class", $newClass);
    $update6->bindValue(":si", $school_id);
    $update6->execute();
    
    // Update notes table with JOIN (SQLite syntax)
    $update7 = $conn->prepare("
        UPDATE notes 
        SET class_id = :class
        WHERE teacher_id IN (
            SELECT id FROM teachers WHERE school_id = :si
        ) AND class_id = :oc
    ");
    $update7->bindValue(":oc", $oldClass);
    $update7->bindValue(":class", $newClass);
    $update7->bindValue(":si", $school_id);
    $update7->execute();
    
    // Commit transaction
    $conn->exec('COMMIT');
    
    echo "Class updated $oldClass $newClass $school_id successfully!";
    
} catch (Exception $e) {
    // Rollback on error
    $conn->exec('ROLLBACK');
    echo "Error updating class: " . $e->getMessage();
}
?>