<?php
/** 첫 화면(로그인), 로그아웃, 비밀번호 변경 */
defined('APP_ROOT') || exit;

function page_index()
{
    $role = $_SESSION['role'] ?? '';
    if ($role === 'student') {
        redirect(url('me'));
    }
    if ($role === 'admin') {
        redirect(url('admin/students'));
    }
    redirect(url('login'));
}

function page_login()
{
    if (is_post()) {
        $login_id = trim(post('login_id'));
        if (preg_match('/^[a-z]\d{6}$/i', $login_id)) {
            $login_id = strtoupper($login_id);   // 학번은 대문자로 저장한다 (c293252 → C293252)
        }
        $user = $login_id === '' ? null : q_one(Q_LOGIN_USER, ['login_id' => $login_id]);
        if ($user && password_verify(post('password'), $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['_csrf' => $_SESSION['_csrf'] ?? null];
            $_SESSION['login_id'] = $user['login_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['student_id'] = $user['student_id'] !== null ? trim($user['student_id']) : null;
            $_SESSION['dept_id'] = $user['dept_id'];
            q_exec(Q_LOGIN_TOUCH, ['login_id' => $login_id]);
            db_commit();
            $next = get_param('next');
            // 같은 사이트 안의 주소로만 돌아간다 (index.php?... 형식)
            if ($next !== '' && strpos($next, 'index.php') === 0) {
                redirect($next);
            }
            redirect(url());
        }
        flash('아이디 또는 비밀번호가 올바르지 않습니다.', 'danger');
    }
    render('login', [
        'reqs' => q_all(Q_LANDING_REQS),
        'scholarships' => q_all(Q_LANDING_SCH),
    ]);
}

function page_logout()
{
    $_SESSION = [];
    session_regenerate_id(true);
    redirect(url('login'));
}

function page_password()
{
    if (empty($_SESSION['login_id'])) {
        redirect(url('login', ['next' => current_url()]));
    }
    $login_id = $_SESSION['login_id'];
    if (is_post()) {
        $user = q_one(Q_PASSWORD_HASH, ['login_id' => $login_id]);
        $new = post('new');
        if (!$user || !password_verify(post('current'), $user['password_hash'])) {
            flash('현재 비밀번호가 맞지 않습니다.', 'danger');
        } elseif (mb_strlen($new) < 8 || $new !== post('confirm')) {
            flash('새 비밀번호는 8자 이상이고, 확인 칸과 같아야 합니다.', 'danger');
        } else {
            q_exec(Q_PASSWORD_SET, ['hash' => password_hash($new, PASSWORD_DEFAULT), 'login_id' => $login_id]);
            db_commit();
            flash('비밀번호를 바꿨습니다.', 'success');
            redirect(url());
        }
    }
    render('password', ['last' => q_one(Q_LAST_LOGIN, ['login_id' => $login_id])]);
}

/**
 * 학생 기본 정보 칸(이름·학년·소득분위·봉사시간)을 검사한다.
 * 반환: [값 배열, 오류 메시지 배열]
 */
function student_fields_from_post()
{
    $errors = [];
    $name = trim(post('name'));
    if ($name === '' || mb_strlen($name) > 30) {
        $errors[] = '이름은 1~30자로 입력해 주세요.';
    }
    $lvl = to_int(post('grade_level'));
    if ($lvl === null || $lvl < 1 || $lvl > 5) {
        $errors[] = '학년은 1~5 중에서 골라 주세요.';
    }
    $income = to_int(post('income_bracket'));
    if ($income === null || $income < 0 || $income > 10) {
        $errors[] = '소득분위는 0~10 중에서 골라 주세요.';
    }
    $vol = to_int(post('volunteer_hours', '0'));
    if ($vol === null || $vol < 0 || $vol > 9999) {
        $errors[] = '봉사시간은 0 이상의 정수로 입력해 주세요.';
    }
    return [['name' => $name, 'lvl' => $lvl, 'income' => $income, 'vol' => $vol], $errors];
}

/** 회원가입: 학번으로 STUDENT 와 USER_ACCOUNT 를 한 트랜잭션에 만들고 바로 로그인한다. */
function page_signup()
{
    if (!empty($_SESSION['login_id'])) {
        redirect(url());
    }
    $depts = q_all(Q_DEPT_LIST);
    $form = ['student_id' => '', 'name' => '', 'dept_id' => $depts ? $depts[0]['dept_id'] : '', 'admission_year' => '',
             'grade_level' => '1', 'income_bracket' => '10', 'volunteer_hours' => '0'];
    if (is_post()) {
        foreach ($form as $k => $_) {
            $form[$k] = trim(post($k, $form[$k]));
        }
        [$v, $errors] = student_fields_from_post();
        // 홍익대 학번: 영문 1자 + 숫자 6자리 (예: C293252). 입학연도는 학번에서 알 수 없어 따로 받는다.
        $sid = $form['student_id'] = strtoupper($form['student_id']);
        if (!preg_match('/^[A-Z]\d{6}$/', $sid)) {
            $errors[] = '학번은 영문 1자와 숫자 6자리로 입력해 주세요 (예: C293252).';
        }
        $adm = to_int($form['admission_year']);
        if ($adm === null || $adm < 2000 || $adm > (int)date('Y')) {
            $errors[] = '입학연도를 골라 주세요.';
        }
        if (!in_array($form['dept_id'], array_column($depts, 'dept_id'), true)) {
            $errors[] = '학과를 골라 주세요.';
        }
        $pw = post('password');
        if (mb_strlen($pw) < 8 || $pw !== post('confirm')) {
            $errors[] = '비밀번호는 8자 이상이고, 확인 칸과 같아야 합니다.';
        }
        if (!$errors && (q_one(Q_STUDENT_EXISTS, ['sid' => $sid]) || q_one(Q_LOGIN_EXISTS, ['login_id' => $sid]))) {
            $errors[] = '이미 가입된 학번입니다. 로그인해 주세요.';
        }
        if (!$errors) {
            try {
                q_exec(Q_STUDENT_INSERT, ['sid' => $sid, 'name' => $v['name'], 'dept' => $form['dept_id'], 'adm' => $adm,
                                          'lvl' => $v['lvl'], 'income' => $v['income'], 'vol' => $v['vol']]);
                q_exec(Q_ACCOUNT_INSERT, ['login_id' => $sid, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'sid' => $sid]);
                db_commit();
            } catch (DbError $e) {
                db_rollback();
                throw $e;
            }
            session_regenerate_id(true);
            $_SESSION = ['_csrf' => $_SESSION['_csrf'] ?? null];
            $_SESSION['login_id'] = $sid;
            $_SESSION['role'] = 'student';
            $_SESSION['student_id'] = $sid;
            $_SESSION['dept_id'] = null;
            flash('가입했습니다. 클래스룸 성적표를 붙여 넣으면 졸업요건과 장학금을 바로 진단합니다.', 'success');
            redirect(url('me/import'));
        }
        foreach ($errors as $m) {
            flash($m, 'danger');
        }
    }
    render('signup', ['depts' => $depts, 'form' => $form]);
}

/** 내 정보(학생): 학년·소득분위·봉사시간은 장학 판정에 쓰이므로 학생이 직접 고친다. 탈퇴하면 성적까지 모두 지운다. */
function page_profile()
{
    require_role('student');
    $sid = my_student();
    if (is_post() && post('action') === 'delete') {
        $user = q_one(Q_PASSWORD_HASH, ['login_id' => $_SESSION['login_id']]);
        if (!$user || !password_verify(post('password'), $user['password_hash']) || post('confirm_delete') !== '1') {
            flash('비밀번호가 맞지 않거나 확인 칸을 체크하지 않았습니다.', 'danger');
        } else {
            q_exec(Q_STUDENT_DELETE, ['sid' => $sid]);
            db_commit();
            $_SESSION = [];
            session_regenerate_id(true);
            flash('계정과 성적 기록을 모두 지웠습니다.', 'info');
            redirect(url('login'));
        }
    } elseif (is_post()) {
        [$v, $errors] = student_fields_from_post();
        if ($errors) {
            foreach ($errors as $m) {
                flash($m, 'danger');
            }
        } else {
            q_exec(Q_STUDENT_PROFILE_SET, $v + ['sid' => $sid]);
            db_commit();
            flash('내 정보를 저장했습니다. 장학금 판정에 바로 반영됩니다.', 'success');
            redirect(url('account/profile'));
        }
    }
    render('profile', ['s' => q_one(Q_STUDENT_INFO, ['sid' => $sid])]);
}
