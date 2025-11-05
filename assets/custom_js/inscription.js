document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formInscription');
    const password = document.getElementById('motdepasse');
    const confirmation = document.getElementById('confirmation');
    const matriculeEnfant = document.getElementById('matricule_enfant');

    // Validation des mots de passe
    function validerMotsDePasse() {
        if (password.value !== confirmation.value) {
            confirmation.setCustomValidity('Les mots de passe ne correspondent pas');
            return false;
        } else {
            confirmation.setCustomValidity('');
            return true;
        }
    }

    // Validation du matricule étudiant (format: 6 caractères alphanumériques)
    function validerMatricule() {
        if (!matriculeEnfant) return true;
        
        const matricule = matriculeEnfant.value.trim();
        const regex = /^[A-Z0-9]{6}$/;
        
        if (!regex.test(matricule)) {
            matriculeEnfant.setCustomValidity('Le matricule doit contenir exactement 6 caractères alphanumériques majuscules');
            return false;
        } else {
            matriculeEnfant.setCustomValidity('');
            return true;
        }
    }

    // Validation de la force du mot de passe
    function validerForceMotDePasse() {
        const valeur = password.value;
        
        if (valeur.length < 6) {
            password.setCustomValidity('Le mot de passe doit contenir au moins 6 caractères');
            return false;
        } else {
            password.setCustomValidity('');
            return true;
        }
    }

    // Événements de validation en temps réel
    if (password && confirmation) {
        password.addEventListener('input', function() {
            validerForceMotDePasse();
            validerMotsDePasse();
        });

        confirmation.addEventListener('input', validerMotsDePasse);
    }

    if (matriculeEnfant) {
        matriculeEnfant.addEventListener('input', function() {
            // Convertir en majuscules
            this.value = this.value.toUpperCase();
            validerMatricule();
        });
    }

    // Validation avant soumission
    form.addEventListener('submit', function(e) {
        let isValid = true;

        // Valider les mots de passe
        if (!validerForceMotDePasse() || !validerMotsDePasse()) {
            isValid = false;
        }

        // Valider le matricule si c'est une inscription parent
        if (matriculeEnfant && !validerMatricule()) {
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
            
            // Afficher les messages d'erreur
            const alerts = [];
            if (password.validity.customError) alerts.push(password.validationMessage);
            if (confirmation.validity.customError) alerts.push(confirmation.validationMessage);
            if (matriculeEnfant && matriculeEnfant.validity.customError) alerts.push(matriculeEnfant.validationMessage);
            
            if (alerts.length > 0) {
                alert('Veuillez corriger les erreurs suivantes :\n' + alerts.join('\n'));
            }
        }
    });

    // Animation pour les changements de type d'inscription
    const boutonsType = document.querySelectorAll('.btn-group .btn');
    boutonsType.forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Afficher un indicateur de chargement
            const cardBody = document.querySelector('.card-body');
            cardBody.style.opacity = '0.7';
            
            setTimeout(() => {
                cardBody.style.opacity = '1';
            }, 300);
        });
    });

    // Auto-format du téléphone
    const telInput = document.getElementById('tel');
    if (telInput) {
        telInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.startsWith('229') || value.startsWith('+229')) {
                // Format Bénin: +229 XX XX XX XX
                value = value.replace(/^(\+?229)?/, '+229 ');
                if (value.length > 4) value = value.replace(/(\+\d{3})(\d{2})/, '$1 $2');
                if (value.length > 7) value = value.replace(/(\+\d{3}\s\d{2})(\d{2})/, '$1 $2');
                if (value.length > 10) value = value.replace(/(\+\d{3}\s\d{2}\s\d{2})(\d{2})/, '$1 $2');
            } else {
                // Format international général
                if (value.length > 2) value = value.replace(/(\d{2})/, '$1 ');
                if (value.length > 6) value = value.replace(/(\d{2}\s\d{2})/, '$1 ');
                if (value.length > 9) value = value.replace(/(\d{2}\s\d{2}\s\d{2})/, '$1 ');
            }
            
            e.target.value = value;
        });
    }
});