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

// التحقق من وجود معرفات الأطباق
if (!isset($data['bill_item_ids']) || !is_array($data['bill_item_ids'])) {
    echo json_encode(["success" => false, "message" => "بيانات غير مكتملة"]);
    exit;
}

$bill_item_ids = array_map('intval', $data['bill_item_ids']);
$ids_list = implode(',', $bill_item_ids);

// حذف جميع الأطباق ذات المعرفات المحددة
$deleteSql = "DELETE FROM bill_items WHERE id IN ($ids_list) AND user_id = '$user_id'";
if ($conn->query($deleteSql)) {
    echo json_encode(["success" => true, "message" => "تم حذف جميع الأطباق بنجاح"]);
} else {
    echo json_encode(["success" => false, "message" => "حدث خطأ أثناء حذف الأطباق"]);
}

$conn->close();
?>
