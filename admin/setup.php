<?php
require_once __DIR__ . '/includes/bootstrap.php';
$count = (int)getDatabaseConnection()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
$error = '';
if ($count > 0) { http_response_code(403); exit('Un compte administrateur existe déjà. La création initiale est désactivée.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        $error = 'Complétez les champs et choisissez un mot de passe d’au moins 12 caractères.';
    } else {
        $stmt = getDatabaseConnection()->prepare('INSERT INTO admin_users (full_name,email,password_hash,role) VALUES (?,?,?,?)');
        $stmt->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT),'super_admin']);
        admin_flash('success','Compte administrateur créé. Vous pouvez vous connecter.');
        header('Location: login.php'); exit;
    }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Créer le premier administrateur — MHDP</title><link rel="stylesheet" href="assets/admin.css"></head><body class="login-page"><form class="login-card" method="post"><div class="login-logo">MHDP · ADMINISTRATION</div><h1>Créer le compte principal</h1><p>Cette page ne fonctionne que pour la création du tout premier administrateur.</p><?php if($error):?><div class="alert error"><?=admin_escape($error)?></div><?php endif;?><input type="hidden" name="csrf_token" value="<?=admin_escape(csrf_token())?>"><div class="field"><label>Nom complet</label><input name="full_name" required maxlength="120"></div><div class="field"><label>Adresse e-mail</label><input type="email" name="email" required maxlength="190"></div><div class="field"><label>Mot de passe (12 caractères minimum)</label><input type="password" name="password" minlength="12" required autocomplete="new-password"></div><button type="submit">Créer le compte administrateur</button></form></body></html>
