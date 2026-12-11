<h1><?= e($tr('Préférences')) ?></h1>

<section class="card">
	<form method="post" action="/preferences">
		<?= csrf_field() ?>
		<div class="field">
			<label for="langue"><?= e($tr('Langue de l’interface')) ?></label>
			<select id="langue" name="langue">
				<?php foreach ($langues as $code => $label): ?>
					<option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $preferences['langue'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<fieldset class="field">
			<legend><?= e($tr('Notifications facultatives')) ?></legend>
			<label><input type="radio" name="notifications" value="1"<?= $preferences['notifications'] ? ' checked' : '' ?>> <?= e($tr('Activées')) ?></label>
			<label><input type="radio" name="notifications" value="0"<?= !$preferences['notifications'] ? ' checked' : '' ?>> <?= e($tr('Désactivées')) ?></label>
			<p class="muted"><?= e($tr('Ce réglage s’applique aux alertes du tableau de bord.')) ?></p>
		</fieldset>
		<button class="btn" type="submit"><?= e($tr('Enregistrer')) ?></button>
	</form>
</section>
