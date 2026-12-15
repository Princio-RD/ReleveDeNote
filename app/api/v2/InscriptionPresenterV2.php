<?php

declare(strict_types=1);

namespace app\api\v2;

final class InscriptionPresenterV2
{
    public static function presenter(array $inscription): array
    {
        return [
            'id' => (int) $inscription['id_inscription'],
            'classe' => [
                'id' => (int) $inscription['id_classe'],
                'libelle' => $inscription['libelle'],
            ],
            'annee_academique' => $inscription['annee_academique'] ?? $inscription['anne_academique'],
            'statut' => $inscription['statut'],
            'date_inscription' => $inscription['date_creation'],
        ];
    }
}
