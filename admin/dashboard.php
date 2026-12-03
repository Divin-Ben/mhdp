
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$db = getDatabaseConnection();

$stats = [
    'publications' => (int)$db->query(
        'SELECT COUNT(*) FROM publications'
    )->fetchColumn(),

    'published' => (int)$db->query(
        "SELECT COUNT(*) FROM publications WHERE status='published'"
    )->fetchColumn(),

    'messages' => (int)$db->query(
        "SELECT COUNT(*) FROM messages WHERE status='unread'"
    )->fetchColumn(),

    'agents' => (int)$db->query(
        'SELECT COUNT(*) FROM agents'
    )->fetchColumn(),

    'cartes_valides' => (int)$db->query(
        "SELECT COUNT(*) FROM cartes_service
         WHERE statut='valide' AND date_expiration >= CURDATE()"
    )->fetchColumn(),

    'cartes_suspendues' => (int)$db->query(
        "SELECT COUNT(*) FROM cartes_service
         WHERE statut IN ('suspendue','revoquee')"
    )->fetchColumn(),
];

$recent = $db->query(
    'SELECT id, title, category, status, created_at
     FROM publications
     ORDER BY created_at DESC
     LIMIT 6'
)->fetchAll();

admin_header('Tableau de bord');
?>

<section class="welcome-banner">
    <h2>Bienvenue dans votre espace d'administration MHDP 👋</h2>
    <p>
        Gérez vos publications, vos agents, vos cartes de service
        et les messages reçus par votre organisation.
    </p>
</section>

<section class="cards">

    <div class="stat">
        <div class="stat-icon">▤</div>
        <div>
            <span>Total des publications</span>
            <strong><?= $stats['publications'] ?></strong>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon">✓</div>
        <div>
            <span>Publications en ligne</span>
            <strong><?= $stats['published'] ?></strong>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon">✉</div>
        <div>
            <span>Messages non lus</span>
            <strong><?= $stats['messages'] ?></strong>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon">👥</div>
        <div>
            <span>Total des agents</span>
            <strong><?= $stats['agents'] ?></strong>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon">🪪</div>
        <div>
            <span>Cartes valides</span>
            <strong><?= $stats['cartes_valides'] ?></strong>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon">⚠</div>
        <div>
            <span>Cartes suspendues ou révoquées</span>
            <strong><?= $stats['cartes_suspendues'] ?></strong>
        </div>
    </div>

</section>

<section class="panel">
    <h2>Gestion des cartes de service</h2>

    <div class="actions">
        <a class="btn" href="agent-add.php">
            ＋ Enregistrer un agent
        </a>

        <a class="btn secondary" href="agents.php">
            Consulter les agents
        </a>

        <a class="btn secondary" href="cartes.php">
            Gérer les cartes de service
        </a>
    </div>
</section>

<section class="panel">
    <h2>Accès rapide</h2>

    <div class="actions">
        <a class="btn" href="publication-edit.php">
            ＋ Nouvelle publication
        </a>

        <a class="btn secondary" href="messages.php">
            Consulter la messagerie
        </a>

        <a class="btn secondary"
           href="../index.php"
           target="_blank"
           rel="noopener">
            Voir le site public ↗
        </a>
    </div>
</section>

<section class="panel">
    <h2>Publications récentes</h2>

    <?php if (!$recent): ?>

        <div class="empty">
            Aucune publication pour le moment.
        </div>

    <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Type</th>
                        <th>État</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($recent as $p): ?>
                        <tr>
                            <td><?= admin_escape($p['title']) ?></td>

                            <td><?= admin_escape($p['category']) ?></td>

                            <td>
                                <span class="status <?= admin_escape($p['status']) ?>">
                                    <?= admin_escape($p['status']) ?>
                                </span>
                            </td>

                            <td><?= admin_escape($p['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</section>

<?php admin_footer(); ?>
