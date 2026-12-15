<?php

declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\config\Auth;
use app\models\InscriptionModel;

final class InscriptionControllerV1
{
    public function lister(): void
    {
        if (Auth::role() !== 'ADMIN') {
            Reponse::erreur('Accès interdit', 403);
            return;
        }

        $inscriptions = InscriptionModel::lister(null, null, PHP_INT_MAX);
        Reponse::ok(array_map([$this, 'presenter'], $inscriptions));
    }

    public function lire(string $id): void
    {
        if (Auth::role() !== 'ADMIN') {
            Reponse::erreur('Accès interdit', 403);
            return;
        }

        $inscription = InscriptionModel::trouver((int) $id);

        if ($inscription === null) {
            Reponse::erreur('Inscription introuvable', 404);
            return;
        }

        Reponse::ok($this->presenter($inscription));
    }

    private function presenter(array $inscription): array
    {
        return [
            'id' => (int) $inscription['id_inscription'],
            'classe' => $inscription['libelle'],
            'annee_academique' => $inscription['annee_academique'] ?? $inscription['anne_academique'],
            'statut' => $inscription['statut'],
        ];
    }
}
