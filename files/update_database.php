<?php
// Quick Database Update Script
// Run this once to update your database to RC Driving School
// URL: http://localhost/clutchflow/files/update_database.php

require_once __DIR__ . '/assets/inc/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Update</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; max-width: 800px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #FF6B35; }
        .success { color: green; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #FF6B35; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Database Update - RC Driving School</h1>
        
        <?php
        $conn = getDBConnection();
        
        echo "<div class='info'><strong>Updating database...</strong></div>";
        
        // Step 1: Update/Create RC Driving School
        echo "<h3>Step 1: Updating Driving Schools</h3>";
        $rc_check = $conn->query("SELECT id FROM driving_schools WHERE name = 'RC Driving School' LIMIT 1");
        
        if ($rc_check && $rc_check->num_rows > 0) {
            $rc_row = $rc_check->fetch_assoc();
            $rc_id = $rc_row['id'];
            $stmt = $conn->prepare("UPDATE driving_schools SET address = ?, phone = ?, email = ?, is_active = 1 WHERE id = ?");
            $address = 'Governors Drive Piela- Sampaloc III, Dasmariñas';
            $phone = '+63 912 345 6789';
            $email = 'info@rcdriving.com';
            $stmt->bind_param("sssi", $address, $phone, $email, $rc_id);
            $stmt->execute();
            $stmt->close();
            echo "<div class='success'>✓ Updated RC Driving School (ID: $rc_id)</div>";
        } else {
            $conn->query("UPDATE driving_schools SET is_active = 0");
            $stmt = $conn->prepare("INSERT INTO driving_schools (name, address, phone, email, is_active) VALUES (?, ?, ?, ?, 1)");
            $name = 'RC Driving School';
            $address = 'Governors Drive Piela- Sampaloc III, Dasmariñas';
            $phone = '+63 912 345 6789';
            $email = 'info@rcdriving.com';
            $stmt->bind_param("ssss", $name, $address, $phone, $email);
            $stmt->execute();
            $rc_id = $conn->insert_id;
            $stmt->close();
            echo "<div class='success'>✓ Created RC Driving School (ID: $rc_id)</div>";
        }
        
        // Deactivate all other schools
        $deactivated = $conn->query("UPDATE driving_schools SET is_active = 0 WHERE name != 'RC Driving School'");
        echo "<div class='success'>✓ Deactivated all other driving schools</div>";
        
        // Step 2: Update Courses
        echo "<h3>Step 2: Updating Courses</h3>";
        
        // Delete all courses not belonging to RC Driving School
        $deleted = $conn->query("DELETE FROM courses WHERE driving_school_id != " . intval($rc_id));
        echo "<div class='success'>✓ Removed courses from other schools</div>";
        
        // Delete existing RC courses and reinsert
        $conn->query("DELETE FROM courses WHERE driving_school_id = " . intval($rc_id));
        
        $rc_courses = [
            ['Online Theoretical Driving Course', 'Complete your theoretical driving course online at your own pace. Learn traffic rules, road signs, and safe driving practices through interactive lessons and quizzes.', 1000.00, 'assets/images/gallery/course-1-1.jpg', 'Self-Paced', 'RC Instructor', 'assets/images/gallery/author-c-1-2.jpg'],
            ['Classroom Theoretical Driving Course', 'Attend in-person classroom sessions for theoretical driving education. Interactive learning with experienced instructors and comprehensive course materials.', 1000.00, 'assets/images/gallery/course-1-2.jpg', '16 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-1.jpg'],
            ['Practical Theoretical Driving Course', 'Hands-on practical driving lessons with professional instructors. Learn real-world driving skills in a safe and controlled environment.', 1000.00, 'assets/images/gallery/course-1-3.jpg', '20 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-3.jpg']
        ];
        
        $stmt = $conn->prepare("INSERT INTO courses (driving_school_id, name, description, price, image, session_hours, instructor_name, instructor_image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $inserted = 0;
        foreach ($rc_courses as $course) {
            $stmt->bind_param("issdssss", $rc_id, $course[0], $course[1], $course[2], $course[3], $course[4], $course[5], $course[6]);
            if ($stmt->execute()) {
                $inserted++;
            }
        }
        $stmt->close();
        echo "<div class='success'>✓ Inserted $inserted courses for RC Driving School</div>";
        
        // Step 3: Verify
        echo "<h3>Step 3: Verification</h3>";
        
        $schools = $conn->query("SELECT id, name, address, is_active FROM driving_schools WHERE is_active = 1");
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Address</th><th>Active</th></tr>";
        while ($row = $schools->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['address']) . "</td>";
            echo "<td>" . ($row['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $courses = $conn->query("SELECT id, name, price FROM courses WHERE driving_school_id = " . intval($rc_id) . " AND is_active = 1");
        echo "<h4>Courses for RC Driving School:</h4>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Course Name</th><th>Price</th></tr>";
        while ($row = $courses->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>$" . number_format($row['price'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $conn->close();
        ?>
        
        <div class="success" style="margin-top: 30px;">
            <strong>✓ Database update complete!</strong><br>
            <a href="course.html" style="color: #FF6B35; font-weight: bold;">Go to Courses Page →</a>
        </div>
    </div>
</body>
</html>

