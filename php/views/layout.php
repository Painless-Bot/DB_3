<?php
defined('APP_ROOT') || exit;
/*
 * 공통 레이아웃 — 발표 자료와 같은 "창(window) 카드" 스타일.
 *   로그인 후: 왼쪽 노란 사이드바(아바타·이름·메뉴·로그아웃) + 오른쪽 본문
 *   로그인 전: 사이드바 없이 가운데 큰 창 하나
 * 각 화면은 $title, $hero_html(창 머리 영역), $content_html(본문) 을 넘긴다.
 */
$role = $_SESSION['role'] ?? '';
if ($role === 'student') {
    $items = [['me', '대시보드'], ['me/grades', '성적'], ['me/graduation', '졸업요건'], ['me/scholarships', '장학금'],
              ['me/plan', '수강 계획'], ['me/import', '성적 가져오기']];
    $section = 'I. 학생 화면';
} elseif ($role === 'admin') {
    $items = [['admin/students', '학생 목록'], ['admin/stats', '학과 통계'], ['admin/grad-reqs', '졸업요건'],
              ['admin/groups', '과목군'], ['admin/scholarships', '장학금'], ['admin/db', 'DB 모니터링']];
    $section = 'II. 담당자 화면';
} else {
    $items = [];
    $section = '';
}
$route_now = current_route();
// 창 머리에 보일 현재 메뉴 이름. 하위 화면은 부모 메뉴로 묶는다.
$parent = ['admin/student' => 'admin/students', 'admin/student/report' => 'admin/students', 'admin/grade-edit' => 'admin/students',
           'admin/grad-req' => 'admin/grad-reqs', 'admin/group' => 'admin/groups', 'admin/scholarship' => 'admin/scholarships',
           'me/report' => 'me'];
$route_menu = $parent[$route_now] ?? $route_now;
$menu_now = $title;
foreach ($items as [$r, $label]) {
    if ($route_menu === $r) {
        $menu_now = $label;
    }
}
$who_name = '';
$who_sub = '';
if ($role === 'admin') {
    $who_name = admin_dept_name();
    $who_sub = '학과 담당자';
} elseif ($role === 'student') {
    $who_name = my_student_name();
    $who_sub = $_SESSION['student_id'] . ' · 학생';
}
?><!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> · HONGIK 진단센터</title>
  <link href="<?= h(asset('vendor/bootstrap.min.css')) ?>" rel="stylesheet">
  <link href="<?= h(asset('style.css')) ?>" rel="stylesheet">
</head>
<body class="<?= $items ? 'has-side' : 'no-side' ?>">

<?php if ($items): ?>
<div class="app">
  <aside class="side" id="side">
    <div class="d-flex align-items-center">
      <a class="side-brand" href="<?= h(url()) ?>"><span class="mark">H</span>HONGIK 진단센터</a>
      <button class="side-close" type="button" aria-label="메뉴 닫기" onclick="document.getElementById('side').classList.remove('open')">✕</button>
    </div>
    <div class="side-who">
      <?= avatar_svg($role) ?>
      <div class="who-name"><?= h($who_name) ?><?= $role === 'student' ? ' 님' : '' ?></div>
      <div class="who-sub"><?= h($who_sub) ?></div>
    </div>
    <nav class="side-nav">
      <?php foreach ($items as [$r, $label]): ?>
        <a class="<?= $menu_now === $label ? 'active' : '' ?>" href="<?= h(url($r)) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <?php if ($role === 'student'): ?><a class="side-link" href="<?= h(url('account/profile')) ?>">내 정보</a><?php endif; ?>
      <a class="side-link" href="<?= h(url('account/password')) ?>">비밀번호 변경</a>
      <a class="btn-ink" href="<?= h(url('logout')) ?>">로그아웃</a>
    </div>
  </aside>

  <div class="main">
    <button class="side-toggle" type="button" onclick="document.getElementById('side').classList.toggle('open')">☰ 메뉴</button>
    <section class="win page-head">
      <div class="win-bar">
        <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="win-title"><?= h($menu_now) ?></span>
        <span class="win-sec"><?= h($section) ?></span>
      </div>
      <div class="win-body"><?= $hero_html ?></div>
    </section>

    <?php foreach (take_flashes() as [$cat, $msg]): ?>
      <div class="alert alert-<?= h($cat) ?> alert-dismissible fade show" role="alert">
        <?= h($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endforeach; ?>
    <div class="content"><?= $content_html ?></div>

    <footer class="foot">
      <span>HONGIK 진단센터 · 데이터베이스 501 · 3팀 정찬영 · 유승환 · 최유림 · 강민우</span>
      <span>PHP + Oracle · 학생·성적은 가상 데이터 · 홍익대학교 공식 서비스가 아닙니다</span>
    </footer>
  </div>
</div>

<?php else: ?>
<div class="landing">
  <header class="landing-top">
    <a class="side-brand" href="<?= h(url()) ?>"><span class="mark">H</span>HONGIK 진단센터</a>
    <nav>
      <a href="#service">서비스 소개</a>
      <a href="#criteria">판정 기준</a>
      <a href="#sources">데이터 출처</a>
    </nav>
  </header>
  <section class="win page-head hero-win">
    <div class="win-bar">
      <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <span class="win-title"></span>
      <span class="win-sec">데이터베이스 501 · Team 3</span>
    </div>
    <div class="win-body"><?= $hero_html ?></div>
  </section>
  <?php foreach (take_flashes() as [$cat, $msg]): ?>
    <div class="alert alert-<?= h($cat) ?> alert-dismissible fade show" role="alert">
      <?= h($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endforeach; ?>
  <div class="content"><?= $content_html ?></div>
  <footer class="foot">
    <span>HONGIK 진단센터 · 데이터베이스 501 · 3팀 정찬영 · 유승환 · 최유림 · 강민우</span>
    <span>판정은 참고용이며, 실제 졸업사정과 장학생 선발은 학교 공식 절차를 따릅니다</span>
  </footer>
</div>
<?php endif; ?>

<script src="<?= h(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= h(asset('app.js')) ?>"></script>
</body>
</html>
