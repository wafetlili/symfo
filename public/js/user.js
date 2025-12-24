// Configuration globale
class Dashboard {
    constructor() {
        this.currentTheme = 'light';
        this.sidebarCollapsed = false;
        this.currentDate = new Date();
        this.calendarDate = new Date();
        this.init();
    }

    init() {
        this.initLoadingBar();
        this.initSidebar();
        this.initTheme();
        this.initDateDisplay();
        this.initProjectCounters();
        this.initRevenueChart();
        this.initCalendar();
        this.initMap();
        this.initAnimations();
        this.initEventListeners();
    }

    // Barre de chargement
    initLoadingBar() {
        const loadingBar = document.getElementById('loadingBar');
        if (loadingBar) {
            // Simuler le chargement
            let width = 0;
            const interval = setInterval(() => {
                if (width >= 100) {
                    clearInterval(interval);
                    loadingBar.style.opacity = '0';
                    setTimeout(() => loadingBar.style.display = 'none', 500);
                } else {
                    width += Math.random() * 15;
                    loadingBar.style.width = Math.min(width, 100) + '%';
                }
            }, 200);
        }
    }

    // Sidebar
    initSidebar() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const wrapper = document.getElementById('wrapper');

        if (sidebarToggle && wrapper) {
            sidebarToggle.addEventListener('click', () => {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                wrapper.classList.toggle('sidebar-collapsed');

                // Animation de l'icône
                const icon = sidebarToggle.querySelector('i');
                if (this.sidebarCollapsed) {
                    icon.className = 'fas fa-chevron-right';
                } else {
                    icon.className = 'fas fa-bars';
                }
            });
        }

