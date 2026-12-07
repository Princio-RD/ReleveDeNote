<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\StatistiquesModel;
use app\utils\View;

/**
 * Tableau de bord administrateur (TODO.md 4.6).
 */
class DashboardController extends Controller
{
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		View::page('home', (new StatistiquesModel())->totaux(), 'Tableau de bord');
	}
}
