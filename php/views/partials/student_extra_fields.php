<?php defined('APP_ROOT') || exit;
/* 회원가입·내 정보 공통: 장학 판정에 쓰는 소득분위와 봉사시간. $income, $vol */
?>
<div class="col-sm-6"><label class="form-label small" for="income_bracket">소득분위 (가계지원 장학 판정)</label>
  <select class="form-select" id="income_bracket" name="income_bracket">
    <?php for ($n = 0; $n <= 10; $n++): ?>
      <option value="<?= $n ?>" <?= (string)$n === (string)$income ? 'selected' : '' ?>><?= $n === 10 ? '10분위 / 모름 / 신청 안 함' : $n . '분위' ?></option>
    <?php endfor; ?>
  </select></div>
<div class="col-sm-6"><label class="form-label small" for="volunteer_hours">인정 봉사시간 (직전 학기까지)</label>
  <input class="form-control" id="volunteer_hours" name="volunteer_hours" type="number" min="0" max="9999" value="<?= h($vol) ?>"></div>
