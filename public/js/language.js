// ============================================
// SYSTÈME DE TRADUCTION MULTILANGUE
// ============================================

// Stockage des traductions
const translations = {
    'en': {
        // App
        'app.name': 'PolyGlot<span class="text-warning">Mate</span>',
        'app.tagline': 'Master languages together',

        // Sidebar - Learning
        'menu.learning': 'LEARNING',
        'menu.dashboard': 'Dashboard',
        'menu.my_courses': 'My Courses',
        'menu.my_progress': 'My Progress',

        // Sidebar - Practice
        'menu.practice': 'PRACTICE',
        'menu.conversations': 'Conversations',
        'menu.ai_assistant': 'AI Assistant',
        'menu.games': 'Fun Exercises',

        // Sidebar - Interviews
        'menu.interviews': 'INTERVIEWS',
        'menu.interview_prep': 'Interview Preparation',
        'menu.simulations': 'Simulations',

        // Sidebar - Community
        'menu.community': 'COMMUNITY',
        'menu.language_partners': 'Language Partners',
        'menu.leaderboard': 'Leaderboard',

        // User menu
        'menu.profile': 'My Profile',
        'menu.settings': 'Settings',
        'menu.logout': 'Logout',

        // Content
        'greeting.hello': 'Hello,',
        'greeting.morning': 'Good morning! A beautiful day to learn a new language.',
        'greeting.afternoon': 'Good afternoon! Ready for your language session?',
        'greeting.evening': 'Good evening! The perfect time to review your skills.',

        'my.languages': 'My Languages',
        'see.details': 'See details',
        'global.progress': '📈 Global Progress',
        'recent.courses': 'Recently Viewed Courses',
        'see.all': 'See all',
        'daily.quote': '💭 Daily Quote',
        'daily.goals': '🎯 Daily Goals',
        'upcoming.conversations': '🗣️ Upcoming Conversations',

        // Stats
        'stats.completed_courses': 'Completed courses',
        'stats.available_languages': 'Available languages',
        'stats.completed_quizzes': 'Quizzes passed',
        'stats.study_time': 'Study time',

        // Buttons
        'button.start_session': 'Start session',
        'button.schedule_conversation': 'Schedule conversation',
        'button.reset_goals': 'Reset',
        'button.continue': 'Continue',
        'button.start_simulation': 'Start Simulation',

        // Interview card
        'interview.title': 'Take an AI Interview',
        'interview.subtitle': 'Test your language skills',
        'interview.description': 'Technical questions and real situations',

        // Notifications
        'notification.translated': 'Page translated to',
        'notification.original': 'Original',
        'notification.translate': 'Translate',
        'notification.dismiss': 'Dismiss'
    },

    'fr': {
        // App
        'app.name': 'PolyGlot<span class="text-warning">Mate</span>',
        'app.tagline': 'Maîtriser les langues ensemble',

        // Sidebar - Learning
        'menu.learning': 'APPRENTISSAGE',
        'menu.dashboard': 'Tableau de Bord',
        'menu.my_courses': 'Mes Cours',
        'menu.my_progress': 'Ma Progression',

        // Sidebar - Practice
        'menu.practice': 'PRATIQUE',
        'menu.conversations': 'Conversations',
        'menu.ai_assistant': 'Assistant IA',
        'menu.games': 'Exercices Ludiques',

        // Sidebar - Interviews
        'menu.interviews': 'ENTRETIENS',
        'menu.interview_prep': 'Préparation Entretiens',
        'menu.simulations': 'Simulations',

        // Sidebar - Community
        'menu.community': 'COMMUNAUTÉ',
        'menu.language_partners': 'Partenaires Linguistiques',
        'menu.leaderboard': 'Classements',

        // User menu
        'menu.profile': 'Mon Profil',
        'menu.settings': 'Paramètres',
        'menu.logout': 'Déconnexion',

        // Content
        'greeting.hello': 'Bonjour,',
        'greeting.morning': 'Bonjour ! Une belle journée pour apprendre une nouvelle langue.',
        'greeting.afternoon': 'Bon après-midi ! Prêt pour votre session linguistique ?',
        'greeting.evening': 'Bonsoir ! Le moment parfait pour réviser vos compétences.',

        'my.languages': 'Mes Langues',
        'see.details': 'Voir détails',
        'global.progress': '📈 Progression Globale',
        'recent.courses': 'Cours Récemment Consultés',
        'see.all': 'Voir tous',
        'daily.quote': '💭 Citation du Jour',
        'daily.goals': '🎯 Objectifs du Jour',
        'upcoming.conversations': '🗣️ Prochaines Conversations',

        // Stats
        'stats.completed_courses': 'Cours complétés',
        'stats.available_languages': 'Langues disponibles',
        'stats.completed_quizzes': 'Quiz réussis',
        'stats.study_time': 'Temps d\'étude',

        // Buttons
        'button.start_session': 'Commencer la session',
        'button.schedule_conversation': 'Planifier une conversation',
        'button.reset_goals': 'Réinitialiser',
        'button.continue': 'Continuer',
        'button.start_simulation': 'Démarrer la Simulation',

        // Interview card
        'interview.title': 'Passer un Entretien IA',
        'interview.subtitle': 'Testez vos compétences linguistiques',
        'interview.description': 'Questions techniques et situations réelles',

        // Notifications
        'notification.translated': 'Page traduite en',
        'notification.original': 'Original',
        'notification.translate': 'Traduire',
        'notification.dismiss': 'Ignorer'
    },

    'es': {
        // App
        'app.name': 'PolyGlot<span class="text-warning">Mate</span>',
        'app.tagline': 'Dominar idiomas juntos',

        // Content
        'greeting.hello': 'Hola,',
        'greeting.morning': '¡Buenos días! Un hermoso día para aprender un nuevo idioma.',
        'greeting.afternoon': '¡Buenas tardes! ¿Listo para tu sesión de idiomas?',
        'greeting.evening': '¡Buenas noches! El momento perfecto para repasar tus habilidades.',

        'my.languages': 'Mis Idiomas',
        'see.details': 'Ver detalles',
        'global.progress': '📈 Progreso Global',
        'recent.courses': 'Cursos Vistos Recientemente',
        'see.all': 'Ver todos',
        'daily.quote': '💭 Cita del Día',
        'daily.goals': '🎯 Objetivos Diarios',
        'upcoming.conversations': '🗣️ Próximas Conversaciones',

        // Stats
        'stats.completed_courses': 'Cursos completados',
        'stats.available_languages': 'Idiomas disponibles',
        'stats.completed_quizzes': 'Cuestionarios aprobados',
        'stats.study_time': 'Tiempo de estudio',

        // Buttons
        'button.start_session': 'Iniciar sesión',
        'button.schedule_conversation': 'Programar conversación',
        'button.reset_goals': 'Reiniciar',
        'button.continue': 'Continuar',
        'button.start_simulation': 'Iniciar Simulación'
    },

    'de': {
        // App
        'app.name': 'PolyGlot<span class="text-warning">Mate</span>',
        'app.tagline': 'Sprachen gemeinsam meistern',

        // Content
        'greeting.hello': 'Hallo,',
        'greeting.morning': 'Guten Morgen! Ein schöner Tag, um eine neue Sprache zu lernen.',
        'greeting.afternoon': 'Guten Tag! Bereit für Ihre Sprachsitzung?',
        'greeting.evening': 'Guten Abend! Der perfekte Zeitpunkt, um Ihre Fähigkeiten zu üben.',

        'my.languages': 'Meine Sprachen',
        'see.details': 'Details anzeigen',
        'global.progress': '📈 Globaler Fortschritt',
        'recent.courses': 'Kürzlich angesehene Kurse',
        'see.all': 'Alle anzeigen',
        'daily.quote': '💭 Zitat des Tages',
        'daily.goals': '🎯 Tägliche Ziele',
        'upcoming.conversations': '🗣️ Bevorstehende Gespräche',

        // Stats
        'stats.completed_courses': 'Abgeschlossene Kurse',
        'stats.available_languages': 'Verfügbare Sprachen',
        'stats.completed_quizzes': 'Bestandene Tests',
        'stats.study_time': 'Lernzeit',

        // Buttons
        'button.start_session': 'Sitzung starten',
        'button.schedule_conversation': 'Gespräch planen',
        'button.reset_goals': 'Zurücksetzen',
        'button.continue': 'Fortsetzen',
        'button.start_simulation': 'Simulation starten'
    }
};

