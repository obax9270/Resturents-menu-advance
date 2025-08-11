<?php
include("db/db.php");
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = uniqid();
}
$user_id = $_SESSION['user_id'];

$data = json_decode(file_get_contents("php://input"), true);

// التحقق من البيانات المطلوبة
if (!isset($data['dish_name'], $data['category_name'], $data['price'], $data['table_number'])) {
    echo json_encode(["success" => false, "message" => "بيانات غير مكتملة"]);
    exit;
}

$dishName = $conn->real_escape_string($data['dish_name']);
$categoryName = $conn->real_escape_string($data['category_name']);
$price = $conn->real_escape_string($data['price']);
$tableNumber = $conn->real_escape_string($data['table_number']);

// التحقق من وجود فاتورة جارية للطاولة والمستخدم
$billSql = "SELECT id FROM bill WHERE tabel_number = '$tableNumber' AND user_id = '$user_id'";
$billResult = $conn->query($billSql);

if ($billResult === false) {
    echo json_encode(["success" => false, "message" => "خطأ في استعلام التحقق من الفاتورة: " . $conn->error]);
    exit;
}

if ($billResult->num_rows > 0) {
    $bill = $billResult->fetch_assoc();
    $billId = $bill['id'];

    // إدخال العنصر في جدول bill_items
    $insertItemSql = "INSERT INTO bill_items (bill_id, category_name, dish_name, price, user_id) 
                      VALUES ('$billId', '$categoryName', '$dishName', '$price', '$user_id')";

    if ($conn->query($insertItemSql)) {
        echo json_encode(["success" => true, "message" => "تمت إضافة العنصر بنجاح"]);
    } else {
        echo json_encode(["success" => false, "message" => "خطأ أثناء إضافة العنصر: " . $conn->error]);
    }
} else {
    echo json_encode(["success" => false, "message" => "لا توجد فاتورة جارية لهذه الطاولة"]);
}

$conn->close();
?>
