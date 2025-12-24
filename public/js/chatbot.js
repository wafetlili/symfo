// Gestionnaire du Chatbot IA - Style Dashboard
class ChatbotManager {
    constructor() {
        this.initializeElements();
        this.initializeEventListeners();
        this.init();
    }

    initializeElements() {
        this.chatForm = document.getElementById('chatForm');
        this.messageInput = document.getElementById('messageInput');
        this.chatContainer = document.getElementById('chatContainer');
        this.typingIndicator = document.getElementById('typingIndicator');
        this.sendButton = document.getElementById('sendButton');
        this.charCount = document.getElementById('charCount');
        this.isProcessing = false;
    }

    initializeEventListeners() {
        // Soumission du formulaire
        this.chatForm.addEventListener('submit', (e) => this.handleSubmit(e));

        // Compteur de caractères
        this.messageInput.addEventListener('input', () => this.updateCharCount());

        // Auto-resize
        this.messageInput.addEventListener('input', () => this.autoResizeTextarea());

        // Raccourcis clavier
        this.messageInput.addEventListener('keydown', (e) => this.handleKeyboardShortcut(e));

        // Focus initial
        document.addEventListener('DOMContentLoaded', () => {
            this.messageInput.focus();
            this.updateCharCount();
        });
    }

    init() {
        console.log('🤖 Chatbot PolyGlotMate initialisé');
        this.showWelcomeMessage();
    }

    async handleSubmit(e) {
        e.preventDefault();

        if (this.isProcessing) return;

        const message = this.messageInput.value.trim();
        if (!message) return;

        this.isProcessing = true;
        this.sendButton.disabled = true;
        this.sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        // Message utilisateur
        this.addUserMessage(message);
        this.messageInput.value = '';
        this.updateCharCount();

        // Indicateur de frappe
        this.showTypingIndicator();

        try {
            const response = await this.processMessage(message);
            this.addAssistantResponse(response);
        } catch (error) {
            console.error('Erreur:', error);
            this.addErrorMessage('Désolé, une erreur est survenue. Veuillez réessayer.');
        } finally {
            this.hideTypingIndicator();
            this.isProcessing = false;
            this.sendButton.disabled = false;
            this.sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
            this.messageInput.focus();
        }
    }

    async processMessage(message) {
        // Simulation de l'API - À remplacer par votre vrai endpoint
        return new Promise((resolve) => {
            setTimeout(() => {
                const responses = {
                    'bonjour': {
                        reponseQuestion: "Bonjour ! 👋 Je suis ravi de vous aider avec l'apprentissage des langues. Dans quelle langue souhaitez-vous pratiquer aujourd'hui ?",
                        langueDetectee: "Français",
                        api_used: true,
                        niveauDifficulte: "Débutant",
                        conseilApprentissage: "Commencez par des phrases simples et augmentez progressivement la complexité."
                    },
                    'english': {
                        reponseQuestion: "Hello! I'd be happy to help you practice English. What would you like to work on today?",
                        langueDetectee: "English",
                        api_used: true,
                        niveauDifficulte: "Intermediate",
                        vocabulaireUtile: ["Practice:pratique", "Grammar:grammaire", "Vocabulary:vocabulaire"]
                    },
                    'default': {
                        reponseQuestion: `Je comprends que vous dites : "${message}". C'est excellent pour votre pratique linguistique ! Pouvez-vous me dire sur quel aspect spécifique vous souhaitez travailler ?`,
                        langueDetectee: "Langue détectée",
                        api_used: true,
                        explicationCorrections: [
                            "Votre message montre une bonne compréhension de base",
                            "Continuez à pratiquer régulièrement pour progresser"
                        ]
                    }
                };

                const lowerMessage = message.toLowerCase();
                let response = responses.default;

                if (lowerMessage.includes('bonjour') || lowerMessage.includes('salut') || lowerMessage.includes('hello')) {
                    response = responses.bonjour;
                } else if (lowerMessage.includes('english') || lowerMessage.includes('anglais')) {
                    response = responses.english;
                }

                resolve(response);
            }, 1500);
        });
    }

    addUserMessage(content) {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'message-user';
        messageDiv.innerHTML = `
            <div class="message-bubble">
                <p class="mb-0">${this.escapeHtml(content)}</p>
            </div>
            <div class="message-time">${this.getCurrentTime()}</div>
        `;
        this.chatContainer.appendChild(messageDiv);
        this.scrollToBottom();
    }

    addAssistantResponse(data) {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'message-assistant fade-in';

        let content = '';

        // Badges
        if (data.langueDetectee || data.api_used) {
            content += this.createBadges(data);
        }

        // Réponse principale
        if (data.reponseQuestion) {
            content += `<div class="response-content">${this.escapeHtml(data.reponseQuestion)}</div>`;
        }

        // Version corrigée
        if (data.versionCorrigee) {
            content += this.createCorrectedSection(data.versionCorrigee);
        }

        // Explications
        if (data.explicationCorrections) {
            content += this.createExplanationsSection(data.explicationCorrections);
        }

        // Conseils
        if (data.conseilApprentissage) {
            content += this.createTipSection(data.conseilApprentissage);
        }

        // Vocabulaire
        if (data.vocabulaireUtile) {
            content += this.createVocabularySection(data.vocabulaireUtile);
        }

        messageDiv.innerHTML = `
            <div class="message-bubble">
                ${content}
            </div>
            <div class="message-time">${this.getCurrentTime()}</div>
        `;

        this.chatContainer.appendChild(messageDiv);
        this.scrollToBottom();
    }

