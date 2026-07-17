<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) {
  if(isset($_GET["signup"])){
    header("Location: students_register.php");
    exit;
  }
    header("Location: students_login.php");
    exit;
}else{
    header("Location: student_dashboard.php");
    exit;
  
}

?>