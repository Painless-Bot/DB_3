<?php defined('APP_ROOT') || exit;
$title = '회원가입';
$lvl_opts = [1, 2, 3, 4, 5];
ob_start(); ?>
<div class="eyebrow">SIGN UP</div>
<h1 class="hero-title"><strong>학번</strong>으로 가입하기</h1>
<p class="hero-sub">가입한 뒤 클래스룸 성적표를 붙여 넣으면, 내 학번에 맞는 졸업요건과 장학금을 바로 진단합니다.</p>
<?php $hero_html = ob_get_clean(); ?>
<form method="post" action="<?= h(url('signup')) ?>" class="card p-4" style="max-width: 560px">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-sm-6"><label class="form-label small" for="student_id">학번 (아이디)</label>
      <input class="form-control text-uppercase" id="student_id" name="student_id" value="<?= h($form['student_id']) ?>"
             pattern="[A-Za-z][0-9]{6}" maxlength="7" placeholder="C293252" autocomplete="username" required>
      <div class="form-text">영문 1자 + 숫자 6자리</div></div>
    <div class="col-sm-6"><label class="form-label small" for="name">이름</label>
      <input class="form-control" id="name" name="name" value="<?= h($form['name']) ?>" maxlength="30" required></div>
    <div class="col-sm-6"><label class="form-label small" for="admission_year">입학연도 (졸업요건 구간)</label>
      <select class="form-select" id="admission_year" name="admission_year" required>
        <option value="">선택</option>
        <?php for ($y = (int)date('Y'); $y >= 2010; $y--): ?>
          <option value="<?= $y ?>" <?= (string)$y === (string)$form['admission_year'] ? 'selected' : '' ?>><?= $y ?>학년도</option>
        <?php endfor; ?>
      </select></div>
    <div class="col-sm-6"><label class="form-label small" for="dept_id">학과</label>
      <select class="form-select" id="dept_id" name="dept_id">
        <?php foreach ($depts as $d): ?>
          <option value="<?= h($d['dept_id']) ?>" <?= $d['dept_id'] === $form['dept_id'] ? 'selected' : '' ?>><?= h($d['dept_name']) ?> (<?= h($d['campus']) ?>)</option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-sm-6"><label class="form-label small" for="grade_level">현재 학년</label>
      <select class="form-select" id="grade_level" name="grade_level">
        <?php foreach ($lvl_opts as $n): ?>
          <option value="<?= $n ?>" <?= (string)$n === (string)$form['grade_level'] ? 'selected' : '' ?>><?= $n ?>학년</option>
        <?php endforeach; ?>
      </select></div>
    <?php partial('student_extra_fields', ['income' => $form['income_bracket'], 'vol' => $form['volunteer_hours']]); ?>
    <div class="col-sm-6"><label class="form-label small" for="password">비밀번호 (8자 이상)</label>
      <input class="form-control" id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
    <div class="col-sm-6"><label class="form-label small" for="confirm">비밀번호 확인</label>
      <input class="form-control" id="confirm" name="confirm" type="password" minlength="8" required autocomplete="new-password"></div>
  </div>
  <button class="btn btn-primary mt-4">가입하고 성적 가져오기 →</button>
  <p class="small text-muted mt-3 mb-0">이미 계정이 있나요? <a href="<?= h(url('login')) ?>">로그인</a> ·
    비밀번호는 bcrypt 해시로만 저장하고, '내 정보'에서 언제든 탈퇴하면 성적 기록까지 모두 지워집니다.</p>
</form>
