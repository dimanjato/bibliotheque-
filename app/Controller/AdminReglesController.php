<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Consultation et mise a jour atomique des regles de pret.
 */
class AdminReglesController extends BaseController
{
    public function index(): void
    {
        $this->renderRegles();
    }

    public function update(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/admin/regles');
            return;
        }

        $valeurs = [
            'duree_emprunt_jours' => $this->getRequestValue('duree_emprunt_jours'),
            'quota_emprunts' => $this->getRequestValue('quota_emprunts'),
            'duree_prolongation_jours' => $this->getRequestValue('duree_prolongation_jours'),
            'max_renouvellements' => $this->getRequestValue('max_renouvellements'),
            'penalite_par_jour' => $this->getRequestValue('penalite_par_jour'),
        ];
        $erreurs = $this->validateRegles($valeurs);

        if ($erreurs !== []) {
            $this->renderRegles($erreurs, $valeurs);
            return;
        }

        $this->getParametreModel()->updateValeurs($valeurs);
        $this->session->setFlash('success', 'Regles de pret mises a jour.');
        $this->redirect('/admin/regles');
    }

    /**
     * @param array<string,string> $erreurs
     * @param array<string,string> $anciennesValeurs
     */
    private function renderRegles(array $erreurs = [], array $anciennesValeurs = []): void
    {
        $parametreModel = $this->getParametreModel();
        $regles = [
            'duree_emprunt_jours' => $parametreModel->getValeur('duree_emprunt_jours', '14'),
            'quota_emprunts' => $parametreModel->getValeur('quota_emprunts', '5'),
            'duree_prolongation_jours' => $parametreModel->getValeur('duree_prolongation_jours', '7'),
            'max_renouvellements' => $parametreModel->getValeur('max_renouvellements', '1'),
            'penalite_par_jour' => $parametreModel->getValeur('penalite_par_jour', '0.20'),
        ];

        $this->render('admin/regles', [
            'titrePage' => 'Regles de pret',
            'navActive' => 'regles',
            'regles' => array_merge($regles, $anciennesValeurs),
            'erreurs' => $erreurs,
        ]);
    }

    /**
     * @param array<string,string> $valeurs
     * @return array<string,string>
     */
    private function validateRegles(array $valeurs): array
    {
        $erreurs = [];
        $entiersPositifs = [
            'duree_emprunt_jours' => 'La duree du pret',
            'quota_emprunts' => 'Le quota d emprunts',
            'duree_prolongation_jours' => 'La duree de prolongation',
        ];

        foreach ($entiersPositifs as $cle => $libelle) {
            if (filter_var($valeurs[$cle], FILTER_VALIDATE_INT) === false || (int) $valeurs[$cle] < 1) {
                $erreurs[$cle] = $libelle . ' doit etre un entier superieur a zero.';
            }
        }

        if (filter_var($valeurs['max_renouvellements'], FILTER_VALIDATE_INT) === false
            || (int) $valeurs['max_renouvellements'] < 0) {
            $erreurs['max_renouvellements'] = 'Le nombre maximal de renouvellements doit etre un entier positif ou nul.';
        }

        if (!is_numeric($valeurs['penalite_par_jour']) || (float) $valeurs['penalite_par_jour'] < 0) {
            $erreurs['penalite_par_jour'] = 'La penalite journaliere doit etre un montant positif ou nul.';
        }

        return $erreurs;
    }
}
