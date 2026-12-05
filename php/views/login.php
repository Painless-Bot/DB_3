<?php defined('APP_ROOT') || exit;
$title = '로그인';
$hero_class = 'hero-lg';
ob_start(); ?>
<div class="row g-4 align-items-center">
  <div class="col-lg-5">
    <div class="eyebrow">Hongik Classroom 기반 자동 진단</div>
    <h1 class="hero-title">졸업까지 남은 학점,<br><strong>받을 수 있는 장학금</strong>을<br>한 번에 확인하세요.</h1>
    <p class="hero-sub">이수 과목과 성적을 넣으면 내 학번에 맞는 졸업요건과 교내장학금 7종의 최소 기준을 DB가 바로 판정합니다.</p>
    <ul class="feature-list">
      <li><span class="ico"><?= icon('grad') ?></span>
        <div><strong>GRADUATION</strong><span>학번 구간별 졸업요건 · 영역 · 필수과목 · 설계학점</span></div><span class="dot">›</span></li>
      <li><span class="ico"><?= icon('award') ?></span>
        <div><strong>SCHOLARSHIP</strong><span>직전 학기 평점 · 취득학점 · 소득분위 · 봉사시간</span></div><span class="dot">›</span></li>
      <li><span class="ico"><?= icon('upload') ?></span>
        <div><strong>IMPORT</strong><span>클래스룸 성적표 붙여넣기 / CSV 업로드</span></div><span class="dot">›</span></li>
    </ul>
  </div>
  <div class="col-lg-4 d-none d-lg-block">
    <div class="hero-visual">
      <div class="screen">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <strong class="small">졸업요건 진단</strong><span class="pill pill-info">2022학번 이후 기준</span>
        </div>
        <div class="small text-muted">총 이수학점 119 / 132</div>
        <div class="mini-bar"><span style="width:90%"></span></div>
        <div class="small text-muted">전공 63 / 54</div>
        <div class="mini-bar"><span style="width:100%"></span></div>
        <div class="small text-muted">MSC 30 / 30</div>
        <div class="mini-bar"><span style="width:100%"></span></div>
        <div class="small text-muted">SW/데이터활용역량 6 / 9</div>
        <div class="mini-bar"><span style="width:66%"></span></div>
        <div class="d-flex gap-2 mt-3">
          <span class="pill pill-ok">자주장학금 가능</span><span class="pill pill-no">홍익인간 0.40 부족</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-3">
    <div class="glass glass-dark mb-3">
      <div class="text-center mb-3">
        <div class="small opacity-75">Member Login</div>
        <div class="fs-4 fw-bold">로그인</div>
      </div>
      <form method="post" action="<?= h(url('login', ['next' => get_param('next')])) ?>">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label" for="login_id">아이디 (학번)</label>
          <input class="form-control" id="login_id" name="login_id" placeholder="C293252" autocomplete="username" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">비밀번호</label>
          <input class="form-control" id="password" name="password" type="password" required>
        </div>
        <button class="btn btn-hero w-100">로그인 →</button>
      </form>
      <div class="text-center small mt-3 opacity-75">처음이신가요? <a class="link-light fw-semibold" href="<?= h(url('signup')) ?>">학번으로 회원가입</a></div>
    </div>
    <div class="glass">
      <span class="notice-pill">Notice</span>
      <div class="fw-bold mt-2 small">2026-2학기 선발부터 성적우수장학금 봉사 10시간 필수</div>
      <div class="small opacity-75 mt-1">홍익인간·자주·창조·협동 장학금. 4학년은 예외, 정진장학금은 봉사 없이 신청 가능.</div>
    </div>
  </div>
</div>
<?php $hero_html = ob_get_clean(); ?>

