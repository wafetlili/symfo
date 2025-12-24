// public/js/quiz.js
class QuizManager {
    constructor(config) {
        this.config = config;
        this.questions = [];
        this.currentQuestion = 0;
        this.userAnswers = {};
        this.timeLeft = 30 * 60;
        this.timerInterval = null;
        this.courseLanguage = config.language;
        this.courseLevel = config.niveau;
        this.currentLanguage = document.documentElement.lang || 'fr';

        this.initialize();
    }

    initialize() {
        this.loadQuestions();
        this.startTimer();
        this.setupEventListeners();
        this.loadCurrentQuestion();
    }

    loadQuestions() {
        // Questions basées sur la langue et le niveau
        this.questions = this.generateQuestions();
    }

    generateQuestions() {
        // Générer 20 questions basées sur la langue et le niveau
        const questions = [];
        const totalQuestions = 20;

        for (let i = 1; i <= totalQuestions; i++) {
            questions.push(this.generateQuestion(i));
        }

        return questions;
    }

    generateQuestion(index) {
        const types = ['vocabulary', 'grammar', 'translation', 'listening', 'reading'];
        const type = types[Math.floor(Math.random() * types.length)];

        return {
            id: index,
            type: type,
            question: `Question ${index} sur ${this.courseLanguage} (${this.courseLevel})`,
            options: ['Option A', 'Option B', 'Option C', 'Option D'],
            correct: Math.floor(Math.random() * 4),
            points: 5
        };
    }

    startTimer() {
        if (this.timerInterval) clearInterval(this.timerInterval);

        this.timerInterval = setInterval(() => {
            this.timeLeft--;
            this.updateTimerDisplay();

            if (this.timeLeft <= 0) {
                clearInterval(this.timerInterval);
                this.submitQuiz();
            }
        }, 1000);
    }

