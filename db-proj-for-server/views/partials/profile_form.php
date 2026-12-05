<?php defined('APP_ROOT') || exit;
/* 내 정보 수정 폼. $r, $f(틀린 입력값), $last */
$i = $r['info'];
$v = function ($k) use ($f, $i) { return $f[$k] ?? $i[$k]; };
$inc = $f ? $f['income_bracket'] : (int)$i['income_bracket'];   // 모름은 0 으로 저장된다
?>
<form method="post" action="<?= h(url('me')) ?>" class="card p-4">
  <?= csrf_field() ?>
  <div class="card-title-sm">내 정보</div>
  <div class="row">
    <div class="col-sm-6 mb-3"><label class="form-label small">학번 (로그인 아이디)</label>
      <input class="form-control" value="<?= h($i['student_id']) ?>" disabled></div>
    <div class="col-sm-6 mb-3"><label class="form-label small" for="name">이름</label>
      <input class="form-control" id="name" name="name" maxlength="30" required value="<?= h($v('name')) ?>"></div>
    <div class="col-sm-6 mb-3"><label class="form-label small">학과</label>
      <input class="form-control" value="<?= h($i['dept_name']) ?> (<?= h($i['campus']) ?>)" disabled></div>
    <div class="col-sm-6 mb-3"><label class="form-label small">입학연도</label>
      <input class="form-control" value="<?= h($i['admission_year']) ?>" disabled></div>
    <div class="col-4 mb-3"><label class="form-label small" for="grade_level">현재 학년</label>
      <input class="form-control" id="grade_level" name="grade_level" type="number" min="1" max="5" required value="<?= h($v('grade_level')) ?>"></div>
    <div class="col-4 mb-3"><label class="form-label small" for="income_bracket">소득분위</label>
      <select class="form-select" id="income_bracket" name="income_bracket" required>
        <?php for ($n = 0; $n <= 10; $n++): ?>
          <option value="<?= $n ?>"<?= $inc === $n ? ' selected' : '' ?>><?= $n ?>분위<?= $n === 0 ? ' (모름)' : '' ?></option>
        <?php endfor; ?>
      </select></div>
    <div class="col-4 mb-3"><label class="form-label small" for="volunteer_hours">봉사 시간</label>
      <input class="form-control" id="volunteer_hours" name="volunteer_hours" type="number" min="0" max="2000" required value="<?= h($v('volunteer_hours')) ?>"></div>
  </div>
  <div><button class="btn btn-primary">저장</button>
    <a class="btn btn-link" href="<?= h(url('account/password')) ?>">비밀번호 변경</a></div>
  <?php if ($last && $last['last_login']): ?><div class="small text-muted mt-3">최근 로그인 <?= h($last['last_login']) ?></div><?php endif; ?>
</form>
