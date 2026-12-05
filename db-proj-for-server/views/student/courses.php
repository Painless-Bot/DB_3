<?php defined('APP_ROOT') || exit;
$title = '내 과목 관리';
ob_start();
$page_label = 'STUDENT · MY COURSES';
$page_title = '내 과목 관리';
$page_desc = '연도와 학기를 고른 뒤 그 학기에 들은 과목과 성적을 편집하고, 저장 버튼을 눌러 시간표를 저장하세요. 저장하면 학기 평점·졸업요건·장학금 판정이 다시 계산됩니다.';
include APP_ROOT . '/views/partials/student_hero.php';
$hero_html = ob_get_clean();
$adm = (int)$r['info']['admission_year'];
[$cur_y, $cur_t] = $sem;
$cur_label = sem_label($cur_y, $cur_t);
[$src_y, $src_t] = $src;

// 화면에 그릴 줄: 저장 실패 후에는 입력하던 내용, 아니면 DB 에 저장된 과목
$rows = [];
if ($draft !== null) {
    $rows = $draft;
} else {
    foreach ($saved as $c) {
        $rows[] = ['course' => $c['course_name'], 'grade' => $c['grade'], 'credits' => '', 'area' => ''];
    }
}
$initial = [];
foreach ($saved as $c) {
    $initial[] = ['n' => $c['course_name'], 'g' => $c['grade']];
}
$course_data = ['src' => [(int)$src_y, (int)$src_t], 'counts' => $counts, 'courses' => array_map(function ($c) { return ['i' => trim($c['course_id']), 'n' => $c['course_name'], 'c' => (int)$c['credits']]; }, $catalog),
    'initial' => $initial];

