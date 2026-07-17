<?php
session_start();
require('config.php');

if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: logout.php");exit;die("Access denied. Please log in as a school.");
}

$school_id = $_SESSION['school_id'];
$filter_class = $_GET['grade_level'] ?? '';
$search = $_GET['search'] ?? '';

// Build base query
$query = "SELECT * FROM students WHERE school_id = :school_id";
$params = [':school_id' => $school_id];

if ($filter_class !== '') {
    $query .= " AND grade_level = :grade_level";
    $params[':grade_level'] = $filter_class;
}

if ($search !== '') {
    $query .= " AND (full_name LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY grade_level, full_name";
$stmt = $conn->prepare($query);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, SQLITE3_TEXT);
}

$result = $stmt->execute();


$classes = $conn->query("SELECT classes FROM schools WHERE school_id = '$school_id'");
$ro = $classes->fetchArray(SQLITE3_ASSOC);
$ro = $ro["classes"];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Students</title>
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
</head>
<body>
  <?php include("navbar.php");?>
        <div class="md:p-3 md:w-3/4 md:relative md:left-1/4 p-3 mt-12 main-content">
            <div class="top-bar fixed top-0 bg-teal-600 left-0 w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Manage Students</h2>
              

                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
            </div>
  
<?php if (isset($_GET['msg'])): ?>
    <p class="bg-green-100 border border-green-500 p-2  rounded text-green-500" id="message">
        <?php 
            if ($_GET['msg'] == 'deleted') echo "Student deleted successfully.";
            elseif ($_GET['msg'] == 'updated') echo "Student updated successfully.";
        ?>
    </p>
<?php endif; ?>
<script>
  var x= document.getElementById("message");setTimeout(()=>{x.style.display='none'},3500)
</script>
  <?php $m = "Students"; $img = "friends"; $v = "Students at this school";include("header.php");?>



<form method="GET" class="grid my-2 md:gap-2 gap-0.5 grid-cols-12 grid-rows-1 w-full">
    <select id="cl" name="grade_level" class="col-span-4 bg-white rounded border-teal-500 border ">
        <option value="">All Classes</option>
    </select>
    <input type="text" name="search" placeholder="Search name or email" value="<?php echo htmlspecialchars($search); ?>" class="col-span-7 outline-0 border rounded bg-white placeholder:text-teal-900/50 border-teal-600">
    <button type="submit" class="col-span-1 bg-teal-600 text-white aspect-square md:aspect-video rounded ri-search-2-line"></button>
</form>

<style>
table{
  border-collapse: all;
  border-radius: 9px;
}
  th,td{
    border: solid 1px #999;
    overflow: scroll; 
  }
  th{
    font-weight: semibold;
    text-align: left;
    padding: 3px;
  }
  
</style>
<table class="w-full border border-collapse">
    <tr class="border bg-teal-500 text-white ">
        <th>Full Name</th>
        <th>Email</th>
        <th>Class</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = $result->fetchArray(SQLITE3_ASSOC)): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['grade_level']); ?></td>
            <td>
                <a href="edit_student.php?id=<?php echo $row['id']; ?>" class="bg-green-600 px-2 block text-sm py-1 m-0.5 rounded text-center text-white">Edit/More info</a>
                <a href="delete_student.php?id=<?php echo $row['id']; ?>" class="button delete bg-red-700 text-sm px-2 py-1 mx-0.5 text-center box-border block rounded text-white" onclick="return confirm('Delete this student?');">Delete</a>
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
<script>
  var classes = [<?php echo $ro;?>];
  var active = '<?php echo $filter_class;?>';
  var slt = document.getElementById("cl");
  for(i = 0; i< classes.length; i++){
    slt.innerHTML += `<option ${active==classes[i]?"selected":""} value="${classes[i]}">${classes[i]}</option>`;
  
  }
  </script>
</body>
</html>