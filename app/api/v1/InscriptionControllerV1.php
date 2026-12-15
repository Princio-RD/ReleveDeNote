<?php

declare(strict_types=1);

namespace app\api\v1;

use app\config\Auth;
use app\models\InscriptionModel;
use Flight;

final class InscriptionControllerV1
{
    public function __construct(private InscriptionModel $model)
    {
    }

    public function lister(): void
    {
        if (Auth::role() !== 'ADMIN') {
            Flight::json(['erreur' => 'Accès interdit'], 403);
            return;
        }

        $inscriptions = $this->model->lister(null, null, PHP_INT_MAX);
        Flight::json(array_map([$this, 'presenter'], $inscriptions));
    }

    public function lire(string $id): void
    {
        if (Auth::role() !== 'ADMIN') {
            Flight::json(['erreur' => 'Accès interdit'], 403);
            return;
        }

        $inscription = $this->model->trouver((int) $id);

        if ($inscription === null) {
            Flight::json(['erreur' => 'Inscription introuvable'], 404);
            return;
        }

        Flight::json($this->presenter($inscription));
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