// ============================================
// FONCTIONS DE TRADUCTION
// ============================================

let currentLocale = document.documentElement.lang || 'fr';

// Fonction pour traduire la page
function translatePage(locale) {
    if (!translations[locale]) {
        console.error('Locale not supported:', locale);
        return;
    }

    currentLocale = locale;

    // Mettre à jour l'attribut lang du HTML
    document.documentElement.lang = locale;

    // Mettre à jour l'affichage de la langue dans la navbar
    const langDisplay = document.getElementById('current-language-display');
    if (langDisplay) {
        langDisplay.textContent = locale.toUpperCase();
    }

    // Traduire tous les éléments avec data-i18n
    document.querySelectorAll('[data-i18n]').forEach(element => {
        const key = element.getAttribute('data-i18n');
        if (translations[locale] && translations[locale][key]) {
            element.innerHTML = translations[locale][key];
        }
    });

    // Mettre à jour la salutation temporelle
    updateTimeGreeting(locale);

    // Sauvegarder la préférence
    localStorage.setItem('preferredLocale', locale);

    // Envoyer au serveur (optionnel)
    saveLocaleToServer(locale);

    // Afficher une notification
    showTranslationSuccess(locale);
}

// Mettre à jour la salutation selon l'heure
function updateTimeGreeting(locale) {
    const hour = new Date().getHours();
    let greetingKey = 'greeting.morning';

    if (hour >= 5 && hour < 12) {
        greetingKey = 'greeting.morning';
    } else if (hour >= 12 && hour < 18) {
        greetingKey = 'greeting.afternoon';
    } else {
        greetingKey = 'greeting.evening';
    }

    const greetingElement = document.getElementById('timeGreeting');
    if (greetingElement && translations[locale] && translations[locale][greetingKey]) {
        // Sélectionner l'élément span à l'intérieur
        const span = greetingElement.querySelector('span[data-i18n]');
        if (span) {
            span.textContent = translations[locale][greetingKey];
        } else {
            greetingElement.textContent = translations[locale][greetingKey];
        }
    }
}

