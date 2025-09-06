<?php ob_start(); ?>
<h1>Flags (ambiente: <?= e($env) ?>)</h1>

<form class="env-form" method="get" action="/">
  <label>Ambiente</label>
  <input type="text" name="env" value="<?= e($env) ?>" placeholder="default, staging, prod">
  <button>Mudar</button>
  <a class="btn" href="/?new=1&env=<?= e(urlencode($env)) ?>">+ Nova Flag</a>
</form>

<table class="table">
  <thead>
    <tr>
      <th>Key</th><th>Nome</th><th>Tipo</th><th>Ativa?</th><th>Valor</th><th>Ações</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($flags as $f): ?>
    <tr>
      <td><code><?= e($f['flag_key']) ?></code></td>
      <td><?= e($f['name']) ?></td>
      <td><?= e($f['type']) ?></td>
      <td><?= $f['enabled'] ? 'Sim' : 'Não' ?></td>
      <td><pre><?= e(is_array($f['value']) ? json_encode($f['value'], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : (string)$f['value']) ?></pre></td>
      <td>
        <a class="btn" href="/edit?id=<?= (int)$f['id'] ?>&env=<?= e(urlencode($env)) ?>">Editar</a>
        <form class="inline" method="post" action="/delete">
          <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button class="danger" onclick="return confirm('Excluir esta flag?');">Excluir</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<p class="muted">API: <code>GET /api/flags?env=<?= e(urlencode($env)) ?></code> • <code>GET /api/flags/&lt;key&gt;?env=<?= e(urlencode($env)) ?></code></p>
<?php $content = ob_get_clean();
view('layout', compact('content','config','flash'));
