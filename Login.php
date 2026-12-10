
<?php

header("Content-Type: application/json; charset=UTF-8");

// Autoriser les requêtes venant de React
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Credentials: true");

// Gérer les requêtes OPTIONS
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

// Vérifier la méthode
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Méthode non autorisée"
    ]);
    exit;
}

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "cookies");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur de connexion à la base de données"
    ]);
    exit;
}

$conn->set_charset("utf8mb4");

// Récupérer les données JSON envoyées par React
$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data["username"] ?? "");
$password = $data["password"] ?? "";
$rememberMe = $data["rememberMe"] ?? false;


// Rechercher l'utilisateur
$sql = "SELECT id, username, email, password
        FROM users
        WHERE username = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Identifiants incorrects"
    ]);
    exit;
}

$user = $result->fetch_assoc();

// Vérifier le mot de passe
if (!$password == $user["password"]) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Identifiants incorrects"
    ]);
    exit;
}

// Générer un token sécurisé
$rememberToken = bin2hex(random_bytes(32));
    
// Si l'utilisateur coche Se souvenir de moi
if ($rememberMe === true) {

    setcookie("remember_me", $rememberToken, [
        "expires" => time() + (24 * 60 * 60),
        "path" => "/",
        "httponly" => true,
        "secure" => true, 
        "samesite" => "Strict"
    ]);

    // Enregistrer le token dans la base de données
    $update = $conn->prepare(
        "UPDATE users SET remember_me = ? WHERE id = ?"
    );

    $update->bind_param("si", $rememberToken, $user["id"]);
    $update->execute();

    $update->close();

} else {

    // Supprimer l'ancien token si nécessaire
    $update = $conn->prepare(
        "UPDATE users SET remember_me = NULL WHERE id = ?"
    );

    $update->bind_param("i", $user["id"]);
    $update->execute();

    $update->close();

}

// Ne jamais renvoyer le mot de passe au frontend
unset($user["password"]);

// Réponse JSON
echo json_encode([
    "success" => true,
    "message" => "Connexion réussie",
    "token" => bin2hex(random_bytes(32)),
    "user" => [
        "id" => $user["id"],
        "username" => $user["username"],
        "email" => $user["email"]
    ]
]);

$stmt->close();
$conn->close();

