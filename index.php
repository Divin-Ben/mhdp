<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
$feedback = '';
$feedbackType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'contact') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $feedback = 'Veuillez vérifier les informations saisies.';
        $feedbackType = 'error';
    } elseif (mb_strlen($name) > 120 || mb_strlen($email) > 190 || mb_strlen($message) > 5000) {
        $feedback = 'Votre message dépasse la longueur autorisée.';
        $feedbackType = 'error';
    } else {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare("INSERT INTO messages (sender_name, sender_email, message_body, status, created_at) VALUES (:name, :email, :message, 'unread', NOW())");
            $stmt->execute([':name' => $name, ':email' => $email, ':message' => $message]);
            $feedback = 'Merci ! Votre message a bien été envoyé à MHDP.';
            $feedbackType = 'success';
            $_POST = [];
        } catch (Throwable $e) {
            error_log('MHDP contact form error: ' . $e->getMessage());
            $feedback = 'Le service de messagerie est momentanément indisponible. Réessayez plus tard.';
            $feedbackType = 'error';
        }
    }
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Publications visibles sur le site public : seules les publications publiées sont affichées.
$publicProjects = [];
$publicNews = [];
try {
    $publicDb = getDatabaseConnection();
    $stmt = $publicDb->prepare("SELECT id, title, slug, category, summary, content, image_path, published_at FROM publications WHERE status = 'published' AND category IN ('realisation','projet') ORDER BY COALESCE(published_at, created_at) DESC, id DESC");
    $stmt->execute();
    $publicProjects = $stmt->fetchAll();
    $stmt = $publicDb->prepare("SELECT id, title, slug, category, summary, content, image_path, published_at FROM publications WHERE status = 'published' AND category = 'actualite' ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 6");
    $stmt->execute();
    $publicNews = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('MHDP public publications error: ' . $e->getMessage());
}
function publication_image(array $publication, string $fallback): string {
    $path = trim((string)($publication['image_path'] ?? ''));
    if ($path !== '' && strpos($path, '..') === false && is_file(__DIR__ . '/' . $path)) {
        return $path;
    }
    return $fallback;
}
function publication_date(array $publication): string {
    $date = $publication['published_at'] ?? null;
    if (!$date) return '';
    $timestamp = strtotime((string)$date);
    return $timestamp ? date('d/m/Y', $timestamp) : '';
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Mission for Human Dignity and Protection — Restaurer la dignité, protéger les vies.">
  <title>MHDP | Mission pour la dignité humaine et la protection</title>
  
  <link rel="icon" type="image/x-icon" href="images/logo-mhdp.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="style.css">
</head>

<body>
  <!-- BARRE SUPERIEURE -->
  <div class="topbar">
    <div class="container topbar-inner">
      <span>Agir pour la dignité, la sécurité et des communautés plus fortes</span>
      <div class="top-links">
        <a href="#contact">Contactez-nous</a>
      <button class="lang-btn" id="languageToggle"
        aria-label="Change language"
        type="button">
    FR
</button>
</div>
</div>
</div>
<header class="site-header">
  <div class="container nav-wrap">

    <a href="#home" class="brand">
      <span class="brand-mark">
        <img
          src="images/logo-mhdp.png"
          alt="Logo officiel de MHDP"
          class="brand-logo"
        >
      </span>

      <span class="brand-text">
        <strong>MHDP</strong>
        <small>MISSION POUR LA DIGNITÉ HUMAINE ET LA PROTECTION</small>
      </span>
    </a>

    <button
      class="menu-toggle"
      id="menuToggle"
      aria-label="Ouvrir la navigation"
      aria-expanded="false"
      aria-controls="mainNav"
    >
      <span></span>
      <span></span>
      <span></span>
    </button>

    <nav class="main-nav" id="mainNav">
      <a href="#about">À propos</a>
      <a href="#work">Nos actions</a>
      <a href="#projects">Nos projets</a>
      <a href="#stories">Actualités</a>
      <a href="#contact">Contact</a>
      <a class="nav-cta" href="#contact">
        Nous contacter <span>↗</span>
      </a>
    </nav>

  </div>
</header>

  <main>

    <!-- SECTION ACCUEIL -->
    <section class="hero" id="home">

      <div class="hero-image" role="img" aria-label="Membres d'une communauté travaillant ensemble"></div>
      <div class="hero-shade"></div>

      <div class="container hero-content">

        <p class="eyebrow light">DIGNITÉ • PROTECTION • ESPOIR</p>

        <h1>
          Chaque personne mérite de vivre dans la <em>dignité.</em>
        </h1>

        <p class="hero-lead">
          Nous travaillons aux côtés des communautés pour promouvoir la dignité humaine, protéger les personnes exposées aux risques et favoriser des conditions de vie plus sûres et résilientes.
        </p>

        <div class="hero-actions">
          <a class="btn btn-primary" href="#about">
            Découvrir notre mission <span>↗</span>
          </a>

          <a class="text-link light-link" href="#work">
            Découvrir nos actions <span>→</span>
          </a>
        </div>

        <div class="hero-note">
          <span class="note-line"></span>
          <span>Un engagement en faveur des personnes, de la dignité et de la protection.</span>
        </div>

      </div>

      <div class="hero-index">01 <span>/</span> 04</div>

    </section>

    <!-- PRESENTATION -->
    <section class="intro section-pad" id="about">

      <div class="container intro-grid">

        <div>
          <p class="eyebrow">QUI SOMMES-NOUS ?</p>

          <h2>
            La dignité n'est pas un privilège. <em>C'est un droit humain.</em>
          </h2>
        </div>

        <div class="intro-copy">

          <p>
            Mission for Human Dignity and Protection (MHDP) est présentée ici comme une initiative humanitaire et de protection axée sur les communautés. Notre objectif est de contribuer à créer des conditions dans lesquelles chaque personne est respectée, protégée et accompagnée dans la reconstruction de sa vie.
          </p>

          <a class="under-link" href="#values">
            Découvrir nos valeurs <span>↗</span>
          </a>

          <p class="demo-note">
            Contenu de démonstration — remplacez ce texte par la présentation officielle et vérifiée de l'organisation.
          </p>

        </div>

      </div>

    </section>

    <!-- NOS VALEURS -->
    <section class="values-band" id="values">

      <div class="container values-grid">

        <div class="value-item">
          <span class="value-no">01</span>
          <h3>Respect</h3>
          <p>Reconnaître la valeur, la voix et les droits de chaque personne.</p>
        </div>

        <div class="value-item">
          <span class="value-no">02</span>
          <h3>Protection</h3>
          <p>Promouvoir la sécurité et réduire les risques auxquels sont exposées les personnes vulnérables.</p>
        </div>

        <div class="value-item">
          <span class="value-no">03</span>
          <h3>Solidarité</h3>
          <p>Être à l'écoute des communautés et travailler ensemble pour un changement durable.</p>
        </div>

      </div>

    </section>

    <!-- DOMAINES D'INTERVENTION -->
    <section class="work section-pad" id="work">

      <div class="container">

        <div class="section-heading">

          <div>
            <p class="eyebrow">NOS DOMAINES D'INTERVENTION</p>
            <h2>Nos domaines <em>d'action.</em></h2>
          </div>

          <p>
            Nos domaines d'intervention doivent répondre aux besoins réels des communautés que nous accompagnons et respecter le mandat officiel de l'organisation.
          </p>

        </div>

        <div class="work-grid">

          <article class="work-card">
            <div class="work-photo photo-one"></div>

            <div class="work-card-body">
              <span>01 /</span>
              <h3>Protection communautaire</h3>
              <p>
                Promouvoir des environnements plus sûrs et faciliter l'accès aux informations relatives à la protection des personnes exposées aux risques.
              </p>
              <a href="#contact" aria-label="En savoir plus sur la protection communautaire">↗</a>
            </div>
          </article>

          <article class="work-card">
            <div class="work-photo photo-two"></div>

            <div class="work-card-body">
              <span>02 /</span>
              <h3>Assistance humanitaire</h3>
              <p>
                Soutenir les initiatives communautaires face aux besoins urgents, dans le respect de la dignité et de la solidarité humaine.
              </p>
              <a href="#contact" aria-label="En savoir plus sur l'assistance humanitaire">↗</a>
            </div>
          </article>

          <article class="work-card">
            <div class="work-photo photo-three"></div>

            <div class="work-card-body">
              <span>03 /</span>
              <h3>Droits humains et sensibilisation</h3>
              <p>
                Encourager la connaissance des droits humains, l'inclusion et le respect de toutes les personnes.
              </p>
              <a href="#contact" aria-label="En savoir plus sur les droits humains">↗</a>
            </div>
          </article>

        </div>

        <p class="demo-note section-note">
          Domaines illustratifs uniquement. Confirmer les programmes réellement menés par l'organisation avant publication.
        </p>

      </div>

    </section>

    <!-- CITATION -->
    <section class="quote-section">

      <div class="container quote-inner">

        <span class="quote-mark">“</span>

        <blockquote>
          Une communauté devient plus forte lorsque chaque personne est reconnue, écoutée et protégée.
        </blockquote>

        <p>NOTRE ENGAGEMENT</p>

      </div>

    </section>

    <!-- REALISATIONS ET PROJETS : contenus gérés depuis l'administration -->
    <section class="projects section-pad" id="projects">
      <div class="container">
        <div class="section-heading">
          <div>
            <p class="eyebrow">DE L'ENGAGEMENT À L'ACTION</p>
            <h2>Nos réalisations et <em>projets.</em></h2>
          </div>
          <p>Découvrez les actions, réalisations et projets que MHDP choisit de partager avec le public.</p>
        </div>

        <?php if ($publicProjects): ?>
          <div class="public-publications-grid">
            <?php foreach ($publicProjects as $publication): ?>
              <article class="public-project-card">
                <a class="public-publication-image" href="publication.php?slug=<?= rawurlencode((string)$publication['slug']) ?>" aria-label="Lire <?= e((string)$publication['title']) ?>">
                  <img src="<?= e(publication_image($publication, 'images/projet.jpg')) ?>" alt="Illustration : <?= e((string)$publication['title']) ?>" loading="lazy">
                </a>
                <div class="public-publication-body">
                  <span class="public-publication-category"><?= $publication['category'] === 'realisation' ? 'RÉALISATION' : 'PROJET' ?><?php if (publication_date($publication)): ?> · <?= e(publication_date($publication)) ?><?php endif; ?></span>
                  <h3><?= e((string)$publication['title']) ?></h3>
                  <p><?= e((string)($publication['summary'] ?: mb_substr(strip_tags((string)$publication['content']), 0, 180) . '…')) ?></p>
                  <a class="under-link" href="publication.php?slug=<?= rawurlencode((string)$publication['slug']) ?>">Lire la suite <span>↗</span></a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="public-empty-state">
            <h3>Nos actions seront bientôt présentées ici.</h3>
            <p>Les réalisations et projets publiés par l'équipe MHDP apparaîtront dans cette rubrique.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ACTUALITES ET TEMOIGNAGES : contenus gérés depuis l'administration -->
    <section class="stories section-pad" id="stories">
      <div class="container">
        <div class="section-heading">
          <div>
            <p class="eyebrow">INFORMATIONS ET VIE DE L'ORGANISATION</p>
            <h2>Les actualités <em>de MHDP.</em></h2>
          </div>
          <p>Retrouvez les annonces et informations publiées par MHDP.</p>
        </div>
        <?php if ($publicNews): ?>
          <div class="public-publications-grid news-grid">
            <?php foreach ($publicNews as $publication): ?>
              <article class="public-project-card public-news-card">
                <a class="public-publication-image" href="publication.php?slug=<?= rawurlencode((string)$publication['slug']) ?>" aria-label="Lire <?= e((string)$publication['title']) ?>">
                  <img src="<?= e(publication_image($publication, 'images/actualite.jpg')) ?>" alt="Illustration : <?= e((string)$publication['title']) ?>" loading="lazy">
                </a>
                <div class="public-publication-body">
                  <span class="public-publication-category">ACTUALITÉ<?php if (publication_date($publication)): ?> · <?= e(publication_date($publication)) ?><?php endif; ?></span>
                  <h3><?= e((string)$publication['title']) ?></h3>
                  <p><?= e((string)($publication['summary'] ?: mb_substr(strip_tags((string)$publication['content']), 0, 180) . '…')) ?></p>
                  <a class="under-link" href="publication.php?slug=<?= rawurlencode((string)$publication['slug']) ?>">Lire la suite <span>↗</span></a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="public-empty-state">
            <h3>Aucune actualité publiée pour le moment.</h3>
            <p>Les prochaines actualités de MHDP apparaîtront automatiquement dans cette rubrique.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- CONTACT -->
    <section class="contact section-pad" id="contact">

      <div class="container contact-grid">

        <div>

          <p class="eyebrow light">RESTONS EN CONTACT</p>

          <h2>
            Construire des communautés plus sûres <em>commence ensemble.</em>
          </h2>

          <p>
            Pour toute demande d'information, de collaboration ou de renseignement concernant MHDP, contactez-nous.
          </p>

          <div class="contact-detail">
            <span>COURRIEL</span>
            <a href="mailto:infomissionforhuman@gmail.com">infomissionforhuman@gmail.com</a>
          </div>

          <p class="demo-note light-note">
            Coordonnées de démonstration — remplacez-les par les coordonnées officielles avant la publication.
          </p>

        </div>

        <form class="contact-form" id="contactForm" method="post" action="index.php#contact">
          <input type="hidden" name="form_type" value="contact">

          <label for="name">Votre nom</label>
          <input id="name" name="name" maxlength="120" required placeholder="Votre nom">

          <label for="email">Adresse e-mail</label>
          <input id="email" name="email" type="email" maxlength="190" required placeholder="infomissionforhuman@gmail.com">

          <label for="message">Comment pouvons-nous vous aider ?</label>
          <textarea id="message" name="message" rows="4" maxlength="5000" required placeholder="Écrivez votre message..."></textarea>

          <button class="btn btn-primary" type="submit">
            Envoyer le message <span>↗</span>
          </button>

          <p class="form-feedback" id="formFeedback" aria-live="polite"><?php if ($feedback !== ''): ?><span class="form-<?php echo e($feedbackType); ?>"><?php echo e($feedback); ?></span><?php endif; ?></p>

        </form>

      </div>

    </section>

  </main>

  <!-- PIED DE PAGE -->
  <footer class="footer">

    <div class="container footer-main">

      <a class="brand footer-brand" href="#home">

    <span class="brand-mark footer-logo-white">
    <img src="images/logo-mhdp.png" alt="Logo officiel de MHDP">
     </span>
        <span class="brand-copy">
          <strong>MHDP</strong>
          <small>MISSION POUR LA DIGNITÉ HUMAINE<br>ET LA PROTECTION</small>
        </span>

      </a>

      <p>Restaurer la dignité. Protéger les vies.</p>

      <div class="footer-links">
        <a href="#about">À propos</a>
        <a href="#work">Nos actions</a>
        <a href="#contact">Contact</a>
      </div>

    </div>

    <div class="container footer-bottom">

      <span>
        © <span id="year"><?php echo date("Y"); ?></span> MHDP.
        Tous droits réservés.
      </span>

      <span>
        Site web de démonstration · Actualiser les contenus avant le lancement.
      </span>

    </div>

  </footer>

  <script src="script.js"></script>

</body>
</html>