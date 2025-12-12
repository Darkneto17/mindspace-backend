<?php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(["success"=>false,"message"=>"Método no permitido, usa POST"]);
  exit;
}


try {
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "JSON inválido",
            "raw" => $raw
        ]);
        exit;
    }

    $name = trim($data["name"] ?? "");
    $email = trim($data["email"] ?? "");
    $password = trim($data["password"] ?? "");

    if ($name === "" || $email === "" || $password === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Faltan campos (name/email/password)"
        ]);
        exit;
    }

    // ✅ conexión (AJUSTA ESTO)
    $pdo = new PDO("mysql:host=localhost;dbname=mindspace;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ¿email ya existe?
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "El correo ya está registrado"
        ]);
        exit;
    }

    // insertar
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
    $stmt->execute([$name, $email, $hash]);

    echo json_encode([
        "success" => true,
        "message" => "Usuario creado",
        "id" => (int)$pdo->lastInsertId()
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error en servidor",
        "error" => $e->getMessage()
    ]);
}
