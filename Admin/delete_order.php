<?php
require "config.php";
header("Content-Type: application/json");

if(!isset($_POST['id'])){
    echo json_encode(["success"=>false,"error"=>"Missing ID"]);
    exit;
}

$id = intval($_POST['id']);

$stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
$stmt->bind_param("i", $id);

if($stmt->execute() && $stmt->affected_rows){
    echo json_encode(["success"=>true]);
} else {
    echo json_encode(["success"=>false,"error"=>"Order not found"]);
}

$stmt->close();
$conn->close();
