<?php
require_once 'headers.php';
require_once 'config.php';

$student_id = requireAuth();

logActivity($student_id, 'logout', []);

session_unset();
session_destroy();

echo json_encode(['success' => true, 'message' => 'تم تسجيل الخروج بنجاح']);
?>