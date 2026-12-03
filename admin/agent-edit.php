
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM agents WHERE id = ?");
$stmt->execute([$id]);
$agent = $stmt->fetch();

if (!$agent) {
    http_response_code(404);
    exit("Agent introuvable.");
}

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();

        $matricule = trim($_POST['matricule'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $postnom = trim($_POST['postnom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $sexe = $_POST['sexe'] ?? '';
        $dateNaissance = $_POST['date_naissance'] ?? '';
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $fonction = trim($_POST['fonction'] ?? '');
        $departement = trim($_POST['departement'] ?? '');

        if (
            $matricule === '' ||
            $nom === '' ||
            $prenom === '' ||
            $fonction === ''
        ) {
            throw new RuntimeException(
                "Veuillez remplir les champs obligatoires."
            );
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Adresse e-mail invalide.");
        }

        if (!in_array($sexe, ['', 'M', 'F'], true)) {
            throw new RuntimeException("Sexe invalide.");
        }

        if ($dateNaissance !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $dateNaissance);

            if (!$date || $date->format('Y-m-d') !== $dateNaissance) {
                throw new RuntimeException("Date de naissance invalide.");
            }
        }

        // Vérifier que le matricule n'appartient pas à un autre agent.
        $check = $db->prepare("
            SELECT id FROM agents
            WHERE matricule = ? AND id <> ?
        ");
        $check->execute([$matricule, $id]);

        if ($check->fetch()) {
            throw new RuntimeException("Ce matricule est déjà utilisé.");
        }

        $anciennePhoto = $agent['photo'];
        $nouvellePhoto = $anciennePhoto;

        // Gestion de la nouvelle photo.
        if (
            isset($_FILES['photo']) &&
            $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException("Erreur lors de l'envoi de la photo.");
            }

            if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                throw new RuntimeException("La photo ne doit pas dépasser 5 Mo.");
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['photo']['tmp_name']);

            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($extensions[$mime])) {
                throw new RuntimeException(
                    "Format accepté : JPG, PNG ou WEBP."
                );
            }

            $uploadDirectory = dirname(__DIR__) . '/uploads/agents/';

            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0755, true)) {
                    throw new RuntimeException(
                        "Impossible de créer le dossier des photos."
                    );
                }
            }

            $nomFichier = 'agent_' . $id . '_' .
                bin2hex(random_bytes(8)) . '.' . $extensions[$mime];

            if (!move_uploaded_file(
                $_FILES['photo']['tmp_name'],
                $uploadDirectory . $nomFichier
            )) {
                throw new RuntimeException(
                    "Impossible d'enregistrer la nouvelle photo."
                );
            }

            $nouvellePhoto = 'uploads/agents/' . $nomFichier;
        }

        $stmt = $db->prepare("
            UPDATE agents SET
                matricule = ?,
                nom = ?,
                postnom = ?,
                prenom = ?,
                sexe = ?,
                date_naissance = ?,
                telephone = ?,
                email = ?,
                adresse = ?,
                fonction = ?,
                departement = ?,
                photo = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $matricule,
            $nom,
            $postnom !== '' ? $postnom : null,
            $prenom,
            $sexe !== '' ? $sexe : null,
            $dateNaissance !== '' ? $dateNaissance : null,
            $telephone !== '' ? $telephone : null,
            $email !== '' ? $email : null,
            $adresse !== '' ? $adresse : null,
            $fonction,
            $departement !== '' ? $departement : null,
            $nouvellePhoto,
            $id
        ]);

        // Supprimer l'ancienne photo uniquement après la mise à jour.
        if (
            $nouvellePhoto !== $anciennePhoto &&
            !empty($anciennePhoto)
        ) {
            $ancienChemin = dirname(__DIR__) . '/' .
                ltrim($anciennePhoto, '/');

            if (is_file($ancienChemin)) {
                unlink($ancienChemin);
            }
        }

        $message = "Les informations de l'agent ont été mises à jour.";
        $messageType = 'success';

        $stmt = $db->prepare("SELECT * FROM agents WHERE id = ?");
        $stmt->execute([$id]);
        $agent = $stmt->fetch();

    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

admin_header('Modifier un agent');

$photoUrl = !empty($agent['photo'])
    ? '../' . ltrim($agent['photo'], '/')
    : '';
?>

<section class="welcome-banner">
    <h2>Modifier un agent MHDP</h2>
    <p>Mettez à jour les informations personnelles et professionnelles.</p>
</section>

<section class="panel">

    <?php if ($message): ?>
        <div class="message <?= $messageType === 'error' ? 'error' : 'success' ?>">
            <?= admin_escape($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="id" value="<?= (int)$agent['id'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= admin_escape(csrf_token()) ?>">

        <div class="form-grid">

            <div>
                <label>Matricule *</label>
                <input type="text" name="matricule" required
                       value="<?= admin_escape($agent['matricule']) ?>">
            </div>

            <div>
                <label>Nom *</label>
                <input type="text" name="nom" required
                       value="<?= admin_escape($agent['nom']) ?>">
            </div>

            <div>
                <label>Postnom</label>
                <input type="text" name="postnom"
                       value="<?= admin_escape($agent['postnom'] ?? '') ?>">
            </div>

            <div>
                <label>Prénom *</label>
                <input type="text" name="prenom" required
                       value="<?= admin_escape($agent['prenom']) ?>">
            </div>

            <div>
                <label>Sexe</label>
                <select name="sexe">
                    <option value="">Non renseigné</option>
                    <option value="M" <?= $agent['sexe'] === 'M' ? 'selected' : '' ?>>Masculin</option>
                    <option value="F" <?= $agent['sexe'] === 'F' ? 'selected' : '' ?>>Féminin</option>
                </select>
            </div>

            <div>
                <label>Date de naissance</label>
                <input type="date" name="date_naissance"
                       value="<?= admin_escape($agent['date_naissance'] ?? '') ?>">
            </div>

            <div>
                <label>Téléphone</label>
                <input type="text" name="telephone"
                       value="<?= admin_escape($agent['telephone'] ?? '') ?>">
            </div>

            <div>
                <label>E-mail</label>
                <input type="email" name="email"
                       value="<?= admin_escape($agent['email'] ?? '') ?>">
            </div>

            <div>
                <label>Adresse</label>
                <input type="text" name="adresse"
                       value="<?= admin_escape($agent['adresse'] ?? '') ?>">
            </div>

            <div>
                <label>Fonction *</label>
                <input type="text" name="fonction" required
                       value="<?= admin_escape($agent['fonction']) ?>">
            </div>

            <div>
                <label>Département</label>
                <input type="text" name="departement"
                       value="<?= admin_escape($agent['departement'] ?? '') ?>">
            </div>

            <div>
                <label>Nouvelle photo</label>
                <input type="file" name="photo"
                       accept="image/jpeg,image/png,image/webp">
            </div>

        </div>

        <?php if ($photoUrl): ?>
            <div style="margin-top:20px">
                <p><strong>Photo actuelle :</strong></p>
                <img src="<?= admin_escape($photoUrl) ?>"
                     alt="Photo actuelle"
                     style="width:120px;height:120px;object-fit:cover;border-radius:10px">
            </div>
        <?php endif; ?>

        <p style="margin-top:20px">
            <button type="submit" class="btn">
                Enregistrer les modifications
            </button>

            <a href="agents.php" class="btn secondary">
                Retour aux agents
            </a>
        </p>

    </form>

</section>

<?php admin_footer(); ?>