$row_html = function ($i, $d) use ($grades, $leaf_areas) {
    ob_start(); ?>
    <tr class="crow">
      <td>
        <input class="form-control form-control-sm c-name" name="rows[<?= h($i) ?>][course]" list="course-list" maxlength="60"
               autocomplete="off" placeholder="과목명을 입력하거나 목록에서 선택" value="<?= h($d['course']) ?>">
        <div class="c-new row g-1 mt-1" hidden>
          <div class="col-4"><input class="form-control form-control-sm c-credits" name="rows[<?= h($i) ?>][credits]" type="number" min="1" max="6" placeholder="학점" value="<?= h($d['credits']) ?>"></div>
          <div class="col-8"><select class="form-select form-select-sm c-area" name="rows[<?= h($i) ?>][area]">
            <option value="">이수구분 선택</option>
            <?php foreach ($leaf_areas as $a): ?><option value="<?= h($a['area_code']) ?>"<?= $d['area'] === $a['area_code'] ? ' selected' : '' ?>><?= h($a['area_name']) ?></option><?php endforeach; ?>
          </select></div>
          <div class="col-12 small text-muted">목록에 없는 과목입니다. 학점과 이수구분을 입력하면 새 과목으로 등록됩니다.</div>
        </div>
        <div class="c-info small text-muted"></div>
      </td>
      <td style="width:7rem">
        <select class="form-select form-select-sm c-grade" name="rows[<?= h($i) ?>][grade]" aria-label="성적">
          <?php foreach ($grades as $g): ?><option<?= $g === ($d['grade'] ?: 'A0') ? ' selected' : '' ?>><?= h($g) ?></option><?php endforeach; ?>
        </select>
      </td>
      <td class="text-end" style="width:4.5rem"><button type="button" class="btn btn-sm btn-outline-danger py-0 c-del">삭제</button></td>
    </tr>
    <?php return ob_get_clean();
};
?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card p-4 mb-3">
      <div class="card-title-sm">저장할 연도 · 학기 <span class="sub">바꿔도 입력한 과목은 그대로 유지됩니다</span></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label small" for="sel-year">연도</label>
          <input class="form-control" id="sel-year" name="year" form="tt-form" type="number" min="2000" max="2030" step="1" list="year-list"
                 inputmode="numeric" value="<?= h($cur_y) ?>" required>
          <datalist id="year-list"><?php for ($y = 2000; $y <= 2030; $y++): ?><option value="<?= $y ?>"><?php endfor; ?></datalist></div>
        <div class="col-6"><label class="form-label small" for="sel-term">학기</label>
          <select class="form-select" id="sel-term" name="term" form="tt-form">
            <?php foreach ([1, 3, 2, 4] as $t): ?>
              <option value="<?= $t ?>"<?= $t === $cur_t ? ' selected' : '' ?>><?= h(substr(sem_label(2000, $t), 5)) ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
      <div class="small mt-2" id="tt-note"></div>
      <button type="button" class="btn btn-sm btn-outline-secondary mt-2 d-none" id="tt-load">이 학기에 저장된 시간표 불러오기</button>
    </div>

    <form method="post" action="<?= h(url('me/courses')) ?>" id="tt-form" class="card p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="src_year" value="<?= h($src_y) ?>"><input type="hidden" name="src_term" value="<?= h($src_t) ?>">
      <input type="hidden" name="next" value="" id="tt-next">
      <div class="d-flex justify-content-between flex-wrap align-items-baseline">
        <h3 class="h6 fw-bold mb-2"><span id="tt-title"><?= h($cur_label) ?></span> 시간표
          <span class="pill pill-no d-none" id="tt-dirty">저장 안 됨</span></h3>
        <span class="small text-muted" id="tt-total"></span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-2">
          <thead><tr><th>과목</th><th>성적</th><th></th></tr></thead>
          <tbody id="tt-rows">
            <?php foreach ($rows as $i => $d) { echo $row_html($i, $d); } ?>
          </tbody>
        </table>
      </div>
      <p class="small text-muted mb-2<?= $rows ? ' d-none' : '' ?>" id="tt-empty">아직 과목이 없습니다. "과목 추가"를 눌러 시작하세요.</p>
      <datalist id="course-list">
        <?php foreach ($catalog as $c): ?><option value="<?= h($c['course_name']) ?>"><?= h(trim($c['course_id'])) ?> · <?= h($c['credits']) ?>학점</option><?php endforeach; ?>
      </datalist>
      <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-outline-primary" id="tt-add">+ 과목 추가</button>
        <button class="btn btn-primary ms-auto">시간표 저장</button>
      </div>
      <div class="small text-muted mt-2">재수강은 다른 학기에 같은 과목을 넣으세요.</div>
    </form>
  </div>

  <div class="col-lg-4">
    <div class="card p-4">
      <div class="card-title-sm">학기별 현황</div>
      <?php if ($r['semesters']): ?>
      <table class="table table-sm mb-0">
        <thead><tr><th>학기</th><th class="text-end">취득</th><th class="text-end">평점</th></tr></thead>
        <tbody>
        <?php $levels = sem_levels($r['semesters']); $prev = null; foreach ($r['semesters'] as $s): $lv = $levels[$s['year'] . '-' . $s['term']]; ?>
          <?php if ($lv !== $prev): $prev = $lv; ?><tr><td colspan="3" class="small fw-bold text-muted pt-3"><?= h($lv) ?>학년</td></tr><?php endif; ?>
          <tr class="<?= $s['year'] == $cur_y && $s['term'] == $cur_t ? 'table-active' : '' ?>">
            <td><a href="<?= h(url('me/courses', ['year' => $s['year'], 'term' => $s['term']])) ?>"><?= h(sem_label($s['year'], $s['term'])) ?></a></td>
            <td class="text-end"><?= h($s['earned_credits']) ?></td>
            <td class="text-end"><?= gpa($s['gpa']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?><p class="small text-muted mb-0">아직 저장한 학기가 없습니다.</p><?php endif; ?>
    </div>
  </div>
</div>

<template id="tt-tpl"><?= $row_html('__I__', ['course' => '', 'grade' => 'A0', 'credits' => '', 'area' => '']) ?></template>
<script type="application/json" id="course-data"><?= json_encode($course_data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<div class="modal fade" id="leave-modal" tabindex="-1" aria-labelledby="leave-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h5" id="leave-title">저장하지 않은 변경이 있습니다</h2></div>
    <div class="modal-body">이 시간표를 저장하고 이동할까요, 저장하지 않고 이동할까요?</div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">계속 편집</button>
      <button type="button" class="btn btn-outline-danger" id="leave-discard">저장 없이 이동</button>
      <button type="button" class="btn btn-primary" id="leave-save">저장하고 이동</button>
    </div>
  </div></div>
</div>

<script>
(function () {
  "use strict";
  var data = JSON.parse(document.getElementById("course-data").textContent);
  var form = document.getElementById("tt-form"), body = document.getElementById("tt-rows");
  var tpl = document.getElementById("tt-tpl"), empty = document.getElementById("tt-empty");
  var badge = document.getElementById("tt-dirty"), total = document.getElementById("tt-total");
  var selY = document.getElementById("sel-year"), selT = document.getElementById("sel-term");
  var counter = 10000, submitting = false, pending = null, modal = null;

  function key(s) { return s.toLowerCase().replace(/\s+/g, ""); }
  var byName = {}, byId = {};
  data.courses.forEach(function (c) { byName[key(c.n)] = c; byId[c.i.toUpperCase()] = c; });
  function find(v) { v = v.trim(); return v ? (byId[v.toUpperCase()] || byName[key(v)] || null) : null; }

  // 현재 시간표를 비교 가능한 문자열로 (되돌리면 다시 '변경 없음'이 된다)
  function snap(list) { return list.map(function (x) {
    var c = find(x.n); return (c ? c.i : key(x.n) + ":" + (x.c || "") + ":" + (x.a || "")) + "|" + x.g; }).sort().join(";"); }
  function current() {
    var out = [];
    Array.prototype.forEach.call(body.querySelectorAll("tr.crow"), function (tr) {
      var n = tr.querySelector(".c-name").value.trim();
      if (n) out.push({ n: n, g: tr.querySelector(".c-grade").value, c: tr.querySelector(".c-credits").value, a: tr.querySelector(".c-area").value });
    });
    return out;
  }
  function target() { return selY.value + "-" + selT.value; }
  var srcKey = data.src[0] + "-" + data.src[1];
  var initial = snap(data.initial) + "@" + srcKey;
  function dirty() { return snap(current()) + "@" + target() !== initial; }   // 과목뿐 아니라 저장 위치를 바꾼 것도 변경으로 본다

  function refreshRow(tr) {
    var name = tr.querySelector(".c-name").value, c = find(name), box = tr.querySelector(".c-new");
    var isNew = name.trim() !== "" && !c;
    box.hidden = !isNew;
    tr.querySelector(".c-credits").required = isNew;
    tr.querySelector(".c-area").required = isNew;
    tr.querySelector(".c-info").textContent = c ? c.i + " · " + c.c + "학점" : "";
  }
  function refresh() {
    var credits = 0, n = 0;
    Array.prototype.forEach.call(body.querySelectorAll("tr.crow"), function (tr) {
      refreshRow(tr);
      var name = tr.querySelector(".c-name").value, c = find(name);
      if (name.trim()) { n++; credits += c ? c.c : (parseInt(tr.querySelector(".c-credits").value, 10) || 0); }
    });
    total.textContent = n + "과목 · " + credits + "학점";
    empty.classList.toggle("d-none", body.querySelectorAll("tr.crow").length > 0);
    badge.classList.toggle("d-none", !dirty());
    refreshTarget();
  }
  // 저장 위치(연도·학기) 안내: 어디에 어떻게 저장되는지 미리 알려 준다
  var note = document.getElementById("tt-note"), loadBtn = document.getElementById("tt-load"), title = document.getElementById("tt-title");
  function refreshTarget() {
    var yr = parseInt(selY.value, 10), k = target(), n = data.counts[k] || 0;
    var label = (isNaN(yr) ? "?" : yr) + " " + selT.options[selT.selectedIndex].text;
    title.textContent = label;
    loadBtn.classList.toggle("d-none", k === srcKey || n === 0);
    if (isNaN(yr) || yr < 2000 || yr > 2030) { note.className = "small mt-2 text-danger"; note.textContent = "연도는 2000~2030 사이로 입력하세요."; return; }
    if (k === srcKey) {
      note.className = "small mt-2 text-muted";
      note.textContent = n ? "저장하면 이 학기 시간표가 아래 목록으로 바뀝니다. 목록에서 뺀 과목은 삭제됩니다." : "아직 저장된 시간표가 없는 학기입니다. 저장하면 새로 만들어집니다.";
    } else if (n) {
      note.className = "small mt-2 text-warning-emphasis";
      note.textContent = "이 학기에는 이미 " + n + "과목이 저장되어 있습니다. 저장하면 아래 과목이 추가·갱신되고, 기존 과목은 그대로 남습니다.";
    } else {
      note.className = "small mt-2 text-muted";
      note.textContent = "저장하면 이 학기에 새로 만들어집니다. 처음 불러온 학기의 저장본은 바뀌지 않습니다.";
    }
  }
  selY.addEventListener("keydown", function (e) { if (e.key === "Enter") e.preventDefault(); });   // 연도 입력 중 Enter 로 저장되지 않게
  selY.addEventListener("input", refresh);
  selT.addEventListener("change", refresh);
  loadBtn.addEventListener("click", function () { leave("index.php?r=me%2Fcourses&year=" + parseInt(selY.value, 10) + "&term=" + selT.value); });

  function addRow() {
    var tr = tpl.content.querySelector("tr").cloneNode(true), i = counter++;
    Array.prototype.forEach.call(tr.querySelectorAll("[name]"), function (el) { el.name = el.name.replace("__I__", i); });
    body.appendChild(tr);
    tr.querySelector(".c-name").focus();
    refresh();
  }
  document.getElementById("tt-add").addEventListener("click", addRow);
  body.addEventListener("input", refresh);
  body.addEventListener("change", refresh);
  body.addEventListener("click", function (e) {
    if (e.target.classList.contains("c-del")) { e.target.closest("tr").remove(); refresh(); }
  });
  // Enter 로 폼이 저장되지 않게 (과목명 입력 중 실수 방지)
  body.addEventListener("keydown", function (e) { if (e.key === "Enter" && e.target.tagName === "INPUT") e.preventDefault(); });

  form.addEventListener("submit", function () { submitting = true; });

  // ---- 저장하지 않고 떠나려 할 때
  window.addEventListener("beforeunload", function (e) {
    if (!submitting && dirty()) { e.preventDefault(); e.returnValue = ""; }   // 탭 닫기·새로고침: 브라우저 기본 경고
  });
  function go(url) { submitting = true; location.href = url; }
  function leave(url) {
    if (!dirty()) { go(url); return; }
    pending = url;
    if (!modal) {
      var el = document.getElementById("leave-modal");
      document.body.appendChild(el);   // 레이아웃의 z-index 가 있는 영역 안에 두면 회색 배경 뒤에 가려져 눌리지 않는다
      modal = new bootstrap.Modal(el);
    }
    modal.show();
  }
  document.addEventListener("click", function (e) {   // 메뉴·링크 이동
    var a = e.target.closest("a[href]");
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || (a.target && a.target !== "_self")) return;
    var href = a.getAttribute("href");
    if (!href || href.charAt(0) === "#" || /^(javascript|mailto|tel):/i.test(href)) return;
    e.preventDefault();
    leave(href);
  });
  document.getElementById("leave-discard").addEventListener("click", function () { go(pending); });
  document.getElementById("leave-save").addEventListener("click", function () {
    document.getElementById("tt-next").value = pending;
    modal.hide();
    form.requestSubmit();   // 입력 검사에 걸리면 브라우저가 안내하고 이동하지 않는다
  });

  Array.prototype.forEach.call(body.querySelectorAll("tr.crow"), refreshRow);
  refresh();
})();
</script>
