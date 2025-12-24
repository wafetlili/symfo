// Gestionnaire de la page Profil
class ProfileManager {
    constructor() {
        this.currentTab = 'personal';
        this.initializeEventListeners();
        this.init();
    }

    initializeEventListeners() {
        // Navigation par onglets
        document.querySelectorAll('.nav-tab-profile').forEach(tab => {
            tab.addEventListener('click', (e) => this.switchTab(e.target));
        });

        // Édition de l'avatar
        const avatar = document.querySelector('.profile-avatar.editable');
        if (avatar) {
            avatar.addEventListener('click', () => this.openAvatarEditor());
        }

        // Sauvegarde du formulaire
        const saveButton = document.getElementById('saveProfile');
        if (saveButton) {
            saveButton.addEventListener('click', (e) => this.saveProfile(e));
        }

        // Annulation des modifications
        const cancelButton = document.getElementById('cancelChanges');
        if (cancelButton) {
            cancelButton.addEventListener('click', () => this.cancelChanges());
        }

        // Upload de photo
        const photoUpload = document.getElementById('photoUpload');
        if (photoUpload) {
            photoUpload.addEventListener('change', (e) => this.handlePhotoUpload(e));
        }
    }

    init() {
        console.log('👤 Gestionnaire de profil initialisé');
        this.animateProgressBars();
        this.loadUserData();
    }

