
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM agents WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$agent = $stmt->fetch();

if (!$agent) {
    http_response_code(404);
    admin_header('Agent introuvable');
    echo '<section class="panel"><p>Agent introuvable.</p><a href="agents.php" class="btn">Retour aux agents</a></section>';
    admin_footer();
    exit;
}

$stmt = $db->prepare("
    SELECT *
    FROM cartes_service
    WHERE agent_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$id]);
$cartes = $stmt->fetchAll();

function afficherDateAgent($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : 'Non renseignée';
}

admin_header('Fiche de l’agent');
?>

<section class="welcome-banner">
    <h2>Fiche complète de l'agent</h2>
    <p>Informations administratives et cartes de service.</p>
</section>

<section class="panel">

    <div class="actions" style="justify-content:space-between;margin-bottom:20px">
        <a href="agents.php" class="btn secondary">
            ← Retour aux agents
        </a>

        <a href="agent-edit.php?id=<?= (int)$agent['id'] ?>" class="btn">
            Modifier cet agent
        </a>
    </div>

    <div style="display:flex;gap:25px;align-items:center;flex-wrap:wrap;margin-bottom:25px">

        <?php if (!empty($agent['photo'])): ?>
            <img
                src="../<?= admin_escape($agent['photo']) ?>"
                alt="Photo de l'agent"
                style="width:140px;height:160px;object-fit:cover;border-radius:10px;border:3px solid #3679c9"
            >
        <?php else: ?>
            <div style="width:140px;height:160px;background:#eef4fb;display:flex;align-items:center;justify-content:center;border-radius:10px">
                Aucune photo
            </div>
        <?php endif; ?>

        <div>
            <h2 style="color:#123b70;margin-bottom:8px">
                <?= admin_escape(
                    $agent['nom'] . ' ' .
                    ($agent['postnom'] ?? '') . ' ' .
                    $agent['prenom']
                ) ?>
            </h2>

            <p><strong>Matricule :</strong> <?= admin_escape($agent['matricule']) ?></p>
            <p><strong>Fonction :</strong> <?= admin_escape($agent['fonction']) ?></p>
            <p><strong>Département :</strong> <?= admin_escape($agent['departement'] ?: 'Non renseigné') ?></p>
        </div>

    </div>

    <h3 style="color:#123b70">Informations personnelles</h3>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th>Sexe</th>
                    <td><?= admin_escape($agent['sexe'] ?: 'Non renseigné') ?></td>
                </tr>
                <tr>
                    <th>Date de naissance</th>
                    <td><?= afficherDateAgent($agent['date_naissance']) ?></td>
                </tr>
                <tr>
                    <th>Téléphone</th>
                    <td><?= admin_escape($agent['telephone'] ?: 'Non renseigné') ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= admin_escape($agent['email'] ?: 'Non renseigné') ?></td>
                </tr>
                <tr>
                    <th>Adresse</th>
                    <td><?= admin_escape($agent['adresse'] ?: 'Non renseignée') ?></td>
                </tr>
                <tr>
                    <th>Date d'enregistrement</th>
                    <td><?= afficherDateAgent($agent['created_at']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <h3 style="color:#123b70;margin-top:30px">
        Cartes de service (<?= count($cartes) ?>)
    </h3>

    <?php if (!$cartes): ?>

        <div class="empty">
            Aucune carte de service enregistrée pour cet agent.
        </div>

    <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Numéro de carte</th>
                        <th>Délivrance</th>
                        <th>Expiration</th>
                        <th>Statut</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($cartes as $carte): ?>
                        <tr>
                            <td><?= admin_escape($carte['numero_carte']) ?></td>
                            <td><?= afficherDateAgent($carte['date_delivrance']) ?></td>
                            <td><?= afficherDateAgent($carte['date_expiration']) ?></td>
                            <td><?= admin_escape(strtoupper($carte['statut'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</section>

<?php admin_footer(); ?>
