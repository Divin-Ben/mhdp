
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;

$db = getDatabaseConnection();

$message = '';
$messageType = 'success';

$qrDirectory = dirname(__DIR__) . '/qrcodes/membres/';

if (!is_dir($qrDirectory)) {
    mkdir($qrDirectory, 0755, true);
}

/* TRAITEMENT DES FORMULAIRES */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $action = $_POST['action'] ?? '';

        /* CREATION D'UNE CARTE */
        if ($action === 'creer') {
            $membreId = (int)($_POST['membre_id'] ?? 0);
            $dateExpiration = $_POST['date_expiration'] ?? '';

            $date = DateTime::createFromFormat('Y-m-d', $dateExpiration);

            if ($membreId <= 0 || !$date || $date->format('Y-m-d') !== $dateExpiration) {
                throw new Exception("Veuillez sélectionner un membre et une date d'expiration valide.");
            }

            if ($dateExpiration <= date('Y-m-d')) {
                throw new Exception("La date d'expiration doit être dans le futur.");
            }

            $stmt = $db->prepare("
                SELECT id, numero_membre, nom, postnom, prenom, statut
                FROM membres
                WHERE id = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $membreId]);
            $membre = $stmt->fetch();

            if (!$membre) {
                throw new Exception("Ce membre n'existe pas.");
            }

            if ($membre['statut'] !== 'actif') {
                throw new Exception("Impossible de créer une carte pour un membre qui n'est pas actif.");
            }

            $numeroCarte = 'MHDP-CM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $token = bin2hex(random_bytes(32));

            $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/');
            $verificationUrl = 'http://' . $_SERVER['HTTP_HOST']
                . $basePath . '/verification-membre.php?token=' . $token;

            $qrPath = $qrDirectory . $token . '.png';

            $qr = Builder::create()
                ->writer(new PngWriter())
                ->data($verificationUrl)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(ErrorCorrectionLevel::High)
                ->size(400)
                ->margin(10)
                ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
                ->build();

            $qr->saveToFile($qrPath);

            try {
                $db->beginTransaction();

                $stmt = $db->prepare("
                    INSERT INTO cartes_membres
                    (membre_id, numero_carte, qr_token, date_delivrance, date_expiration, statut)
                    VALUES
                    (:membre_id, :numero_carte, :qr_token, :date_delivrance, :date_expiration, 'valide')
                ");

                $stmt->execute([
                    'membre_id' => $membreId,
                    'numero_carte' => $numeroCarte,
                    'qr_token' => $token,
                    'date_delivrance' => date('Y-m-d'),
                    'date_expiration' => $dateExpiration
                ]);

                $carteId = (int)$db->lastInsertId();

                $stmt = $db->prepare("
                    INSERT INTO historique_cartes_membres
                    (carte_id, action, description)
                    VALUES (:carte_id, :action, :description)
                ");

                $stmt->execute([
                    'carte_id' => $carteId,
                    'action' => 'Création',
                    'description' => 'Création de la carte de membre ' . $numeroCarte
                ]);

                $db->commit();

                header('Location: cartes-membres.php?success=1');
                exit;

            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                if (file_exists($qrPath)) {
                    unlink($qrPath);
                }

                throw $e;
            }
        }

        /* SUSPENSION OU REVOCATION */
        if ($action === 'changer_statut') {
            $carteId = (int)($_POST['carte_id'] ?? 0);
            $nouveauStatut = $_POST['statut'] ?? '';

            if (!in_array($nouveauStatut, ['suspendue', 'revoquee'], true)) {
                throw new Exception("Action non autorisée.");
            }

            $stmt = $db->prepare("
                SELECT numero_carte
                FROM cartes_membres
                WHERE id = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $carteId]);
            $carte = $stmt->fetch();

            if (!$carte) {
                throw new Exception("Carte introuvable.");
            }

            $db->beginTransaction();

            $stmt = $db->prepare("
                UPDATE cartes_membres
                SET statut = :statut
                WHERE id = :id
            ");
            $stmt->execute([
                'statut' => $nouveauStatut,
                'id' => $carteId
            ]);

            $stmt = $db->prepare("
                INSERT INTO historique_cartes_membres
                (carte_id, action, description)
                VALUES (:carte_id, :action, :description)
            ");
            $stmt->execute([
                'carte_id' => $carteId,
                'action' => $nouveauStatut === 'suspendue' ? 'Suspension' : 'Révocation',
                'description' => 'Modification du statut de la carte ' . $carte['numero_carte']
            ]);

            $db->commit();

            header('Location: cartes-membres.php?success=2');
            exit;
        }

    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $message = $e->getMessage();
        $messageType = 'error';
    }
}