    switchTab(tabElement) {
        // Retirer la classe active de tous les onglets
        document.querySelectorAll('.nav-tab-profile').forEach(tab => {
            tab.classList.remove('active');
        });

        // Ajouter la classe active à l'onglet cliqué
        tabElement.classList.add('active');

        // Masquer tous les contenus d'onglets
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });

        // Afficher le contenu correspondant
        const tabName = tabElement.getAttribute('data-tab');
        const targetContent = document.getElementById(`${tabName}Tab`);
        if (targetContent) {
            targetContent.classList.add('active');
            this.currentTab = tabName;
        }
    }

    animateProgressBars() {
        const progressBars = document.querySelectorAll('.progress-bar');
        progressBars.forEach(bar => {
            const targetWidth = bar.getAttribute('data-width') || bar.style.width;
            bar.style.width = '0%';

            setTimeout(() => {
                bar.style.width = targetWidth;
            }, 500);
        });
    }

    loadUserData() {
        // Simulation du chargement des données utilisateur
        // En production, cela viendrait de votre API Symfony
        const userData = {
            username: "{{ app.user.username }}",
            email: "{{ app.user.email }}",
            firstName: "{{ app.user.firstname ?? 'Nouhakh' }}",
            lastName: "{{ app.user.lastname ?? '' }}",
            level: "Intermédiaire",
            points: 1250,
            streak: 15,
            languages: ['Français', 'Anglais', 'Espagnol']
        };

        this.populateUserData(userData);
    }

    populateUserData(data) {
        // Mettre à jour l'interface avec les données utilisateur
        document.querySelectorAll('[data-field="username"]').forEach(el => {
            el.textContent = data.username;
        });

        document.querySelectorAll('[data-field="email"]').forEach(el => {
            el.textContent = data.email;
            if (el.tagName === 'INPUT') {
                el.value = data.email;
            }
        });

        document.querySelectorAll('[data-field="firstName"]').forEach(el => {
            if (el.tagName === 'INPUT') {
                el.value = data.firstName;
            }
        });

        document.querySelectorAll('[data-field="lastName"]').forEach(el => {
            if (el.tagName === 'INPUT') {
                el.value = data.lastName;
            }
        });

        // Mettre à jour les statistiques
        this.updateStatistics(data);
    }

    updateStatistics(data) {
        const stats = {
            points: data.points || 0,
            streak: data.streak || 0,
            level: data.level || 'Débutant',
            languages: data.languages ? data.languages.length : 0
        };

        document.querySelectorAll('[data-stat="points"]').forEach(el => {
            el.textContent = stats.points.toLocaleString();
        });

        document.querySelectorAll('[data-stat="streak"]').forEach(el => {
            el.textContent = stats.streak;
        });

        document.querySelectorAll('[data-stat="level"]').forEach(el => {
            el.textContent = stats.level;
        });

        document.querySelectorAll('[data-stat="languages"]').forEach(el => {
            el.textContent = stats.languages;
        });
    }

    openAvatarEditor() {
        const editorHtml = `
            <div class="avatar-editor fade-in">
                <div class="avatar-editor-content">
                    <h4 class="text-center mb-4">Changer votre avatar</h4>
                    
                    <div class="avatar-options">
                        <div class="avatar-option" style="background: linear-gradient(135deg, #8b5cf6, #ec4899);" data-avatar="NG">NG</div>
                        <div class="avatar-option" style="background: linear-gradient(135deg, #06b6d4, #3b82f6);" data-avatar="NU">NU</div>
                        <div class="avatar-option" style="background: linear-gradient(135deg, #10b981, #059669);" data-avatar="GL">GL</div>
                        <div class="avatar-option" style="background: linear-gradient(135deg, #f59e0b, #d97706);" data-avatar="PL">PL</div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="button" class="btn btn-outline-profile me-2" id="cancelAvatar">Annuler</button>
                        <button type="button" class="btn btn-profile" id="saveAvatar">Sauvegarder</button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', editorHtml);

        // Gestion des événements de l'éditeur
        document.querySelectorAll('.avatar-option').forEach(option => {
            option.addEventListener('click', () => {
                document.querySelectorAll('.avatar-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                option.classList.add('selected');
            });
        });

        document.getElementById('cancelAvatar').addEventListener('click', () => {
            this.closeAvatarEditor();
        });

        document.getElementById('saveAvatar').addEventListener('click', () => {
            this.saveAvatar();
        });
    }

    closeAvatarEditor() {
        const editor = document.querySelector('.avatar-editor');
        if (editor) {
            editor.remove();
        }
    }

    saveAvatar() {
        const selectedAvatar = document.querySelector('.avatar-option.selected');
        if (selectedAvatar) {
            const avatarText = selectedAvatar.getAttribute('data-avatar');
            const avatarColor = selectedAvatar.style.background;

            // Mettre à jour l'avatar principal
            const mainAvatar = document.querySelector('.profile-avatar');
            mainAvatar.innerHTML = avatarText;
            mainAvatar.style.background = avatarColor;

            // Mettre à jour l'avatar dans la sidebar si existant
            const sidebarAvatar = document.querySelector('.user-avatar span');
            if (sidebarAvatar) {
                sidebarAvatar.textContent = avatarText;
            }

            // En production, envoyer la mise à jour à l'API Symfony
            this.updateUserAvatar(avatarText, avatarColor);
        }

        this.closeAvatarEditor();
    }

    async updateUserAvatar(avatarText, avatarColor) {
        try {
            const response = await fetch('{{ path("api_update_avatar") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    avatar: avatarText,
                    color: avatarColor
                })
            });

            if (response.ok) {
                this.showNotification('Avatar mis à jour avec succès !', 'success');
            } else {
                throw new Error('Erreur lors de la mise à jour');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showNotification('Erreur lors de la mise à jour de l\'avatar', 'error');
        }
    }

    async saveProfile(e) {
        e.preventDefault();

        const formData = new FormData(document.getElementById('profileForm'));
        const saveButton = document.getElementById('saveProfile');

        // Désactiver le bouton pendant la sauvegarde
        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sauvegarde...';

        try {
            // En production, utiliser votre endpoint Symfony
            const response = await fetch('{{ path("api_update_profile") }}', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok) {
                this.showNotification('Profil mis à jour avec succès !', 'success');
                this.updateUIWithNewData(data);
            } else {
                throw new Error(data.message || 'Erreur lors de la sauvegarde');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showNotification('Erreur lors de la sauvegarde du profil', 'error');
        } finally {
            saveButton.disabled = false;
            saveButton.innerHTML = '<i class="fas fa-save me-2"></i>Sauvegarder';
        }
    }

    cancelChanges() {
        if (confirm('Annuler les modifications ? Les changements non sauvegardés seront perdus.')) {
            this.loadUserData(); // Recharger les données originales
            this.showNotification('Modifications annulées', 'info');
        }
    }

    handlePhotoUpload(e) {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) { // 5MB
                this.showNotification('La photo ne doit pas dépasser 5MB', 'error');
                return;
            }

            if (!file.type.startsWith('image/')) {
                this.showNotification('Veuillez sélectionner une image', 'error');
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                // Afficher un aperçu de la photo
                const avatar = document.querySelector('.profile-avatar');
                avatar.innerHTML = `<img src="${event.target.result}" alt="Photo de profil" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;

                this.showNotification('Photo téléchargée avec succès', 'success');
            };
            reader.readAsDataURL(file);
        }
    }

    updateUIWithNewData(data) {
        // Mettre à jour l'interface avec les nouvelles données
        if (data.username) {
            document.querySelectorAll('[data-field="username"]').forEach(el => {
                el.textContent = data.username;
            });
        }

        if (data.email) {
            document.querySelectorAll('[data-field="email"]').forEach(el => {
                el.textContent = data.email;
            });
        }

        // Mettre à jour d'autres champs si nécessaire
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = `
            top: 20px;
            right: 20px;
            z-index: 1060;
            min-width: 300px;
        `;
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        document.body.appendChild(notification);

        // Auto-suppression après 5 secondes
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    window.profileManager = new ProfileManager();
});