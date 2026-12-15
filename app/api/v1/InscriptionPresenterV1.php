<?php

declare(strict_types=1);

namespace app\api\v1;

final class InscriptionPresenterV1
{
    public static function presenter(array $inscription): array
    {
        return [
            'id' => (int) $inscription['id_inscription'],
            'classe' => $inscription['libelle'],
            'annee_academique' => $inscription['annee_academique'] ?? $inscription['anne_academique'],
            'statut' => $inscription['statut'],
        ];
    }
}
