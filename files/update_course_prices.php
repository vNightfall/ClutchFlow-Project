<?php
// Update Course Prices to 1000 Pesos
// URL: http://localhost/clutchflow/files/update_course_prices.php

require_once __DIR__ . '/assets/inc/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Course Prices</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; max-width: 800px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #FF6B35; }
        .success { color: green; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #FF6B35; color: white; }
        .btn { display: inline-block; padding: 10px 20px; background: #FF6B35; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        .btn:hover { background: #e55a2b; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Update Course Prices to ₱1,000.00</h1>
        
        <?php
        $conn = getDBConnection();
        
        // Get current course prices
        echo "<div class='info'><strong>Current Course Prices:</strong></div>";
        $before = $conn->query("SELECT id, name, price FROM courses ORDER BY id");
        echo "<table>";
        echo "<tr><th>ID</th><th>Course Name</th><th>Current Price</th></tr>";
        $courses_before = [];
        while ($row = $before->fetch_assoc()) {
            $courses_before[] = $row;
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>₱" . number_format($row['price'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Update all course prices to 1000.00
        echo "<h3>Updating Prices...</h3>";
        $update_query = "UPDATE courses SET price = 1000.00 WHERE price != 1000.00 OR price IS NULL OR price = 0.00";
        $result = $conn->query($update_query);
        
        if ($result) {
            $affected = $conn->affected_rows;
            echo "<div class='success'>✓ Successfully updated $affected course(s) to ₱1,000.00</div>";
        } else {
            echo "<div class='info'>No courses needed updating, or an error occurred: " . $conn->error . "</div>";
        }
        
        // Show updated prices
        echo "<h3>Updated Course Prices:</h3>";
        $after = $conn->query("SELECT id, name, price FROM courses ORDER BY id");
        echo "<table>";
        echo "<tr><th>ID</th><th>Course Name</th><th>Updated Price</th></tr>";
        while ($row = $after->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td><strong>₱" . number_format($row['price'], 2) . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $conn->close();
        ?>
        
        <div class="success" style="margin-top: 30px;">
            <strong>✓ Course prices updated successfully!</strong><br>
            <a href="course.html" class="btn">Go to Courses Page →</a>
        </div>
    </div>
</body>
</html>

