
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$search = trim($_GET['search'] ?? '');

$sql = "SELECT m.*,
        (SELECT COUNT(*) FROM cartes_membres c
         WHERE c.membre_id = m.id) AS nombre_cartes
        FROM membres m";

$params = [];

if ($search !== '') {
    $sql .= " WHERE m.numero_membre LIKE :search
              OR m.nom LIKE :search
              OR m.postnom LIKE :search
              OR m.prenom LIKE :search
              OR m.telephone LIKE :search
              OR m.email LIKE :search";

    $params[':search'] = '%' . $search . '%';
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$membres = $stmt->fetchAll();

admin_header('Gestion des membres');
?>

<section class="welcome-banner">
    <h2>Gestion des membres MHDP</h2>
    <p>Consultez et gérez les informations des membres de notre organisation.</p>
</section>

<section class="panel">

    <div class="actions" style="justify-content:space-between;align-items:center">

        <h2>Liste des membres (<?= count($membres) ?>)</h2>

        <div class="actions">

            <a href="./dashboard.php" class="btn secondary">
                ⌂ Tableau de bord
            </a>

            <a href="membre-add.php" class="btn">
                ＋ Ajouter un membre
            </a>

        </div>

    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="message success">
            Opération effectuée avec succès.
        </div>
    <?php endif; ?>

    <form method="GET" class="actions" style="margin:20px 0">

        <input
            type="search"
            name="search"
            placeholder="Rechercher un membre..."
            value="<?= admin_escape($search) ?>"
            style="max-width:350px"
        >

        <button type="submit" class="btn secondary">
            Rechercher
        </button>

        <?php if ($search !== ''): ?>
            <a href="membres.php" class="btn secondary">
                Effacer
            </a>
        <?php endif; ?>

    </form>

    <?php if (!$membres): ?>

        <div class="empty">
            Aucun membre enregistré pour le moment.
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Numéro</th>
                        <th>Nom complet</th>
                        <th>Téléphone</th>
                        <th>Catégorie</th>
                        <th>Cartes</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($membres as $membre): ?>

                        <tr>

                            <td>
                                <?php if (!empty($membre['photo'])): ?>

                                    <img
                                        src="../<?= admin_escape($membre['photo']) ?>"
                                        alt="Photo du membre"
                                        width="45"
                                        height="45"
                                        style="object-fit:cover;border-radius:50%"
                                    >

                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= admin_escape($membre['numero_membre']) ?>
                            </td>

                            <td>
                                <?= admin_escape(
                                    $membre['nom'] . ' ' .
                                    ($membre['postnom'] ?? '') . ' ' .
                                    $membre['prenom']
                                ) ?>
                            </td>

                            <td>
                                <?= admin_escape($membre['telephone'] ?? '') ?>
                            </td>

                            <td>
                                <?= admin_escape($membre['categorie'] ?: 'Non renseignée') ?>
                            </td>

                            <td>
                                <?= (int)$membre['nombre_cartes'] ?>
                            </td>

                            <td>
                                <?php
                                $couleur = [
                                    'actif' => '#16733c',
                                    'suspendu' => '#b7791f',
                                    'inactif' => '#a32121'
                                ][$membre['statut']] ?? '#555';
                                ?>

                                <span style="
                                    background:<?= $couleur ?>;
                                    color:white;
                                    padding:5px 9px;
                                    border-radius:20px;
                                    font-size:12px;
                                ">
                                    <?= admin_escape(strtoupper($membre['statut'])) ?>
                                </span>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        href="membre-view.php?id=<?= (int)$membre['id'] ?>"
                                        class="btn"
                                    >
                                        Voir
                                    </a>

                                    <a
                                        href="membre-edit.php?id=<?= (int)$membre['id'] ?>"
                                        class="btn secondary"
                                    >
                                        Modifier
                                    </a>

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