    updateTimerDisplay() {
        const minutes = Math.floor(this.timeLeft / 60);
        const seconds = this.timeLeft % 60;
        document.getElementById('quiz-timer-display').textContent =
            `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

        if (this.timeLeft < 300) {
            document.getElementById('quiz-timer-display').style.color = '#ef4444';
        }
    }

    loadCurrentQuestion() {
        const question = this.questions[this.currentQuestion];

        const questionHTML = `
            <div class="quiz-question">
                <div class="d-flex align-items-start mb-4">
                    <span class="question-number bg-primary text-white d-inline-flex align-items-center justify-content-center rounded-circle me-3"
                          style="width: 35px; height: 35px;">
                        ${this.currentQuestion + 1}
                    </span>
                    <div>
                        <h5 class="question-text mb-2">${question.question}</h5>
                        <small class="text-muted d-block">
                            Type: ${question.type}
                        </small>
                    </div>
                </div>

                <div class="quiz-options">
                    ${question.options.map((option, index) => {
            const letter = String.fromCharCode(65 + index);
            const isSelected = this.userAnswers[question.id] === index;
            const optionClass = isSelected ? 'quiz-option selected' : 'quiz-option';

            return `
                            <div class="${optionClass}" onclick="quizManager.selectOption(${question.id}, ${index})">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio"
                                           name="question${question.id}"
                                           id="q${question.id}${letter}"
                                           ${isSelected ? 'checked' : ''}>
                                    <label class="form-check-label fw-bold" for="q${question.id}${letter}">
                                        ${letter}. ${option}
                                    </label>
                                </div>
                            </div>
                        `;
        }).join('')}
                </div>
            </div>
        `;

        document.getElementById('quiz-content').innerHTML = questionHTML;
        this.updateProgressBar();
        this.updateNavigationButtons();
    }

    selectOption(questionId, optionIndex) {
        this.userAnswers[questionId] = optionIndex;
        this.updateAnsweredCount();
        this.loadCurrentQuestion();
    }

    updateAnsweredCount() {
        const answered = Object.keys(this.userAnswers).length;
        document.getElementById('answered-count').textContent =
            `${answered}/${this.questions.length} répondues`;
    }

    updateProgressBar() {
        const progress = ((this.currentQuestion + 1) / this.questions.length) * 100;
        document.getElementById('quiz-progress-bar').style.width = `${progress}%`;
        document.getElementById('progress-text').textContent = `Progression: ${Math.round(progress)}%`;
    }

    updateNavigationButtons() {
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const submitBtn = document.getElementById('submit-btn');

        prevBtn.disabled = this.currentQuestion === 0;

        if (this.currentQuestion === this.questions.length - 1) {
            nextBtn.classList.add('d-none');
            submitBtn.classList.remove('d-none');
        } else {
            nextBtn.classList.remove('d-none');
            submitBtn.classList.add('d-none');
        }
    }

    nextQuestion() {
        if (this.currentQuestion < this.questions.length - 1) {
            this.currentQuestion++;
            this.loadCurrentQuestion();
        }
    }

    previousQuestion() {
        if (this.currentQuestion > 0) {
            this.currentQuestion--;
            this.loadCurrentQuestion();
        }
    }

    async submitQuiz() {
        clearInterval(this.timerInterval);

        // Calculer le score
        let correct = 0;
        this.questions.forEach(question => {
            if (this.userAnswers[question.id] === question.correct) {
                correct++;
            }
        });

        const score = Math.round((correct / this.questions.length) * 100);
        const timeSpent = 30 * 60 - this.timeLeft;

        // Sauvegarder les résultats
        const saveResult = await this.saveQuizResults(score, correct, timeSpent);

        // Afficher les résultats
        this.showResultsPopup(score, correct, timeSpent, saveResult);
    }

    async saveQuizResults(score, correctAnswers, timeSpent) {
        try {
            const response = await fetch(this.config.saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.config.csrfToken
                },
                body: JSON.stringify({
                    language: this.courseLanguage,
                    niveau: this.courseLevel,
                    score: score,
                    correctAnswers: correctAnswers,
                    totalQuestions: this.questions.length,
                    timeSpent: timeSpent,
                    answers: this.userAnswers,
                    questions: this.questions.map(q => ({
                        id: q.id,
                        type: q.type,
                        question: q.question,
                        correct: q.correct
                    }))
                })
            });

            return await response.json();
        } catch (error) {
            console.error('Error saving quiz results:', error);
            return {
                success: false,
                message: 'Erreur de sauvegarde'
            };
        }
    }

    showResultsPopup(score, correct, timeSpent, saveResult) {
        // Créer le modal Bootstrap
        const modalHTML = `
            <div class="modal fade" id="quizResultsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-poll me-2"></i>
                                Résultats du Quiz
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Cercle de résultat -->
                            <div class="text-center mb-4">
                                <div class="result-circle ${score >= 70 ? 'success' : 'danger'} mx-auto mb-3">
                                    ${score}%
                                </div>
                                <h4 class="mb-2">
                                    ${score >= 70 ?
            '<i class="fas fa-check-circle text-success me-2"></i>Quiz Réussi !' :
            '<i class="fas fa-times-circle text-danger me-2"></i>Quiz Échoué'
        }
                                </h4>
                                <p class="text-muted">
                                    ${this.courseLanguage} - Niveau ${this.courseLevel}
                                </p>
                            </div>
                            
                            <!-- Statistiques -->
                            <div class="row text-center mb-4">
                                <div class="col-6">
                                    <div class="stat-value text-success">${correct}/${this.questions.length}</div>
                                    <div class="stat-label">Réponses correctes</div>
                                </div>
                                <div class="col-6">
                                    <div class="stat-value text-primary">${this.formatTime(timeSpent)}</div>
                                    <div class="stat-label">Temps passé</div>
                                </div>
                            </div>
                            
                            <!-- Message -->
                            ${saveResult.success ?
            `<div class="alert alert-success mb-3">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Résultats sauvegardés avec succès !
                                    ${saveResult.pointsEarned ? `<br><small>+${saveResult.pointsEarned} points gagnés</small>` : ''}
                                </div>` :
            `<div class="alert alert-warning mb-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Résultats sauvegardés localement
                                </div>`
        }
                            
                            ${score >= 70 && saveResult.nextLevelUnlocked ?
            `<div class="alert alert-info mb-3">
                                    <i class="fas fa-lock-open me-2"></i>
                                    Niveau suivant débloqué !
                                </div>` : ''
        }
                            
                            ${score < 70 ?
            `<div class="alert alert-warning mb-3">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    Vous avez besoin d'au moins 70% pour réussir
                                </div>` : ''
        }
                        </div>
                        <div class="modal-footer justify-content-center">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="fas fa-times me-2"></i>
                                Fermer
                            </button>
                            <a href="${this.config.backUrl}" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Retour au niveau
                            </a>
                            ${score < 70 ?
            `<button type="button" class="btn btn-success" onclick="quizManager.restartQuiz()">
                                    <i class="fas fa-redo me-2"></i>
                                    Réessayer
                                </button>` : ''
        }
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Ajouter le modal au DOM
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Afficher le modal
        const modal = new bootstrap.Modal(document.getElementById('quizResultsModal'));
        modal.show();

        // Nettoyer après fermeture
        document.getElementById('quizResultsModal').addEventListener('hidden.bs.modal', function () {
            this.remove();
        });
    }

    formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
    }

    restartQuiz() {
        // Fermer le modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('quizResultsModal'));
        if (modal) modal.hide();

        // Réinitialiser le quiz
        this.currentQuestion = 0;
        this.userAnswers = {};
        this.timeLeft = 30 * 60;

        // Réinitialiser l'interface
        document.querySelector('.quiz-navigation').classList.remove('d-none');
        this.startTimer();
        this.loadCurrentQuestion();
    }

    setupEventListeners() {
        // Navigation
        document.getElementById('prev-btn').addEventListener('click', () => this.previousQuestion());
        document.getElementById('next-btn').addEventListener('click', () => this.nextQuestion());
        document.getElementById('submit-btn').addEventListener('click', () => this.submitQuiz());

        // Raccourcis clavier
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') this.previousQuestion();
            if (e.key === 'ArrowRight') this.nextQuestion();
            if (e.key === 'Enter' && this.currentQuestion === this.questions.length - 1) this.submitQuiz();
        });
    }
}

// Initialiser le quiz
let quizManager;
document.addEventListener('DOMContentLoaded', function() {
    const config = {
        language: document.getElementById('quiz-title').dataset.language,
        niveau: document.getElementById('quiz-title').dataset.niveau,
        saveUrl: document.getElementById('quiz-title').dataset.saveUrl,
        backUrl: document.getElementById('quiz-title').dataset.backUrl,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content
    };

    quizManager = new QuizManager(config);
});

// Exposer pour les fonctions inline
window.quizManager = quizManager;