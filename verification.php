
<?php
require_once __DIR__ . '/config/database.php';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function dateFr($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : 'Non renseignée';
}

$token = trim($_GET['token'] ?? '');
$carte = null;
$erreur = '';

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
    $erreur = 'Code QR invalide ou incomplet.';
} else {
    try {
        $db = getDatabaseConnection();

        $stmt = $db->prepare("
            SELECT
                c.numero_carte,
                c.date_delivrance,
                c.date_expiration,
                c.statut,
                a.nom,
                a.postnom,
                a.prenom,
                a.matricule,
                a.fonction,
                a.departement,
                a.photo
            FROM cartes_service c
            INNER JOIN agents a ON a.id = c.agent_id
            WHERE c.qr_token = ?
            LIMIT 1
        ");

        $stmt->execute([$token]);
        $carte = $stmt->fetch();

        if (!$carte) {
            $erreur = 'Cette carte est introuvable dans notre base de données.';
        }
    } catch (Throwable $e) {
        http_response_code(500);
        $erreur = 'Impossible de vérifier cette carte pour le moment.';
    }
}

$statut = '';

if ($carte) {
    $statut = $carte['statut'];

    if ($statut === 'valide' && $carte['date_expiration'] < date('Y-m-d')) {
        $statut = 'expirée';
    }
}

$nomComplet = $carte
    ? trim($carte['nom'] . ' ' . ($carte['postnom'] ?? '') . ' ' . $carte['prenom'])
    : '';

$photo = ($carte && !empty($carte['photo']))
    ? 'uploads/agents/' . basename($carte['photo'])
    : '';

$estValide = $carte && $statut === 'valide';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vérification de carte - MHDP</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    min-height: 100vh;
    background: #edf2ef;
    font-family: Arial, sans-serif;
    color: #24364b;
}

.container {
    width: 100%;
    max-width: 520px;
    margin: 30px auto;
    background: white;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(0,0,0,.10);
}

.header {
    background: #0c478f;
    color: white;
    text-align: center;
    padding: 25px 15px;
    border-bottom: 5px solid #c7a34b;
}

.header img {
    width: 75px;
    height: 75px;
    object-fit: contain;
    background: white;
    border-radius: 50%;
    padding: 5px;
}

.header h1 {
    margin: 10px 0 5px;
    font-size: 23px;
}

.header p {
    margin: 0;
    font-size: 11px;
}

.content {
    padding: 25px;
}

.result {
    padding: 15px;
    text-align: center;
    border-radius: 8px;
    margin-bottom: 22px;
    font-weight: bold;
}

.result.valide {
    background: #dff5e7;
    color: #176b39;
}

.result.invalide {
    background: #fde5e5;
    color: #a32121;
}

.result.warning {
    background: #fff0d5;
    color: #895b0a;
}

.result .symbol {
    display: block;
    font-size: 30px;
    margin-bottom: 8px;
}

.agent {
    display: flex;
    gap: 18px;
    align-items: center;
    margin-bottom: 22px;
}

.agent img {
    width: 105px;
    height: 125px;
    object-fit: cover;
    border-radius: 8px;
    border: 3px solid #c7a34b;
}

.agent h2 {
    color: #123e35;
    font-size: 18px;
    margin: 0 0 8px;
    text-transform: uppercase;
}

.agent p {
    margin: 5px 0;
    font-size: 13px;
}

.details {
    border-top: 1px solid #e3e9e5;
}

.details p {
    padding: 11px 0;
    margin: 0;
    border-bottom: 1px solid #e3e9e5;
    font-size: 14px;
    display: flex;
    justify-content: space-between;
    gap: 12px;
}

.details strong {
    color: #123e35;
}

.footer {
    padding: 16px;
    text-align: center;
    background: #05136f;
    color: white;
    font-size: 11px;
}

@media(max-width: 400px) {
    .agent {
        gap: 12px;
    }

    .agent img {
        width: 85px;
        height: 105px;
    }

    .details p {
        font-size: 12px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <img src="images/logo-mhdp.png" alt="Logo MHDP">
        <h1>MHDP</h1>
        <p>MISSION FOR HUMAN DIGNITY AND PROTECTION</p>
        <p>VÉRIFICATION DES CARTES DE SERVICE</p>
    </div>

    <div class="content">

        <?php if ($erreur): ?>

            <div class="result invalide">
                <span class="symbol">✕</span>
                <?= h($erreur) ?>
            </div>

            <p style="text-align:center;font-size:13px;">
                Veuillez contacter l'administration de MHDP pour obtenir des informations complémentaires.
            </p>

        <?php else: ?>

            <?php if ($statut === 'valide'): ?>

                <div class="result valide">
                    <span class="symbol">✓</span>
                    CARTE AUTHENTIQUE ET VALIDE
                </div>

            <?php elseif ($statut === 'suspendue'): ?>

                <div class="result warning">
                    <span class="symbol">!</span>
                    CARTE SUSPENDUE
                </div>

            <?php elseif ($statut === 'revoquee'): ?>

                <div class="result invalide">
                    <span class="symbol">✕</span>
                    CARTE RÉVOQUÉE
                </div>

            <?php else: ?>

                <div class="result invalide">
                    <span class="symbol">!</span>
                    CARTE EXPIRÉE
                </div>

            <?php endif; ?>

            <div class="agent">

                <?php if ($photo): ?>
                    <img src="<?= h($photo) ?>" alt="Photo de l'agent">
                <?php endif; ?>

                <div>
                    <h2><?= h($nomComplet) ?></h2>
                    <p><strong>Fonction :</strong> <?= h($carte['fonction']) ?></p>
                    <p><strong>Matricule :</strong> <?= h($carte['matricule']) ?></p>
                </div>

            </div>

            <div class="details">

                <p>
                    <strong>Numéro de carte</strong>
                    <span><?= h($carte['numero_carte']) ?></span>
                </p>

                <p>
                    <strong>Département</strong>
                    <span><?= h($carte['departement'] ?: 'Non renseigné') ?></span>
                </p>

                <p>
                    <strong>Date de délivrance</strong>
                    <span><?= dateFr($carte['date_delivrance']) ?></span>
                </p>

                <p>
                    <strong>Date d'expiration</strong>
                    <span><?= dateFr($carte['date_expiration']) ?></span>
                </p>

                <p>
                    <strong>Statut</strong>
                    <span><?= h(strtoupper($statut)) ?></span>
                </p>

            </div>

        <?php endif; ?>

    </div>

    <div class="footer">
        MHDP — DOCUMENT DE VÉRIFICATION OFFICIEL
    </div>

</div>

</body>
</html>
