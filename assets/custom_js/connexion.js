document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formConnexion');
    const submitBtn = form.querySelector('button[type="submit"]');

    // Animation de chargement
    form.addEventListener('submit', function() {
        submitBtn.innerHTML = 'Connexion...';
        submitBtn.disabled = true;
    });

    // Afficher/masquer le mot de passe
    const passwordInput = document.querySelector('input[name="motdepasse"]');
    const toggleBtn = document.createElement('button');
    
    toggleBtn.type = 'button';
    toggleBtn.className = 'btn btn-outline-secondary position-absolute end-0 top-0';
    toggleBtn.innerHTML = '👁️';
    toggleBtn.style.border = 'none';
    toggleBtn.style.background = 'transparent';
    toggleBtn.style.padding = '12px 15px';
    
    passwordInput.parentElement.classList.add('position-relative');
    passwordInput.style.paddingRight = '50px';
    passwordInput.parentElement.appendChild(toggleBtn);

    toggleBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '👁️' : '🔒';
    });
});