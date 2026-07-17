<?php
require 'config.php';  // Adjust path if needed

session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: students_login.php");
    exit;
}
$sn = $_SESSION['school_id'];
// Fetch all teachers from the database
$stmt = $conn->prepare("SELECT id, full_name FROM teachers WHERE school_id = '$sn' AND status = 'approved'");
$result = $stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
    <meta charset="UTF-8">
    <title>Ask the Teacher</title>
     <script src="time.js"></script>
    <script>
        const tracker = new PageTimeTracker();
    </script>
</head>
<body>
  
  <?php include("sidebar.php"); ?>
           <div class="md:w-3/4 md:relative md:left-1/4 md:px-8 pt-8 main-content">
            <div class="top-bar fixed top-0 bg-teal-600 left-0 max-w-screen w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl"></span>Ask the Teacher</h2>
              

                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
                
          <script>
    function activate(){
              var path = location.pathname;
              var links = document.querySelectorAll(".menu-item");
              for(i=0;i<links.length;i++){
                if(links[i].href.endsWith(path)){
                  links[i].classList.add("bg-white");
                  links[i].classList.add("text-teal-600");
                }
              }
      }
      setTimeout(()=>{
        activate();
      },500)
      function showMenu(){
        var cover =  document.querySelector(".cover")
        var btn =  document.querySelector(".top-bar h2 span")
        var sidebar =  document.querySelector(".sidebar")
        setTimeout(()=>{cover.classList.remove("hidden")},400);
        btn.classList.remove("ri-menu-2-line");
        document.querySelector(".top-bar h2 ").setAttribute("onclick","hideMenu()")
        btn.classList.add("ri-close-line")
        sidebar.classList.remove("-left-1/2")
        sidebar.classList.add("left-0")
      }
      function hideMenu(){
        var cover =  document.querySelector(".cover")
        var btn =  document.querySelector(".ri-close-line")
        var sidebar =  document.querySelector(".sidebar")

        cover.classList.add("hidden");
        btn.classList.add("ri-menu-2-line");
        document.querySelector(".top-bar h2").setAttribute("onclick","showMenu()")
        btn.classList.remove("ri-close-line")
        sidebar.classList.add("-left-1/2")
        sidebar.classList.remove("left-0")
      }
      var classes = [<?php echo $ro;?>];
  var slt = document.getElementById("classes");
  slt.innerText = classes.length
    </script>
            </div>

  <?php $h1 = "Ask the teacher"; $h3= "Get expert replies from your teachers now!"; $img="genius"; include("welcome.php"); ?>
    <form action="ask_the_teacher_submit.php" class="p-3" method="POST">
        <label class="text-gray-400 uppercase text-sm" for="teacher_id">Select Teacher:</label><br>
        <select class="border border-teal-500  p-2 outline-teal-500 mb-5 w-full rounded " name="teacher_id" id="teacher_id" required>
            <option value="">-- Select --</option>
            <?php
            while ($teacher = $result->fetchArray(SQLITE3_ASSOC)) {
                $teacher_name = htmlspecialchars($teacher['full_name']);
                echo "<option value=\"{$teacher['id']}\">{$teacher_name}</option>";
            }
            ?>
        </select><br><br>

        <label class="text-gray-400 uppercase text-sm" for="question">Your Question:</label><br>
        <textarea class="border border-teal-500  p-2 outline-teal-500 mb-5 w-full rounded " name="question" id="question" rows="5" required></textarea><br><br>

        <button class="bg-teal-600 text-white py-1.5 px-2.5 rounded" type="submit">Submit Question</button>
    </form>
    </div>
</body>
</html>