<section id="service">
  <div class="section-tabs"><span class="on">OUR SERVICE</span><span>CRITERIA</span><span>SOURCES</span></div>
  <div class="row align-items-end mb-4">
    <div class="col-lg-8">
      <h2 class="section-title"><strong>내 학번에 맞는 기준</strong>으로 진단하고<br><em>성적이 바뀌면 즉시</em> 다시 판정합니다.</h2>
      <p class="text-muted small mb-0">성적을 고치는 순간 ENROLLMENT 트리거가 학기 평점을 다시 계산하고, 졸업·장학 판정 뷰가 새 결과를 보여 줍니다.</p>
    </div>
  </div>
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="service-card"><div class="art art-1"><?= icon('grad') ?></div>
        <div class="body"><strong>졸업요건 진단</strong><span>총학점, 전공·MSC·교양 영역, 필수과목, 설계학점</span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="service-card"><div class="art art-2"><?= icon('layers') ?></div>
        <div class="body"><strong>학번별 요건 분리</strong><span>2019~2021학번과 2022학번 이후를 따로 적용</span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="service-card"><div class="art art-3"><?= icon('award') ?></div>
        <div class="body"><strong>교내장학금 7종</strong><span>성적우수 5종 · 가계지원 2종 최소 기준 비교</span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="service-card"><div class="art art-4"><?= icon('upload') ?></div>
        <div class="body"><strong>성적 가져오기</strong><span>클래스룸 성적표를 복사해 붙여 넣으면 자동 저장</span></div></div>
    </div>
  </div>
</section>

<section id="criteria" class="mt-5">
  <div class="section-tabs"><span>OUR SERVICE</span><span class="on">CRITERIA</span><span>SOURCES</span></div>
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card p-4 h-100">
        <div class="card-title-sm">졸업요건 <span class="sub">소프트웨어융합학과 · 공학교육인증 과정</span></div>
        <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>입학연도</th><th class="text-end">총학점</th><th>추가 요건</th></tr></thead>
          <tbody>
          <?php foreach ($reqs as $g): ?>
            <tr><td class="fw-semibold"><?= h(years_label($g)) ?></td><td class="text-end"><?= h($g['total_credits']) ?></td>
              <td class="small"><?= h($g['group_names'] ?: '-') ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <p class="small text-muted mt-2 mb-0">공통: 전공 54 · MSC 30 · 전문교양 23 · 전공기초영어 2 · 설계 12학점, 전공필수 5과목과 기초·종합설계</p>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card p-4 h-100">
        <div class="card-title-sm">교내장학금 최소 기준 <span class="sub">직전 학기, 15학점 이상 취득</span></div>
        <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>장학금</th><th>금액</th><th class="text-end">평점</th><th>기타</th></tr></thead>
          <tbody>
          <?php foreach ($scholarships as $s): ?>
            <tr><td class="fw-semibold"><?= h($s['sch_name']) ?></td><td class="small"><?= h($s['amount_desc']) ?></td>
              <td class="text-end"><?= gpa($s['min_gpa']) ?></td>
              <td class="small"><?php if ($s['max_income'] !== null): ?><?= h($s['max_income']) ?>분위 이하<?php elseif ($s['min_volunteer_hours']): ?>봉사 <?= h($s['min_volunteer_hours']) ?>시간<?php else: ?>-<?php endif; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <p class="small text-muted mt-2 mb-0">기준 충족은 신청 자격이며, 실제 선발은 학과 내 성적 경쟁으로 정해집니다.</p>
      </div>
    </div>
  </div>
</section>

<section id="sources" class="mt-5">
  <div class="section-tabs"><span>OUR SERVICE</span><span>CRITERIA</span><span class="on">SOURCES</span></div>
  <div class="source-row">
    <a class="source-chip" href="https://www.hongik.ac.kr/kr/education/school-scholarship.do" target="_blank" rel="noopener">HONGIK <span>장학 안내</span></a>
    <a class="source-chip" href="https://software.hongik.ac.kr/home/templates/curriculum/curriculum" target="_blank" rel="noopener">SW융합 <span>교과과정</span></a>
    <a class="source-chip" href="https://software.hongik.ac.kr/home/templates/curriculum/courses" target="_blank" rel="noopener">SW융합 <span>설계과목</span></a>
    <a class="source-chip" href="https://software.hongik.ac.kr/home/templates/curriculum/required" target="_blank" rel="noopener">SW융합 <span>전공필수</span></a>
    <span class="source-chip">2026 <span>교과과정 책자</span></span>
  </div>
</section>
