<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;
use DateTimeImmutable;
use RuntimeException;

/**
 * Validation, retour et annulation des emprunts par le bibliothecaire.
 */
class EmpruntGestionController extends BaseController
{
    private const ETATS_EXEMPLAIRE = ['neuf', 'bon_etat', 'abime', 'perdu', 'en_reparation'];

    public function index(): void
    {
        $statut = $this->getQueryValue('statut');
        $retard = $this->getQueryInt('retard') === 1;
        $recherche = $this->getQueryValue('recherche');
        $empruntModel = $this->getEmpruntModel();
        $pagination = Pagination::paginate(
            $empruntModel->getAllEmprunts($statut, $retard, $recherche),
            $this->getQueryInt('page') ?? 1,
            [
                'statut' => $statut,
                'retard' => $retard ? '1' : '',
                'recherche' => $recherche,
            ],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('bibliothecaire/emprunts', [
            'titrePage' => 'Gestion des emprunts',
            'navActive' => 'emprunts',
            'statut' => $statut,
            'retard' => $retard,
            'recherche' => $recherche,
            'emprunts' => $pagination['items'],
            'pagination' => $pagination,
            'dureeEmpruntJours' => $this->getParametreModel()->getEntier('duree_emprunt_jours', 14),
            'prolongationsNonLues' => $empruntModel->countProlongationsNonLues(),
        ]);
    }

    public function show($idEmprunt): void
    {
        $empruntModel = $this->getEmpruntModel();
        $emprunt = $empruntModel->getEmpruntById((int) $idEmprunt);

        if ($emprunt === null) {
            $this->app->halt(404, 'Emprunt introuvable.');
            return;
        }

        $prolongations = $empruntModel->getProlongationsByEmprunt((int) $idEmprunt);
        $aNouvellesProlongations = false;
        $idsProlongationsNonLues = [];
        foreach ($prolongations as $prolongation) {
            if ((int) $prolongation['notification_lue'] === 0) {
                $aNouvellesProlongations = true;
                $idsProlongationsNonLues[] = (int) $prolongation['id'];
            }
        }

        if (!$empruntModel->marquerProlongationsCommeLues((int) $idEmprunt, $idsProlongationsNonLues)) {
            throw new RuntimeException('Impossible de mettre à jour les notifications de prolongation.');
        }

        $this->render('bibliothecaire/emprunt-detail', [
            'titrePage' => 'Fiche de l’emprunt',
            'navActive' => 'emprunts',
            'emprunt' => $emprunt,
            'prolongations' => $prolongations,
            'aNouvellesProlongations' => $aNouvellesProlongations,
            'etatsExemplaire' => self::ETATS_EXEMPLAIRE,
        ]);
    }

    public function validate(string $idEmprunt): void
    {
        $idEmprunt = (int) $idEmprunt;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/emprunts');
            return;
        }

        $dureeEmpruntJours = $this->getParametreModel()->getEntier('duree_emprunt_jours', 14);

        if ($this->getEmpruntModel()->validateEmprunt($idEmprunt, $dureeEmpruntJours)) {
            $this->session->setFlash('success', 'Emprunt valide. Date de retour fixee a ' . $dureeEmpruntJours . ' jours.');
            $this->redirect('/bibliothecaire/emprunts/' . $idEmprunt);
            return;
        }

        $this->session->setFlash('error', 'Validation impossible: emprunt introuvable ou deja traite.');
        $this->redirect('/bibliothecaire/emprunts');
    }

    public function returnBook($idEmprunt, $idEmpruntLivre): void
    {
        $idEmprunt = (int) $idEmprunt;
        $idEmpruntLivre = (int) $idEmpruntLivre;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/emprunts');
            return;
        }

        $etatExemplaire = $this->getRequestValue('etatExemplaire');

        if (!in_array($etatExemplaire, self::ETATS_EXEMPLAIRE, true)) {
            $this->session->setFlash('error', 'Selectionnez un etat d\'exemplaire valide.');
            $this->redirect('/bibliothecaire/emprunts');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $emprunt = $empruntModel->getEmpruntById($idEmprunt);
        $tauxPenaliteParJour = $this->getParametreModel()->getDecimal('penalite_par_jour', 0.20);
        $montantPenalite = $emprunt === null ? 0.0 : $this->calculerMontantPenalite($emprunt, $tauxPenaliteParJour);

        if ($empruntModel->returnEmprunt($idEmprunt, $idEmpruntLivre, $etatExemplaire, $tauxPenaliteParJour)) {
            $message = 'Retour enregistre.';
            if ($montantPenalite > 0) {
                $message .= ' Penalite appliquee: ' . number_format($montantPenalite, 2, ',', ' ') . ' EUR.';
            }
            $this->session->setFlash('success', $message);
        } else {
            $this->session->setFlash('error', 'Retour impossible: emprunt introuvable ou non en cours.');
        }

        $this->redirect('/bibliothecaire/emprunts/' . $idEmprunt);
    }

    public function cancel(string $idEmprunt): void
    {
        $idEmprunt = (int) $idEmprunt;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/emprunts');
            return;
        }

        if ($this->getEmpruntModel()->cancelEmprunt($idEmprunt)) {
            $this->session->setFlash('success', 'Emprunt annule.');
        } else {
            $this->session->setFlash('error', 'Annulation impossible: emprunt introuvable ou deja cloture.');
        }

        $this->redirect('/bibliothecaire/emprunts');
    }

    /**
     * @param array<string,mixed> $emprunt
     */
    private function calculerMontantPenalite($emprunt, $tauxPenaliteParJour): float
    {
        $dateRetourPrevue = (string) ($emprunt['date_retour_prevue'] ?? '');

        if ($dateRetourPrevue === '') {
            return 0.0;
        }

        $aujourdHui = new DateTimeImmutable('today');
        $datePrevue = new DateTimeImmutable(substr($dateRetourPrevue, 0, 10));

        if ($aujourdHui <= $datePrevue) {
            return 0.0;
        }

        $nombreJoursRetard = (int) $datePrevue->diff($aujourdHui)->days;

        return round($nombreJoursRetard * $tauxPenaliteParJour, 2);
    }
}
