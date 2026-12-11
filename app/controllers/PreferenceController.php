<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\PreferenceModel;
use app\utils\View;

final class PreferenceController extends Controller
{
	public function formulaire(): void
	{
		Auth::requireLogin();
		View::page('preferences', ['langues' => PreferenceModel::LANGUES], 'Préférences');
	}

	public function enregistrer(): void
	{
		Auth::requireLogin();
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$langue = $_POST['langue'] ?? null;
		$notifications = $_POST['notifications'] ?? null;
		if (!is_string($langue) || !isset(PreferenceModel::LANGUES[$langue])
			|| !in_array($notifications, ['0', '1'], true)) {
			flash('error', 'Vérifiez les préférences choisies.');
			redirect_to('/preferences');
		}

		(new PreferenceModel())->enregistrer((int) Auth::id(), $langue, $notifications === '1');
		flash('success', 'Préférences enregistrées.');
		redirect_to('/preferences');
	}
}
