<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\MoyenneModel;
use app\models\NoteModel;
use Flight;
use app\utils\View;

final class ResultatsController
{
    public function moyennes(): void
    {
        Auth::requireRole('ADMIN');
        $db = db();
        $inscriptions = array_column((new NoteModel($db))->inscriptions(pourSaisie: false), null, 'id_inscription');
        $choix = Flight::request()->query->inscription;
        $id = $choix === null ? array_key_first($inscriptions) : filter_var(
            $choix, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]
        );
        if ($choix !== null && ($id === false || !isset($inscriptions[$id]))) {
            Flight::notFound();
            return;
        }

        $model = new MoyenneModel($db);
        $matieres = [];
        if ($id !== null) {
            foreach ($model->parMatiere($id) as $matiere) {
                $matieres[$matiere['id_semestre']][] = $matiere;
            }
        }

        View::page('resultats/moyennes', [
            'inscriptions' => $inscriptions,
            'idInscription' => $id,
            'semestres' => $id === null ? [] : $model->parSemestre($id),
            'matieres' => $matieres,
            'moyenneAnnuelle' => $id === null ? null : $model->annuelle($id),
        ], 'Moyennes');
    }

    public function releves(): void
    {
        Auth::requireRole('ADMIN');
        $this->enAttente('Relevés');
    }

    public function classement(): void
    {
        Auth::requireRole('ADMIN');
        $this->enAttente('Classement');
    }

    public function releveEtudiant(): void
    {
        Auth::requireRole('ETUDIANT');
        $this->enAttente('Mon relevé');
    }

    public function rangEtudiant(): void
    {
        Auth::requireRole('ETUDIANT');
        $this->enAttente('Mon rang');
    }

    private function enAttente(string $fonctionnalite): void
    {
        View::page('resultats/attente', [
            'fonctionnalite' => $fonctionnalite,
            'role' => Auth::role(),
        ], $fonctionnalite);
    }
}
