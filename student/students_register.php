<?php
session_start();
require 'config.php';

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $school_id = trim($_POST['school_id']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $grade_level = trim($_POST['grade_level']);

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check if school exists and is approved
        $stmt = $conn->prepare("SELECT * FROM schools WHERE school_id = :school_id AND status = 'active'");
        $stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
        $result = $stmt->execute();
        $school = $result->fetchArray(SQLITE3_ASSOC);

        if (!$school) {
            $error = "Invalid or unapproved School ID.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert student
            $stmt = $conn->prepare("INSERT INTO students (school_id, email, password, full_name, grade_level)
                                    VALUES (:school_id, :email, :password, :full_name, :grade_level)");
            $stmt->bindValue(':school_id', $school_id, SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
            $stmt->bindValue(':full_name', $full_name, SQLITE3_TEXT);
            $stmt->bindValue(':grade_level', $grade_level, SQLITE3_TEXT);

            if ($stmt->execute()) {
                $success = "Registration successful! <a href='students_login.php'>Login now</a>";
            } else {
                $error = "Error: Email is already in use.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../remixicon.css">
    <script src="../tw.js"></script>
</head>
<body>
    
    <form method="POST" class="p-3 md:mx-[28vw]" id="registrationForm">
        <img src="../global/ntmy.svg" class="fill-teal-600 w-1/3 mx-auto md:w-1/4 mt-6">

        <h2 class="text-3xl font-bold text-center mb-12">Student Registration</h2>
        <?php if ($error): ?><p class="text-red-600 mb-3"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p class="text-green-600 mb-3"><?php echo $success; ?></p><?php endif; ?>

        <input type="text" name="school_id" placeholder="School ID" id="schoolId" class="w-full p-2 border outline-teal-600 rounded mb-3" required>
        <p id="schoolError" class="text-red-600 mb-3 hidden"></p>
        
        <input type="text" class="w-full p-2 border outline-teal-600 rounded mb-3" name="full_name" placeholder="Full Name" required>
        <input type="email" class="w-full p-2 border outline-teal-600 rounded mb-3" name="email" placeholder="Email" required>
        <input type="password" class="w-full p-2 border outline-teal-600 rounded mb-3" name="password" placeholder="Password" minlength="6" required>
        
        <select name="grade_level" class="w-full p-2 border outline-teal-600 rounded mb-3 hidden" id="gradeSelect" required>
            <option value="">Select Class</option>
        </select>

        <button class="bg-gray-200 hover:bg-gray-300 rounded font-bold text-sm py-2 px-4" id="validateBtn" type="button">Choose class</button>
        <button class="bg-teal-600 text-white rounded font-bold text-sm py-2 px-4 opacity-50 cursor-not-allowed" id="submitBtn" type="submit" disabled>Register</button>

        <p class="text-sm mt-4 text-right">Already have an account? <a class="text-teal-600 underline" href="students_login.php">Login</a></p>
    </form>
    
    <script>
    let schoolValidated = false;

    document.getElementById('validateBtn').addEventListener('click', async function() {
        await validateSchool();
    });

    async function validateSchool() {
        const schoolId = document.getElementById("schoolId").value.trim();
        const errorElement = document.getElementById("schoolError");
        const gradeSelect = document.getElementById("gradeSelect");
        const submitBtn = document.getElementById("submitBtn");
        
        if (!schoolId) {
            errorElement.textContent = "Please enter a School ID";
            errorElement.classList.remove("hidden");
            return;
        }

        try {
            const response = await fetch("classes.php?s=" + encodeURIComponent(schoolId));
            const data = await response.text();
            
            if (data === "404") {
                errorElement.textContent = "School Does Not Exist";
                errorElement.classList.remove("hidden");
                gradeSelect.classList.add("hidden");
                schoolValidated = false;
                submitBtn.disabled = true;
                submitBtn.classList.add("opacity-50", "cursor-not-allowed");
            } else {
                // Parse the comma-separated string into an array
                // Remove quotes and split by comma
                const gradesArray = data.replace(/'/g, '').split(',').map(grade => grade.trim());
                
                if (gradesArray.length === 0) {
                    errorElement.textContent = "No classes available for this school";
                    errorElement.classList.remove("hidden");
                    return;
                }
                
                errorElement.classList.add("hidden");
                populateGrades(gradesArray);
                gradeSelect.classList.remove("hidden");
                schoolValidated = true;
                submitBtn.disabled = false;
                submitBtn.classList.remove("opacity-50", "cursor-not-allowed");
            }
        } catch (error) {
            console.error("Error:", error);
            errorElement.textContent = "Error validating school. Please try again.";
            errorElement.classList.remove("hidden");
        }
    }

    function populateGrades(grades) {
        const gradeSelect = document.getElementById("gradeSelect");
        gradeSelect.innerHTML = '<option value="">Select Class</option>';
        
        grades.forEach(grade => {
            const option = document.createElement("option");
            option.value = grade;
            option.textContent = grade;
            gradeSelect.appendChild(option);
        });
    }

    // Prevent form submission if school not validated
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        if (!schoolValidated) {
            e.preventDefault();
            alert("Please validate your School ID first by clicking Continue.");
        }
    });

    // Reset validation if school ID changes
    document.getElementById('schoolId').addEventListener('input', function() {
        if (schoolValidated) {
            schoolValidated = false;
            document.getElementById("gradeSelect").classList.add("hidden");
            document.getElementById("submitBtn").disabled = true;
            document.getElementById("submitBtn").classList.add("opacity-50", "cursor-not-allowed");
        }
    });
    </script>
</body>
</html>