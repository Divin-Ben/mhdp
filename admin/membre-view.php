
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM membres WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$membre = $stmt->fetch();

if (!$membre) {
    http_response_code(404);
    admin_header('Membre introuvable');
    echo '<section class="panel">
        <p>Membre introuvable.</p>
        <a href="membres.php" class="btn">Retour aux membres</a>
    </section>';
    admin_footer();
    exit;
}

$stmt = $db->prepare("
    SELECT *
    FROM cartes_membres
    WHERE membre_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$id]);
$cartes = $stmt->fetchAll();

function dateMembre($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : 'Non renseignée';
}

admin_header('Fiche du membre');
?>

<section class="welcome-banner">
    <h2>Fiche complète du membre</h2>
    <p>Informations administratives et cartes de membre.</p>
</section>

<section class="panel">

    <div class="actions" style="justify-content:space-between;margin-bottom:20px">

        <a href="membres.php" class="btn secondary">
            ← Retour aux membres
        </a>

        <a href="membre-edit.php?id=<?= (int)$membre['id'] ?>" class="btn">
            Modifier ce membre
        </a>

    </div>

    <div style="display:flex;gap:25px;align-items:center;flex-wrap:wrap;margin-bottom:25px">

        <?php if (!empty($membre['photo'])): ?>

            <img
                src="../<?= admin_escape($membre['photo']) ?>"
                alt="Photo du membre"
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
                    $membre['nom'] . ' ' .
                    ($membre['postnom'] ?? '') . ' ' .
                    $membre['prenom']
                ) ?>
            </h2>

            <p><strong>Numéro :</strong> <?= admin_escape($membre['numero_membre']) ?></p>

            <p><strong>Catégorie :</strong> <?= admin_escape($membre['categorie'] ?: 'Non renseignée') ?></p>

            <p><strong>Statut :</strong> <?= admin_escape(strtoupper($membre['statut'])) ?></p>

        </div>

    </div>

    <h3 style="color:#123b70">Informations personnelles</h3>

    <div class="table-wrap">

        <table>

            <tbody>

                <tr>
                    <th>Sexe</th>
                    <td><?= admin_escape($membre['sexe'] ?: 'Non renseigné') ?></td>
                </tr>

                <tr>
                    <th>Date de naissance</th>
                    <td><?= dateMembre($membre['date_naissance']) ?></td>
                </tr>

                <tr>
                    <th>Téléphone</th>
                    <td><?= admin_escape($membre['telephone'] ?: 'Non renseigné') ?></td>
                </tr>

                <tr>
                    <th>Email</th>
                    <td><?= admin_escape($membre['email'] ?: 'Non renseigné') ?></td>
                </tr>

                <tr>
                    <th>Adresse</th>
                    <td><?= admin_escape($membre['adresse'] ?: 'Non renseignée') ?></td>
                </tr>

                <tr>
                    <th>Profession</th>
                    <td><?= admin_escape($membre['profession'] ?: 'Non renseignée') ?></td>
                </tr>

                <tr>
                    <th>Date d'adhésion</th>
                    <td><?= dateMembre($membre['date_adhesion']) ?></td>
                </tr>

                <tr>
                    <th>Date d'enregistrement</th>
                    <td><?= dateMembre($membre['created_at']) ?></td>
                </tr>

            </tbody>

        </table>

    </div>

    <h3 style="color:#123b70;margin-top:30px">
        Cartes de membre (<?= count($cartes) ?>)
    </h3>

    <?php if (!$cartes): ?>

        <div class="empty">
            Aucune carte de membre enregistrée pour le moment.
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

                            <td><?= dateMembre($carte['date_delivrance']) ?></td>

                            <td><?= dateMembre($carte['date_expiration']) ?></td>

                            <td><?= admin_escape(strtoupper($carte['statut'])) ?></td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>

<?php admin_footer(); ?>
