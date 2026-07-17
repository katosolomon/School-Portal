<?php
session_start();

if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';
$schoolid = $_SESSION["school_id"];

$sts = $conn->prepare("SELECT COUNT(*) as count FROM students WHERE school_id = :si");
$sts->bindValue(":si",$schoolid,SQLITE3_TEXT);
$result = $sts->execute();
$result = $result->fetchArray(SQLITE3_ASSOC);
$students  = $result["count"];

$sts = $conn->prepare("SELECT COUNT(*) as count FROM teachers WHERE school_id = :si");
$sts->bindValue(":si", $schoolid,SQLITE3_TEXT);
$result = $sts->execute();
$result = $result->fetchArray(SQLITE3_ASSOC);
$teachers  = $result["count"];

$stsr = $conn->prepare("SELECT COUNT(*) as count FROM supports WHERE school_id = :si");
$stsr->bindValue(":si", $schoolid,SQLITE3_TEXT);
$resultr = $stsr->execute();
$resultr = $resultr->fetchArray(SQLITE3_ASSOC);
$supports  = $resultr["count"];

$classes = $conn->query("SELECT classes FROM schools WHERE school_id = '$schoolid'");
$ro = $classes->fetchArray(SQLITE3_ASSOC);
$ro = $ro["classes"];

// Get student distribution per class
$classQuery = $conn->prepare("SELECT grade_level, COUNT(*) as count FROM students WHERE school_id = :si GROUP BY grade_level ORDER BY grade_level");
$classQuery->bindValue(":si", $schoolid, SQLITE3_TEXT);
$classResult = $classQuery->execute();

$classLabels = [];
$classData = [];
while ($row = $classResult->fetchArray(SQLITE3_ASSOC)) {
    $classLabels[] = $row['grade_level'];
    $classData[] = $row['count'];
}

// Get info posts over time (last 30 days)
$thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
$postsQuery = $conn->prepare("SELECT DATE(created_at) as post_date, COUNT(*) as count FROM info_posts WHERE school_id = :si AND DATE(created_at) >= :date GROUP BY DATE(created_at) ORDER BY post_date");
$postsQuery->bindValue(":si", $schoolid, SQLITE3_TEXT);
$postsQuery->bindValue(":date", $thirtyDaysAgo, SQLITE3_TEXT);
$postsResult = $postsQuery->execute();

