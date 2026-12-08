<?php

declare(strict_types=1);

namespace app\utils;

final class NoteValidation
{
    public static function lireNote(string $value): float|false
    {
        $note = filter_var(str_replace(',', '.', $value), FILTER_VALIDATE_FLOAT);

        return $note !== false && is_finite($note) && $note >= 0 && $note <= 20 ? $note : false;
    }

    public static function dateValide(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parties) === 1
            && checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1]);
    }

    public static function validerEvaluation(string $date, string $type): array
    {
        $erreurs = [];
        if (!self::dateValide($date)) {
            $erreurs['date_evaluation'] = 'Saisissez une date d’évaluation valide.';
        }
        if ($type === '') {
            $erreurs['type_evaluation'] = 'Saisissez un type d’évaluation.';
        }

        return $erreurs;
    }
}
