
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT c.*, a.nom, a.postnom, a.prenom,
           a.matricule, a.fonction, a.departement, a.photo
    FROM cartes_service c
    INNER JOIN agents a ON a.id = c.agent_id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$carte = $stmt->fetch();

if (!$carte) {
    http_response_code(404);
    exit('Carte introuvable.');
}

$nomComplet = trim(
    $carte['nom'] . ' ' .
    ($carte['postnom'] ?? '') . ' ' .
    $carte['prenom']
);

$photo = !empty($carte['photo'])
    ? '../' . ltrim($carte['photo'], '/')
    : '';

$qr = '../qrcodes/' . $carte['qr_token'] . '.png';

$statut = $carte['statut'];

if ($statut === 'valide' && $carte['date_expiration'] < date('Y-m-d')) {
    $statut = 'expirée';
}

function dateFr(string $date): string {
    return date('d/m/Y', strtotime($date));
}

$logo = '../images/logo-mhdp.png';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Carte de service MHDP</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    background: #edf2f8;
    font-family: Arial, sans-serif;
    color: #17365d;
}

.actions {
    text-align: center;
    margin-bottom: 30px;
}

.actions a,
.actions button {
    display: inline-block;
    padding: 12px 20px;
    margin: 5px;
    border: none;
    border-radius: 6px;
    background: #123b70;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.actions button {
    background: #bd922f;
}

.cards {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 25px;
}

/* FORMAT PORTRAIT */

.card {
    width: 53.98mm;
    height: 85.6mm;
    position: relative;
    overflow: hidden;
    border-radius: 3mm;
    background: white;
    border: 0.4mm solid #bd922f;
    box-shadow: 0 8px 25px rgba(0,0,0,.16);
    color: #17365d;
}

/* RECTO */

