<?php
session_start();
require 'config.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: students_login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$school_id = $_SESSION['school_id'];

// Human-friendly date function
function humanReadableDate($datetime) {
    $timestamp = strtotime($datetime);
    $now = time();
    $today = strtotime(date('Y-m-d', $now));
    $yesterday = strtotime('-1 day', $today);

    if (date('Y-m-d', $timestamp) === date('Y-m-d', $today)) {
        return 'Today at ' . date('g:i A', $timestamp);
    } elseif (date('Y-m-d', $timestamp) === date('Y-m-d', $yesterday)) {
        return 'Yesterday at ' . date('g:i A', $timestamp);
    } elseif ($timestamp >= strtotime('-6 days', $today)) {
        return date('l', $timestamp) . ' at ' . date('g:i A', $timestamp);
    } else {
        return date('M j, Y \a\t g:i A', $timestamp);
    }
}

// Fetch upcoming office hours for teachers in the school that are not booked yet
$query = "
    SELECT oh.id, oh.start_datetime, oh.end_datetime, t.full_name AS teacher_name
    FROM office_hours oh
    JOIN teachers t ON oh.teacher_id = t.id
    WHERE t.school_id = :school_id
    AND oh.start_datetime > datetime('now')
    AND oh.id NOT IN (SELECT office_hour_id FROM bookings)
    ORDER BY oh.start_datetime ASC
";

$stmt = $conn->prepare($query);
$stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
$result = $stmt->execute();

// Collect available slots
$available_slots = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $available_slots[] = $row;
}

// Handle booking form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['office_hour_id'])) {
    $office_hour_id = (int)$_POST['office_hour_id'];

    // Check if the slot is still available
    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE office_hour_id = :office_hour_id");
    $checkStmt->bindValue(':office_hour_id', $office_hour_id, SQLITE3_INTEGER);
    $checkResult = $checkStmt->execute()->fetchArray(SQLITE3_ASSOC);

    if ($checkResult['count'] == 0) {
        // Insert booking
        $insertStmt = $conn->prepare("INSERT INTO bookings (office_hour_id, student_id) VALUES (:office_hour_id, :student_id)");
        $insertStmt->bindValue(':office_hour_id', $office_hour_id, SQLITE3_INTEGER);
        $insertStmt->bindValue(':student_id', $student_id, SQLITE3_INTEGER);
        if ($insertStmt->execute()) {
            $message = "Booking successful!";
            // Refresh available slots
                  

            header("Refresh: 2");
        } else {
            $message = "Failed to book. Try again.";
        }
    } else {
        $message = "Sorry, this slot has already been booked.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Book Office Hours</title>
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
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Book Office Hours</h2>
              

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

  <?php $h1 = "Book office hours"; $h3= "Book time with the teacher so as to assure availability."; $img="eoffice"; include("welcome.php"); ?>

    <?php if ($message): ?>
        <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
    <?php endif; ?>

    <?php if (empty($available_slots)): ?>
    <i class="ri-cloud-off-fill text-9xl block text-center mt-20 text-gray-700 "></i>
        <p class="text-center text-teal-700 mb-20">No available office hours at the moment.</p>
    <?php else: ?>
        <form method="POST" class="p-3"action="">
            <label  class="text-gray-400 uppercase text-sm" for="office_hour_id">Select a slot:</label>
            <div  class="max-h-[50vh] overflow-y-scroll " required>
                <?php foreach ($available_slots as $slot): ?>
                <p class="my-3 border border-teal-500  p-2 outline-teal-500 flex items-center mb-5 gap-3 w-full rounded">
                    <input value="<?php echo $slot['id']; ?>" id="i<?php echo $slot['id']; ?>" name="office_hour_id" type="radio">
                      <label for="i<?php echo $slot['id']; ?>">  <?php 
                            echo htmlspecialchars($slot['teacher_name']) . 
                                ' - ' . humanReadableDate($slot['start_datetime']) . 
                                ' to ' . humanReadableDate($slot['end_datetime']);
                        ?>
                        </label>
                        </p>
                <?php endforeach; ?>
            </div>
            <button class="bg-teal-600 text-white py-1.5 px-2.5 rounded"  type="submit">Book</button>
        </form>
    <?php endif; ?>

    <p class="block underline text-center text-teal-600 text-sm"><a href="student_dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>