<?php
require 'config.php';
if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
  if(isset($_GET["signup"])){
    header("Location: signup.html");
    exit;
  }
    header("Location: login.php");
    exit;
}else{
    header("Location: admin_dashboard.php");
    exit;
  
}

?>