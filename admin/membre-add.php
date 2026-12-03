
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$erreur = '';

$nom = '';
$postnom = '';
$prenom = '';
$sexe = '';
$dateNaissance = '';
$telephone = '';
$email = '';
$adresse = '';
$profession = '';
$categorie = '';
$dateAdhesion = date('Y-m-d');

function nettoyerMembre($valeur): string {
    return trim((string)$valeur);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $nom = nettoyerMembre($_POST['nom'] ?? '');
    $postnom = nettoyerMembre($_POST['postnom'] ?? '');
    $prenom = nettoyerMembre($_POST['prenom'] ?? '');
    $sexe = nettoyerMembre($_POST['sexe'] ?? '');
    $dateNaissance = nettoyerMembre($_POST['date_naissance'] ?? '');
    $telephone = nettoyerMembre($_POST['telephone'] ?? '');
    $email = nettoyerMembre($_POST['email'] ?? '');
    $adresse = nettoyerMembre($_POST['adresse'] ?? '');
    $profession = nettoyerMembre($_POST['profession'] ?? '');
    $categorie = nettoyerMembre($_POST['categorie'] ?? '');
    $dateAdhesion = nettoyerMembre($_POST['date_adhesion'] ?? '');

    if ($nom === '' || $prenom === '' || $dateAdhesion === '') {
        $erreur = 'Veuillez remplir les champs obligatoires.';
    } elseif (!in_array($sexe, ['', 'M', 'F'], true)) {
        $erreur = 'Le sexe sélectionné est invalide.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateAdhesion)) {
        $erreur = 'Date d’adhésion invalide.';
    } else {

        $photo = null;
        $photoDestination = null;

        try {

            // Générer un numéro de membre unique
            $numeroMembre = 'MHDP-MBR-' . date('Y') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            // Vérifier la date d'adhésion
            $date = DateTime::createFromFormat('!Y-m-d', $dateAdhesion);

            if (!$date || $date->format('Y-m-d') !== $dateAdhesion) {
                throw new RuntimeException('Date d’adhésion invalide.');
            }

            // Vérifier la date de naissance
            if ($dateNaissance !== '') {
                $naissance = DateTime::createFromFormat('!Y-m-d', $dateNaissance);

                if (!$naissance || $naissance->format('Y-m-d') !== $dateNaissance) {
                    throw new RuntimeException('Date de naissance invalide.');
                }

                if ($dateNaissance > date('Y-m-d')) {
                    throw new RuntimeException('La date de naissance ne peut pas être dans le futur.');
                }
            }

            // Gestion de la photo
            if (
                isset($_FILES['photo']) &&
                $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Erreur pendant le téléchargement de la photo.');
                }

                if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                    throw new RuntimeException('La photo ne doit pas dépasser 5 Mo.');
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['photo']['tmp_name']);

                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($extensions[$mime])) {
                    throw new RuntimeException('Format accepté : JPG, PNG ou WEBP.');
                }

                $dossier = dirname(__DIR__) . '/uploads/membres/';

                if (!is_dir($dossier)) {
                    if (!mkdir($dossier, 0755, true) && !is_dir($dossier)) {
                        throw new RuntimeException('Impossible de créer le dossier des photos.');
                    }
                }

                $nomPhoto = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];

                if (!move_uploaded_file(
                    $_FILES['photo']['tmp_name'],
                    $dossier . $nomPhoto
                )) {
                    throw new RuntimeException('Impossible d’enregistrer la photo.');
                }

                $photo = 'uploads/membres/' . $nomPhoto;
                $photoDestination = $dossier . $nomPhoto;
            }

            // Enregistrement du membre
            $stmt = $db->prepare("
                INSERT INTO membres (
                    numero_membre,
                    nom,
                    postnom,
                    prenom,
                    sexe,
                    date_naissance,
                    telephone,
                    email,
                    adresse,
                    profession,
                    categorie,
                    date_adhesion,
                    photo,
                    statut
                ) VALUES (
                    :numero,
                    :nom,
                    :postnom,
                    :prenom,
                    :sexe,
                    :naissance,
                    :telephone,
                    :email,
                    :adresse,
                    :profession,
                    :categorie,
                    :adhesion,
                    :photo,
                    'actif'
                )
            ");

            $stmt->execute([
                ':numero' => $numeroMembre,
                ':nom' => $nom,
                ':postnom' => $postnom ?: null,
                ':prenom' => $prenom,
                ':sexe' => $sexe ?: null,
                ':naissance' => $dateNaissance ?: null,
                ':telephone' => $telephone ?: null,
                ':email' => $email ?: null,
                ':adresse' => $adresse ?: null,
                ':profession' => $profession ?: null,
                ':categorie' => $categorie ?: null,
                ':adhesion' => $dateAdhesion,
                ':photo' => $photo
            ]);

            header('Location: membres.php?success=1');
            exit;

        } catch (Throwable $e) {

            if ($photoDestination && is_file($photoDestination)) {
                unlink($photoDestination);
            }

            $erreur = $e instanceof PDOException
                ? 'Erreur lors de l’enregistrement. Vérifiez les informations et réessayez.'
                : $e->getMessage();
        }
    }
}