.front {
    background: linear-gradient(160deg, #ffffff 65%, #eaf1fa);
}

.front-header {
    height: 16mm;
    background: #123b70;
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.5mm;
    border-bottom: 1.5mm solid #bd922f;
    text-align: center;
}

.logo {
    width: 10mm;
    height: 10mm;
    object-fit: contain;
    background: white;
    border-radius: 50%;
    padding: 1mm;
    margin-bottom: 1mm;
}

.brand h2 {
    font-size: 12pt;
    margin: 0;
    letter-spacing: 2px;
}

.brand p {
    font-size: 4.5pt;
    margin: 1mm 0 0;
}

.front-title {
    position: absolute;
    top: 17mm;
    left: 0;
    right: 0;
    text-align: center;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 1.5px;
    color: #bd922f;
}

.front-body {
    position: absolute;
    top: 23mm;
    left: 3mm;
    right: 3mm;
    bottom: 4mm;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.agent-photo {
    width: 23mm;
    height: 25mm;
    object-fit: cover;
    border: 1mm solid #bd922f;
    border-radius: 2mm;
    background: #e7edf5;
    margin-bottom: 2mm;
}

.agent-info {
    width: 100%;
    text-align: center;
    min-width: 0;
}

.agent-info h3 {
    font-size: 8pt;
    margin: 0 0 2mm;
    color: #123b70;
    text-transform: uppercase;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.info-line {
    font-size: 6.2pt;
    margin: 1.3mm 0;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.info-line strong {
    color: #123b70;
}

.front-bottom {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2mm;
    background: #bd922f;
}

/* VERSO */

.back {
    background: linear-gradient(160deg, #f0f5fc, #ffffff);
}

.back-header {
    height: 17mm;
    background: #123b70;
    color: white;
    padding: 3mm 2mm;
    text-align: center;
    border-bottom: 1.5mm solid #bd922f;
}

.back-header h2 {
    font-size: 8pt;
    margin: 0;
    letter-spacing: .5px;
    line-height: 1.3;
}

.back-header p {
    font-size: 5pt;
    margin: 1.5mm 0 0;
}

.back-content {
    position: absolute;
    top: 19mm;
    left: 3mm;
    right: 3mm;
    bottom: 10mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.back-qr {
    width: 27mm;
    height: 27mm;
    object-fit: contain;
    background: white;
    padding: 1mm;
    border: 0.4mm solid #bd922f;
    border-radius: 1mm;
    margin: 2mm 0 3mm;
}

.back-details {
    width: 100%;
    font-size: 6.2pt;
    line-height: 1.5;
}

.back-details p {
    margin: 1.5mm 0;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 1mm 2mm;
    border-radius: 2mm;
    background: #d9f4e4;
    color: #126337;
    font-size: 6pt;
    font-weight: bold;
    text-transform: uppercase;
}

.status.suspendue,
.status.revoquee,
.status.expirée {
    background: #fce1e1;
    color: #9b2222;
}

.back-footer {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 2.5mm 1mm;
    text-align: center;
    background: #123b70;
    color: white;
    font-size: 5pt;
    letter-spacing: .3px;
    border-top: 1mm solid #bd922f;
}

/* IMPRESSION */

@media print {
    @page {
        size: A4 portrait;
        margin: 12mm;
    }

    body {
        background: white;
        padding: 0;
    }

    .actions {
        display: none !important;
    }

    .cards {
        gap: 8mm;
    }

    .card {
        box-shadow: none;
        break-inside: avoid;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

@media screen and (max-width: 500px) {
    body {
        padding: 15px 5px;
    }
}
</style>
</head>

<body>

<div class="actions">
    <a href="cartes.php">← Retour aux cartes</a>
    <button onclick="window.print()">Imprimer la carte</button>
</div>

<div class="cards">

    <!-- RECTO -->
    <div class="card front">

        <div class="front-header">
            <img src="<?= admin_escape($logo) ?>"
                 class="logo"
                 alt="Logo MHDP">
        </div>

        <div class="front-title">
            CARTE DE SERVICE
        </div>

        <div class="front-body">

            <?php if ($photo): ?>
                <img src="<?= admin_escape($photo) ?>"
                     class="agent-photo"
                     alt="Photo de l'agent">
            <?php else: ?>
                <div class="agent-photo"></div>
            <?php endif; ?>

            <div class="agent-info">

                <h3><?= admin_escape($nomComplet) ?></h3>

                <p class="info-line">
                    <strong>Fonction :</strong><br>
                    <?= admin_escape($carte['fonction']) ?>
                </p>

                <p class="info-line">
                    <strong>Matricule :</strong><br>
                    <?= admin_escape($carte['matricule']) ?>
                </p>

                <p class="info-line">
                    <strong>N° carte :</strong><br>
                    <?= admin_escape($carte['numero_carte']) ?>
                </p>

                <p class="info-line">
                    <strong>Département :</strong><br>
                    <?= admin_escape($carte['departement'] ?? 'Non renseigné') ?>
                </p>

            </div>
        </div>

        <div class="front-bottom"></div>

    </div>

    <!-- VERSO -->
    <div class="card back">

        <div class="back-header">
            <h2>MISSION FOR HUMAN DIGNITY AND PROTECTION</h2>
            <p>MHDP — CARTE PROFESSIONNELLE</p>
        </div>

        <div class="back-content">

            <img src="<?= admin_escape($qr) ?>"
                 class="back-qr"
                 alt="QR code de vérification">

            <div class="back-details">

                <p>
                    <strong>Numéro de carte :</strong><br>
                    <?= admin_escape($carte['numero_carte']) ?>
                </p>

                <p>
                    <strong>Délivrée le :</strong><br>
                    <?= dateFr($carte['date_delivrance']) ?>
                </p>

                <p>
                    <strong>Expire le :</strong><br>
                    <?= dateFr($carte['date_expiration']) ?>
                </p>

                <p>
                    <strong>Statut :</strong><br>
                    <span class="status <?= admin_escape($statut) ?>">
                        <?= admin_escape($statut) ?>
                    </span>
                </p>

                <p>
                    Scanner le QR code pour vérifier l'authenticité de cette carte.
                </p>

            </div>
        </div>

        <div class="back-footer">
            DOCUMENT OFFICIEL — MHDP
        </div>

    </div>

</div>

</body>
</html>
