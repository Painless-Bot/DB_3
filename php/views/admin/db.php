<?php defined('APP_ROOT') || exit;
$title = 'DB 모니터링';
$obj = function ($type) use ($objects) { return (int)($objects[$type]['n'] ?? 0); };
$invalid = 0;
foreach ($objects as $o) {
    $invalid += (int)$o['n'] - (int)$o['valid'];
}
ob_start(); ?>
<div class="eyebrow">ADMIN · DB MONITOR</div>
<h1 class="hero-title"><strong>Oracle 팀 계정</strong> 들여다보기</h1>
<p class="hero-sub">이 앱이 쓰는 팀 계정의 테이블 구조와 데이터를 그대로 보여 주고, 읽기 전용 SELECT 를 실행합니다.
  접속 정보는 서버의 config.php 만 쓰므로 비밀번호가 브라우저로 나가지 않습니다.</p>
<div class="hero-badges mt-3">
  <span class="badge-soft">계정 <?= h($db_user) ?></span>
  <span class="badge-soft">테이블 <?= $obj('TABLE') ?></span>
  <span class="badge-soft">뷰 <?= $obj('VIEW') ?></span>
  <span class="badge-soft">트리거 <?= $obj('TRIGGER') ?></span>
  <span class="badge-soft">프로시저·함수 <?= $obj('PROCEDURE') + $obj('FUNCTION') ?></span>
  <span class="badge-soft">인덱스 <?= $obj('INDEX') ?></span>
  <span class="badge-soft <?= $invalid ? 'text-danger' : '' ?>"><?= $invalid ? "INVALID {$invalid}개" : '모든 객체 VALID' ?></span>
</div>
<?php $hero_html = ob_get_clean(); ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <div class="filter-chips">
    <a class="chip <?= $tab === 'tables' ? 'on' : '' ?>" href="<?= h(url('admin/db')) ?>">테이블</a>
    <a class="chip <?= $tab === 'sql' ? 'on' : '' ?>" href="<?= h(url('admin/db', ['tab' => 'sql'])) ?>">SQL 실행 (읽기 전용)</a>
  </div>
  <?php if ($tab === 'tables'): ?>
  <label class="ms-auto small d-flex align-items-center gap-2" style="cursor:pointer">
    <input class="form-check-input m-0" type="checkbox" id="autoRefresh"> 5초마다 새로고침
  </label>
  <a class="btn btn-sm btn-outline-primary" href="<?= h(current_url()) ?>">새로고침</a>
  <span class="small text-muted">갱신 <?= date('H:i:s') ?></span>
  <?php endif; ?>
</div>

