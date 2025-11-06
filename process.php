<?php
// Database configuration for InfinityFree
// Replace these with your actual InfinityFree database credentials
$servername = "sql102.infinityfree.com";  // Your InfinityFree MySQL hostname
$username = "if0_40346406";               // Your InfinityFree MySQL username
$password = "b1P9vhBoh4tpWzx";               // Your InfinityFree MySQL password
$dbname = "if0_40346406_shivani_table";           // Your InfinityFree database name
// Set header for JSON response
header('Content-Type: application/json');

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize and validate input
    $fullName = trim($_POST['fullName']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $course = $_POST['course'];
    $address = trim($_POST['address']);
    $terms = isset($_POST['terms']) ? 1 : 0;
    
    // Validation
    $errors = [];
    
    // Validate name
    if (strlen($fullName) < 3) {
        $errors[] = "Name must be at least 3 characters long";
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Validate phone
    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        $errors[] = "Phone number must be exactly 10 digits";
    }
    
    // Validate date of birth
    if (empty($dob)) {
        $errors[] = "Date of birth is required";
    }
    
    // Validate gender
    if (!in_array($gender, ['Male', 'Female', 'Other'])) {
        $errors[] = "Invalid gender selection";
    }
    
    // Validate course
    $validCourses = ['Computer Science', 'Information Technology', 'Electronics', 'Mechanical', 'Civil'];
    if (!in_array($course, $validCourses)) {
        $errors[] = "Invalid course selection";
    }
    
    // Validate address
    if (strlen($address) < 10) {
        $errors[] = "Address must be at least 10 characters long";
    }
    
    // Validate terms
    if ($terms != 1) {
        $errors[] = "You must agree to the terms and conditions";
    }
    
    // If there are validation errors
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => implode(", ", $errors)
        ]);
        $conn->close();
        exit();
    }
    
    // Check if email already exists
    $checkEmail = $conn->prepare("SELECT id FROM students WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $checkEmail->store_result();
    
    if ($checkEmail->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already registered'
        ]);
        $checkEmail->close();
        $conn->close();
        exit();
    }
    $checkEmail->close();
    
    // Prepare and bind
    $stmt = $conn->prepare("INSERT INTO students (full_name, email, phone, date_of_birth, gender, course, address, terms_accepted) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssi", $fullName, $email, $phone, $dob, $gender, $course, $address, $terms);
    
    // Execute the statement
    if ($stmt->execute()) {
        $student_id = $stmt->insert_id;
        $stmt->close();
        
        // Fetch the newly inserted student data
        $fetchStmt = $conn->prepare("SELECT id, full_name, email, phone, date_of_birth, gender, course, address, registration_date FROM students WHERE id = ?");
        $fetchStmt->bind_param("i", $student_id);
        $fetchStmt->execute();
        $result = $fetchStmt->get_result();
        $studentData = $result->fetch_assoc();
        $fetchStmt->close();
        
        // Format the date for better display
        if ($studentData) {
            $studentData['registration_date'] = date('F j, Y g:i A', strtotime($studentData['registration_date']));
            $studentData['date_of_birth'] = date('F j, Y', strtotime($studentData['date_of_birth']));
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! Your student ID is: ' . $student_id,
            'student_data' => $studentData
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $stmt->error
        ]);
        $stmt->close();
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>