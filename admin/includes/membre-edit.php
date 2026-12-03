
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM membres WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$membre = $stmt->fetch();

if (!$membre) {
    header('Location: membres.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nom = trim($_POST['nom'] ?? '');
    $postnom = trim($_POST['postnom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $sexe = $_POST['sexe'] ?? '';
    $dateNaissance = $_POST['date_naissance'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $profession = trim($_POST['profession'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $dateAdhesion = $_POST['date_adhesion'] ?? '';
    $statut = $_POST['statut'] ?? '';

    if ($nom === '' || $prenom === '' || $dateAdhesion === '') {
        $erreur = 'Veuillez remplir les champs obligatoires.';
    } elseif (!in_array($sexe, ['', 'M', 'F'], true)) {
        $erreur = 'Sexe invalide.';
    } elseif (!in_array($statut, ['actif', 'suspendu', 'inactif'], true)) {
        $erreur = 'Statut invalide.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    } else {
        $nouvellePhoto = null;
        $cheminPhoto = null;

        try {
            $date = DateTime::createFromFormat('!Y-m-d', $dateAdhesion);

            if (!$date || $date->format('Y-m-d') !== $dateAdhesion) {
                throw new RuntimeException('Date d’adhésion invalide.');
            }

            if ($dateNaissance !== '') {
                $naissance = DateTime::createFromFormat('!Y-m-d', $dateNaissance);

                if (!$naissance || $naissance->format('Y-m-d') !== $dateNaissance || $dateNaissance > date('Y-m-d')) {
                    throw new RuntimeException('Date de naissance invalide.');
                }
            }

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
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

                if (!is_dir($dossier) && !mkdir($dossier, 0755, true) && !is_dir($dossier)) {
                    throw new RuntimeException('Impossible de créer le dossier des photos.');
                }

                $nomPhoto = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                $cheminPhoto = $dossier . $nomPhoto;

                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $cheminPhoto)) {
                    throw new RuntimeException('Impossible d’enregistrer la nouvelle photo.');
                }

                $nouvellePhoto = 'uploads/membres/' . $nomPhoto;
            }

            $photoFinale = $nouvellePhoto ?? $membre['photo'];

            $stmt = $db->prepare("
                UPDATE membres SET
                    nom = :nom,
                    postnom = :postnom,
                    prenom = :prenom,
                    sexe = :sexe,
                    date_naissance = :naissance,
                    telephone = :telephone,
                    email = :email,
                    adresse = :adresse,
                    profession = :profession,
                    categorie = :categorie,
                    date_adhesion = :adhesion,
                    statut = :statut,
                    photo = :photo
                WHERE id = :id
            ");

            $stmt->execute([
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
                ':statut' => $statut,
                ':photo' => $photoFinale,
                ':id' => $id
            ]);

            // Supprimer l'ancienne photo après la mise à jour réussie
            if ($nouvellePhoto && !empty($membre['photo'])) {
                $anciennePhoto = dirname(__DIR__) . '/' . $membre['photo'];

                if (is_file($anciennePhoto)) {
                    unlink($anciennePhoto);
                }
            }

            header('Location: membre-view.php?id=' . $id);
            exit;

        } catch (Throwable $e) {
            if ($cheminPhoto && is_file($cheminPhoto)) {
                unlink($cheminPhoto);
            }

            $erreur = $e instanceof PDOException
                ? 'Erreur lors de la modification du membre.'
                : $e->getMessage();
        }
    }

    // Réafficher les valeurs saisies en cas d'erreur
    $membre = array_merge($membre, [
        'nom' => $nom,
        'postnom' => $postnom,
        'prenom' => $prenom,
        'sexe' => $sexe,
        'date_naissance' => $dateNaissance,
        'telephone' => $telephone,
        'email' => $email,
        'adresse' => $adresse,
        'profession' => $profession,
        'categorie' => $categorie,
        'date_adhesion' => $dateAdhesion,
        'statut' => $statut
    ]);
}

admin_header('Modifier un membre');
?>

<section class="welcome-banner">
    <h2>Modifier les informations du membre</h2>
    <p>Numéro : <?= admin_escape($membre['numero_membre']) ?></p>
</section>

<section class="panel">

    <div style="margin-bottom:20px">
        <a href="membre-view.php?id=<?= $id ?>" class="btn secondary">
            ← Retour à la fiche
        </a>
    </div>

    <?php if ($erreur): ?>
        <div class="message error">
            <?= admin_escape($erreur) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token" value="<?= admin_escape(csrf_token()) ?>">

        <div class="form-grid">

            <div>
                <label>Nom *</label>
                <input type="text" name="nom" required value="<?= admin_escape($membre['nom']) ?>">
            </div>

            <div>
                <label>Postnom</label>
                <input type="text" name="postnom" value="<?= admin_escape($membre['postnom']) ?>">
            </div>

            <div>
                <label>Prénom *</label>
                <input type="text" name="prenom" required value="<?= admin_escape($membre['prenom']) ?>">
            </div>

            <div>
                <label>Sexe</label>
                <select name="sexe">
                    <option value="">Sélectionner</option>
                    <option value="M" <?= $membre['sexe'] === 'M' ? 'selected' : '' ?>>Masculin</option>
                    <option value="F" <?= $membre['sexe'] === 'F' ? 'selected' : '' ?>>Féminin</option>
                </select>
            </div>

            <div>
                <label>Date de naissance</label>
                <input type="date" name="date_naissance" value="<?= admin_escape($membre['date_naissance']) ?>">
            </div>

            <div>
                <label>Téléphone</label>
                <input type="tel" name="telephone" value="<?= admin_escape($membre['telephone']) ?>">
            </div>

            <div>
                <label>Email</label>
                <input type="email" name="email" value="<?= admin_escape($membre['email']) ?>">
            </div>

            <div>
                <label>Adresse</label>
                <input type="text" name="adresse" value="<?= admin_escape($membre['adresse']) ?>">
            </div>

            <div>
                <label>Profession</label>
                <input type="text" name="profession" value="<?= admin_escape($membre['profession']) ?>">
            </div>

            <div>
                <label>Catégorie</label>
                <select name="categorie">
                    <option value="">Sélectionner</option>
                    <?php foreach (['Membre ordinaire', 'Membre actif', 'Membre honoraire', 'Membre fondateur'] as $cat): ?>
                        <option value="<?= admin_escape($cat) ?>" <?= $membre['categorie'] === $cat ? 'selected' : '' ?>>
                            <?= admin_escape($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Date d'adhésion *</label>
                <input type="date" name="date_adhesion" required value="<?= admin_escape($membre['date_adhesion']) ?>">
            </div>

            <div>
                <label>Statut</label>
                <select name="statut">
                    <option value="actif" <?= $membre['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="suspendu" <?= $membre['statut'] === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                    <option value="inactif" <?= $membre['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>

            <div>
                <label>Nouvelle photo</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small>Maximum 5 Mo. Laisser vide pour conserver la photo actuelle.</small>
            </div>

        </div>

        <?php if (!empty($membre['photo'])): ?>
            <p style="margin-top:15px">Photo actuelle :</p>
            <img src="../<?= admin_escape($membre['photo']) ?>" alt="Photo actuelle" width="100" style="border-radius:8px">
        <?php endif; ?>

        <div style="margin-top:25px;display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" class="btn">
                Enregistrer les modifications
            </button>

            <a href="membres.php" class="btn secondary">
                Annuler
            </a>
        </div>

    </form>

</section>

<?php admin_footer(); ?>
