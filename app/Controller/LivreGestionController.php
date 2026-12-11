<?php

declare(strict_types=1);

namespace App\Controller;

use flight\net\UploadedFile;
use App\Utils\Pagination;
use RuntimeException;
use Throwable;

/**
 * Gestion du catalogue et des exemplaires physiques par le bibliothecaire.
 */
class LivreGestionController extends BaseController
{
    private const ETATS_EXEMPLAIRE = ['neuf', 'bon_etat', 'abime', 'perdu', 'en_reparation'];
    private const MAX_COUVERTURE_SIZE = 5242880;
    private const TYPES_COUVERTURE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function index(): void
    {
        $recherche = $this->getQueryValue('recherche');
        $idGenre = $this->getQueryInt('idGenre');
        $idAuteur = $this->getQueryInt('idAuteur');
        $disponibilite = $this->getQueryValue('disponibilite');
        $etatExemplaire = $this->getQueryValue('etat');
        $filtreStockBas = $this->getQueryValue('stock_bas') === '1';
        $seuilStockBas = $this->getParametreModel()->getEntier('seuil_stock_bas', 2);

        $livreModel = $this->getLivreModel();
        $pagination = Pagination::paginate(
            $livreModel->getLivres(
                $recherche,
                $idGenre,
                $idAuteur,
                $disponibilite,
                $etatExemplaire,
                $filtreStockBas ? $seuilStockBas : null
            ),
            $this->getQueryInt('page') ?? 1,
            [
                'recherche' => $recherche,
                'idGenre' => $idGenre,
                'idAuteur' => $idAuteur,
                'disponibilite' => $disponibilite,
                'etat' => $etatExemplaire,
                'stock_bas' => $filtreStockBas ? '1' : '',
            ],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('bibliothecaire/livres', [
            'titrePage' => 'Livres et exemplaires',
            'navActive' => 'livres',
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'idAuteur' => $idAuteur,
            'disponibilite' => $disponibilite,
            'etatExemplaire' => $etatExemplaire,
            'filtreStockBas' => $filtreStockBas,
            'livres' => $pagination['items'],
            'pagination' => $pagination,
            'genres' => $this->getGenreModel()->getAll(),
            'auteurs' => $this->getAuteurModel()->getAll(),
            'etatsExemplaire' => self::ETATS_EXEMPLAIRE,
            'seuilStockBas' => $seuilStockBas,
        ]);
    }

    public function corbeille(): void
    {
        $livres = $this->getLivreModel()->getLivresSupprimes();

        $this->render('bibliothecaire/corbeille-livres', [
            'titrePage' => 'Corbeille des livres',
            'navActive' => 'livres',
            'livres' => $livres,
        ]);
    }

    public function restaurer(string $idLivre): void
    {
        $idLivre = (int) $idLivre;

        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/corbeille');
            return;
        }

        if ($this->getLivreModel()->restaurerLivre($idLivre)) {
            $this->session->setFlash('success', 'Livre restaure.');
        } else {
            $this->session->setFlash('error', 'Restauration impossible: ce livre n’est pas dans la corbeille.');
        }

        $this->redirect('/bibliothecaire/livres/corbeille');
    }

    public function createForm(): void
    {
        $this->renderLivreForm(null, [], $this->getReferentielSelectionne());
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/livres/nouveau');
            return;
        }

        $donnees = $this->getLivreFormData();
        $upload = $this->prepareCouvertureUpload('');
        $donnees['couverture'] = $upload['path'];
        $erreurs = $this->validateLivreForm($donnees);
        if ($upload['error'] !== null) {
            $erreurs['couverture'] = $upload['error'];
        }

        if ($erreurs !== []) {
            $this->renderLivreForm(null, $erreurs, $donnees);
            return;
        }

        if ($upload['file'] !== null) {
            $this->storeCouvertureUpload($upload['file'], $upload['destination']);
        }

        try {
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
        } catch (Throwable $exception) {
            $this->removeFailedCouvertureUpload($upload['destination'], $exception);
            throw $exception;
        }

        $this->session->setFlash('success', 'Livre ajoute avec un exemplaire disponible. Vous pouvez en ajouter d’autres.');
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

        $this->renderLivreForm($livre, [], $this->getReferentielSelectionne());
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
        $upload = $this->prepareCouvertureUpload((string) ($livre['couverture'] ?? ''));
        $donnees['couverture'] = $upload['path'];
        $erreurs = $this->validateLivreForm($donnees);
        if ($upload['error'] !== null) {
            $erreurs['couverture'] = $upload['error'];
        }

        if ($erreurs !== []) {
            $this->renderLivreForm($livre, $erreurs, $donnees);
            return;
        }

        if ($upload['file'] !== null) {
            $this->storeCouvertureUpload($upload['file'], $upload['destination']);
        }

        try {
            $updated = $this->getLivreModel()->updateLivre(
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

            if (!$updated) {
                throw new RuntimeException('La mise a jour du livre a echoue.');
            }
        } catch (Throwable $exception) {
            $this->removeFailedCouvertureUpload($upload['destination'], $exception);
            throw $exception;
        }

        $this->session->setFlash('success', 'Livre mis a jour.');
        $this->redirect('/bibliothecaire/livres');
    }

