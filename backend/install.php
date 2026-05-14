<?php
/**
 * SWAP Database Installation & Migration Script
 * Run this script once to set up the database structure and apply updates.
 */

require_once 'config.php';

// Ensure this script can only be run via CLI or by an admin
if (php_sapi_name() !== 'cli' && (!isset($_GET['secret']) || $_GET['secret'] !== 'your_installation_secret')) {
    // Basic protection - in production, remove this file or secure it better
    // die('Access denied. Run via CLI or with secret.');
}

function migrate() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    echo "Starting migration...\n";

    // Create Database
    $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $conn->select_db(DB_NAME);
    $conn->set_charset("utf8mb4");

    // Students Table
    echo "Ensuring 'students' table exists...\n";
    $conn->query("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        university_id VARCHAR(50) UNIQUE NOT NULL,
        year INT NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        facebook VARCHAR(255),
        profile_image MEDIUMTEXT,
        role ENUM('student', 'admin', 'owner') DEFAULT 'student',
        verification_code VARCHAR(64),
        is_verified BOOLEAN DEFAULT FALSE,
        verification_expires TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Swap Requests Table
    echo "Ensuring 'swap_requests' table exists...\n";
    $conn->query("CREATE TABLE IF NOT EXISTS swap_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        current_section VARCHAR(10) NOT NULL,
        desired_section VARCHAR(10) NOT NULL,
        status ENUM('pending', 'matched', 'completed') DEFAULT 'pending',
        match_type ENUM('binary', 'triple') DEFAULT NULL,
        triple_with JSON DEFAULT NULL,
        year INT NOT NULL,
        request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    )");

    // Activity Log Table
    echo "Ensuring 'activity_log' table exists...\n";
    $conn->query("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        action VARCHAR(255),
        details JSON,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Add missing columns if any
    $result = $conn->query("SHOW COLUMNS FROM swap_requests LIKE 'year'");
    if ($result->num_rows == 0) {
        echo "Adding 'year' column to 'swap_requests'...\n";
        $conn->query("ALTER TABLE swap_requests ADD COLUMN year INT NOT NULL AFTER triple_with");
    }

    // Add Indexes for performance
    echo "Adding indexes for performance...\n";
    
    // swap_requests indexes
    $indices = [
        ['table' => 'swap_requests', 'column' => 'status', 'name' => 'idx_status'],
        ['table' => 'swap_requests', 'column' => 'student_id', 'name' => 'idx_student_id'],
        ['table' => 'swap_requests', 'column' => 'year', 'name' => 'idx_year'],
        ['table' => 'swap_requests', 'column' => ['current_section', 'desired_section'], 'name' => 'idx_sections']
    ];

    foreach ($indices as $idx) {
        $check = $conn->query("SHOW INDEX FROM " . $idx['table'] . " WHERE Key_name = '" . $idx['name'] . "'");
        if ($check->num_rows == 0) {
            $cols = is_array($idx['column']) ? implode(',', $idx['column']) : $idx['column'];
            echo "Creating index " . $idx['name'] . " on " . $idx['table'] . "($cols)...\n";
            $conn->query("ALTER TABLE " . $idx['table'] . " ADD INDEX " . $idx['name'] . " ($cols)");
        }
    }

    // Ensure default owner account
    echo "Ensuring default owner account...\n";
    $ownerUnivId = '1812007';
    $ownerName = 'TheOwnerAbdullahAlsarmini';
    $defaultEmail = 'owner@swap.edu';
    $defaultPassword = password_hash('Owner@1812007', PASSWORD_DEFAULT);
    
    $checkStmt = $conn->prepare("SELECT id FROM students WHERE university_id = ?");
    $checkStmt->bind_param("s", $ownerUnivId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows == 0) {
        echo "Creating default owner account...\n";
        $insertStmt = $conn->prepare("INSERT INTO students (name, university_id, year, email, password, role, is_verified) VALUES (?, ?, ?, ?, ?, 'owner', 1)");
        $year = 5;
        $insertStmt->bind_param("ssiss", $ownerName, $ownerUnivId, $year, $defaultEmail, $defaultPassword);
        $insertStmt->execute();
        $insertStmt->close();
    }
    $checkStmt->close();

    echo "Migration completed successfully!\n";
    $conn->close();
}

migrate();
?>
