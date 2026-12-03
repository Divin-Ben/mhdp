
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $matricule = trim($_POST['matricule'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $postnom = trim($_POST['postnom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $sexe = $_POST['sexe'] ?? '';
    $date_naissance = $_POST['date_naissance'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $fonction = trim($_POST['fonction'] ?? '');
    $departement = trim($_POST['departement'] ?? '');

    if ($matricule === '' || $nom === '' || $prenom === '' || $fonction === '') {
        $errors[] = 'Veuillez remplir tous les champs obligatoires.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }

    if (!in_array($sexe, ['', 'M', 'F'], true)) {
        $errors[] = 'Veuillez choisir un sexe valide.';
    }

    if ($date_naissance !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance) {
            $errors[] = 'Date de naissance invalide.';
        }
    }

    $photoPath = null;

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Erreur lors de l’envoi de la photo.';
        } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'La photo ne doit pas dépasser 5 Mo.';
        } else {

            $tmp = $_FILES['photo']['tmp_name'];
            $mime = mime_content_type($tmp);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Format accepté : JPG, PNG ou WEBP.';
            } else {

                $uploadDir = dirname(__DIR__) . '/uploads/agents/';

                if (!is_dir($uploadDir) &&
                    !mkdir($uploadDir, 0755, true) &&
                    !is_dir($uploadDir)) {
                    $errors[] = 'Impossible de créer le dossier des photos.';
                } else {

                    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

                    if (move_uploaded_file($tmp, $uploadDir . $filename)) {
                        $photoPath = 'uploads/agents/' . $filename;
                    } else {
                        $errors[] = 'Impossible d’enregistrer la photo.';
                    }
                }
            }
        }
    }

    if (!$errors) {
        try {
            $stmt = $db->prepare(
                "INSERT INTO agents
                (matricule, nom, postnom, prenom, sexe, date_naissance,
                 telephone, email, adresse, fonction, departement, photo)
                VALUES
                (:matricule, :nom, :postnom, :prenom, :sexe, :date_naissance,
                 :telephone, :email, :adresse, :fonction, :departement, :photo)"
            );

            $stmt->execute([
                ':matricule' => $matricule,
                ':nom' => $nom,
                ':postnom' => $postnom !== '' ? $postnom : null,
                ':prenom' => $prenom,
                ':sexe' => $sexe !== '' ? $sexe : null,
                ':date_naissance' => $date_naissance !== '' ? $date_naissance : null,
                ':telephone' => $telephone !== '' ? $telephone : null,
                ':email' => $email !== '' ? $email : null,
                ':adresse' => $adresse !== '' ? $adresse : null,
                ':fonction' => $fonction,
                ':departement' => $departement !== '' ? $departement : null,
                ':photo' => $photoPath
            ]);

            admin_flash('success', 'Agent enregistré avec succès.');
            header('Location: agents.php');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Ce matricule existe déjà. Veuillez en choisir un autre.';
            } else {
                $errors[] = 'Une erreur est survenue lors de l’enregistrement.';
            }
        }
    }
}

admin_header('Enregistrer un agent');

function old(string $key): string {
    return admin_escape((string)($_POST[$key] ?? ''));
}
?>

<section class="panel">
    <h2>Informations personnelles et professionnelles</h2>
    <p>Les champs marqués d'une étoile (*) sont obligatoires.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert error"><?= admin_escape($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?= admin_escape(csrf_token()) ?>">

        <div class="form-grid">

            <div>
                <label>Matricule *</label>
                <input type="text" name="matricule"
                       value="<?= old('matricule') ?>"
                       placeholder="Ex : MHDP-AG-001" required>
            </div>

            <div>
                <label>Nom *</label>
                <input type="text" name="nom"
                       value="<?= old('nom') ?>" required>
            </div>

            <div>
                <label>Postnom</label>
                <input type="text" name="postnom"
                       value="<?= old('postnom') ?>">
            </div>

            <div>
                <label>Prénom *</label>
                <input type="text" name="prenom"
                       value="<?= old('prenom') ?>" required>
            </div>

            <div>
                <label>Sexe</label>
                <select name="sexe">
                    <option value="">Choisir</option>
                    <option value="M" <?= old('sexe') === 'M' ? 'selected' : '' ?>>Masculin</option>
                    <option value="F" <?= old('sexe') === 'F' ? 'selected' : '' ?>>Féminin</option>
                </select>
            </div>

            <div>
                <label>Date de naissance</label>
                <input type="date" name="date_naissance"
                       value="<?= old('date_naissance') ?>">
            </div>

            <div>
                <label>Téléphone</label>
                <input type="tel" name="telephone"
                       value="<?= old('telephone') ?>">
            </div>

            <div>
                <label>Adresse e-mail</label>
                <input type="email" name="email"
                       value="<?= old('email') ?>">
            </div>

            <div>
                <label>Adresse physique</label>
                <input type="text" name="adresse"
                       value="<?= old('adresse') ?>">
            </div>

            <div>
                <label>Fonction dans MHDP *</label>
                <input type="text" name="fonction"
                       value="<?= old('fonction') ?>"
                       placeholder="Ex : Coordinateur" required>
            </div>

            <div>
                <label>Département</label>
                <input type="text" name="departement"
                       value="<?= old('departement') ?>"
                       placeholder="Ex : Administration">
            </div>

            <div>
                <label>Photo de l'agent</label>
                <input type="file" name="photo"
                       accept=".jpg,.jpeg,.png,.webp">
                <small>JPG, PNG ou WEBP — 5 Mo maximum.</small>
            </div>

        </div>

        <div class="actions" style="margin-top:25px">
            <button class="btn" type="submit">
                Enregistrer l'agent
            </button>

            <a href="dashboard.php" class="btn secondary">
                Annuler
            </a>
        </div>

    </form>
</section>

<?php admin_footer(); ?>
