<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clutchflow_db');

// Create database connection
function getDBConnection() {
    // Check if constants are defined, if not define them
    if (!defined('DB_HOST')) {
        define('DB_HOST', 'localhost');
        define('DB_USER', 'root');
        define('DB_PASS', '');
        define('DB_NAME', 'clutchflow_db');
    }
    
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Create database and table if they don't exist
function initializeDatabase() {
    // Check if constants are defined
    if (!defined('DB_HOST')) {
        define('DB_HOST', 'localhost');
        define('DB_USER', 'root');
        define('DB_PASS', '');
        define('DB_NAME', 'clutchflow_db');
    }
    
    // First, connect without database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        // If connection fails, try to continue anyway (database might already exist)
        return;
    }
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    $conn->query($sql);
    
    $conn->close();
    
    // Now connect to the database
    $conn = getDBConnection();
    
    // Create users table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $conn->query($sql);
    
    // Create driving_schools table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS driving_schools (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        address TEXT,
        phone VARCHAR(20),
        email VARCHAR(100),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active (is_active)
    )";
    
    $conn->query($sql);
    
    // Ensure only RC Driving School exists
    // Check if RC Driving School exists
    $rc_check = $conn->query("SELECT id FROM driving_schools WHERE name = 'RC Driving School' LIMIT 1");
    
    if ($rc_check && $rc_check->num_rows > 0) {
        // RC Driving School exists - update it
        $rc_row = $rc_check->fetch_assoc();
        $rc_id = $rc_row['id'];
        $stmt = $conn->prepare("UPDATE driving_schools SET address = ?, phone = ?, email = ?, is_active = 1 WHERE id = ?");
        $address = 'Governors Drive Piela- Sampaloc III, Dasmariñas';
        $phone = '+63 912 345 6789';
        $email = 'info@rcdriving.com';
        $stmt->bind_param("sssi", $address, $phone, $email, $rc_id);
        $stmt->execute();
        $stmt->close();
        
        // Deactivate all other schools
        $conn->query("UPDATE driving_schools SET is_active = 0 WHERE name != 'RC Driving School'");
    } else {
        // RC Driving School doesn't exist - create it
        // First, deactivate all existing schools
        $conn->query("UPDATE driving_schools SET is_active = 0");
        
        // Insert RC Driving School
        $stmt = $conn->prepare("INSERT INTO driving_schools (name, address, phone, email, is_active) VALUES (?, ?, ?, ?, 1)");
        $name = 'RC Driving School';
        $address = 'Governors Drive Piela- Sampaloc III, Dasmariñas';
        $phone = '+63 912 345 6789';
        $email = 'info@rcdriving.com';
        $stmt->bind_param("ssss", $name, $address, $phone, $email);
        $stmt->execute();
        $stmt->close();
    }
    
    // Create courses table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS courses (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        driving_school_id INT(11) NOT NULL,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) DEFAULT 0.00,
        image VARCHAR(255),
        session_hours VARCHAR(50),
        instructor_name VARCHAR(100),
        instructor_image VARCHAR(255),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_driving_school (driving_school_id),
        INDEX idx_active (is_active)
    )";
    
    $conn->query($sql);
    
    // Check if driving_school_id column exists, if not add it
    $col_check = $conn->query("SHOW COLUMNS FROM courses LIKE 'driving_school_id'");
    if ($col_check->num_rows == 0) {
        // Add driving_school_id column if it doesn't exist
        // First, get the first driving school ID as default
        $default_school = $conn->query("SELECT id FROM driving_schools LIMIT 1");
        $default_school_id = 1;
        if ($default_school && $default_school->num_rows > 0) {
            $default_row = $default_school->fetch_assoc();
            $default_school_id = $default_row['id'];
        }
        $conn->query("ALTER TABLE courses ADD COLUMN driving_school_id INT(11) NOT NULL DEFAULT " . $default_school_id . " AFTER id");
        $conn->query("ALTER TABLE courses ADD INDEX idx_driving_school (driving_school_id)");
    }
    
    // Add foreign key constraint separately (may fail if table already exists with data)
    $fk_check = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                              WHERE TABLE_SCHEMA = DATABASE() 
                              AND TABLE_NAME = 'courses' 
                              AND CONSTRAINT_NAME = 'fk_courses_driving_school'");
    if ($fk_check->num_rows == 0) {
        try {
            $conn->query("ALTER TABLE courses ADD CONSTRAINT fk_courses_driving_school FOREIGN KEY (driving_school_id) REFERENCES driving_schools(id) ON DELETE CASCADE");
        } catch (Exception $e) {
            // Foreign key might fail if table has incompatible data - that's okay
        }
    }
    
    // Ensure only RC Driving School courses exist
    // Get RC Driving School ID
    $school_result = $conn->query("SELECT id FROM driving_schools WHERE name = 'RC Driving School' LIMIT 1");
    if ($school_result && $school_result->num_rows > 0) {
        $school_row = $school_result->fetch_assoc();
        $school_id = $school_row['id'];
        
        // Delete all courses not belonging to RC Driving School
        $conn->query("DELETE FROM courses WHERE driving_school_id != " . intval($school_id));
        
        // Check if RC courses exist
        $rc_courses_check = $conn->query("SELECT COUNT(*) as count FROM courses WHERE driving_school_id = " . intval($school_id));
        $rc_count = $rc_courses_check->fetch_assoc()['count'];
        
        if ($rc_count == 0) {
            // Insert RC Driving School courses
            $rc_courses = [
                ['Online Theoretical Driving Course', 'Complete your theoretical driving course online at your own pace. Learn traffic rules, road signs, and safe driving practices through interactive lessons and quizzes.', 1000.00, 'assets/images/gallery/course-1-1.jpg', 'Self-Paced', 'RC Instructor', 'assets/images/gallery/author-c-1-2.jpg'],
                ['Classroom Theoretical Driving Course', 'Attend in-person classroom sessions for theoretical driving education. Interactive learning with experienced instructors and comprehensive course materials.', 1000.00, 'assets/images/gallery/course-1-2.jpg', '16 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-1.jpg'],
                ['Practical Theoretical Driving Course', 'Hands-on practical driving lessons with professional instructors. Learn real-world driving skills in a safe and controlled environment.', 1000.00, 'assets/images/gallery/course-1-3.jpg', '20 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-3.jpg']
            ];
            
            $stmt = $conn->prepare("INSERT INTO courses (driving_school_id, name, description, price, image, session_hours, instructor_name, instructor_image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            foreach ($rc_courses as $course) {
                $stmt->bind_param("issdssss", $school_id, $course[0], $course[1], $course[2], $course[3], $course[4], $course[5], $course[6]);
                $stmt->execute();
            }
            $stmt->close();
        } else {
            // Update existing courses to ensure they're correct
            // Delete and reinsert to ensure correct data
            $conn->query("DELETE FROM courses WHERE driving_school_id = " . intval($school_id));
            
            $rc_courses = [
                ['Online Theoretical Driving Course', 'Complete your theoretical driving course online at your own pace. Learn traffic rules, road signs, and safe driving practices through interactive lessons and quizzes.', 1000.00, 'assets/images/gallery/course-1-1.jpg', 'Self-Paced', 'RC Instructor', 'assets/images/gallery/author-c-1-2.jpg'],
                ['Classroom Theoretical Driving Course', 'Attend in-person classroom sessions for theoretical driving education. Interactive learning with experienced instructors and comprehensive course materials.', 1000.00, 'assets/images/gallery/course-1-2.jpg', '16 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-1.jpg'],
                ['Practical Theoretical Driving Course', 'Hands-on practical driving lessons with professional instructors. Learn real-world driving skills in a safe and controlled environment.', 1000.00, 'assets/images/gallery/course-1-3.jpg', '20 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-3.jpg']
            ];
            
            $stmt = $conn->prepare("INSERT INTO courses (driving_school_id, name, description, price, image, session_hours, instructor_name, instructor_image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            foreach ($rc_courses as $course) {
                $stmt->bind_param("issdssss", $school_id, $course[0], $course[1], $course[2], $course[3], $course[4], $course[5], $course[6]);
                $stmt->execute();
            }
            $stmt->close();
        }
    }
    
    $conn->close();
}

// Initialize database on first run
initializeDatabase();
?>

