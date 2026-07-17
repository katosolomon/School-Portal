<?php
session_start();
require 'config.php';

if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: logout.php");exit;die("Access denied. Please log in as a school.");
}

$school_id = $_SESSION['school_id'];
$filter_class = $_GET['grade_level'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM permissions";
$stmt1 = $conn->prepare($query);
$pmts = $stmt1->execute();
// Build base query
$query = "SELECT * FROM supports WHERE school_id = :school_id AND id = :id";
$params = [':school_id' => $school_id];
$stmt = $conn->prepare($query);

    $stmt->bindValue(":id", $_GET["id"], SQLITE3_INTEGER);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, SQLITE3_TEXT);
}

$result = $stmt->execute();
?>

<!DOCTYPE html>
<html>
<head>
      <?php while ($row = $result->fetchArray(SQLITE3_ASSOC)): ?>
    <title>View Support Admin - <?php echo $row["name"]; ?></title>
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
    <style>
      .onner{
        transition: left 300ms linear;
      }
      .changed label span{
        display: inline;
      }
    </style>
</head>
<body>
  <?php include("navbar.php");?>
        <div class="p-3 mt-12 md:w-3/4 md:relative md:left-1/4 main-content">
             <div class="top-bar fixed top-0 bg-teal-600 left-0 w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Manage Support Admins</h2>
              

                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
            </div>
  
<main>
  <div class="flex items-center gap-4 ">
    <div class="w-24 h-24 aspect-square rounded-full grid place-items-center bg-teal-100 text-teal-600 text-4xl"><?php
     $d = explode(" ",$row["name"]);
     echo $d[0][0];
     if(isset($d[1])){
       echo $d[1][0];
     }
    ?></div>
    <div>
      <h2 class="font-bold my-0 py-0 text-2xl"><?php echo $row["name"]; ?></h2>
      <p class="opacity-80 -z-20 relative">
        <span class="bg-teal-500 text-sm p-1 rounded text-white opacity-100"><?php echo $row["position"]; ?></span>
        <?php echo $row["email"]; ?></p>
    </div>
  </div>
  
  <div class="m-2 rounded-xl bg-gray-50 p-2">
   <h2 class="text-gray-400 py-2 flex justify-between items-center uppercase text-sm">permissions <a id="svr" class="bg-teal-600 text-white rounded capitalize hidden py-1 px-2">Save changes</a></h2>
         <?php
         $x = explode(",",$row["permissions"]);
         while ($perm = $pmts->fetchArray(SQLITE3_ASSOC)): ?>
         <?php
            $checked = "bg-gray-300 left-1";
          if(in_array($perm["id"], $x)){
            $checked = "bg-green-400 left-1/2";
          }
         ?>
   <div class="flex justify-between px-1 py-2 border-t border-b border-white items-center " onclick="toggler(this)">
     <label class="flex items-center gap-1" for="<?php echo $perm["id"]; ?>"> <span class="w-1.5 h-1.5 rounded-full relative hidden -top-0.5 bg-teal-600"></span> <?php echo $perm["name"]; ?></label>
     <div class="w-12 p-1 box-border relative h-7 aspect-square rounded-full  bg-gray-200">
       <div class="w-5 h-5 absolute <?php echo $checked; ?> onner aspect-square rounded-full"></div>
     </div>
   </div>
<?php endwhile; ?>
  </div>
  
  <div class="m-2 rounded-xl bg-red-100 p-3">
   <h2 class="text-red-600 text-xl font-bold ">Danger zone</h2>
   <p class="text-red-600">Are you sure you want to do this. This action is irreversible</p>
<br>
  <a href="delete_support.php?id=<?php echo $row['id']; ?>" class="bg-red-600 px-2 text-sm py-1 m-0.5 rounded text-center text-white" onclick="return confirm('Delete this administrator?');">Delete</a>
  </div>
</main>
</div>

   <script>
     function toggler(x){
       
       if((document.querySelectorAll(".onner.bg-green-400").length == 1) && x.querySelector(".onner").classList.contains("bg-green-400")){
         alert("Atleast one permission is required");
         return 0
       }
       x.classList.toggle("changed");
       x.querySelector(".onner").classList.toggle("bg-green-400");
       x.querySelector(".onner").classList.toggle("bg-gray-300");
       x.querySelector(".onner").classList.toggle("left-1/2");
       x.querySelector(".onner").classList.toggle("left-1");
       var checked = document.querySelectorAll(".onner.bg-green-400");
       var list = "";
       var t = 0;
       for(i=0; i<checked.length; i++){
         var number = checked[i].parentElement.parentElement.querySelector("label").getAttribute("for");
         list += (t?",":"")+number;
         t++;
       }
      // alert(list);
      if(document.querySelector(".changed")){
        document.querySelector("#svr").style.display = "inline"
        document.querySelector("#svr").href = "permitter.php?id=<?php echo $row["id"];?>&p="+list;
      }
      else{
        document.querySelector("#svr").style.display = "none"
        
      }
     }
      
      function showMenu(){
        var cover =  document.querySelector(".cover")
        var btn =  document.querySelector(".top-bar h2 span")
        var sidebar =  document.querySelector(".sidebar")
        setTimeout(()=>{cover.classList.remove("hidden")},500);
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
<?php endwhile; ?>

</html>
