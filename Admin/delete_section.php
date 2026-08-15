<?php
session_start();
include "../include/connection.php";

// التحقق من صلاحيات المستخدم
if(!isset($_SESSION['EMAIL'])){
    header("Location: admin.php");
    exit();
}

// التحقق من وجود معرف القسم
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../section_manager.php?error=معرف غير صالح");
    exit();
}

$section_id = intval($_GET['id']);

try {
    // جلب معلومات القسم لحذف الصورة
    $stmt = $conn->prepare("SELECT image_path FROM sections WHERE id = ?");
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("القسم غير موجود");
    }
    
    $image_path = $result->fetch_assoc()['image_path'];
    
    // حذف القسم من قاعدة البيانات
    $delete_stmt = $conn->prepare("DELETE FROM sections WHERE id = ?");
    $delete_stmt->bind_param("i", $section_id);
    
    if ($delete_stmt->execute()) {
        // حذف الصورة من السيرفر
        if (file_exists('../uploads/sections/' . $image_path)) {
            unlink('../uploads/sections/' . $image_path);
        }
        $_SESSION['success'] = "تم حذف القسم بنجاح";
    } else {
        throw new Exception("حدث خطأ أثناء الحذف");
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
}

header("Location: ../section_manager.php");
exit();
?>