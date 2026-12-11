<h1>Historique de l’inscription</h1>

<p>
	<strong>Étudiant :</strong> <?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?>
	(<?= e($inscription['matricule']) ?>)<br>
	<strong>Classe :</strong> <?= e($inscription['libelle']) ?><br>
	<strong>Année académique :</strong> <?= e($inscription['anne_academique']) ?><br>
	<strong>Statut actuel :</strong> <?= e($statuts[$inscription['statut']]) ?>
</p>

<p>La moyenne annuelle affichée est une copie de la moyenne calculée au moment de l’événement.</p>

<?php if ($historique === []): ?>
	<p class="empty">Aucun événement historique n’est enregistré pour cette inscription.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th scope="col">Date (UTC)</th>
					<th scope="col">Ancien statut</th>
					<th scope="col">Nouveau statut</th>
					<th scope="col">Moyenne annuelle</th>
					<th scope="col">Utilisateur</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($historique as $evenement): ?>
					<tr>
						<td><?= e($evenement['date_changement']) ?></td>
						<td><?= $evenement['ancien_statut'] === null ? 'Création' : e($statuts[$evenement['ancien_statut']]) ?></td>
						<td><?= e($statuts[$evenement['nouveau_statut']]) ?></td>
						<td><?= $evenement['moyenne'] === null ? 'Non calculée' : e(number_format((float) $evenement['moyenne'], 2, ',', ' ')) . ' / 20' ?></td>
						<td><?= e($evenement['utilisateur'] ?? 'Compte supprimé') ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<p><a class="btn btn--ghost" href="/inscriptions">Retour aux inscriptions</a></p>
