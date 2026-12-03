
<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = getDatabaseConnection()->prepare(
        'SELECT id, full_name, password_hash, is_active
         FROM admin_users
         WHERE email = ?
         LIMIT 1'
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (
        $user &&
        (int)$user['is_active'] === 1 &&
        password_verify($password, $user['password_hash'])
    ) {
        session_regenerate_id(true);

        $_SESSION['admin_id'] = (int)$user['id'];
        $_SESSION['admin_name'] = $user['full_name'];

        header('Location: dashboard.php');
        exit;
    }

    $error = 'Adresse e-mail ou mot de passe incorrect.';
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Connexion — MHDP Administration</title>

    <link rel="stylesheet" href="assets/admin.css">

    <style>
        body.login-page {
            background: #f1f5fb !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: #ffffff !important;
            width: 100%;
            max-width: 430px;
            padding: 40px 35px !important;
            border-radius: 15px !important;
            border-top: 5px solid #0756a3;
            box-shadow: 0 12px 40px rgba(0, 40, 90, 0.10) !important;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 25px;
            color: #0756a3;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 1px;
        }

        .login-logo img {
            display: block;
            width: 105px;
            height: 105px;
            object-fit: contain;
            margin: 0 auto 12px;
        }

        .login-card h1 {
            text-align: center;
            color: #073b70 !important;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .login-card > p {
            text-align: center;
            color: #68778a;
            margin-bottom: 25px;
        }

        .login-card .field label {
            color: #173e68;
            font-weight: 600;
        }

        .login-card input:not([type="hidden"]) {
            width: 100%;
            border: 1px solid #d5dfeb !important;
            border-radius: 7px !important;
            padding: 13px !important;
            outline: none;
            transition: 0.2s;
        }

        .login-card input:focus {
            border-color: #0873cc !important;
            box-shadow: 0 0 0 3px rgba(8, 115, 204, 0.10);
        }

        .login-card button {
            width: 100%;
            background: #0756a3 !important;
            color: white !important;
            border: none !important;
            border-radius: 7px !important;
            padding: 14px !important;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-card button:hover {
            background: #063d78 !important;
        }

        .login-card a {
            color: #0756a3 !important;
            text-decoration: none;
            font-weight: 600;
        }

        .login-card a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body class="login-page">

    <form class="login-card" method="post">

        <div class="login-logo">
            <img src="../images/logo-mhdp.png"
                 alt="Logo officiel de MHDP">
            MISSION FOR HUMAN DIGNITY AND PROTECTION
        </div>

        <h1>Bienvenue</h1>

        <p>Connectez-vous pour gérer le contenu du site.</p>

        <?php
        $f = get_flash();
        if ($f):
        ?>
            <div class="alert success">
                <?= admin_escape($f['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error">
                <?= admin_escape($error) ?>
            </div>
        <?php endif; ?>

        <input type="hidden"
               name="csrf_token"
               value="<?= admin_escape(csrf_token()) ?>">

        <div class="field">
            <label>Adresse e-mail</label>
            <input type="email"
                   name="email"
                   required
                   autocomplete="username"
                   placeholder="Votre adresse e-mail">
        </div>

        <div class="field">
            <label>Mot de passe</label>
            <input type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="Votre mot de passe">
        </div>

        <button type="submit">Se connecter</button>

        <p style="margin-top:20px">
            <a href="../index.php">← Retour au site</a>
        </p>

    </form>

</body>
</html>
