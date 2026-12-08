document.addEventListener('DOMContentLoaded', function () {
    var drawer = document.getElementById('drawer');
    var backdrop = document.querySelector('.drawer-backdrop');
    var boutonOuvrir = document.querySelector('.menu-btn');
    var boutonFermer = drawer ? drawer.querySelector('.close-btn') : null;

    function ouvrirMenu() {
        if (drawer) {
            drawer.classList.add('open');
        }
        if (backdrop) {
            backdrop.classList.add('open');
        }
    }

    function fermerMenu() {
        if (drawer) {
            drawer.classList.remove('open');
        }
        if (backdrop) {
            backdrop.classList.remove('open');
        }
    }

    if (boutonOuvrir) {
        boutonOuvrir.addEventListener('click', ouvrirMenu);
    }
    if (boutonFermer) {
        boutonFermer.addEventListener('click', fermerMenu);
    }
    if (backdrop) {
        backdrop.addEventListener('click', fermerMenu);
    }

    document.addEventListener('keydown', function (evenement) {
        if (evenement.key === 'Escape') {
            fermerMenu();
        }
    });

    if (drawer) {
        drawer.querySelectorAll('.nav-link').forEach(function (lien) {
            lien.addEventListener('click', fermerMenu);
        });
    }

    var champFiltre = document.querySelector('[data-filter]');

    if (champFiltre) {
        champFiltre.addEventListener('input', function () {
            var recherche = champFiltre.value.toLowerCase();

            document.querySelectorAll('[data-searchable]').forEach(function (carte) {
                carte.hidden = !carte.innerText.toLowerCase().includes(recherche);
            });
        });
    }

    document.querySelectorAll('[data-reglement-form]').forEach(function (formulaire) {
        var modalReglement = formulaire.querySelector('dialog');
        var boutonOuvrir = formulaire.querySelector('[data-open-reglement]');
        var boutonFermer = formulaire.querySelector('[data-close-reglement]');

        if (!modalReglement || !boutonOuvrir || typeof modalReglement.showModal !== 'function') {
            return;
        }

        boutonOuvrir.addEventListener('click', function () {
            modalReglement.showModal();
        });

        if (boutonFermer) {
            boutonFermer.addEventListener('click', function () {
                modalReglement.close();
            });
        }
    });
});
