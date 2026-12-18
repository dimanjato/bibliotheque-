<?php

declare(strict_types=1);

namespace App\Controller\api\v1;

use App\Controller\BaseController;
use App\Model\Commande;
use Reponse;

class CommandeControllerV1 extends BaseController
{
    public function lister(): void
    {
        Reponse::ok(Commande::lister());
    }

    public function lire(int $id): void
    {
        $commande = Commande::trouver($id);

        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($commande);
    }

    public function creer(): void
    {
        $data = $this->donneesCommande();
        $erreur = $this->validerDonnees($data);
        if ($erreur !== null) {
            Reponse::erreur($erreur, 400);
            return;
        }

        $id = Commande::creer($data);
        $commande = Commande::trouver($id);

        $baseUrl = rtrim((string) $this->app->get('flight.base_url'), '/') . '/';
        $this->app->response()->header('Location', $baseUrl . 'api/v1/commandes/' . $id);
        Reponse::ok($commande, 201);
    }

    public function modifier(int $id): void
    {
        $existante = Commande::trouver($id);
        if ($existante === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = $this->donneesCommande();
        $erreur = $this->validerDonnees($data);
        if ($erreur !== null) {
            Reponse::erreur($erreur, 400);
            return;
        }

        Commande::modifier($id, $data);
        Reponse::ok(Commande::trouver($id));
    }

    public function supprimer(int $id): void
    {
        $existante = Commande::trouver($id);
        if ($existante === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Commande::supprimer($id);
        Reponse::vide(204);
    }

    /**
     * @return array{client:string,montant:mixed,statut:string,date_cmd:string}
     */
    private function donneesCommande(): array
    {
        $data = $this->app->request()->data;

        $client = isset($data->client) ? trim((string) $data->client) : '';
        $montant = $data->montant ?? null;
        $statut = isset($data->statut) ? trim((string) $data->statut) : 'en_attente';
        $dateCmd = isset($data->date_cmd) ? trim((string) $data->date_cmd) : '';

        return [
            'client' => $client,
            'montant' => $montant,
            'statut' => $statut === '' ? 'en_attente' : $statut,
            'date_cmd' => $dateCmd,
        ];
    }

    /**
     * @param array{client:string,montant:mixed,statut:string,date_cmd:string} $data
     */
    private function validerDonnees(array $data): ?string
    {
        if ($data['client'] === '' || $data['date_cmd'] === '') {
            return 'Les champs client et date_cmd sont requis.';
        }
        if ($data['montant'] === null || !is_numeric((string) $data['montant'])) {
            return 'Le champ montant doit etre numerique.';
        }

        return null;
    }
}