$postDates = [];
$postCounts = [];
while ($row = $postsResult->fetchArray(SQLITE3_ASSOC)) {
    $postDates[] = $row['post_date'];
    $postCounts[] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard p-3">
        <?php include("navbar.php");?>
        <div class="md:p-3 md:w-3/4 md:relative md:left-1/4 p-2 -mt-9 main-content">
            <div class="top-bar fixed top-0 bg-teal-600 left-0 w-full flex px-2 items-center justify-between text-white py-2 text-lg">
                <h2 onclick="showMenu()" class="font-bold gap-1 flex items-center"><span class="ri-menu-2-line text-2xl md:hidden"></span>Dashboard</h2>
                <form action="logout.php" method="POST" style="display: inline;">
                    <button type="submit" class="logout-btn text-sm bg-white text-teal-600 font-bold rounded py-1 px-2 ">Logout</button>
                </form>
            </div>

            
              <?php $h1 = "Welcome, ".$_SESSION['school_name']; $h3= "Here's your overview for today"; $img="dataworks"; include("welcome.php"); ?>

            
            <style>
              .stat-card{
                transition: all 400ms ease-in-out;
                cursor: pointer;
              }
              .stat-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 20px rgba(0,0,0,0.1);
              }
              .stat-card:hover h3,
              .stat-card:hover p{
                color: white;
              }
              .sidebar{
                transition: left 400ms ease-in-out;
              }
              @keyframes fadeInUp {
                from {
                  opacity: 0;
                  transform: translateY(20px);
                }
                to {
                  opacity: 1;
                  transform: translateY(0);
                }
              }
              .stat-card {
                animation: fadeInUp 0.3s ease-out forwards;
                z-index: -1;
              }
              .stat-card:nth-child(1) { animation-delay: 0.1s; }
              .stat-card:nth-child(2) { animation-delay: 0.2s; }
              .stat-card:nth-child(3) { animation-delay: 0.3s; }
              .stat-card:nth-child(4) { animation-delay: 0.4s; }
            </style>
            
            <h2 class="font-bold pt-6 text-xl ">Insights</h2>
            <div class="pb-5 gap-1.5 grid grid-cols-2 grid-rows-2 md:grid-rows-1 md:grid-cols-4">
                <div class="stat-card rounded border-2 border-teal-600 hover:bg-teal-600 shadow py-4 px-2" onclick="window.location.href='view_teachers.php'">
                    <h3 class="text-center text-xs text-gray-800 uppercase">Total Teachers</h3>
                    <p class="text-teal-600 text-center text-4xl font-bold transition transition-all transition-400" id="teacherCount">0</p>
                </div>
                
                <div class="stat-card rounded border-2 border-teal-600 hover:bg-teal-600 shadow py-4 px-2" onclick="window.location.href='view_students.php'">
                    <h3 class="text-center text-xs text-gray-800 uppercase">Total Students</h3>
                    <p class="text-teal-600 text-center text-4xl font-bold transition transition-all transition-400" id="studentCount">0</p>
                </div>
                
                <div class="stat-card rounded border-2 border-teal-600 hover:bg-teal-600 shadow py-4 px-2" onclick="window.location.href='settings.php'">
                    <h3 class="text-center text-xs text-gray-800 uppercase">Total Classes</h3>
                    <p class="text-teal-600 text-center text-4xl font-bold transition transition-all transition-400" id="classes">0</p>
                </div>
                
                <div class="stat-card rounded border-2 border-teal-600 hover:bg-teal-600 shadow py-4 px-2" onclick="window.location.href='supports.php'">
                    <h3 class="text-center text-xs text-gray-800 uppercase">Support Administrators</h3>
                    <p class="text-teal-600 text-center text-4xl font-bold transition transition-all transition-400" id="supportCount">0</p>
                </div>
            </div>

            <!-- Data Visualization Charts -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white p-4 rounded-lg shadow-lg border-2 border-teal-600">
                    <h3 class="text-lg font-bold mb-4 text-gray-800">Students per Class</h3>
                    <canvas id="classChart"></canvas>
                </div>
                
            </div>
        </div>
    </div>
    
    <script>
        function showMenu(){
            var cover = document.querySelector(".cover")
            var btn = document.querySelector(".top-bar h2 span")
            var sidebar = document.querySelector(".sidebar")
            setTimeout(()=>{cover.classList.remove("hidden")},400);
            btn.classList.remove("ri-menu-2-line");
            document.querySelector(".top-bar h2 ").setAttribute("onclick","hideMenu()")
            btn.classList.add("ri-close-line")
            sidebar.classList.remove("-left-1/2")
            sidebar.classList.add("left-0")
        }
        
        function hideMenu(){
            var cover = document.querySelector(".cover")
            var btn = document.querySelector(".ri-close-line")
            var sidebar = document.querySelector(".sidebar")
            cover.classList.add("hidden");
            btn.classList.add("ri-menu-2-line");
            document.querySelector(".top-bar h2").setAttribute("onclick","showMenu()")
            btn.classList.remove("ri-close-line")
            sidebar.classList.add("-left-1/2")
            sidebar.classList.remove("left-0")
        }

        // Data from PHP
        const teachers = <?php echo $teachers; ?>;
        const students = <?php echo $students; ?>;
        const supports = <?php echo $supports; ?>;
        const classes = [<?php echo $ro; ?>];
        const classCount = classes.length;

        // Class distribution data
        const classLabels = <?php echo json_encode($classLabels); ?>;
        const classData = <?php echo json_encode($classData); ?>;

        // Posts over time data
        const postDates = <?php echo json_encode($postDates); ?>;
        const postCounts = <?php echo json_encode($postCounts); ?>;

        // Animate numbers
        function animateValue(element, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                element.textContent = Math.floor(progress * (end - start) + start);
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        // Initialize animations
        window.addEventListener('load', () => {
            animateValue(document.getElementById('teacherCount'), 0, teachers, 1000);
            animateValue(document.getElementById('studentCount'), 0, students, 1000);
            animateValue(document.getElementById('classes'), 0, classCount, 1000);
            animateValue(document.getElementById('supportCount'), 0, supports, 1000);
        });

        // Students per Class Chart (Bar Chart)
        const classCtx = document.getElementById('classChart').getContext('2d');
        const classChart = new Chart(classCtx, {
            type: 'bar',
            data: {
                labels: classLabels,
                datasets: [{
                    label: 'Number of Students',
                    data: classData,
                    backgroundColor: '#14b8a6',
                    borderColor: '#0d9488',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Info Posts Line Chart
        const lineCtx = document.getElementById('lineChart').getContext('2d');
        const lineChart = new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: postDates,
                datasets: [{
                    label: 'Posts',
                    data: postCounts,
                    backgroundColor: 'rgba(20, 184, 166, 0.2)',
                    borderColor: '#0d9488',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#0d9488',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html>