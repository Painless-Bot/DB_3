<?php defined('APP_ROOT') || exit;
$title = '회원가입';
ob_start(); ?>
<div class="eyebrow">SIGN UP</div>
<h1 class="hero-title"><strong>회원가입</strong></h1>
<p class="hero-sub">학번이 로그인 아이디가 됩니다. 성적은 가입 후 '성적 가져오기'에서 넣을 수 있습니다.</p>
<?php $hero_html = ob_get_clean(); ?>
<form method="post" action="<?= h(url('signup')) ?>" class="card p-4" style="max-width: 520px">
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label small" for="student_id">학번 (예: C289039, B19039)</label>
    <input class="form-control" id="student_id" name="student_id" pattern="[A-Za-z]\d{5,7}" maxlength="8" style="text-transform:uppercase" required value="<?= h($f['student_id'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label small" for="name">이름</label>
    <input class="form-control" id="name" name="name" maxlength="30" required value="<?= h($f['name'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label small" for="dept_id">학과</label>
    <select class="form-select" id="dept_id" name="dept_id" required>
      <option value="">선택</option>
      <?php foreach ($depts as $d): ?>
        <option value="<?= h($d['dept_id']) ?>"<?= ($f['dept_id'] ?? '') === $d['dept_id'] ? ' selected' : '' ?>><?= h($d['dept_name']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="row">
    <div class="col-4 mb-3"><label class="form-label small" for="admission_year">입학연도</label>
      <input class="form-control" id="admission_year" name="admission_year" type="number" min="2000" max="<?= date('Y') ?>" required value="<?= h($f['admission_year'] ?? '') ?>"></div>
    <div class="col-4 mb-3"><label class="form-label small" for="grade_level">현재 학년</label>
      <input class="form-control" id="grade_level" name="grade_level" type="number" min="1" max="5" required value="<?= h($f['grade_level'] ?? '') ?>"></div>
    <div class="col-4 mb-3"><label class="form-label small" for="income_bracket">소득분위</label>
      <select class="form-select" id="income_bracket" name="income_bracket" required>
        <option value="">선택</option>
        <?php for ($i = 0; $i <= 10; $i++): ?>
          <option value="<?= $i ?>"<?= ($f['income_bracket'] ?? '') === $i ? ' selected' : '' ?>><?= $i ?>분위<?= $i === 0 ? ' (모름)' : '' ?></option>
        <?php endfor; ?>
      </select></div>
  </div>
  <div class="mb-3"><label class="form-label small" for="password">비밀번호 (8자 이상)</label>
    <input class="form-control" id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
  <div class="mb-3"><label class="form-label small" for="confirm">비밀번호 확인</label>
    <input class="form-control" id="confirm" name="confirm" type="password" minlength="8" required autocomplete="new-password"></div>
  <button class="btn btn-primary">가입하기</button>
  <a class="btn btn-link" href="<?= h(url('login')) ?>">로그인으로</a>
</form>
