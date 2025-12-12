<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

$email    = $input["email"]    ?? null;
$password = $input["password"] ?? null;

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos"]);
    exit();
}

$stmt = $connection->prepare(
    "SELECT uid, email, password, display_name FROM users WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if ($row["password"] !== $password) {
        http_response_code(400);
        echo json_encode(["message" => "Credenciales inválidas"]);
        exit();
    }

    echo json_encode([
        "uid"         => $row["uid"],
        "token"       => null,                 // por ahora no usamos token
        "displayName" => $row["display_name"]
    ]);
} else {
    http_response_code(400);
    echo json_encode(["message" => "Credenciales inválidas"]);
}

$stmt->close();
$connection->close();
?>
