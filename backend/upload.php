<?php
// Enable error logging but not display
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

require_once 'headers.php';
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $current_student_id = requireAuth();
    
    $student_id = intval($_POST['student_id'] ?? 0);
    
    if (!$student_id) {
        echo json_encode(['success' => false, 'message' => 'معرف الطالب مطلوب']);
        exit;
    }
    
    if ($student_id !== $current_student_id) {
        logError('Unauthorized image upload attempt', ['current_student_id' => $current_student_id, 'target_student_id' => $student_id]);
        echo json_encode(['success' => false, 'message' => 'غير مصرح برفع صورة لهذا الطالب']);
        exit;
    }
    
    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'لم يتم اختيار صورة']);
        exit;
    }
    
    $file = $_FILES['profile_image'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    // Better MIME type verification
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'نوع الملف غير مسموح']);
        exit;
    }
    
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'حجم الصورة كبير جداً (الحد الأقصى 5MB)']);
        exit;
    }
    
    // Generate safe filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (empty($extension)) {
        $extension = explode('/', $mimeType)[1];
    }
    $filename = 'profile_' . $student_id . '_' . time() . '.' . $extension;
    $uploadDir = __DIR__ . '/../public/uploads/profiles/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $targetPath = $uploadDir . $filename;
    $dbPath = 'profiles/' . $filename; // Relative path inside the uploads directory
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $conn = getDBConnection();
        
        try {
            // Optional: delete old profile image from disk if it exists
            $oldStmt = $conn->prepare("SELECT profile_image FROM students WHERE id = ?");
            $oldStmt->bind_param("i", $student_id);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            if ($oldRes->num_rows > 0) {
                $oldPath = $oldRes->fetch_assoc()['profile_image'];
                if ($oldPath && strpos($oldPath, 'data:') === false) { // Only if it's a real path
                    $fullOldPath = __DIR__ . '/../' . $oldPath;
                    if (file_exists($fullOldPath)) {
                        @unlink($fullOldPath);
                    }
                }
            }
            $oldStmt->close();

            $stmt = $conn->prepare("UPDATE students SET profile_image = ? WHERE id = ?");
            $stmt->bind_param("si", $dbPath, $student_id);
            
            if ($stmt->execute()) {
                logActivity($student_id, 'image_upload', ['size' => $file['size'], 'type' => $mimeType, 'path' => $dbPath]);
                echo json_encode([
                    'success' => true, 
                    'message' => 'تم رفع الصورة بنجاح',
                    'path' => $dbPath
                ]);
            } else {
                logError('Image upload DB update failed', ['student_id' => $student_id, 'error' => $stmt->error]);
                echo json_encode(['success' => false, 'message' => 'حدث خطأ في تحديث البيانات']);
            }
            $stmt->close();
        } catch (Exception $e) {
            logError('Image upload exception', ['student_id' => $student_id, 'exception' => $e->getMessage()]);
            echo json_encode(['success' => false, 'message' => 'حدث خطأ في رفع الصورة']);
        } finally {
            $conn->close();
        }
    } else {
        logError('Failed to move uploaded file', ['student_id' => $student_id, 'target' => $targetPath]);
        echo json_encode(['success' => false, 'message' => 'فشل في حفظ الصورة على الخادم']);
    }
    
    exit;
}
?>