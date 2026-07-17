<?php
session_start();
require 'config.php';

$school_id = $_SESSION['school_id'];
$filter_class = $_GET['grade_level'] ?? '';
$search = $_GET['search'] ?? '';

// Build base query
$query = "SELECT * FROM supports WHERE school_id = :school_id";
$params = [':school_id' => $school_id];

if ($search !== '') {
    $query .= " AND (name LIKE :search OR email LIKE :search OR position LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY name";
$stmt = $conn->prepare($query);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, SQLITE3_TEXT);
}

$result = $stmt->execute();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Support Admins</title>
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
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
  
<?php if (isset($_GET['msg'])): ?>
    <p class="bg-green-100 border border-green-500 p-2  rounded text-green-500" id="message">
        <?php 
            if ($_GET['msg'] == 'deleted') echo "Admin deleted successfully.";
            elseif ($_GET['msg'] == 'approve') echo "Teacher approval status changed successfully.";
        ?>
    </p>
<?php endif; ?>
<script>
  var x= document.getElementById("message");setTimeout(()=>{x.style.display='none'},3500)
</script>
                  <?php $m = "Supports";$v = "Supportive administrators to keep this moving";  $img = "meeting";include("header.php");?>

<form method="GET" class="grid my-2 gap-0.5 grid-cols-8 md:grid-cols-10 grid-rows-1 w-full">
    <input type="text" class="col-span-7 md:col-span-9 outline-0 border rounded bg-white placeholder:text-teal-900/50 border-teal-600" name="search" placeholder="Search name, position or email" value="<?php echo htmlspecialchars($search); ?>">
    <button class="col-span-1 bg-teal-600 text-white aspect-square md:aspect-video rounded ri-search-2-line" type="submit"></button>
</form>
<style>
table{
  border-collapse: all;
  border-radius: 9px;
}
  th,td{
    border: solid 1px #999;
    overflow: scroll; 
    padding: 3px;
  }
  th{
    font-weight: semibold;
    text-align: left;
    padding: 3px;
  }
</style>
<a class="my-2 underline text-teal-500" href="create_support.php">Create A Support Admin</a>
<table class="w-full border border-collapse">
    <tr class="border bg-teal-500 text-white ">
        <th>Bio Data</th>
        <th>Position</th>
        <th>Details</th>
    </tr>
    <?php while ($row = $result->fetchArray(SQLITE3_ASSOC)): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['name']); ?>
            <p class="text-sm opacity-50"><?php echo htmlspecialchars($row['email']); ?></p></td>
            <td><?php echo htmlspecialchars($row['position']); ?></td>
            
            <td>
              <?php
                $aPermissions = explode(",",$row['permissions']);
                echo ("Permissions: ".count($aPermissions));
              ?>
              
                <a href="view_support.php?id=<?php echo $row['id']; ?>" class="bg-gray-100 px-2 block text-sm py-1 m-0.5 rounded text-center">More Info</a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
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

</body>
</html>
