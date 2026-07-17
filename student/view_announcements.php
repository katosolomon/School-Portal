<?php
require 'config.php';

// Make sure the student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$student_class = $_SESSION['grade_level'];

// Fetch class ID based on name and school
$stmt = $conn->prepare("SELECT grade_level FROM students WHERE id = :student_id");
$stmt->bindValue(':student_id', $_SESSION['student_id'], SQLITE3_TEXT);
$class_result = $stmt->execute();
$class_data = $class_result->fetchArray(SQLITE3_ASSOC);

if (!$class_data) {
    die("Your class is not set up yet. Contact your school admin.");
}

$class_id = $class_data['grade_level'];

// Fetch announcements for that class
$stmt = $conn->prepare("
    SELECT a.title, a.content, a.created_at, t.full_name AS teacher_name
    FROM announcements a
    JOIN teachers t ON a.teacher_id = t.id
    WHERE a.class_id = :class_id
    ORDER BY a.created_at DESC
");
$stmt->bindValue(':class_id', $class_id, SQLITE3_TEXT);
$result = $stmt->execute();

$announcements = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $announcements[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Class Announcements</title>
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
     <script src="time.js"></script>
    <script>
        const tracker = new PageTimeTracker();
    </script>
</head>
<body>
  <?php include("sidebar.php"); ?>
           <div class="md:w-3/4 md:relative md:left-1/4 md:px-8 pt-8 main-content">
            <div class="top-bar fixed top-0 bg-teal-600 left-0 max-w-screen w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Announcements</h2>
              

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

  <?php $h1 = "Announcements"; $h3= "Announcements from your teachers"; $img="notification"; include("welcome.php"); ?>

    <?php if (empty($announcements)): ?>
    <div class="w-full flex flex-col justify-center items-center gap-4 h-2/4">
       <i class="text-9xl text-gray-400 ri-cloud-off-fill"></i>
        <p class="text-center text-teal-600">No announcements available yet.</p>
    </div>
    <?php else: ?>
        <?php foreach ($announcements as $a): ?>
            <div class="rounded-lg p-2 m-3" style="border:1px solid #ccc; padding:10px; margin-bottom:15px;">
                <h3 class="text-2xl font-bold"><?php echo htmlspecialchars($a['title']); ?></h3>
                <p><?php echo nl2br(htmlspecialchars($a['content'])); ?></p>
                <small class="block text-teal-700 mt-5">Posted by <?php echo htmlspecialchars($a['teacher_name']); ?> • <?php echo hrd($a['created_at']); ?></small>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <p class="underline text-center text-teal-600"><a href="student_dashboard.php">Back to Dashboard</a></p>
    

</div>
</body>
</html>