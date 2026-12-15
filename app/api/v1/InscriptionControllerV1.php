<?php

declare(strict_types=1);

namespace app\api\v1;

use app\api\InscriptionController;
use app\api\Reponse;
use app\config\Auth;
use app\models\InscriptionModel;
use Flight;

final class InscriptionControllerV1 extends InscriptionController
{
    public function lister(): void
    {
        if (Auth::role() !== 'ADMIN') {
            $this->erreur('Accès interdit', 403);
            return;
        }

        $inscriptions = InscriptionModel::lister(null, null, PHP_INT_MAX);
        Flight::json(array_map([$this, 'presenter'], $inscriptions));
    }

    protected function presenter(array $inscription): array
    {
        return InscriptionPresenterV1::presenter($inscription);
    }

    protected function chemin(): string
    {
        return '/api/v1/inscriptions';
    }

    protected function erreur(string $message, int $statut): void
    {
        Reponse::erreur($message, $statut);
    }

    protected function erreurValidation(array $champs): void
    {
        $champ = array_key_first($champs);
        $this->erreur($champ . ' : ' . $champs[$champ], 400);
    }
}
