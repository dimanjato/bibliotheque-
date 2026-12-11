<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Gestion du catalogue et des exemplaires physiques par le bibliothecaire.
 */
class LivreGestionController extends BaseController
{
    private const ETATS_EXEMPLAIRE = ['neuf', 'bon_etat', 'abime', 'perdu', 'en_reparation'];

    public function index(): void
    {
        $recherche = $this->getQueryValue('recherche');
        $idGenre = $this->getQueryInt('idGenre');
        $idAuteur = $this->getQueryInt('idAuteur');
        $disponibilite = $this->getQueryValue('disponibilite');
        $etatExemplaire = $this->getQueryValue('etat');
        $tri = $this->getQueryValue('tri');
        $ordre = $this->getQueryValue('ordre');

        $livreModel = $this->getLivreModel();

        $this->render('bibliothecaire/livres', [
            'titrePage' => 'Livres et exemplaires',
            'navActive' => 'livres',
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'idAuteur' => $idAuteur,
            'disponibilite' => $disponibilite,
            'etatExemplaire' => $etatExemplaire,
            'tri' => $tri,
            'ordre' => $ordre,
            'livres' => $livreModel->getLivres(
                $recherche,
                $idGenre,
                $idAuteur,
                $disponibilite,
                $etatExemplaire,
                $tri,
                $ordre
            ),
            'genres' => $livreModel->getGenres(),
            'auteurs' => $livreModel->getAuteurs(),
            'etatsExemplaire' => self::ETATS_EXEMPLAIRE,
        ]);
    }

    public function createForm(): void
    {
        $this->renderLivreForm(null);
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/nouveau');
            return;
        }

        $donnees = $this->getLivreFormData();
        $erreurs = $this->validateLivreForm($donnees);

        if ($erreurs !== []) {
            $this->renderLivreForm(null, $erreurs, $donnees);
            return;
        }

        $idLivre = $this->getLivreModel()->createLivre(
            $donnees['titre'],
            (int) $donnees['idAuteur'],
            $donnees['anneePublication'] === '' ? null : (int) $donnees['anneePublication'],
            (int) $donnees['idGenre'],
            $donnees['idEditeur'] === '' ? null : (int) $donnees['idEditeur'],
            $donnees['resume'],
            $donnees['couverture'],
            $donnees['rayon']
        );