// Sauvegarder la locale sur le serveur
function saveLocaleToServer(locale) {
    // Créez une route dans Symfony pour gérer cela
    // Par exemple: /api/user/locale
    fetch('/api/user/locale', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ locale: locale })
    })
        .then(response => response.json())
        .then(data => {
            console.log('Locale saved:', data);
        })
        .catch(error => console.error('Error saving locale:', error));
}

// Afficher une notification de succès
function showTranslationSuccess(locale) {
    const languageNames = {
        'en': 'English',
        'fr': 'Français',
        'es': 'Español',
        'de': 'Deutsch'
    };

    // Créer une notification temporaire
    const notification = document.createElement('div');
    notification.className = 'alert alert-success alert-dismissible fade show position-fixed';
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 1050; min-width: 300px; max-width: 400px;';
    notification.innerHTML = `
        <strong>✅ Language changed</strong><br>
        Page translated to ${languageNames[locale]}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(notification);

    // Supprimer après 3 secondes
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// ============================================
// NOTIFICATION DE TRADUCTION (GOOGLE STYLE)
// ============================================

function showTranslationNotification(targetLocale) {
    if (targetLocale === currentLocale) return;

    const notification = document.getElementById('translationNotification');
    const detectedLanguage = document.getElementById('detectedLanguage');
    const originalText = document.getElementById('originalText');
    const translateBtn = document.getElementById('translateBtn');
    const closeBtn = document.getElementById('closeTranslationBtn');
    const dismissBtn = document.getElementById('dismissTranslationBtn');

    const languageNames = {
        'en': 'English',
        'fr': 'Français',
        'es': 'Español',
        'de': 'Deutsch'
    };

    // Mettre à jour le texte de la notification
    detectedLanguage.textContent = `${translations[currentLocale]['notification.translated']} ${languageNames[targetLocale]}`;
    originalText.textContent = `${translations[currentLocale]['notification.original']}: ${languageNames[currentLocale]}`;

    // Afficher la notification
    notification.style.display = 'block';

    // Bouton de traduction
    translateBtn.onclick = function() {
        translatePage(targetLocale);
        notification.style.display = 'none';
    };

    // Bouton de fermeture
    closeBtn.onclick = function() {
        notification.style.display = 'none';
    };

    // Bouton ignorer
    dismissBtn.onclick = function() {
        notification.style.display = 'none';
    };

    // Fermer automatiquement après 5 secondes
    setTimeout(() => {
        notification.style.display = 'none';
    }, 5000);
}

// Suggérer une traduction
function suggestTranslation(targetLocale) {
    if (targetLocale === currentLocale) return;

    // Créer une notification de suggestion
    const suggestion = document.createElement('div');
    suggestion.className = 'alert alert-info alert-dismissible fade show position-fixed';
    suggestion.style.cssText = 'top: 20px; right: 20px; z-index: 1050; min-width: 350px; max-width: 450px;';

    const languageNames = {
        'en': 'English',
        'fr': 'Français',
        'es': 'Español',
        'de': 'Deutsch'
    };

    suggestion.innerHTML = `
        <strong>🌐 Translate this page?</strong><br>
        Would you like to translate this page to ${languageNames[targetLocale]}?
        <div class="mt-2">
            <button class="btn btn-sm btn-primary me-2" id="acceptTranslation">
                <i class="fas fa-check me-1"></i> Yes, translate
            </button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-dismiss="alert">
                No, thanks
            </button>
        </div>
    `;

    document.body.appendChild(suggestion);

    // Gérer l'acceptation
    document.getElementById('acceptTranslation').addEventListener('click', function() {
        translatePage(targetLocale);
        suggestion.remove();
    });

    // Supprimer après 10 secondes
    setTimeout(() => {
        if (suggestion.parentNode) {
            suggestion.remove();
        }
    }, 10000);
}

// ============================================
// INITIALISATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('Language system initializing...');

    // Charger la langue préférée
    const savedLocale = localStorage.getItem('preferredLocale');
    if (savedLocale && translations[savedLocale]) {
        translatePage(savedLocale);
    } else {
        // Détecter la langue du navigateur
        const browserLang = navigator.language.split('-')[0];
        if (translations[browserLang] && browserLang !== 'fr') {
            // Attendre un peu avant de suggérer la traduction
            setTimeout(() => {
                suggestTranslation(browserLang);
            }, 2000);
        }
    }

    // Gérer les clics sur le sélecteur de langue
    document.querySelectorAll('.change-locale').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const locale = this.getAttribute('data-locale');
            translatePage(locale);

            // Fermer le dropdown
            const dropdown = bootstrap.Dropdown.getInstance(this.closest('.dropdown-toggle'));
            if (dropdown) {
                dropdown.hide();
            }
        });
    });

    // Mettre à jour la salutation chaque minute
    setInterval(() => {
        updateTimeGreeting(currentLocale);
    }, 60000);

    // Détecter automatiquement la langue de l'utilisateur
    function detectUserLanguage() {
        const userLang = navigator.language || navigator.userLanguage;
        const shortLang = userLang.split('-')[0];

        if (shortLang !== currentLocale && ['en', 'fr', 'es', 'de'].includes(shortLang)) {
            showTranslationNotification(shortLang);
        }
    }

    // Détecter après 3 secondes
    setTimeout(detectUserLanguage, 3000);
});
