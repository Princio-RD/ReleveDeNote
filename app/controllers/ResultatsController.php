<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\utils\View;

final class ResultatsController
{
    public function moyennes(): void
    {
        Auth::requireRole('ADMIN');
        $this->enAttente('Moyennes');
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
