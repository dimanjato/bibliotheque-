// Affiche / masque le mot de passe pour chaque champ muni d'un bouton
// portant l'attribut data-toggle-password.
document.addEventListener('DOMContentLoaded', function () {
    var boutons = document.querySelectorAll('[data-toggle-password]');

    boutons.forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            var conteneur = bouton.closest('.password-input');
            var champ = conteneur ? conteneur.querySelector('input') : null;

            if (!champ) {
                return;
            }

            var estMasque = champ.getAttribute('type') === 'password';
            champ.setAttribute('type', estMasque ? 'text' : 'password');
            bouton.textContent = estMasque ? 'Masquer' : 'Afficher';
            bouton.setAttribute(
                'aria-label',
                estMasque ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
            );
        });
    });
});
