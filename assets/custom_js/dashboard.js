document.addEventListener('DOMContentLoaded', function() {
    // Animation des cartes
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.style.transition = 'transform 0.2s, box-shadow 0.2s';
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '';
        });
    });

    // Mise à jour de l'heure en temps réel
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleDateString('fr-FR', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const timeElement = document.querySelector('.last-login-time');
        if (timeElement) {
            timeElement.textContent = timeElement.textContent.replace(/\d{2}\/\d{2}\/\d{4}.*\d{2}:\d{2}/, 
                now.toLocaleDateString('fr-FR') + ' à ' + now.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'}));
        }
    }

    // Mettre à jour l'heure toutes les minutes
    setInterval(updateTime, 60000);

    // Notification de bienvenue
    const userStatus = document.querySelector('.badge.bg-primary')?.textContent;
    if (userStatus) {
        setTimeout(() => {
            console.log(`Bienvenue sur votre dashboard ${userStatus}!`);
        }, 1000);
    }
});