<?php if ($tab === 'tables'): ?>
<div class="row g-3">
  <div class="<?= $selected ? 'col-xl-4' : 'col-12' ?>">
    <div class="card p-4">
      <div class="card-title-sm">테이블 <span class="sub"><?= count($tables) ?>개 · 이름을 누르면 구조와 데이터를 봅니다</span></div>
      <div class="table-responsive">
      <table class="table table-sm table-hover mb-0 align-middle">
        <thead><tr><th>이름</th><th class="text-end">행</th><th class="text-end">칼럼</th></tr></thead>
        <tbody>
        <?php foreach ($tables as $t): ?>
          <tr class="<?= $selected && $selected['name'] === $t['name'] ? 'table-warning' : '' ?>">
            <td><a class="fw-bold text-decoration-none text-reset" href="<?= h(url('admin/db', ['t' => $t['name']])) ?>"><?= h($t['name']) ?></a></td>
            <td class="text-end"><?= $t['rows'] === null ? '-' : number_format($t['rows']) ?></td>
            <td class="text-end"><?= count($t['columns']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>

  <?php if ($selected): ?>
  <div class="col-xl-8">
    <div class="card p-4 mb-3">
      <div class="card-title-sm"><?= h($selected['name']) ?> 구조 <span class="sub">칼럼 <?= count($selected['columns']) ?>개</span></div>
      <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead><tr><th>칼럼</th><th>타입</th><th class="text-center">NULL</th><th>키</th></tr></thead>
        <tbody>
        <?php foreach ($selected['columns'] as $c): ?>
          <tr>
            <td class="fw-semibold"><?= h($c['name']) ?></td>
            <td class="small" style="font-family:var(--mono)"><?= h($c['type']) ?></td>
            <td class="text-center small"><?= $c['nullable'] ? 'Y' : 'N' ?></td>
            <td>
              <?php if ($c['pk']): ?><span class="pill pill-info">PK</span><?php endif; ?>
              <?php if ($c['fk']): ?><span class="pill pill-no">FK → <?= h($c['fk']) ?></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="card p-4">
      <div class="card-title-sm"><?= h($selected['name']) ?> 데이터
        <span class="sub">총 <?= number_format($data['total']) ?>행 · 쪽당 <?= DB_PAGE_SIZE ?>행</span>
        <form class="ms-auto d-flex gap-2" method="get" action="index.php">
          <input type="hidden" name="r" value="admin/db"><input type="hidden" name="t" value="<?= h($selected['name']) ?>">
          <input class="form-control form-control-sm" name="q" value="<?= h($q) ?>" placeholder="모든 칼럼에서 검색" style="width:200px">
          <button class="btn btn-sm btn-primary">검색</button>
        </form>
      </div>
      <?php include APP_ROOT . '/views/partials/db_grid.php'; ?>
      <?php $last = max(1, (int)ceil($data['total'] / DB_PAGE_SIZE)); ?>
      <div class="d-flex gap-2 align-items-center justify-content-center mt-3 small">
        <a class="btn btn-sm btn-outline-primary <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= h(url('admin/db', ['t' => $selected['name'], 'q' => $q, 'p' => $page - 1])) ?>">← 이전</a>
        <span class="px-2 fw-bold"><?= $page ?> / <?= $last ?></span>
        <a class="btn btn-sm btn-outline-primary <?= $page >= $last ? 'disabled' : '' ?>" href="<?= h(url('admin/db', ['t' => $selected['name'], 'q' => $q, 'p' => $page + 1])) ?>">다음 →</a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<script>
(function () {
  var box = document.getElementById('autoRefresh');
  if (!box) return;
  try { box.checked = sessionStorage.getItem('hgcAutoRefresh') === '1'; } catch (e) {}
  var timer = null;
  function arm() { clearTimeout(timer); if (box.checked) timer = setTimeout(function () { location.reload(); }, 5000); }
  box.addEventListener('change', function () { try { sessionStorage.setItem('hgcAutoRefresh', box.checked ? '1' : '0'); } catch (e) {} arm(); });
  arm();
})();
</script>

<?php else: ?>
<div class="row g-3">
  <div class="col-xl-8">
    <form method="post" action="<?= h(url('admin/db', ['tab' => 'sql'])) ?>">
      <?= csrf_field() ?>
      <div class="term">
        <div class="term-bar"><i></i><i></i><i></i></div>
        <textarea name="sql" rows="7" spellcheck="false" id="sqlBox"><?= h($sql) ?></textarea>
      </div>
      <div class="d-flex align-items-center gap-3 mt-3">
        <button class="btn btn-primary">실행 (Ctrl+Enter)</button>
        <span class="small text-muted">SELECT·WITH 한 문장만 · 최대 <?= DB_QUERY_MAX ?>행 · READ ONLY 트랜잭션에서 실행 후 ROLLBACK</span>
      </div>
    </form>
  </div>
  <div class="col-xl-4">
    <div class="card p-4 h-100">
      <div class="card-title-sm">예시 쿼리 <span class="sub">누르면 바로 실행</span></div>
      <?php $examples = [
          '졸업 판정 뷰' => "SELECT student_id, name, earned_total, required_total, cum_gpa, graduatable\nFROM V_GRAD_STATUS ORDER BY student_id",
          '장학 판정 뷰' => "SELECT student_id, sch_name, last_gpa, eligible\nFROM V_SCHOLARSHIP_ELIGIBLE WHERE eligible = 1",
          '학기별 평점 (트리거 갱신)' => "SELECT student_id, year, term, earned_credits, gpa\nFROM SEMESTER_RECORD ORDER BY student_id, year, term",
          '테이블 간 FK' => "SELECT c.table_name, c.constraint_name, r.table_name AS ref_table\nFROM user_constraints c JOIN user_constraints r ON r.constraint_name = c.r_constraint_name\nWHERE c.constraint_type = 'R' ORDER BY 1",
      ]; ?>
      <ul class="list-unstyled suggest-list mb-0">
        <?php foreach ($examples as $label => $ex): ?>
          <li><a class="text-reset fw-semibold" href="<?= h(url('admin/db', ['tab' => 'sql', 'sql' => $ex])) ?>"><?= h($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger mt-4" style="white-space:pre-wrap"><b>오류</b> <?= h($error) ?></div>
<?php elseif ($result): ?>
  <div class="card p-4 mt-4">
    <div class="card-title-sm">결과 <span class="sub"><?= count($result['rows']) ?>행<?= $result['truncated'] ? ' (최대 ' . DB_QUERY_MAX . '행까지만 표시)' : '' ?></span></div>
    <?php $data = $result; include APP_ROOT . '/views/partials/db_grid.php'; ?>
  </div>
<?php endif; ?>
<script>
document.getElementById('sqlBox').addEventListener('keydown', function (e) {
  if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); this.form.submit(); }
});
</script>
<?php endif; ?>