admin_header('Ajouter un membre');
?>

<section class="welcome-banner">
    <h2>Enregistrer un nouveau membre</h2>
    <p>Ajoutez les informations administratives du membre de MHDP.</p>
</section>

<section class="panel">

    <div style="margin-bottom:20px">
        <a href="membres.php" class="btn secondary">
            ← Retour aux membres
        </a>
    </div>

    <?php if ($erreur): ?>
        <div class="message error">
            <?= admin_escape($erreur) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= admin_escape(csrf_token()) ?>"
        >

        <h3 style="color:#123b70">Informations personnelles</h3>

        <div class="form-grid">

            <div>
                <label>Nom *</label>
                <input type="text" name="nom" required
                    value="<?= admin_escape($nom) ?>">
            </div>

            <div>
                <label>Postnom</label>
                <input type="text" name="postnom"
                    value="<?= admin_escape($postnom) ?>">
            </div>

            <div>
                <label>Prénom *</label>
                <input type="text" name="prenom" required
                    value="<?= admin_escape($prenom) ?>">
            </div>

            <div>
                <label>Sexe</label>
                <select name="sexe">
                    <option value="">Sélectionner</option>
                    <option value="M" <?= $sexe === 'M' ? 'selected' : '' ?>>Masculin</option>
                    <option value="F" <?= $sexe === 'F' ? 'selected' : '' ?>>Féminin</option>
                </select>
            </div>

            <div>
                <label>Date de naissance</label>
                <input type="date" name="date_naissance"
                    value="<?= admin_escape($dateNaissance) ?>">
            </div>

            <div>
                <label>Téléphone</label>
                <input type="tel" name="telephone"
                    value="<?= admin_escape($telephone) ?>">
            </div>

            <div>
                <label>Email</label>
                <input type="email" name="email"
                    value="<?= admin_escape($email) ?>">
            </div>

            <div>
                <label>Adresse</label>
                <input type="text" name="adresse"
                    value="<?= admin_escape($adresse) ?>">
            </div>

            <div>
                <label>Profession</label>
                <input type="text" name="profession"
                    value="<?= admin_escape($profession) ?>">
            </div>

            <div>
                <label>Catégorie du membre</label>
                <select name="categorie">
                    <option value="">Sélectionner une catégorie</option>
                    <option value="Membre ordinaire" <?= $categorie === 'Membre ordinaire' ? 'selected' : '' ?>>Membre ordinaire</option>
                    <option value="Membre actif" <?= $categorie === 'Membre actif' ? 'selected' : '' ?>>Membre actif</option>
                    <option value="Membre honoraire" <?= $categorie === 'Membre honoraire' ? 'selected' : '' ?>>Membre honoraire</option>
                    <option value="Membre fondateur" <?= $categorie === 'Membre fondateur' ? 'selected' : '' ?>>Membre fondateur</option>
                </select>
            </div>

            <div>
                <label>Date d'adhésion *</label>
                <input type="date" name="date_adhesion" required
                    value="<?= admin_escape($dateAdhesion) ?>">
            </div>

            <div>
                <label>Photo du membre</label>
                <input type="file" name="photo"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small>Formats JPG, PNG ou WEBP. Maximum 5 Mo.</small>
            </div>

        </div>

        <div style="margin-top:25px;display:flex;gap:10px;flex-wrap:wrap">

            <button type="submit" class="btn">
                Enregistrer le membre
            </button>

            <a href="membres.php" class="btn secondary">
                Annuler
            </a>

        </div>

    </form>

</section>

<?php admin_footer(); ?>
