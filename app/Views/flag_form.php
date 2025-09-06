<?php ob_start(); ?>
<h1><?= $is_edit ? 'Editar Flag' : 'Nova Flag' ?></h1>

<form method="post" action="<?= $is_edit ? '/save' : '/create' ?>">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)$flag['id'] ?>">
  <label>Ambiente</label>
  <input type="text" name="env" value="<?= e($env) ?>" placeholder="default, staging, prod" required>

  <?php if (!$is_edit): ?>
    <label>Key (única)</label>
    <input type="text" name="flag_key" required placeholder="ex.: checkout_new" pattern="[a-z0-9\._-]{3,50}">
  <?php else: ?>
    <label>Key</label>
    <input type="text" value="<?= e($flag['flag_key']) ?>" disabled>
  <?php endif; ?>

  <label>Nome amigável</label>
  <input type="text" name="name" required value="<?= e($flag['name']) ?>">

  <label>Tipo</label>
  <select name="type" required>
    <?php foreach (['boolean','number','string','json'] as $t): ?>
      <option value="<?= e($t) ?>" <?= $t===$flag['type']?'selected':'' ?>><?= e($t) ?></option>
    <?php endforeach; ?>
  </select>

  <label>Ativa?</label>
  <select name="enabled">
    <option value="1" <?= !empty($flag['enabled'])?'selected':'' ?>>Sim</option>
    <option value="0" <?= empty($flag['enabled'])?'selected':'' ?>>Não</option>
  </select>

  <label>Valor</label>
  <textarea name="value" rows="5" placeholder="true/false, número, texto ou JSON"><?= e($flag['valueRaw']) ?></textarea>

  <label>Descrição</label>
  <textarea name="description" rows="3"><?= e($flag['description']) ?></textarea>

  <label>Tags (separadas por vírgula)</label>
  <input type="text" name="tags" value="<?= e($flag['tags']) ?>">

  <div class="actions">
    <button type="submit"><?= $is_edit ? 'Salvar alterações' : 'Criar flag' ?></button>
    <a class="btn" href="/?env=<?= e(urlencode($env)) ?>">Cancelar</a>
  </div>
</form>
<?php $content = ob_get_clean();
view('layout', compact('content','config','flash'));
