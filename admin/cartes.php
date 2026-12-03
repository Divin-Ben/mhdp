
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

require_once dirname(__DIR__) . '/vendor/autoload.php';

$db = getDatabaseConnection();

$qrDirectory = dirname(__DIR__) . '/qrcodes/';

if (!is_dir($qrDirectory)) {
    mkdir($qrDirectory, 0755, true);
}

$message = '';
$messageType = 'success';

/**
 * Enregistrer une opération dans l'historique.
 */
function enregistrerHistorique(
    PDO $db,
    int $carteId,
    string $action,
    string $details = ''
): void {
    $stmt = $db->prepare("
        INSERT INTO historique_cartes
        (carte_id, action, details, administrateur)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $carteId,
        $action,
        $details,
        $_SESSION['admin_name'] ?? 'Administrateur'
    ]);
}

/**
 * Générer un nouveau numéro de carte.
 */
function nouveauNumeroCarte(): string {
    return 'MHDP-' . date('Y') . '-' .
        strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Générer le QR code de vérification.
 */
function genererQrCode(string $token, string $qrDirectory): string {

    $scheme = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $basePath = rtrim(
        dirname(dirname($_SERVER['SCRIPT_NAME'])),
        '/'
    );

    $url = $scheme . '://' . $host .
        $basePath . '/verification.php?token=' . $token;

    $builder = new \Endroid\QrCode\Builder\Builder(
        writer: new \Endroid\QrCode\Writer\PngWriter(),
        writerOptions: [],
        validateResult: false,
        data: $url,
        encoding: new \Endroid\QrCode\Encoding\Encoding('UTF-8'),
        errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::High,
        size: 400,
        margin: 10,
        roundBlockSizeMode: \Endroid\QrCode\RoundBlockSizeMode::Margin
    );

    $result = $builder->build();

    $file = $qrDirectory . $token . '.png';
    $result->saveToFile($file);

    return $file;
}

/**
 * Traiter les opérations.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        verify_csrf();

        $action = $_POST['action'] ?? '';

        /*
         * CRÉER UNE CARTE
         */
        if ($action === 'creer') {

            $agentId = (int)($_POST['agent_id'] ?? 0);
            $delivrance = $_POST['date_delivrance'] ?? '';
            $expiration = $_POST['date_expiration'] ?? '';

            $stmt = $db->prepare("SELECT id FROM agents WHERE id = ?");
            $stmt->execute([$agentId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException("Agent introuvable.");
            }

            if (
                !$delivrance ||
                !$expiration ||
                $expiration <= $delivrance
            ) {
                throw new RuntimeException(
                    "Les dates de la carte sont incorrectes."
                );
            }

            $numero = nouveauNumeroCarte();
            $token = bin2hex(random_bytes(32));

            $qrFile = genererQrCode($token, $qrDirectory);

            try {
                $db->beginTransaction();

                $stmt = $db->prepare("
                    INSERT INTO cartes_service
                    (
                        agent_id,
                        numero_carte,
                        qr_token,
                        date_delivrance,
                        date_expiration,
                        statut
                    )
                    VALUES (?, ?, ?, ?, ?, 'valide')
                ");

                $stmt->execute([
                    $agentId,
                    $numero,
                    $token,
                    $delivrance,
                    $expiration
                ]);

                $carteId = (int)$db->lastInsertId();

                enregistrerHistorique(
                    $db,
                    $carteId,
                    'creation',
                    'Création de la carte ' . $numero
                );

                $db->commit();

                $message = "Carte créée avec succès.";

            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                if (is_file($qrFile)) {
                    unlink($qrFile);
                }

                throw $e;
            }
        }

        /*
         * SUSPENDRE OU RÉVOQUER UNE CARTE
         */
        elseif (in_array($action, ['suspendre', 'revoquer'], true)) {

            $carteId = (int)($_POST['carte_id'] ?? 0);

            $stmt = $db->prepare("
                SELECT * FROM cartes_service WHERE id = ?
            ");
            $stmt->execute([$carteId]);
            $carte = $stmt->fetch();

            if (!$carte) {
                throw new RuntimeException("Carte introuvable.");
            }

            if ($carte['statut'] === 'revoquee') {
                throw new RuntimeException(
                    "Cette carte est déjà révoquée."
                );
            }

            if ($action === 'suspendre') {

                if ($carte['statut'] === 'suspendue') {
                    throw new RuntimeException(
                        "Cette carte est déjà suspendue."
                    );
                }

                if ($carte['date_expiration'] < date('Y-m-d')) {
                    throw new RuntimeException(
                        "Cette carte est déjà expirée."
                    );
                }

                $nouveauStatut = 'suspendue';
                $texte = 'Carte suspendue';

            } else {

                $nouveauStatut = 'revoquee';
                $texte = 'Révocation définitive de la carte';
            }

            $db->beginTransaction();

            try {
                $stmt = $db->prepare("
                    UPDATE cartes_service
                    SET statut = ?
                    WHERE id = ?
                ");

                $stmt->execute([$nouveauStatut, $carteId]);

                enregistrerHistorique(
                    $db,
                    $carteId,
                    $action,
                    $texte . ' : ' . $carte['numero_carte']
                );

                $db->commit();

                $message = $texte . ' avec succès.';

            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }
        }

        /*
         * RENOUVELER UNE CARTE EXPIRÉE
         */
        elseif ($action === 'renouveler') {

            $carteId = (int)($_POST['carte_id'] ?? 0);

            $stmt = $db->prepare("
                SELECT * FROM cartes_service WHERE id = ?
            ");
            $stmt->execute([$carteId]);
            $ancienneCarte = $stmt->fetch();

            if (!$ancienneCarte) {
                throw new RuntimeException("Carte introuvable.");
            }

            if ($ancienneCarte['statut'] === 'revoquee') {
                throw new RuntimeException(
                    "Une carte révoquée ne peut pas être renouvelée."
                );
            }

            if ($ancienneCarte['date_expiration'] >= date('Y-m-d')) {
                throw new RuntimeException(
                    "Cette carte n'est pas encore expirée."
                );
            }

            $nouvelleDate = date('Y-m-d');
            $nouvelleExpiration = date(
                'Y-m-d',
                strtotime('+1 year', strtotime($nouvelleDate))
            );

            $nouveauNumero = nouveauNumeroCarte();
            $nouveauToken = bin2hex(random_bytes(32));

            $qrFile = genererQrCode($nouveauToken, $qrDirectory);

            try {
                $db->beginTransaction();

                $stmt = $db->prepare("
                    INSERT INTO cartes_service
                    (
                        agent_id,
                        numero_carte,
                        qr_token,
                        date_delivrance,
                        date_expiration,
                        statut
                    )
                    VALUES (?, ?, ?, ?, ?, 'valide')
                ");

                $stmt->execute([
                    $ancienneCarte['agent_id'],
                    $nouveauNumero,
                    $nouveauToken,
                    $nouvelleDate,
                    $nouvelleExpiration
                ]);

                $nouvelleCarteId = (int)$db->lastInsertId();

                enregistrerHistorique(
                    $db,
                    $carteId,
                    'renouvellement',
                    'Ancienne carte renouvelée : ' . $nouveauNumero
                );

                enregistrerHistorique(
                    $db,
                    $nouvelleCarteId,
                    'creation',
                    'Nouvelle carte créée après renouvellement de ' .
                    $ancienneCarte['numero_carte']
                );

                $db->commit();

                $message = "Renouvellement effectué. Une nouvelle carte a été créée.";

            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                if (is_file($qrFile)) {
                    unlink($qrFile);
                }

                throw $e;
            }
        }

        else {
            throw new RuntimeException("Opération inconnue.");
        }

    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

/*
 * RÉCUPÉRER LES AGENTS
 */
$agents = $db->query("
    SELECT id, matricule, nom, postnom, prenom, fonction
    FROM agents
    ORDER BY nom ASC
")->fetchAll();

/*
 * RÉCUPÉRER LES CARTES
 */
$cartes = $db->query("
    SELECT
        c.*,
        a.nom,
        a.postnom,
        a.prenom,
        a.matricule,
        a.fonction
    FROM cartes_service c
    INNER JOIN agents a ON a.id = c.agent_id
    ORDER BY c.id DESC
")->fetchAll();

/*
 * RÉCUPÉRER L'HISTORIQUE
 */
$historique = $db->query("
    SELECT
        h.*,
        c.numero_carte,
        a.nom,
        a.postnom,
        a.prenom
    FROM historique_cartes h
    INNER JOIN cartes_service c ON c.id = h.carte_id
    INNER JOIN agents a ON a.id = c.agent_id
    ORDER BY h.date_action DESC
    LIMIT 100
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Gestion des cartes - MHDP</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f0f4fa;
    font-family: Arial, sans-serif;
    color: #26364a;
}

.container {
    max-width: 1200px;
    margin: auto;
}

h1, h2 {
    color: #123b70;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(18,59,112,.08);
    border: 1px solid #e0e8f2;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 15px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
    font-size: 13px;
    color: #123b70;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #cbd7e6;
    border-radius: 6px;
    background: white;
}

input:focus, select:focus {
    outline: none;
    border-color: #2463a5;
    box-shadow: 0 0 0 3px rgba(36,99,165,.12);
}

button, .btn {
    display: inline-block;
    padding: 9px 12px;
    border: none;
    border-radius: 5px;
    background: #123b70;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
    margin: 2px;
}

button:hover, .btn:hover {
    opacity: .88;
}

.gold {
    background: #bd922f;
}

.red {
    background: #a52a2a;
}

.orange {
    background: #c17b18;
}

.green {
    background: #187044;
}

.message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
    background: #e0ecfa;
    color: #123b70;
}

.message.error {
    background: #fde5e5;
    color: #a32121;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e1e8f1;
    text-align: left;
    font-size: 13px;
}

th {
    background: #123b70;
    color: white;
}

tr:hover td {
    background: #f5f8fc;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: bold;
    background: #dff5e7;
    color: #176b39;
}

.badge.suspendue,
.badge.revoquee,
.badge.expiree {
    background: #fde5e5;
    color: #a32121;
}

.badge.expiree {
    background: #fff0d5;
    color: #895b0a;
}

.actions {
    min-width: 210px;
}

@media(max-width: 600px) {
    body {
        padding: 12px;
    }

    .panel {
        padding: 14px;
    }
}
</style>
</head>

<body>

<div class="container">
    <div style="margin-bottom:20px;">
    <a href="./dashboard.php" class="btn">
        ⌂ Tableau de bord
    </a>
</div>
    <h1>Gestion des cartes de service</h1>
    <p>Administration des cartes professionnelles MHDP.</p>

    <?php if ($message): ?>
        <div class="message <?= $messageType === 'error' ? 'error' : '' ?>">
            <?= admin_escape($message) ?>
        </div>
    <?php endif; ?>

    <!-- CRÉATION D'UNE CARTE -->

    <div class="panel">

        <h2>Créer une nouvelle carte</h2>

        <?php if (!$agents): ?>

            <p>Aucun agent enregistré. Ajoutez d'abord un agent.</p>

        <?php else: ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= admin_escape(csrf_token()) ?>">

                <input type="hidden" name="action" value="creer">

                <div class="form-grid">

                    <div>
                        <label>Choisir un agent</label>

                        <select name="agent_id" required>
                            <option value="">Sélectionner un agent</option>

                            <?php foreach ($agents as $agent): ?>
                                <option value="<?= (int)$agent['id'] ?>">
                                    <?= admin_escape(
                                        $agent['nom'] . ' ' .
                                        $agent['postnom'] . ' ' .
                                        $agent['prenom'] .
                                        ' - ' . $agent['matricule']
                                    ) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label>Date de délivrance</label>
                        <input type="date" name="date_delivrance"
                               value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div>
                        <label>Date d'expiration</label>
                        <input type="date" name="date_expiration"
                               value="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                               required>
                    </div>

                </div>

                <br>
                <button type="submit" class="gold">
                    Créer la carte et générer le QR code
                </button>

            </form>

        <?php endif; ?>

    </div>

    <!-- LISTE DES CARTES -->

    <div class="panel">

        <h2>Liste des cartes de service</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>N° carte</th>
                        <th>Agent</th>
                        <th>Matricule</th>
                        <th>Fonction</th>
                        <th>Délivrance</th>
                        <th>Expiration</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($cartes as $carte): ?>

                    <?php
                    $statutAffiche = $carte['statut'];

                    if (
                        $statutAffiche === 'valide' &&
                        $carte['date_expiration'] < date('Y-m-d')
                    ) {
                        $statutAffiche = 'expiree';
                    }

                    $nom = trim(
                        $carte['nom'] . ' ' .
                        ($carte['postnom'] ?? '') . ' ' .
                        $carte['prenom']
                    );
                    ?>

                    <tr>

                        <td><?= admin_escape($carte['numero_carte']) ?></td>

                        <td><?= admin_escape($nom) ?></td>

                        <td><?= admin_escape($carte['matricule']) ?></td>

                        <td><?= admin_escape($carte['fonction']) ?></td>

                        <td><?= date('d/m/Y', strtotime($carte['date_delivrance'])) ?></td>

                        <td><?= date('d/m/Y', strtotime($carte['date_expiration'])) ?></td>

                        <td>
                            <span class="badge <?= admin_escape($statutAffiche) ?>">
                                <?= strtoupper(admin_escape($statutAffiche)) ?>
                            </span>
                        </td>

                        <td class="actions">

                            <a class="btn gold"
                               href="carte-view.php?id=<?= (int)$carte['id'] ?>"
                               target="_blank">
                                Voir la carte
                            </a>

                            <?php if ($carte['statut'] === 'valide' && $statutAffiche === 'valide'): ?>

                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('Confirmer la suspension de cette carte ?')">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= admin_escape(csrf_token()) ?>">

                                    <input type="hidden" name="carte_id"
                                           value="<?= (int)$carte['id'] ?>">

                                    <input type="hidden" name="action"
                                           value="suspendre">

                                    <button class="orange" type="submit">
                                        Suspendre
                                    </button>

                                </form>

                            <?php endif; ?>

                            <?php if ($carte['statut'] !== 'revoquee'): ?>

                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('ATTENTION : cette révocation est définitive. Continuer ?')">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= admin_escape(csrf_token()) ?>">

                                    <input type="hidden" name="carte_id"
                                           value="<?= (int)$carte['id'] ?>">

                                    <input type="hidden" name="action"
                                           value="revoquer">

                                    <button class="red" type="submit">
                                        Révoquer
                                    </button>

                                </form>

                            <?php endif; ?>

                            <?php if (
                                $statutAffiche === 'expiree' &&
                                $carte['statut'] !== 'revoquee'
                            ): ?>

                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('Créer une nouvelle carte pour cet agent ?')">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= admin_escape(csrf_token()) ?>">

                                    <input type="hidden" name="carte_id"
                                           value="<?= (int)$carte['id'] ?>">

                                    <input type="hidden" name="action"
                                           value="renouveler">

                                    <button class="green" type="submit">
                                        Renouveler
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$cartes): ?>
                    <tr>
                        <td colspan="8">Aucune carte enregistrée.</td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- HISTORIQUE -->

    <div class="panel">

        <h2>Historique des opérations</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Carte</th>
                        <th>Agent</th>
                        <th>Opération</th>
                        <th>Détails</th>
                        <th>Administrateur</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($historique as $ligne): ?>

                    <tr>

                        <td>
                            <?= date('d/m/Y H:i', strtotime($ligne['date_action'])) ?>
                        </td>

                        <td><?= admin_escape($ligne['numero_carte']) ?></td>

                        <td>
                            <?= admin_escape(
                                $ligne['nom'] . ' ' .
                                ($ligne['postnom'] ?? '') . ' ' .
                                $ligne['prenom']
                            ) ?>
                        </td>

                        <td><?= admin_escape(strtoupper($ligne['action'])) ?></td>

                        <td><?= admin_escape($ligne['details']) ?></td>

                        <td><?= admin_escape($ligne['administrateur']) ?></td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$historique): ?>
                    <tr>
                        <td colspan="6">Aucune opération enregistrée.</td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
