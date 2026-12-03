
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: agents.php');
    exit;
}

verify_csrf();

$db = getDatabaseConnection();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: agents.php?error=invalid');
    exit;
}

try {
    // Vérifier que l'agent existe
    $stmt = $db->prepare("SELECT id FROM agents WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $agent = $stmt->fetch();

    if (!$agent) {
        header('Location: agents.php?error=notfound');
        exit;
    }

    // Vérifier si l'agent possède des cartes
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM cartes_service
        WHERE agent_id = ?
    ");
    $stmt->execute([$id]);

    $nombreCartes = (int)$stmt->fetchColumn();

    if ($nombreCartes > 0) {
        header('Location: agents.php?error=hascards');
        exit;
    }

    // Supprimer l'agent uniquement s'il ne possède aucune carte
    $stmt = $db->prepare("DELETE FROM agents WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: agents.php?deleted=1');
    exit;

} catch (Throwable $e) {
    header('Location: agents.php?error=delete');
    exit;
}
