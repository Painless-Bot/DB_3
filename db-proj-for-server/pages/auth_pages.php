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
        $login_id = strtoupper(trim(post('login_id')));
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

function page_signup()
{
    if (!empty($_SESSION['login_id'])) {
        redirect(url());
    }
    $depts = q_all(Q_SIGNUP_DEPTS);
    $f = [];
    if (is_post()) {
        $f = [
            'student_id' => strtoupper(trim(post('student_id'))),
            'name' => trim(post('name')),
            'dept_id' => post('dept_id'),
            'admission_year' => to_int(post('admission_year')),
            'grade_level' => to_int(post('grade_level')),
            'income_bracket' => post('income_bracket') === 'unknown' ? 0 : to_int(post('income_bracket')),
        ];
        $pw = post('password');
        $dept_ok = false;
        foreach ($depts as $d) {
            $dept_ok = $dept_ok || $d['dept_id'] === $f['dept_id'];
        }
        $year = (int)date('Y');
        $err = null;
        if (!preg_match('/^[A-Z]\d{5,7}$/', $f['student_id'])) {
            $err = '학번 형식이 올바르지 않습니다. (예: C289039, B19039)';
        } elseif ($f['name'] === '' || mb_strlen($f['name']) > 30) {
            $err = '이름을 30자 이내로 입력하세요.';
        } elseif (!$dept_ok) {
            $err = '학과를 선택하세요.';
        } elseif ($f['admission_year'] === null || $f['admission_year'] < 2000 || $f['admission_year'] > $year) {
            $err = '입학연도를 확인하세요.';
        } elseif ($f['grade_level'] === null || $f['grade_level'] < 1 || $f['grade_level'] > 5) {
            $err = '학년은 1~5 사이로 입력하세요.';
        } elseif ($f['income_bracket'] === null
            || $f['income_bracket'] < 0 || $f['income_bracket'] > 10) {
            $err = '소득분위는 0~10 사이로 입력하세요.';
        } elseif (mb_strlen($pw) < 8 || $pw !== post('confirm')) {
            $err = '비밀번호는 8자 이상이고, 확인 칸과 같아야 합니다.';
        } elseif (q_one(Q_SIGNUP_EXISTS, ['sid' => $f['student_id'], 'sid2' => $f['student_id']])['n'] > 0) {
            $err = '이미 가입된 학번입니다.';
        }
        if ($err) {
            flash($err, 'danger');
        } else {
            q_exec(Q_SIGNUP_STUDENT, [
                'sid' => $f['student_id'], 'name' => $f['name'], 'dept_id' => $f['dept_id'],
                'admission_year' => $f['admission_year'], 'grade_level' => $f['grade_level'],
                'income_bracket' => $f['income_bracket'],
            ]);
            q_exec(Q_SIGNUP_ACCOUNT, [
                'login_id' => $f['student_id'], 'hash' => password_hash($pw, PASSWORD_DEFAULT),
                'sid' => $f['student_id'],
            ]);
            db_commit();
            flash('가입이 완료되었습니다. 로그인해 주세요.', 'success');
            redirect(url('login'));
        }
    }
    render('signup', ['depts' => $depts, 'f' => $f]);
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
