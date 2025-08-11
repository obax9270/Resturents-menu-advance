<?php
include("db/db.php");
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['dish_id']) || !isset($data['quantity'])) {
    echo json_encode(["success" => false, "message" => "بيانات غير صحيحةt."]);
    exit;
}

$dishId = intval($data['dish_id']);
$quantity = intval($data['quantity']);

$sql = "UPDATE bill_items SET quantity = $quantity WHERE dish_id = $dishId";
if ($conn->query($sql) === TRUE) {
    echo json_encode(["success" => true, "message" => "تم تحديث الكمية بنجاح."]);
} else {
    echo json_encode(["success" => false, "message" => "tحدث خطأ أثناء التحديث."]);
}
?>
