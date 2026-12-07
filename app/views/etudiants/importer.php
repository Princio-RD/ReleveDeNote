<h1>Importer des étudiants</h1>

<section class="card">
	<p>Format CSV séparé par des points-virgules :</p>
	<pre>matricule;nom;prenom;date_naissance
ETU001;Rakoto;Jean;2004-05-12</pre>
	<form method="post" action="/etudiants/importer" enctype="multipart/form-data">
		<?= csrf_field() ?>
		<div class="field">
			<label for="fichier">Fichier CSV</label>
			<input id="fichier" type="file" name="fichier" accept=".csv,text/csv" required>
		</div>
		<div class="form-actions">
			<button class="btn" type="submit">Importer</button>
			<a class="btn btn--ghost" href="/etudiants">Annuler</a>
		</div>
	</form>
</section>

<?php if ($rapport !== null): ?>
	<section class="card">
		<h2>Rapport d’import</h2>
		<p><?= (int) $rapport['importes'] ?> étudiant(s) importé(s).</p>
		<?php if ($rapport['rejetees'] === []): ?>
			<p>Aucune ligne rejetée.</p>
		<?php else: ?>
			<table class="table">
				<thead><tr><th>Ligne</th><th>Motif</th></tr></thead>
				<tbody>
					<?php foreach ($rapport['rejetees'] as $rejet): ?>
						<tr><td><?= (int) $rejet['ligne'] ?></td><td><?= e($rejet['raison']) ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
<?php endif; ?>
