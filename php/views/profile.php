<?php defined('APP_ROOT') || exit;
$title = '내 정보';
ob_start(); ?>
<div class="eyebrow">MY INFO</div>
<h1 class="hero-title"><strong>내 정보</strong></h1>
<p class="hero-sub"><?= h($s['student_id']) ?> · <?= h($s['dept_name']) ?> · <?= h($s['admission_year']) ?>학번 기준 졸업요건 적용</p>
<?php $hero_html = ob_get_clean(); ?>
<div class="row g-4">
  <div class="col-lg-7">
    <form method="post" class="card p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <div class="card-title-sm">기본 정보 <span class="sub">학년·소득분위·봉사시간은 장학금 판정에 쓰입니다</span></div>
      <div class="row g-3">
        <div class="col-sm-8"><label class="form-label small" for="name">이름</label>
          <input class="form-control" id="name" name="name" value="<?= h($s['name']) ?>" maxlength="30" required></div>
        <div class="col-sm-4"><label class="form-label small" for="grade_level">현재 학년</label>
          <select class="form-select" id="grade_level" name="grade_level">
            <?php for ($n = 1; $n <= 5; $n++): ?>
              <option value="<?= $n ?>" <?= $n === (int)$s['grade_level'] ? 'selected' : '' ?>><?= $n ?>학년</option>
            <?php endfor; ?>
          </select></div>
        <?php partial('student_extra_fields', ['income' => $s['income_bracket'], 'vol' => $s['volunteer_hours']]); ?>
      </div>
      <button class="btn btn-primary mt-4">저장</button>
      <p class="small text-muted mt-3 mb-0">학번·학과·입학연도는 졸업요건 구간을 정하므로 바꿀 수 없습니다. 잘못 넣었다면 탈퇴 후 다시 가입해 주세요.</p>
    </form>
  </div>
  <div class="col-lg-5">
    <form method="post" class="card p-4 border-danger-subtle">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <div class="card-title-sm text-danger">탈퇴 <span class="sub">계정과 성적 기록을 모두 지웁니다</span></div>
      <div class="mb-3"><label class="form-label small" for="del_pw">비밀번호</label>
        <input class="form-control" id="del_pw" name="password" type="password" required autocomplete="current-password"></div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="confirm_delete" name="confirm_delete" value="1" required>
        <label class="form-check-label small" for="confirm_delete">되돌릴 수 없다는 것을 확인했습니다.</label></div>
      <button class="btn btn-outline-danger">탈퇴하기</button>
    </form>
  </div>
</div>
