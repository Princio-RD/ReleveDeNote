<?php

declare(strict_types=1);

namespace app\api\v2;

use app\api\InscriptionController;
use app\api\Reponse;
use app\models\InscriptionModel;
use Flight;

final class InscriptionControllerV2 extends InscriptionController
{
    public function lister(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $query = Flight::request()->query;
        $page = filter_var($query->page ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $limite = filter_var($query->limite ?? 10, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100],
        ]);
        $statut = $query->statut;
        $champs = [];

        if ($page === false || ($limite !== false && $page - 1 > intdiv(PHP_INT_MAX, $limite))) {
            $champs['page'] = 'numéro de page valide attendu';
        }
        if ($limite === false) {
            $champs['limite'] = 'entier entre 1 et 100 attendu';
        }
        if ($statut !== null && (!is_string($statut) || !isset(InscriptionModel::STATUTS[$statut]))) {
            $champs['statut'] = 'statut inconnu';
        }
        if ($champs !== []) {
            $this->erreurValidation($champs);
            return;
        }

        $inscriptions = InscriptionModel::lister(limite: $limite, offset: ($page - 1) * $limite, statut: $statut);
        Reponse::ok([
            'data' => array_map([InscriptionPresenterV2::class, 'presenter'], $inscriptions),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => InscriptionModel::compter(statut: $statut),
            ],
        ]);
    }

    protected function presenter(array $inscription): array
    {
        return InscriptionPresenterV2::presenter($inscription);
    }

    protected function chemin(): string
    {
        return '/api/v2/inscriptions';
    }

    protected function erreur(string $message, int $statut): void
    {
        Reponse::erreurV2($message, $statut);
    }

    protected function erreurValidation(array $champs): void
    {
        Reponse::erreurV2('Données invalides', 400, $champs);
    }
}
