
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // 1. MENU DE NAVIGATION
    // =====================================

    const menuToggle = document.getElementById("menuToggle");
    const mainNav = document.getElementById("mainNav");
    const year = document.getElementById("year");

    if (year) {
        year.textContent = new Date().getFullYear();
    }

    if (menuToggle && mainNav) {

        menuToggle.addEventListener("click", () => {
            const isOpen = mainNav.classList.toggle("active");

            menuToggle.setAttribute("aria-expanded", String(isOpen));

            menuToggle.setAttribute(
                "aria-label",
                isOpen ? "Close navigation" : "Open navigation"
            );
        });

        mainNav.querySelectorAll("a").forEach(link => {
            link.addEventListener("click", () => {
                mainNav.classList.remove("active");
                menuToggle.setAttribute("aria-expanded", "false");
            });
        });

        document.addEventListener("keydown", event => {
            if (event.key === "Escape") {
                mainNav.classList.remove("active");
                menuToggle.setAttribute("aria-expanded", "false");
            }
        });
    }

    // =====================================
    // 2. TRADUCTIONS FRANÇAIS / ANGLAIS
    // =====================================

    const translations = {

        "Agir pour la dignité, la sécurité et des communautés plus fortes":
        "Working for dignity, safety and stronger communities",

        "Contactez-nous": "Contact us",

        "MISSION POUR LA DIGNITÉ HUMAINE ET LA PROTECTION":
        "MISSION FOR HUMAN DIGNITY AND PROTECTION",

        "Ouvrir la navigation": "Open navigation",
        "Fermer la navigation": "Close navigation",

        "À propos": "About us",
        "Nos actions": "Our work",
        "Nos projets": "Our projects",
        "Actualités": "News",
        "Contact": "Contact",
        "Nous contacter": "Contact us",

        "DIGNITÉ • PROTECTION • ESPOIR":
        "DIGNITY • PROTECTION • HOPE",

        "Chaque personne mérite de vivre dans la":
        "Every person deserves to live in",

        "dignité.": "dignity.",

        "Nous travaillons aux côtés des communautés pour promouvoir la dignité humaine, protéger les personnes exposées aux risques et favoriser des conditions de vie plus sûres et résilientes.":
        "We work alongside communities to promote human dignity, protect people at risk and foster safer and more resilient living conditions.",

        "Découvrir notre mission": "Discover our mission",
        "Découvrir nos actions": "Discover our work",

        "Un engagement en faveur des personnes, de la dignité et de la protection.":
        "A commitment to people, dignity and protection.",

        "QUI SOMMES-NOUS ?": "WHO ARE WE?",

        "La dignité n'est pas un privilège.":
        "Dignity is not a privilege.",

        "C'est un droit humain.": "It is a human right.",

        "Mission for Human Dignity and Protection (MHDP) est présentée ici comme une initiative humanitaire et de protection axée sur les communautés. Notre objectif est de contribuer à créer des conditions dans lesquelles chaque personne est respectée, protégée et accompagnée dans la reconstruction de sa vie.":
        "Mission for Human Dignity and Protection (MHDP) is presented here as a humanitarian and community-focused protection initiative. Our goal is to help create conditions in which everyone is respected, protected and supported in rebuilding their lives.",

        "Découvrir nos valeurs": "Discover our values",

        "Contenu de démonstration — remplacez ce texte par la présentation officielle et vérifiée de l'organisation.":
        "Demonstration content — replace this text with the organization's official and verified presentation.",

        "Respect": "Respect",
        "Reconnaître la valeur, la voix et les droits de chaque personne.":
        "Recognize the value, voice and rights of every person.",

        "Protection": "Protection",
        "Promouvoir la sécurité et réduire les risques auxquels sont exposées les personnes vulnérables.":
        "Promote safety and reduce the risks faced by vulnerable people.",

        "Solidarité": "Solidarity",
        "Être à l'écoute des communautés et travailler ensemble pour un changement durable.":
        "Listen to communities and work together for lasting change.",

        "NOS DOMAINES D'INTERVENTION": "OUR AREAS OF INTERVENTION",
        "Nos domaines": "Our areas",
        "d'action.": "of action.",

        "Nos domaines d'intervention doivent répondre aux besoins réels des communautés que nous accompagnons et respecter le mandat officiel de l'organisation.":
        "Our areas of intervention must address the real needs of the communities we support and respect the organization's official mandate.",

        "Protection communautaire": "Community protection",

        "Promouvoir des environnements plus sûrs et faciliter l'accès aux informations relatives à la protection des personnes exposées aux risques.":
        "Promote safer environments and facilitate access to information about protecting people at risk.",

        "Assistance humanitaire": "Humanitarian assistance",

        "Soutenir les initiatives communautaires face aux besoins urgents, dans le respect de la dignité et de la solidarité humaine.":
        "Support community initiatives in response to urgent needs, while respecting human dignity and solidarity.",

        "Droits humains et sensibilisation":
        "Human rights and awareness",

        "Encourager la connaissance des droits humains, l'inclusion et le respect de toutes les personnes.":
        "Promote awareness of human rights, inclusion and respect for everyone.",

        "Domaines illustratifs uniquement. Confirmer les programmes réellement menés par l'organisation avant publication.":
        "Illustrative areas only. Confirm the programs actually carried out by the organization before publication.",

        "Une communauté devient plus forte lorsque chaque personne est reconnue, écoutée et protégée.":
        "A community becomes stronger when everyone is recognized, heard and protected.",

        "NOTRE ENGAGEMENT": "OUR COMMITMENT",

        "DE L'ENGAGEMENT À L'ACTION": "FROM COMMITMENT TO ACTION",
        "Nos réalisations et": "Our achievements and",
        "projets.": "projects.",

        "Découvrez les actions, réalisations et projets que MHDP choisit de partager avec le public.":
        "Discover the activities, achievements and projects that MHDP shares with the public.",

        "RÉALISATION": "ACHIEVEMENT",
        "PROJET": "PROJECT",
        "Lire la suite": "Read more",

        "Nos actions seront bientôt présentées ici.":
        "Our activities will be presented here soon.",

        "Les réalisations et projets publiés par l'équipe MHDP apparaîtront dans cette rubrique.":
        "Achievements and projects published by the MHDP team will appear in this section.",

        "INFORMATIONS ET VIE DE L'ORGANISATION":
        "ORGANIZATIONAL NEWS AND INFORMATION",

        "Les actualités": "The news",
        "de MHDP.": "from MHDP.",

        "Retrouvez les annonces et informations publiées par MHDP.":
        "Find announcements and information published by MHDP.",

        "ACTUALITÉ": "NEWS",

        "Aucune actualité publiée pour le moment.":
        "No news has been published yet.",

        "Les prochaines actualités de MHDP apparaîtront automatiquement dans cette rubrique.":
        "The latest MHDP news will automatically appear in this section.",

        "RESTONS EN CONTACT": "STAY IN TOUCH",

        "Construire des communautés plus sûres":
        "Building safer communities",

        "commence ensemble.": "starts together.",

        "Pour toute demande d'information, de collaboration ou de renseignement concernant MHDP, contactez-nous.":
        "For any information, collaboration or inquiries concerning MHDP, please contact us.",

        "COURRIEL": "EMAIL",

        "Coordonnées de démonstration — remplacez-les par les coordonnées officielles avant la publication.":
        "Demonstration contact details — replace them with the official details before publication.",

        "Votre nom": "Your name",
        "Adresse e-mail": "Email address",

        "Comment pouvons-nous vous aider ?":
        "How can we help you?",

        "Écrivez votre message...": "Write your message...",

        "Envoyer le message": "Send message",

        "Restaurer la dignité. Protéger les vies.":
        "Restoring dignity. Protecting lives.",

        "Tous droits réservés.": "All rights reserved.",

        "Site web de démonstration · Actualiser les contenus avant le lancement.":
        "Demonstration website · Update the content before launch.",

        "Veuillez vérifier les informations saisies.":
        "Please check the information you entered.",

        "Votre message dépasse la longueur autorisée.":
        "Your message exceeds the allowed length.",

        "Merci ! Votre message a bien été envoyé à MHDP.":
        "Thank you! Your message has been successfully sent to MHDP.",

        "Le service de messagerie est momentanément indisponible. Réessayez plus tard.":
        "The messaging service is temporarily unavailable. Please try again later."
    };

    // =====================================
    // 3. CHANGEMENT DE LANGUE
    // =====================================

    const languageToggle = document.getElementById("languageToggle");

    if (!languageToggle) return;

    let currentLanguage =
        localStorage.getItem("mhdp-language") || "fr";

    if (currentLanguage !== "fr" && currentLanguage !== "en") {
        currentLanguage = "fr";
    }

    const originalTexts = new WeakMap();

    function translatePage(language) {

        // Traduire les textes sans supprimer les éléments HTML.
        const walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT
        );

        let node;

        while (node = walker.nextNode()) {

            const parent = node.parentElement;

            if (!parent) continue;

            if (
                parent.closest("script, style, noscript") ||
                parent.closest("#languageToggle")
            ) {
                continue;
            }

            if (!originalTexts.has(node)) {
                originalTexts.set(node, node.nodeValue);
            }

            const original = originalTexts.get(node);
            const key = original.trim();

            if (language === "fr") {
                node.nodeValue = original;
            } else if (translations[key]) {

                const leading = original.match(/^\s*/)[0];
                const trailing = original.match(/\s*$/)[0];

                node.nodeValue =
                    leading + translations[key] + trailing;
            }
        }

        // Traduire les champs de formulaire.
        document.querySelectorAll("[placeholder]").forEach(element => {

            if (!element.dataset.originalPlaceholder) {
                element.dataset.originalPlaceholder =
                    element.getAttribute("placeholder");
            }

            const original = element.dataset.originalPlaceholder;

            element.setAttribute(
                "placeholder",
                language === "fr"
                    ? original
                    : (translations[original] || original)
            );
        });

        // Traduire les textes alternatifs et les descriptions.
        document.querySelectorAll("[aria-label]").forEach(element => {

            if (!element.dataset.originalAria) {
                element.dataset.originalAria =
                    element.getAttribute("aria-label");
            }

            const original = element.dataset.originalAria;

            element.setAttribute(
                "aria-label",
                language === "fr"
                    ? original
                    : (translations[original] || original)
            );
        });

        languageToggle.textContent = language.toUpperCase();

        languageToggle.setAttribute(
            "aria-label",
            language === "fr" ? "Change language" : "Changer de langue"
        );

        document.documentElement.lang = language;

        localStorage.setItem("mhdp-language", language);
    }

    languageToggle.addEventListener("click", () => {

        currentLanguage = currentLanguage === "fr" ? "en" : "fr";

        translatePage(currentLanguage);

    });

    // Appliquer la langue enregistrée au chargement.
    translatePage(currentLanguage);

    // =====================================
    // 4. FORMULAIRE DE CONTACT
    // Le traitement reste effectué par PHP.
    // =====================================

});
