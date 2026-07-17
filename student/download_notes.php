<?php
session_start();
require 'config.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}


$school_id = $_SESSION['school_id'];
$student_id = $_SESSION['student_id'];
$class_id = $_SESSION["grade_level"];

// Fetch notes for this class
$stmt = $conn->prepare("
    SELECT *
    FROM notes 
    WHERE class_id = :class_id
    ORDER BY created_at DESC
");
$stmt->bindValue(':class_id', $class_id, SQLITE3_TEXT);
$result = $stmt->execute();
        


$notes = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $notes[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Download Notes</title>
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
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line md:hidden text-2xl"></span>Notes and Resources</h2>
              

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

  <?php $h1 = "Download Notes"; $h3= "Get educational materials for $class_id"; $img="response"; include("welcome.php"); ?>

    <?php if (empty($notes)): ?>
<i class="ri-cloud-off-fill text-9xl block text-center mt-20 text-gray-700 "></i>
        <p class="text-center text-teal-700 mb-20">No available office hours at the moment.</p>    <?php else: ?>
        <main>
        <?php foreach ($notes as $note): ?>
            <div class="border border-gray-300 rounded mx-1 my-2 p-2">
                <strong class="block flex  items-start text-2xl py-2"><?php echo htmlspecialchars($note['title']); ?>
                <span class="bg-teal-600 text-white p-0.5 text-xs ml-0.5 scale-90 -z-50 -mt-2 rounded uppercase"> <?php
                        echo pathinfo($note['path'], PATHINFO_EXTENSION);
                ?></span>
                </strong>
                <p class="ml-3 text-gray-900 mb-3">
                <?php echo $note['description']; ?></p>
               <p class="text-sm inline mr-4 text-teal-600"><?php echo hrd($note['created_at']); ?></p>
                 <a class="bg-teal-600 text-white py-1 px-3 rounded"href="../teacher/<?php echo $note['path']; ?>" download>Download</a>
            </div>
        <?php endforeach; ?>
        </main>
    <?php endif; ?>
    <p class="block underline text-center text-teal-600 text-sm"><a href="student_dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>