/* MESSAGES */
if (isset($_GET['success'])) {
    if ($_GET['success'] == '1') {
        $message = "La carte de membre a été créée avec succès.";
    } elseif ($_GET['success'] == '2') {
        $message = "Le statut de la carte a été modifié.";
    }
}

/* MEMBRES ACTIFS SANS CARTE VALIDE */
$membres = $db->query("
    SELECT m.id, m.numero_membre, m.nom, m.postnom, m.prenom
    FROM membres m
    WHERE m.statut = 'actif'
    ORDER BY m.nom ASC
")->fetchAll();

/* LISTE DES CARTES */
$cartes = $db->query("
    SELECT
        c.*,
        m.numero_membre,
        m.nom,
        m.postnom,
        m.prenom
    FROM cartes_membres c
    INNER JOIN membres m ON m.id = c.membre_id
    ORDER BY c.id DESC
")->fetchAll();

admin_header('Gestion des cartes de membres');
?>

<div class="panel">
    <h2>Gestion des cartes de membres</h2>
    <p>Création et suivi des cartes officielles des membres MHDP.</p>

    <?php if ($message): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Créer une nouvelle carte</h2>

    <?php if (empty($membres)): ?>
        <p class="empty">Aucun membre actif disponible.</p>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(csrf_token()) ?>">

            <input type="hidden" name="action" value="creer">

            <div class="form-grid">
                <div>
                    <label for="membre_id">Sélectionner le membre *</label>
                    <select name="membre_id" id="membre_id" required>
                        <option value="">Choisir un membre</option>

                        <?php foreach ($membres as $membre): ?>
                            <option value="<?= (int)$membre['id'] ?>">
                                <?= htmlspecialchars(
                                    $membre['numero_membre'] . ' - ' .
                                    $membre['nom'] . ' ' .
                                    $membre['postnom'] . ' ' .
                                    $membre['prenom']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="date_expiration">Date d'expiration *</label>
                    <input
                        type="date"
                        name="date_expiration"
                        id="date_expiration"
                        value="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                        min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="btn">
                Générer la carte et le QR code
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Liste des cartes de membres</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N° carte</th>
                    <th>Membre</th>
                    <th>Délivrance</th>
                    <th>Expiration</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($cartes)): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            Aucune carte de membre créée pour le moment.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($cartes as $carte): ?>
                        <?php
                        $statutAffiche = $carte['statut'];

                        if (
                            $carte['statut'] === 'valide'
                            && $carte['date_expiration'] < date('Y-m-d')
                        ) {
                            $statutAffiche = 'expirée';
                        }
                        ?>

                        <tr>
                            <td><?= htmlspecialchars($carte['numero_carte']) ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $carte['nom'] . ' ' .
                                    $carte['postnom'] . ' ' .
                                    $carte['prenom']
                                ) ?>
                                <br>
                                <small><?= htmlspecialchars($carte['numero_membre']) ?></small>
                            </td>

                            <td><?= htmlspecialchars($carte['date_delivrance']) ?></td>

                            <td><?= htmlspecialchars($carte['date_expiration']) ?></td>

                            <td>
                                <strong><?= htmlspecialchars(ucfirst($statutAffiche)) ?></strong>
                            </td>

                            <td>
                                <a class="btn secondary"
                                   href="carte-membre-view.php?id=<?= (int)$carte['id'] ?>"
                                   target="_blank">
                                    Voir la carte
                                </a>

                                <?php if ($carte['statut'] === 'valide'): ?>
                                    <form method="POST" style="display:inline"
                                          onsubmit="return confirm('Voulez-vous suspendre cette carte ?')">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="changer_statut">
                                        <input type="hidden" name="carte_id"
                                               value="<?= (int)$carte['id'] ?>">
                                        <input type="hidden" name="statut" value="suspendue">
                                        <button type="submit" class="btn secondary">
                                            Suspendre
                                        </button>
                                    </form>

                                    <form method="POST" style="display:inline"
                                          onsubmit="return confirm('Voulez-vous révoquer définitivement cette carte ?')">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="changer_statut">
                                        <input type="hidden" name="carte_id"
                                               value="<?= (int)$carte['id'] ?>">
                                        <input type="hidden" name="statut" value="revoquee">
                                        <button type="submit" class="btn secondary">
                                            Révoquer
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="actions">
    <a href="membres.php" class="btn secondary">Retour aux membres</a>
    <a href="dash/" class="btn secondary">Tableau de bord</a>
</div>

<?php admin_footer(); ?>