        $this->session->setFlash('success', 'Livre ajoute. Vous pouvez maintenant ajouter des exemplaires.');
        $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
    }

    public function editForm(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        $livre = $this->getLivreModel()->getLivreById($idLivre);

        if ($livre === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $this->renderLivreForm($livre);
    }

    public function update(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        $livre = $this->getLivreModel()->getLivreById($idLivre);

        if ($livre === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $donnees = $this->getLivreFormData();
        $erreurs = $this->validateLivreForm($donnees);

        if ($erreurs !== []) {
            $this->renderLivreForm($livre, $erreurs, $donnees);
            return;
        }

        $this->getLivreModel()->updateLivre(
            $idLivre,
            $donnees['titre'],
            (int) $donnees['idAuteur'],
            $donnees['anneePublication'] === '' ? null : (int) $donnees['anneePublication'],
            (int) $donnees['idGenre'],
            $donnees['idEditeur'] === '' ? null : (int) $donnees['idEditeur'],
            $donnees['resume'],
            $donnees['couverture'],
            $donnees['rayon']
        );

        $this->session->setFlash('success', 'Livre mis a jour.');
        $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
    }

    public function delete(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres');
            return;
        }

        if ($this->getLivreModel()->deleteLivre($idLivre)) {
            $this->session->setFlash('success', 'Livre supprime.');
        } else {
            $this->session->setFlash('error', 'Suppression impossible: ce livre possede un historique d\'emprunts.');
        }

        $this->redirect('/bibliothecaire/livres');
    }

    public function createExemplaire(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        if ($this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $codeInventaire = $this->getRequestValue('codeInventaire');
        $etat = $this->getRequestValue('etat');

        if ($codeInventaire === '' || !in_array($etat, self::ETATS_EXEMPLAIRE, true)) {
            $this->session->setFlash('error', 'Code d\'inventaire et etat valides sont obligatoires.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        $this->getLivreModel()->createExemplaire($idLivre, $codeInventaire, $etat);
        $this->session->setFlash('success', 'Exemplaire ajoute.');
        $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
    }

    public function updateExemplaire(string $idLivre, string $idExemplaire): void
    {
        $idLivre = (int) $idLivre;
        $idExemplaire = (int) $idExemplaire;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        $exemplaire = $this->getLivreModel()->getExemplaireById($idExemplaire);

        if ($exemplaire === null || (int) $exemplaire['id_livre'] !== $idLivre) {
            $this->app->halt(404, 'Exemplaire introuvable pour ce livre.');
            return;
        }

        $codeInventaire = $this->getRequestValue('codeInventaire');
        $etat = $this->getRequestValue('etat');
        $disponibleDemande = $this->getRequestValue('disponible') === '1';

        if ($codeInventaire === '' || !in_array($etat, self::ETATS_EXEMPLAIRE, true)) {
            $this->session->setFlash('error', 'Code d\'inventaire et etat valides sont obligatoires.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        $exemplaireLieAUnEmprunt = $this->getEmpruntModel()->hasActiveEmpruntForExemplaire($idExemplaire);
        $disponible = $disponibleDemande
            && !$exemplaireLieAUnEmprunt
            && in_array($etat, ['neuf', 'bon_etat'], true) ? 1 : 0;

        $this->getLivreModel()->updateExemplaire($idExemplaire, $codeInventaire, $etat, $disponible);
        $this->session->setFlash('success', 'Exemplaire mis a jour.');
        $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
    }

    public function deleteExemplaire(string $idLivre, string $idExemplaire): void
    {
        $idLivre = (int) $idLivre;
        $idExemplaire = (int) $idExemplaire;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
            return;
        }

        $exemplaire = $this->getLivreModel()->getExemplaireById($idExemplaire);

        if ($exemplaire === null || (int) $exemplaire['id_livre'] !== $idLivre) {
            $this->app->halt(404, 'Exemplaire introuvable pour ce livre.');
            return;
        }

        if ($this->getLivreModel()->deleteExemplaire($idExemplaire)) {
            $this->session->setFlash('success', 'Exemplaire supprime.');
        } else {
            $this->session->setFlash('error', 'Suppression impossible: cet exemplaire possede un historique d\'emprunts.');
        }

        $this->redirect('/bibliothecaire/livres/' . $idLivre . '/modifier');
    }

    /**
     * @return array<string,string>
     */
    private function getLivreFormData(): array
    {
        return [
            'titre' => $this->getRequestValue('titre'),
            'idAuteur' => $this->getRequestValue('idAuteur'),
            'anneePublication' => $this->getRequestValue('anneePublication'),
            'idGenre' => $this->getRequestValue('idGenre'),
            'idEditeur' => $this->getRequestValue('idEditeur'),
            'resume' => $this->getRequestValue('resume'),
            'couverture' => $this->getRequestValue('couverture'),
            'rayon' => $this->getRequestValue('rayon'),
        ];
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function validateLivreForm(array $donnees): array
    {
        $erreurs = [];

        if ($donnees['titre'] === '') {
            $erreurs['titre'] = 'Le titre est obligatoire.';
        }

        if ((int) $donnees['idAuteur'] <= 0) {
            $erreurs['idAuteur'] = 'Selectionnez un auteur.';
        }

        if ((int) $donnees['idGenre'] <= 0) {
            $erreurs['idGenre'] = 'Selectionnez un genre.';
        }

        if ($donnees['anneePublication'] !== '' && !ctype_digit($donnees['anneePublication'])) {
            $erreurs['anneePublication'] = 'L\'annee doit etre un nombre.';
        }

        return $erreurs;
    }

    /**
     * @param array<string,mixed>|null $livre
     * @param array<string,string> $erreurs
     * @param array<string,string> $anciennesValeurs
     */
    private function renderLivreForm(?array $livre, array $erreurs = [], array $anciennesValeurs = []): void
    {
        $livreModel = $this->getLivreModel();

        $this->render('bibliothecaire/livre-form', [
            'titrePage' => $livre === null ? 'Ajouter un livre' : 'Modifier un livre',
            'navActive' => 'livres',
            'livre' => $livre,
            'erreurs' => $erreurs,
            'anciennesValeurs' => $anciennesValeurs,
            'genres' => $livreModel->getGenres(),
            'auteurs' => $livreModel->getAuteurs(),
            'editeurs' => $livreModel->getEditeurs(),
            'etatsExemplaire' => self::ETATS_EXEMPLAIRE,
            'exemplaires' => $livre === null ? [] : $livreModel->getExemplairesByLivre((int) $livre['id']),
        ]);
    }
}
