
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$search = trim($_GET['search'] ?? '');

$sql = "SELECT a.*,
        (SELECT COUNT(*) FROM cartes_service c
         WHERE c.agent_id = a.id) AS nombre_cartes
        FROM agents a";

$params = [];

if ($search !== '') {
    $sql .= " WHERE a.nom LIKE :search
              OR a.postnom LIKE :search
              OR a.prenom LIKE :search
              OR a.matricule LIKE :search
              OR a.fonction LIKE :search";

    $params[':search'] = '%' . $search . '%';
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$agents = $stmt->fetchAll();

admin_header('Gestion des agents');
?>

<section class="welcome-banner">
    <h2>Gestion des agents MHDP</h2>
    <p>Consultez et gérez les informations des membres de votre organisation.</p>
</section>

<section class="panel">

    <div class="actions" style="justify-content:space-between">
        <h2>Liste des agents (<?= count($agents) ?>)</h2>

        <div class="actions">
            <a href="./dashboard.php" class="btn secondary">
                ⌂ Tableau de bord
            </a>

            <a href="agent-add.php" class="btn">
                ＋ Ajouter un agent
            </a>
        </div>
    </div>

    <form method="GET" class="actions" style="margin:20px 0">

        <input
            type="search"
            name="search"
            placeholder="Rechercher par nom, matricule ou fonction..."
            value="<?= admin_escape($search) ?>"
            style="max-width:350px"
        >

        <button type="submit" class="btn secondary">
            Rechercher
        </button>

        <?php if ($search !== ''): ?>
            <a href="agents.php" class="btn secondary">Effacer</a>
        <?php endif; ?>

    </form>
<?php if (isset($_GET['deleted'])): ?>
    <div class="message success">
        Agent supprimé avec succès.
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="message error">
        <?php
        $messages = [
            'invalid' => 'Identifiant invalide.',
            'notfound' => 'Agent introuvable.',
            'hascards' => 'Impossible de supprimer cet agent : il possède déjà des cartes de service.',
            'delete' => 'Une erreur est survenue pendant la suppression.'
        ];

        echo admin_escape(
            $messages[$_GET['error']] ?? 'Une erreur est survenue.'
        );
        ?>
    </div>
<?php endif; ?>
    <?php if (!$agents): ?>

        <div class="empty">
            Aucun agent trouvé.
        </div>

    <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Matricule</th>
                        <th>Nom complet</th>
                        <th>Fonction</th>
                        <th>Téléphone</th>
                        <th>Cartes</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($agents as $agent): ?>
                        <tr>
                            <td>
                                <?php if (!empty($agent['photo'])): ?>
                                    <img
                                        src="../<?= admin_escape($agent['photo']) ?>"
                                        alt="Photo de l'agent"
                                        width="45"
                                        height="45"
                                        style="object-fit:cover;border-radius:50%"
                                    >
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td><?= admin_escape($agent['matricule']) ?></td>

                            <td>
                                <?= admin_escape(
                                    $agent['nom'] . ' ' .
                                    ($agent['postnom'] ?? '') . ' ' .
                                    $agent['prenom']
                                ) ?>
                            </td>

                            <td><?= admin_escape($agent['fonction']) ?></td>

                            <td><?= admin_escape($agent['telephone'] ?? '') ?></td>

                            <td><?= (int)$agent['nombre_cartes'] ?></td>

                            <td>
    <div class="actions">

        <a
            href="agent-view.php?id=<?= (int)$agent['id'] ?>"
            class="btn"
        >
            Voir
        </a>

        <a
            href="agent-edit.php?id=<?= (int)$agent['id'] ?>"
            class="btn secondary"
        >
            Modifier
        </a>

        <form
            method="POST"
            action="agent-delete.php"
            onsubmit="return confirm('Voulez-vous vraiment supprimer cet agent ? Cette action est définitive.');"
            style="display:inline"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= admin_escape(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int)$agent['id'] ?>"
            >

            <button
                type="submit"
                class="btn"
                style="background:#dc3545;color:white;border:none"
            >
                Supprimer
            </button>
        </form>

    </div>
</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</section>

<?php admin_footer(); ?>
