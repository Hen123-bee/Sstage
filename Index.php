
<?php
session_start();

// au lieu de la db on la simule
$emailCorrect = "gino@gino.gino";
$motDePasseCorrect = "12345";

// Connexion
if (isset($_POST["login"])) {

    $email = $_POST["email"];
    $password = $_POST["password"];
    $remember = isset($_POST["remember"]);

    if ($email === $emailCorrect && $password === $motDePasseCorrect) {

        $_SESSION["utilisateur"] = $email;

        // Remember me : cookie de 7 jours
        if ($remember) {
            setcookie("remember", $email, [
                "expires" => time() + (7 * 24 * 60 * 60),
                "path" => "/",
                "httponly" => true,
                "samesite" => "Lax"
            ]);
        }

        header("Location: index.php");
        exit;

    } else {
        $erreur = "Email ou mot de passe incorrect !";
    }
}

// Restaurer la connexion avec Remember me
if (!isset($_SESSION["utilisateur"]) && isset($_COOKIE["remember"])) {
    if ($_COOKIE["remember"] === $emailCorrect) {
        $_SESSION["utilisateur"] = $_COOKIE["remember"];
    }
}

// Déconnexion
if (isset($_GET["logout"])) {

    session_unset();
    session_destroy();

    setcookie("remember", "", [
        "expires" => time() - 3600,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CookieLab Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

    <?php if (isset($_SESSION["utilisateur"])): ?>

        <h2>Bienvenue !</h2>

        <p>
            Connecté en tant que :
            <?= htmlspecialchars($_SESSION["utilisateur"]) ?>
        </p>

        <a href="?logout=1">Se déconnecter</a>

    <?php else: ?>

        <h2>CookieLab</h2>
        <p>Connecte-toi à ton compte</p>

        <form method="POST">

            <input
                type="email"
                name="email"
                placeholder="Adresse email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Mot de passe"
                required
            >

            <label class="remember">
                <input type="checkbox" name="remember">
                Remember me
            </label>

            <button type="submit" name="login">
                Se connecter
            </button>

        </form>

        <?php if (isset($erreur)): ?>
            <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

    <?php endif; ?>

</div>

<script src="script.js"></script>

</body>
</html>