    /**
     * @return array<string,string>
     */
    private function getReferentielSelectionne(): array
    {
        $anciennesValeurs = [];

        foreach (['idAuteur', 'idEditeur'] as $champ) {
            $identifiant = $this->getQueryInt($champ);
            if ($identifiant !== null) {
                $anciennesValeurs[$champ] = (string) $identifiant;
            }
        }

        return $anciennesValeurs;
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
            $this->session->setFlash('success', 'Livre place dans la corbeille.');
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
            'rayon' => $this->getRequestValue('rayon'),
        ];
    }

    /**
     * @param string $couvertureExistante
     * @return array{file:UploadedFile|null,path:string,destination:string|null,error:string|null}
     */
    private function prepareCouvertureUpload($couvertureExistante): array
    {
        $fichiers = $this->app->request()->getUploadedFiles();
        $fichier = $fichiers['couverture'] ?? null;

        if ($fichier === null || ($fichier instanceof UploadedFile && $fichier->getError() === UPLOAD_ERR_NO_FILE)) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => null,
            ];
        }

        if (!$fichier instanceof UploadedFile) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => 'Le transfert de la couverture a echoue.',
            ];
        }

        if ($fichier->getError() === UPLOAD_ERR_INI_SIZE || $fichier->getError() === UPLOAD_ERR_FORM_SIZE) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => 'La couverture ne doit pas depasser 5 Mo.',
            ];
        }

        if ($fichier->getError() !== UPLOAD_ERR_OK) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => 'Le transfert de la couverture a echoue.',
            ];
        }

        if ($fichier->getSize() <= 0 || $fichier->getSize() > self::MAX_COUVERTURE_SIZE) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => 'La couverture ne doit pas depasser 5 Mo.',
            ];
        }

        $typeMime = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier->getTempName());
        $extension = is_string($typeMime) ? (self::TYPES_COUVERTURE[$typeMime] ?? null) : null;

        if ($extension === null) {
            return [
                'file' => null,
                'path' => $couvertureExistante,
                'destination' => null,
                'error' => 'Le fichier doit etre une image JPG, PNG, WebP ou GIF.',
            ];
        }

        $nomFichier = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . $nomFichier;

        return [
            'file' => $fichier,
            'path' => 'uploads/' . $nomFichier,
            'destination' => $destination,
            'error' => null,
        ];
    }

    /**
     * @param UploadedFile $fichier
     * @param string $destination
     */
    private function storeCouvertureUpload($fichier, $destination): void
    {
        if (!is_string($destination) || $destination === '') {
            throw new RuntimeException('Chemin de couverture invalide.');
        }

        $dossierUploads = dirname($destination);
        if (!is_dir($dossierUploads) && !mkdir($dossierUploads, 0755, true) && !is_dir($dossierUploads)) {
            throw new RuntimeException('Impossible de creer le dossier des couvertures.');
        }

        if (file_exists($destination) || !move_uploaded_file($fichier->getTempName(), $destination)) {
            throw new RuntimeException('Impossible d\'enregistrer le fichier de couverture.');
        }
    }

    /**
     * @param string|null $destination
     * @param Throwable $exception
     */
    private function removeFailedCouvertureUpload($destination, $exception): void
    {
        if (is_string($destination) && is_file($destination) && !unlink($destination)) {
            throw new RuntimeException('Impossible de nettoyer le fichier de couverture apres echec.', 0, $exception);
        }
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function validateLivreForm($donnees): array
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
        } elseif (
            $donnees['anneePublication'] !== ''
            && (int) $donnees['anneePublication'] > (int) date('Y')
        ) {
            $erreurs['anneePublication'] = 'L\'annee ne peut pas etre superieure a l\'annee actuelle.';
        }

        return $erreurs;
    }

    /**
     * @param array<string,mixed>|null $livre
     * @param array<string,string> $erreurs
     * @param array<string,string> $anciennesValeurs
     */
    private function renderLivreForm($livre, $erreurs = [], $anciennesValeurs = []): void
    {
        $paginationExemplaires = Pagination::paginate(
            $livre === null ? [] : $this->getExemplaireModel()->getByLivre((int) $livre['id']),
            $this->getQueryInt('pageExemplaires') ?? 1,
            [],
            'pageExemplaires',
            $this->getQueryInt('perPageExemplaires') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('bibliothecaire/livre-form', [
            'titrePage' => $livre === null ? 'Ajouter un livre' : 'Modifier un livre',
            'navActive' => 'livres',
            'livre' => $livre,
            'erreurs' => $erreurs,
            'anciennesValeurs' => $anciennesValeurs,
            'genres' => $this->getGenreModel()->getAll(),
            'auteurs' => $this->getAuteurModel()->getAll(),
            'editeurs' => $this->getEditeurModel()->getAll(),
            'etatsExemplaire' => self::ETATS_EXEMPLAIRE,
            'exemplaires' => $paginationExemplaires['items'],
            'paginationExemplaires' => $paginationExemplaires,
        ]);
    }
}
