<?php

declare(strict_types=1);

namespace app\api;

use Flight;

final class Reponse
{
    public static function ok(mixed $data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

    public static function erreurV2(string $message, int $statut, array $champs = []): void
    {
        $code = match ($statut) {
            400 => 'VALIDATION',
            403 => 'ACCES_INTERDIT',
            404 => 'INTROUVABLE',
            409 => 'CONFLIT',
            default => 'ERREUR_INTERNE',
        };

        Flight::json(['erreur' => [
            'code' => $code,
            'message' => $message,
            'champs' => (object) $champs,
        ]], $statut);
    }
}