    addErrorMessage(message) {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'message-assistant';
        messageDiv.innerHTML = `
            <div class="message-bubble" style="background: linear-gradient(135deg, #ef4444, #dc2626); color: white;">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Erreur</strong>
                </div>
                <p class="mb-0">${this.escapeHtml(message)}</p>
            </div>
            <div class="message-time">${this.getCurrentTime()}</div>
        `;
        this.chatContainer.appendChild(messageDiv);
        this.scrollToBottom();
    }

    createBadges(data) {
        let badges = '<div class="message-badges">';

        if (data.langueDetectee) {
            badges += `<span class="message-badge"><i class="fas fa-language me-1"></i>${data.langueDetectee}</span>`;
        }

        if (data.api_used) {
            badges += `<span class="message-badge"><i class="fas fa-robot me-1"></i>Mode IA</span>`;
        }

        if (data.niveauDifficulte) {
            badges += `<span class="message-badge"><i class="fas fa-chart-line me-1"></i>${data.niveauDifficulte}</span>`;
        }

        badges += '</div>';
        return badges;
    }

    createCorrectedSection(correctedText) {
        return `
            <div class="corrected-section mt-3 pt-3 border-top border-white/20">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    <strong>Version corrigée :</strong>
                </div>
                <div class="bg-white/10 p-3 rounded-lg">
                    <p class="mb-0 font-medium">${this.escapeHtml(correctedText)}</p>
                </div>
            </div>
        `;
    }

    createExplanationsSection(explanations) {
        const explanationsList = explanations.map(exp =>
            `<li class="mb-1"><i class="fas fa-chevron-right text-primary me-2"></i>${this.escapeHtml(exp)}</li>`
        ).join('');

        return `
            <div class="explanations-section mt-3">
                <strong class="d-block mb-2"><i class="fas fa-lightbulb text-warning me-2"></i>Explications :</strong>
                <ul class="list-unstyled small">
                    ${explanationsList}
                </ul>
            </div>
        `;
    }

    createTipSection(tip) {
        return `
            <div class="tip-section mt-3 p-3 bg-primary/10 rounded-lg border border-primary/20">
                <div class="d-flex align-items-center mb-1">
                    <i class="fas fa-graduation-cap text-primary me-2"></i>
                    <strong>Conseil d'apprentissage</strong>
                </div>
                <p class="mb-0 small">${this.escapeHtml(tip)}</p>
            </div>
        `;
    }

    createVocabularySection(vocabulary) {
        const vocabItems = vocabulary.map(item => {
            const [word, translation] = item.split(':');
            return `
                <div class="d-flex justify-between align-items-center p-2 bg-white/5 rounded">
                    <span class="font-medium">${this.escapeHtml(word)}</span>
                    <span class="text-muted">${translation ? this.escapeHtml(translation) : ''}</span>
                </div>
            `;
        }).join('');

        return `
            <div class="vocabulary-section mt-3">
                <strong class="d-block mb-2"><i class="fas fa-book text-info me-2"></i>Vocabulaire utile :</strong>
                <div class="grid gap-1">
                    ${vocabItems}
                </div>
            </div>
        `;
    }

    // Utilitaires
    showTypingIndicator() {
        this.typingIndicator.classList.remove('d-none');
        this.scrollToBottom();
    }

    hideTypingIndicator() {
        this.typingIndicator.classList.add('d-none');
    }

    scrollToBottom() {
        this.chatContainer.scrollTop = this.chatContainer.scrollHeight;
    }

    getCurrentTime() {
        return new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    }

    updateCharCount() {
        const count = this.messageInput.value.length;
        this.charCount.textContent = `${count}/1000`;

        if (count > 800) {
            this.charCount.className = 'char-count danger';
        } else if (count > 500) {
            this.charCount.className = 'char-count warning';
        } else {
            this.charCount.className = 'char-count';
        }
    }

    autoResizeTextarea() {
        this.messageInput.style.height = 'auto';
        this.messageInput.style.height = Math.min(this.messageInput.scrollHeight, 200) + 'px';
    }

    handleKeyboardShortcut(e) {
        if (e.ctrlKey && e.key === 'Enter') {
            this.chatForm.dispatchEvent(new Event('submit'));
        }
    }

    escapeHtml(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    showWelcomeMessage() {
        // Le message de bienvenue est déjà dans le HTML
        this.scrollToBottom();
    }
}

// Fonctions globales
function clearChat() {
    if (confirm('Voulez-vous vraiment effacer toute la conversation ?')) {
        const chatContainer = document.getElementById('chatContainer');
        chatContainer.innerHTML = `
            <div class="message-assistant fade-in">
                <div class="message-bubble">
                    <div class="message-badges">
                        <span class="message-badge"><i class="fas fa-robot me-1"></i>Assistant</span>
                    </div>
                    <div class="response-content">
                        Conversation effacée. Comment puis-je vous aider aujourd'hui ? 😊
                    </div>
                </div>
                <div class="message-time">${new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}</div>
            </div>
        `;
    }
}

function insertExample() {
    const examples = [
        "Bonjour ! Peux-tu me corriger ce texte en français ?",
        "Can you help me practice English conversation?",
        "¿Podrías explicarme esta regla de gramática en español?",
        "J'aimerais améliorer ma prononciation en allemand"
    ];
    const randomExample = examples[Math.floor(Math.random() * examples.length)];
    document.getElementById('messageInput').value = randomExample;
    document.getElementById('messageInput').dispatchEvent(new Event('input'));
    document.getElementById('messageInput').focus();
}

function quickAction(text) {
    const messageInput = document.getElementById('messageInput');
    messageInput.value = text;
    messageInput.dispatchEvent(new Event('input'));
    messageInput.focus();
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    window.chatbotManager = new ChatbotManager();
});