<?php
include("db/db.php");
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "المستخدم غير مسجل"]);
    exit;
}

$user_id = $_SESSION['user_id'];

// قراءة البيانات المرسلة من الطلب
$data = json_decode(file_get_contents("php://input"), true);

// التحقق من وجود بيانات الطبق
if (!isset($data['bill_item_id'])) {
    echo json_encode(["success" => false, "message" => "بيانات غير مكتملة"]);
    exit;
}

$bill_item_id = $conn->real_escape_string($data['bill_item_id']);

// حذف العنصر من جدول `bill_items`
$deleteSql = "DELETE FROM bill_items WHERE id = '$bill_item_id' AND user_id = '$user_id'";
if ($conn->query($deleteSql)) {
    echo json_encode(["success" => true, "message" => "تم حذف العنصر بنجاح"]);
} else {
    echo json_encode(["success" => false, "message" => "حدث خطأ أثناء حذف العنصر"]);
}

$conn->close();
?>
