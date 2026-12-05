<?php defined('APP_ROOT') || exit;
/* DB 모니터링 결과 표. $data = ['columns' => [...], 'rows' => [[...], ...]] */ ?>
<div class="table-responsive db-grid">
<table class="table table-sm table-hover mb-0">
  <thead><tr><?php foreach ($data['columns'] as $c): ?><th><?= h($c) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($data['rows'] as $row): ?>
    <tr><?php foreach ($row as $v): ?><td><?= $v === null ? '<i class="text-muted">NULL</i>' : h(truncate_text((string)$v, 80)) ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
  <?php if (!$data['rows']): ?>
    <tr><td colspan="<?= max(1, count($data['columns'])) ?>" class="text-muted">결과가 없습니다.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
