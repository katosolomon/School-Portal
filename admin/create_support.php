<?php
require 'config.php';
if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: logout.php");exit;die("Access denied. Please log in as a school.");
}

$school_id = $_SESSION['school_id'];
$classes = $conn->query("SELECT * FROM permissions");
$pw = rand(10000, 99999);
$name="";
$v="hidden";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $permissions = $_POST["permissions"];
    $postion = $_POST["position"];
    
     $stmt = $conn->prepare("SELECT * FROM supports WHERE email = :email LIMIT 1");
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $result = $stmt->execute();

        $school = $result->fetchArray(SQLITE3_ASSOC);

        if ($school) {
          $message = "Support Administrator with this email (<u class='text-red-500'>$email</u>) already exists";
          echo "  <link rel='stylesheet'href='../remixicon.css'>
   <meta name='viewport' content='width=device-width, initial-scale=1.0'>
     <script src='../tw.js'></script>
  <div class='fixed h-full flex justify-center items-center w-full inset-0'>
    <div class='bg-white rounded-lg flex flex-col justify-center items-center gap-6 text-center  w-5/6 p-3'>
      <div><i class='ri-close-circle-fill text-red-500 text-6xl '></i>
      <h2 class='text-3xl font-bold'>Failed</h2></div>
      
     <div> <p>$message</p>
      </div>
      <button class='bg-teal-600 text-white py-1.5 px-2.5 rounded' onclick='history.back()'>Try Again</button>
    </div>
  </div>
";
          exit;
        }
    $stmt = $conn->prepare("
        INSERT INTO supports (school_id, name, email, permissions, position, password)
        VALUES (:school_id, :name, :email, :permissions, :post, :password)
    ");

    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':post', $postion, SQLITE3_TEXT);
    $stmt->bindValue(':permissions', $permissions, SQLITE3_TEXT);
    $stmt->bindValue(':password', password_hash($pw,PASSWORD_DEFAULT), SQLITE3_TEXT);
    $stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);


    if ($stmt->execute()) {
        $message = "Done";
        $v = "block";
    } else {
        $message = "Failed to add support admin.";
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Create a support staff</title>
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
</head>
<body>
 <div class="sidebar fixed top-0 w-1/2 bg-teal-800 h-screen md:w-1/4 md:left-0 -left-1/2">
          <div onclick="hideMenu()" class="cover hidden md:hidden bg-black/50 fixed top-0 right-0 w-1/2 h-screen"></div>
            <div class="sidebar-header border-b border-gray-300 flex flex-col justify-center text-center text-white items-center w-full gap-0.5">
              <img src="<?php
               $q = $conn->prepare("SELECT logo_url FROM schools WHERE school_id = :school_id");
$q->bindValue(":school_id",$_SESSION["school_id"],SQLITE3_TEXT);
$lg = $q->execute();
$lg = $lg->fetchArray(SQLITE3_ASSOC);
$logo_url = $lg["logo_url"];
               if(strlen($logo_url)>5){
                 echo($logo_url);
               }else{
                 echo( "../default.png");
               }
               ?>" class="bg-white object-cover object-center rounded-2xl aspect-square mt-16 w-1/2"/>
                <h3 class="font-bold "><?php echo htmlspecialchars($_SESSION['school_name']); ?></h3>
                <p class="opacity-80 mb-3 text-sm">School ID: <?php echo htmlspecialchars($_SESSION['school_id']); ?></p>
            </div>
            <nav class="flex pt-4 text-white flex-col gap-3 px-2 ">
                <a href="admin_dashboard.php" class="menu-item rounded flex items-center"><span class="ri-dashboard-fill text-2xl mr-1"></span>Dashboard</a>
                <a href="view_students.php" class="menu-item rounded flex items-center"><span class="ri-user-fill text-2xl mr-1"></span>All Students</a>
                <a href="view_teachers.php" class="menu-item rounded flex items-center"><span class="ri-user-star-fill text-2xl mr-1"></span>Teachers</a>
                <a href="suggestions.php" class="menu-item rounded flex items-center"><span class="ri-login-box-fill text-2xl mr-1"></span>Suggestion Box</a>
                <a href="info_center.php" class="menu-item rounded flex items-center"><span class="ri-information-fill text-2xl mr-1"></span>Info center</a>
                <a href="send_notification.php" class="menu-item rounded flex items-center"><span class="ri-notification-3-fill text-2xl mr-1"></span>Notifications</a>
                <a href="settings.php" class="menu-item rounded flex items-center"><span class="ri-settings-fill text-2xl mr-1"></span>Settings</a>
               <a href="create_timetable.php" class="menu-item rounded flex items-center"><span class="ri-calendar-schedule-fill text-2xl mr-1"></span>Timetable</a>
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
            </script>
            </nav>
        </div>
        <div class="md:p-3 md:mt-9 md:w-3/4 md:relative md:left-1/4 p-3 mt-12 main-content">             <div class="top-bar fixed top-0 bg-teal-600 left-0 w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Add A Support Admin</h2>
              

                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
            </div>
  <h2 class=" relative -z-20 text-2xl pl-20 py-10 font-bold"><img src="../global/dd2.png" class="-top-1 -left-8 w-2/5  md:w-2/12 md:top-3 object-cover absolute object-center z-10">Create a Support Administrator</h2>

    <?php if ($message) echo "<p class='bg-green-100 border border-green-500 p-2  rounded text-green-500' id='message'><strong>$message</strong></p>"; ?>
<script>
  var x= document.getElementById("message");setTimeout(()=>{x.style.display='none'},3500)
</script>


    <form method="POST" class="real mt-9">
        <label class="text-gray-400 uppercase block text-sm">Name</label>
        <input name="name" type="text" required class="border border-teal-300 outline-teal-500 bg-teal-50 mx-2 rounded block  p-1.5 w-11/12"><br/>
        <label class="text-gray-400 uppercase block text-sm">Email</label>
        <input name="email" type="email" required class="border border-teal-300 outline-teal-500 bg-teal-50 mx-2 rounded block  p-1.5 w-11/12"><br/>
        
        <label class="text-gray-400 uppercase block text-sm">Position</label>
        <input name="position" type="text" required class="border border-teal-300 outline-teal-500 bg-teal-50 mx-2 rounded block  p-1.5 w-11/12"><br/>
        
        <label class="text-gray-400 uppercase block text-sm">Permissions</label>
          <select class="border border-teal-300 outline-teal-500 bg-teal-50 mx-2 rounded  p-1.5 w-11/12" multiple onchange="toggleRecipient(this)">
            <?php while($ro = $classes->fetchArray(SQLITE3_ASSOC)){
              $id = $ro["id"];
              $tct = $ro["name"];
          echo "<option value='$id'>$tct</option>";
            } ?>
        </select>
        <marquee loop class="flex items-center selected"></marquee>
        <input class="permission-input" type="hidden" name="permissions" >
        <br/>
        <br/>
        
        <button type="submit" class="bg-teal-600 text-white py-1.5 px-2.5 rounded">Create Admin</button>
    </form>
    <br><br><br>
    <a href="admin_dashboard.php" class="block underline text-center text-teal-600 text-sm">Back to dashboard</a>
    </div>
    
      <div class="fixed <?php echo $v;?> h-full flex justify-center items-center w-full bg-black/60 inset-0">
    <div class="bg-white rounded-lg flex flex-col justify-center items-center gap-6 text-center  w-5/6 p-3">
      <div><i class="ri-verified-badge-fill text-teal-500 text-6xl "></i>
      <h2 class="text-3xl font-bold"><?php echo $name?> added to Support Administrators</h2></div>
      
     <div> <p>This is their temporary password to log in. It should be changed immediately on logging in.</p>
      <input readonly min="1" value="<?php echo $pw?>" class="p-1 rounded bg-teal-100 border border-teal-500 w-1/2 text-center opacity-50 text-5xl font-extrabold"></div>
      <button class="bg-teal-600 text-white py-1.5 px-2.5 rounded" onclick="this.parentElement.parentElement.style.display = 'none'">Done</button>
    </div>
  </div>

       <script>
      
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

    <script>
      var fr = document.querySelector("form.real")
      fr.addEventListener("submit",(e)=>{
        e.preventDefault()
        if(document.querySelector("select").selectedOptions.length<1){
          alert("Atleast one permission should be granted!")
        }else{
          fr.submit()
        }
      
      })
    function toggleRecipient(type) {
      const selectedOptions = type.selectedOptions;
      let selected = "";
      let selectedPers = "";
      var i = true;
      Object.keys(selectedOptions).map((op)=>{
        selected += (i?"":",")+selectedOptions[op].value
        var dot = `<i class="text-teal-600  ri-key-fill pr-1 rotate-45 pl-3.5"></i>`;
        selectedPers += dot+selectedOptions[op].innerText
        i = false;
      })
    document.querySelector(".permission-input").value = selected
    document.querySelector("marquee").innerHTML = selectedPers
    }
  
    </script>
</body>
</html>