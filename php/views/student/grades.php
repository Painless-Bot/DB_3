<?php defined('APP_ROOT') || exit;
$title = '성적 조회';
ob_start();
$page_label = 'STUDENT · GRADES';
$page_title = '성적 조회';
$page_desc = '학기별 수강 과목과 평점입니다. 과목을 직접 추가·수정·삭제하면 트리거가 학기 평점을 바로 다시 계산합니다.';
include APP_ROOT . '/views/partials/student_hero.php';
$hero_html = ob_get_clean();
$editable = 'student';
$def_year = (int)date('Y');
$def_term = (int)date('n') >= 8 ? 2 : 1;
?>
<form method="post" action="<?= h(url('me/grades')) ?>" class="card p-4 mb-3">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="card-title-sm">과목 직접 추가 <span class="sub">INSERT INTO ENROLLMENT → 트리거가 SEMESTER_RECORD 재계산</span></div>
  <div class="row g-2 align-items-end">
    <div class="col-md-5"><label class="form-label small" for="course_id">과목</label>
      <select class="form-select" id="course_id" name="course_id" required>
        <option value="">과목 선택</option>
        <?php $grp = null; foreach ($course_options as $c): ?>
          <?php if ($grp !== $c['area_name']): ?><?= $grp !== null ? '</optgroup>' : '' ?><optgroup label="<?= h($c['area_name']) ?>"><?php $grp = $c['area_name']; endif; ?>
          <option value="<?= h($c['course_id']) ?>"><?= h($c['course_name']) ?> (<?= h($c['credits']) ?>학점 · <?= h($c['course_id']) ?>)</option>
        <?php endforeach; ?><?= $grp !== null ? '</optgroup>' : '' ?>
      </select></div>
    <div class="col-4 col-md-2"><label class="form-label small" for="year">연도</label>
      <input class="form-control" id="year" name="year" type="number" min="1990" max="<?= $def_year + 1 ?>" value="<?= $def_year ?>" required></div>
    <div class="col-4 col-md-2"><label class="form-label small" for="term">학기</label>
      <select class="form-select" id="term" name="term">
        <?php foreach ([1, 3, 2, 4] as $t): ?><option value="<?= $t ?>" <?= $t === $def_term ? 'selected' : '' ?>><?= term_label($t) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-4 col-md-1"><label class="form-label small" for="grade">성적</label>
      <select class="form-select" id="grade" name="grade">
        <?php foreach ($grades as $g): ?><option><?= h($g['grade']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">추가</button></div>
  </div>
  <p class="small text-muted mt-2 mb-0">목록에 없는 과목은 <a href="<?= h(url('me/import')) ?>">성적 가져오기</a>로 붙여 넣으면 자동으로 등록됩니다.</p>
</form>
<?php
include APP_ROOT . '/views/partials/grades.php';
