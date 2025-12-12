<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

$uid     = $input["uid"]     ?? null;   // uid del usuario (string)
$qrValue = $input["qrValue"] ?? null;   // texto del QR, ej: "MOOD:CALMADO"

if (!$uid || !$qrValue) {
    http_response_code(400);
    echo json_encode(["message" => "Datos incompletos"]);
    exit();
}

// 1) Buscar el user_id a partir del uid
$stmtUser = $connection->prepare("SELECT id FROM users WHERE uid = ?");
$stmtUser->bind_param("s", $uid);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();

if (!($rowUser = $resultUser->fetch_assoc())) {
    http_response_code(400);
    echo json_encode(["message" => "Usuario no encontrado"]);
    exit();
}

$userId = (int)$rowUser["id"];
$stmtUser->close();

// 2) Interpretar el QR: MOOD:CODIGO
if (strpos($qrValue, "MOOD:") === 0) {
    $moodCode = trim(substr($qrValue, strlen("MOOD:"))); // ej: CALMADO

    // 3) Buscar el mood_id según code
    $stmtMood = $connection->prepare("SELECT id FROM moods WHERE code = ?");
    $stmtMood->bind_param("s", $moodCode);
    $stmtMood->execute();
    $resultMood = $stmtMood->get_result();

    if (!($rowMood = $resultMood->fetch_assoc())) {
        http_response_code(400);
        echo json_encode(["message" => "Mood no encontrado para código: $moodCode"]);
        exit();
    }

    $moodId = (int)$rowMood["id"];
    $stmtMood->close();

    // 4) Insertar en mood_entries con source = 'QR'
    $stmtInsert = $connection->prepare(
        "INSERT INTO mood_entries (user_id, mood_id, source) VALUES (?, ?, 'QR')"
    );
    $stmtInsert->bind_param("ii", $userId, $moodId);
    $stmtInsert->execute();

    if ($stmtInsert->affected_rows > 0) {
        echo json_encode([
            "message" => "Mood registrado desde QR",
            "moodCode" => $moodCode
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "message" => "No se pudo insertar el registro",
            "sql_error" => $connection->error
        ]);
    }

    $stmtInsert->close();

} else {
    http_response_code(400);
    echo json_encode(["message" => "Formato de QR no soportado. Usa MOOD:CALMADO, por ejemplo."]);
}

$connection->close();
?>
