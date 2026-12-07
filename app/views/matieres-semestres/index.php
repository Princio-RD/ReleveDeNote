<?php
/**
 * Maquette d'un semestre : matières et coefficients.
 *
 * @var list<array<string, mixed>> $semestres
 * @var list<array<string, mixed>> $matieres
 * @var list<array<string, mixed>> $lignes
 * @var float                      $total
 * @var int                        $idSemestre
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
$idFormulaire = (int) old_input('id', $modifie['id_matiere_semestre'] ?? 0);
$semestreChoisi = (int) old_input('id_semestre', $modifie['id_semestre'] ?? $idSemestre);
$matiereChoisie = (int) old_input('id_matiere', $modifie['id_matiere'] ?? 0);
$coefficientChoisi = old_input('coefficient', $modifie['coefficient'] ?? '1');
$enseignantChoisi = (int) old_input('id_enseignant', $modifie['id_enseignant'] ?? 0);
?>
<h1>Matières par semestre</h1>

<p class="lead">
	Associez chaque matière à un semestre avec son coefficient, puis vérifiez la
	somme des coefficients de la maquette.
</p>

<form class="search" method="get" action="/matieres-semestres">
	<label class="search__label" for="semestre">Semestre</label>
	<select class="input-inline" id="semestre" name="semestre">
		<?php foreach ($semestres as $semestre): ?>
			<option value="<?= (int) $semestre['id_semestre'] ?>"<?= (int) $semestre['id_semestre'] === $semestreChoisi ? ' selected' : '' ?>>
				<?= e($semestre['libelle'] . ' — ' . $semestre['annee_academique']) ?>
			</option>
		<?php endforeach; ?>
	</select>
	<button class="btn btn--ghost btn--small" type="submit">Afficher</button>
</form>

<?php if ($semestres === []): ?>
	<p class="empty">Créez d'abord un semestre et des matières.</p>
<?php elseif ($lignes === []): ?>
	<p class="empty">Aucune matière associée à ce semestre.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Matière</th>
					<th>Coefficient</th>
					<th>Enseignant</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($lignes as $ligne): ?>
					<tr>
						<td><?= e($ligne['libelle']) ?></td>
						<td><?= e($ligne['coefficient']) ?></td>
						<td><?= $ligne['enseignant_nom'] === null ? '—' : e($ligne['enseignant_prenom'] . ' ' . $ligne['enseignant_nom']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/matieres-semestres?semestre=<?= (int) $idSemestre ?>&amp;modifier=<?= (int) $ligne['id_matiere_semestre'] ?>">Modifier</a>
							<a class="btn btn--danger btn--small" href="/matieres-semestres/<?= (int) $ligne['id_matiere_semestre'] ?>/supprimer">Retirer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr>
					<td>Total</td>
					<td colspan="3"><?= e(number_format($total, 2, ',', ' ')) ?></td>
				</tr>
			</tfoot>
		</table>
	</div>
<?php endif; ?>

<?php if ($semestres !== [] && $matieres !== []): ?>
	<section class="card">
		<h2><?= $idFormulaire === 0 ? 'Associer une matière' : 'Modifier le coefficient' ?></h2>

		<form method="post" action="/matieres-semestres/enregistrer">
			<?= csrf_field() ?>
			<input type="hidden" name="id" value="<?= $idFormulaire ?>">

			<div class="grid">
				<div class="field">
					<label for="id_matiere">Matière</label>
					<select id="id_matiere" name="id_matiere" required>
						<?php foreach ($matieres as $matiere): ?>
							<option value="<?= (int) $matiere['id_matiere'] ?>"<?= $matiereChoisie === (int) $matiere['id_matiere'] ? ' selected' : '' ?>>
								<?= e($matiere['libelle']) ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="field">
					<label for="id_semestre">Semestre</label>
					<select id="id_semestre" name="id_semestre" required>
						<?php foreach ($semestres as $semestre): ?>
							<option value="<?= (int) $semestre['id_semestre'] ?>"<?= (int) $semestre['id_semestre'] === $semestreChoisi ? ' selected' : '' ?>>
								<?= e($semestre['libelle'] . ' — ' . $semestre['annee_academique']) ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="field">
					<label for="coefficient">Coefficient</label>
					<input id="coefficient" type="number" name="coefficient" min="0.01" step="0.01" value="<?= e($coefficientChoisi) ?>" required>
				</div>
				<div class="field">
					<label for="id_enseignant">Enseignant (facultatif)</label>
					<select id="id_enseignant" name="id_enseignant">
						<option value="0">— Aucun —</option>
						<?php foreach ($enseignants as $enseignant): ?>
							<option value="<?= (int) $enseignant['id_enseignant'] ?>"<?= $enseignantChoisi === (int) $enseignant['id_enseignant'] ? ' selected' : '' ?>>
								<?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="form-actions">
				<button class="btn" type="submit">Enregistrer</button>
				<?php if ($idFormulaire > 0): ?>
					<a class="btn btn--ghost" href="/matieres-semestres?semestre=<?= (int) $semestreChoisi ?>">Annuler</a>
				<?php endif; ?>
			</div>
		</form>
	</section>
<?php endif; ?>
