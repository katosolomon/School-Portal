<?php
require 'config.php';
if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
$school_id = $_SESSION['school_id'];

$query = "
    SELECT name
    FROM logs
    WHERE school_id = :school_id
    ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
$result = $stmt->execute();

$suggestionsoo = [];
$sz = 0;
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $suggestionsoo[] = $row;
}
$extras = "";
$tr = "";
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["admin"])){
  $tr = $_POST["admin"];
  if($tr != "all"){
  $extras = " AND name = '$tr' ";
}
}

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete"])){
  $idb = $_POST['id'];
$nmq = ($idb == "all")?"":"AND name = :id";
  echo $nmq;
$dquery = "
    DELETE
    FROM logs
    WHERE school_id = :school_id $nmq
    ";

$stmt = $conn->prepare($dquery);
$stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
if($idb != "all"){
$stmt->bindValue(':id', $_POST['id'], SQLITE3_TEXT);}
$result = $stmt->execute();
}


// Fetch Suggestions for this class
$query = "
    SELECT *
    FROM logs
    WHERE school_id = :school_id $extras
    ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
$result = $stmt->execute();

$suggestions = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $suggestions[] = $row;
        $sz = $sz +1;

}
?>

<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
    <title>Suggestions</title>
</head>
<body>
  <?php include("navbar.php");?>
        <div class="p-3 mt-12 md:w-3/4 md:relative md:left-1/4 md:px-12 main-content">
            <div class="top-bar fixed top-0 bg-teal-600 left-0 w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Support Admin Logs</h2>
              

                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
            </div>

  <?php $m = "Support Admin Log";$v = "Track what your Support Admins are up to more efficiently"; $img = "eoffice"; include("header.php");?>
  

    <?php if (empty($suggestions)): ?>
        <p class="text-center my-20 text-gray-600"> <span class="block text-8xl text-teal-600 ri-cloud-off-fill"></span>No logs yet.</p>
        <br>
        <br>
    <?php else: ?>
     <div class="py-0.5 flex justify-between items-center border-b my-4 border-gray-200">
           <form method="POST">
             <select onchange="this.parentElement.submit()" name="admin" class="text-sm border-0 text-teal-500 bg-transparent outline-0 w-auto">
               <option value="all">From All Support Admins</option>
        <?php
        $names = [];
        foreach ($suggestionsoo as $suggestion){
          if(!in_array($suggestion['name'],$names)){
          $names[]  = $suggestion['name'];
        }
        }
        foreach ($names as $name):
        ?>
        
              <option <?php echo ($name == $tr) ? "selected":"";?> value="<?php
              
              echo nl2br(htmlspecialchars($name)); ?>"><?php echo nl2br(htmlspecialchars($name)); ?></option>
                      <?php endforeach; ?>

             </select>
           </form>
           <form class="text-red-600 text-sm" method="POST">
             <span class="ri-close-circle-line"></span>
             <input name="id" value="<?php echo strlen($tr)<1?"all":$tr;?>" class="hidden">
             <button type="submit" name="delete" onclick="confirm('This will delete all logs for <?php echo $tr == 'all'?'all support admins':$tr;?>')">
               Clear logs (<?php echo $sz;?>)
             </button>
           </form>
  </div>
        <?php foreach ($suggestions as $suggestion): ?>

            <div class="w-full md:w-10/12 md:mx-auto  p-2 border border-teal-500 my-2 rounded-lg shadow">
                <p>
                <b class="font-semibold"><?php echo nl2br(htmlspecialchars($suggestion['name'])); ?> </b>
                  <?php echo nl2br(htmlspecialchars($suggestion['message'])); ?>
                  </p>
                <small class="text-sm text-teal-600">At <?php echo $suggestion['created_at']; ?></small>
            </div>
    
        <?php endforeach; ?>
    <?php endif; ?>

    <p class="text-center text-teal-600"><a href="admin_dashboard.php" class="underline">Back to Dashboard</a></p>
    
    </div>
    
    <script>
      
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
      
    </script>
</body>
</html>