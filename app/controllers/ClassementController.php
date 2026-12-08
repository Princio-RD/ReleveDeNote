<?php

namespace app\controllers;

use app\config\Auth;
use app\models\InscriptionModel;
use app\models\MoyenneModel;
use app\models\NoteModel;
use app\utils\View;
use flight\Engine;
use PDO;

final class ClassementController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $db = new PDO($this->dsn);
        $inscriptions = new InscriptionModel($db);
        $classes = array_column($inscriptions->classes(), 'libelle', 'id_classe');
        $periodes = [];
        foreach ($inscriptions->annees() as $annee) {
            $periodes[$annee] = ['annee' => $annee, 'semestre' => null, 'libelle' => 'Année ' . $annee];
        }
        foreach ((new NoteModel($db))->semestres() as $semestre) {
            $annee = $semestre['annee_academique'];
            $periodes['semestre-' . $semestre['id_semestre']] = [
                'annee' => $annee,
                'semestre' => (int) $semestre['id_semestre'],
                'libelle' => $semestre['libelle'] . ' · ' . $annee,
            ];
        }

        $query = $this->app->request()->query;
        $classe = filter_var($query->classe, FILTER_VALIDATE_INT);
        $periode = is_string($query->periode) ? $query->periode : '';
        $selection = isset($classes[$classe], $periodes[$periode]);
        $erreur = !$selection && ($query->classe !== null || $query->periode !== null);
        $resultats = [];
        $decisions = ['Admis' => [], 'Ajournés' => []];
        if ($selection) {
            $resultats = (new MoyenneModel($db))->classement($classe, $periodes[$periode]['annee'], $periodes[$periode]['semestre']);
            foreach ($resultats as $ligne) {
                if ($ligne['moyenne'] !== null) {
                    $decisions[$ligne['moyenne'] >= 10 ? 'Admis' : 'Ajournés'][] = $ligne;
                }
            }
        }
        if ($erreur) {
            $this->app->response()->status(422);
        }

        View::page('classement/index', [
            'classes' => $classes,
            'periodes' => $periodes,
            'classeChoisie' => $classe,
            'periodeChoisie' => $periode,
            'selection' => $selection,
            'erreur' => $erreur,
            'resultats' => $resultats,
            'decisions' => $decisions,
        ], 'Classement');
    }
}
