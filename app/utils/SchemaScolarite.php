<?php

declare(strict_types=1);

namespace app\utils;

use PDO;

final class SchemaScolarite
{
	public static function actualiser(PDO $db): void
	{
		$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
		if ($colonnes === [] || (in_array('deleted_at', $colonnes, true) && in_array('coefficient_saisi', $colonnes, true)
			&& in_array('statut', $colonnesInscription, true))) {
			return;
		}

		$db->exec('PRAGMA busy_timeout = 3000');
		$db->exec('BEGIN IMMEDIATE');
		try {
			$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('deleted_at', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN deleted_at TEXT');
			}
			if (!in_array('coefficient_saisi', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN coefficient_saisi REAL CHECK (coefficient_saisi > 0)');
				$db->exec('UPDATE note SET coefficient_saisi = (
					SELECT coefficient FROM matiere_semestre WHERE id_matiere_semestre = note.id_matiere_semestre
				)');
			}
			$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('statut', $colonnesInscription, true)) {
				$db->exec("ALTER TABLE inscription ADD COLUMN statut TEXT NOT NULL DEFAULT 'validee'
					CHECK (statut IN ('brouillon', 'validee', 'cloturee', 'annulee'))");
			}
			$db->exec('COMMIT');
		} catch (\Throwable $exception) {
			$db->exec('ROLLBACK');
			throw $exception;
		}
	}
}