        // Fermer le sidebar sur mobile quand on clique sur un lien
        const sidebarLinks = document.querySelectorAll('#sidebar-wrapper .list-group-item');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 768) {
                    document.body.classList.remove('sidebar-mobile-open');
                }
            });
        });
    }

    // Thème
    initTheme() {
        const themeSwitch = document.getElementById('theme-switch');
        const toggleIcon = themeSwitch?.querySelector('.toggle-icon');

        // Récupérer le thème sauvegardé
        const savedTheme = localStorage.getItem('dashboard-theme');
        if (savedTheme) {
            this.currentTheme = savedTheme;
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        }

        // Mettre à jour l'icône
        this.updateThemeIcon();

        if (themeSwitch) {
            themeSwitch.addEventListener('click', () => {
                this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-bs-theme', this.currentTheme);
                localStorage.setItem('dashboard-theme', this.currentTheme);
                this.updateThemeIcon();
            });
        }
    }

    updateThemeIcon() {
        const themeSwitch = document.getElementById('theme-switch');
        const toggleIcon = themeSwitch?.querySelector('.toggle-icon');

        if (toggleIcon) {
            if (this.currentTheme === 'dark') {
                toggleIcon.className = 'fas fa-moon toggle-icon';
            } else {
                toggleIcon.className = 'fas fa-sun toggle-icon';
            }
        }
    }

    // Date et heure
    initDateDisplay() {
        const dateButton = document.getElementById('currentDateButton');

        const updateDate = () => {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };

            if (dateButton) {
                dateButton.textContent = now.toLocaleDateString('fr-FR', options);
            }
        };

        updateDate();
        setInterval(updateDate, 60000); // Mettre à jour toutes les minutes
    }

    // Compteurs animés
    initProjectCounters() {
        const counters = [
            { element: document.getElementById('projectCount1'), target: 15 },
            { element: document.getElementById('projectCount2'), target: 8 }
        ];

        counters.forEach(counter => {
            if (counter.element) {
                this.animateCounter(counter.element, counter.target, 2000);
            }
        });

        // Effet hover sur les boutons
        const projectButtons = document.querySelectorAll('.project-completed-btn');
        projectButtons.forEach(btn => {
            btn.addEventListener('mouseenter', () => {
                btn.style.transform = 'translateY(-5px) scale(1.02)';
            });

            btn.addEventListener('mouseleave', () => {
                btn.style.transform = 'translateY(0) scale(1)';
            });
        });
    }

    animateCounter(element, target, duration) {
        let start = 0;
        const increment = target / (duration / 16);

        const updateCounter = () => {
            start += increment;
            if (start < target) {
                element.textContent = Math.floor(start);
                requestAnimationFrame(updateCounter);
            } else {
                element.textContent = target;
            }
        };

        updateCounter();
    }

    // Graphique de revenus
    initRevenueChart() {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        const revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                datasets: [{
                    label: 'Revenus (€)',
                    data: [1200, 1900, 1500, 2200, 1800, 2500, 3000],
                    borderColor: '#6a11cb',
                    backgroundColor: 'rgba(106, 17, 203, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#6a11cb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 13
                        },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return value + '€';
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                animations: {
                    tension: {
                        duration: 1000,
                        easing: 'linear'
                    }
                }
            }
        });

        // Boutons de période
        const periodButtons = document.querySelectorAll('.revenue-toggle .btn');
        periodButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                periodButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Animation de changement de données
                this.animateChartChange(revenueChart);
            });
        });
    }

    animateChartChange(chart) {
        chart.data.datasets.forEach(dataset => {
            const originalData = [...dataset.data];
            const newData = originalData.map(value => value * (0.8 + Math.random() * 0.4));

            // Animation fluide
            let startTime = null;
            const duration = 1000;

            const animate = (timestamp) => {
                if (!startTime) startTime = timestamp;
                const progress = Math.min((timestamp - startTime) / duration, 1);

                // Interpolation des données
                const currentData = originalData.map((start, index) => {
                    return start + (newData[index] - start) * progress;
                });

                chart.data.datasets[0].data = currentData;
                chart.update();

                if (progress < 1) {
                    requestAnimationFrame(animate);
                }
            };

            requestAnimationFrame(animate);
        });
    }

    // Calendrier
    initCalendar() {
        this.renderCalendar();

        document.getElementById('prevMonth')?.addEventListener('click', () => {
            this.calendarDate.setMonth(this.calendarDate.getMonth() - 1);
            this.renderCalendar();
        });

        document.getElementById('nextMonth')?.addEventListener('click', () => {
            this.calendarDate.setMonth(this.calendarDate.getMonth() + 1);
            this.renderCalendar();
        });
    }

    renderCalendar() {
        const monthYearElement = document.getElementById('currentMonthYear');
        const calendarDaysElement = document.getElementById('calendarDays');

        if (!monthYearElement || !calendarDaysElement) return;

        // Mettre à jour le titre du mois/année
        const monthNames = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
            'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

        monthYearElement.textContent = `${monthNames[this.calendarDate.getMonth()]} ${this.calendarDate.getFullYear()}`;

        // Calculer les jours du mois
        const year = this.calendarDate.getFullYear();
        const month = this.calendarDate.getMonth();

        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const daysInMonth = lastDay.getDate();

        const startingDay = firstDay.getDay(); // 0 = Dimanche, 1 = Lundi, etc.

        // Générer les jours du mois précédent
        let calendarHTML = '';
        const prevMonthLastDay = new Date(year, month, 0).getDate();

        // Jours du mois précédent
        for (let i = startingDay - 1; i >= 0; i--) {
            calendarHTML += `<div class="calendar-day other-month">${prevMonthLastDay - i}</div>`;
        }

        // Jours du mois actuel
        const today = new Date();
        for (let day = 1; day <= daysInMonth; day++) {
            const isToday = today.getDate() === day &&
                today.getMonth() === month &&
                today.getFullYear() === year;

            const dayClass = isToday ? 'calendar-day current-day' : 'calendar-day';
            calendarHTML += `<div class="${dayClass}">${day}</div>`;
        }

        // Calculer les jours restants pour compléter la grille (toujours 42 cases)
        const totalCells = 42; // 6 lignes de 7 jours
        const remainingCells = totalCells - (startingDay + daysInMonth);

        // Jours du mois suivant
        for (let day = 1; day <= remainingCells; day++) {
            calendarHTML += `<div class="calendar-day other-month">${day}</div>`;
        }

        calendarDaysElement.innerHTML = calendarHTML;

        // Ajouter les événements de clic sur les jours
        const calendarDays = calendarDaysElement.querySelectorAll('.calendar-day:not(.other-month)');
        calendarDays.forEach(day => {
            day.addEventListener('click', () => {
                calendarDays.forEach(d => d.classList.remove('selected'));
                day.classList.add('selected');
            });
        });
    }

    // Carte Leaflet
    initMap() {
        const mapElement = document.getElementById('map');
        if (!mapElement) return;

        try {
            const map = L.map('map').setView([46.2276, 2.2137], 5); // Centré sur la France

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Ajouter quelques marqueurs
            const markers = [
                { lat: 48.8566, lng: 2.3522, name: 'Paris' },
                { lat: 45.7640, lng: 4.8357, name: 'Lyon' },
                { lat: 43.2965, lng: 5.3698, name: 'Marseille' },
                { lat: 44.8378, lng: -0.5792, name: 'Bordeaux' }
            ];

            markers.forEach(marker => {
                L.marker([marker.lat, marker.lng])
                    .addTo(map)
                    .bindPopup(`<b>${marker.name}</b><br>Visiteurs: ${Math.floor(Math.random() * 1000) + 500}`);
            });
        } catch (error) {
            console.warn('Leaflet non chargé ou erreur de carte:', error);
        }
    }

    // Animations
    initAnimations() {
        // Animation d'apparition des éléments
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observer les cartes et autres éléments
        document.querySelectorAll('.card, .project-completed-btn').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });
    }

    // Événements globaux
    initEventListeners() {
        // Rafraîchissement des données toutes les 30 secondes
        setInterval(() => {
            this.refreshData();
        }, 30000);

        // Gestion du redimensionnement
        window.addEventListener('resize', () => {
            this.handleResize();
        });

        // Clic en dehors du sidebar sur mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768 &&
                !e.target.closest('#sidebar-wrapper') &&
                !e.target.closest('#sidebarToggle')) {
                document.body.classList.remove('sidebar-mobile-open');
            }
        });
    }

    refreshData() {
        // Simuler l'actualisation des données
        console.log('Actualisation des données...');

        // Mettre à jour les compteurs avec de nouvelles valeurs aléatoires
        const projectCount1 = document.getElementById('projectCount1');
        if (projectCount1) {
            const current = parseInt(projectCount1.textContent);
            const newValue = current + Math.floor(Math.random() * 3);
            this.animateCounter(projectCount1, newValue, 1000);
        }
    }

    handleResize() {
        // Adapter le sidebar sur mobile
        if (window.innerWidth < 768) {
            document.body.classList.remove('sidebar-collapsed');
            document.getElementById('wrapper')?.classList.remove('sidebar-collapsed');
        }
    }
}

// Initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', () => {
    new Dashboard();
});

// Exposer la classe Dashboard globalement
window.Dashboard = Dashboard;