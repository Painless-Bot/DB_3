import re
from datetime import datetime
from functools import wraps

from flask import Blueprint, abort, flash, redirect, render_template, request, session, url_for
from werkzeug.security import check_password_hash, generate_password_hash

from .db import execute, get_db, query_all, query_one
from .queries import student_q as Q

bp = Blueprint("auth", __name__)


def login_required(role):
    """역할이 맞지 않으면 로그인 화면으로 보낸다."""
    def deco(view):
        @wraps(view)
        def wrapped(*args, **kwargs):
            if "login_id" not in session:
                return redirect(url_for("auth.login", next=request.path))
            if session.get("role") != role:
                abort(403)
            return view(*args, **kwargs)
        return wrapped
    return deco


@bp.route("/login", methods=["GET", "POST"])
def login():
    if request.method == "POST":
        login_id = request.form.get("login_id", "").strip()
        if re.fullmatch(r"[a-zA-Z]\d{6}", login_id):
            login_id = login_id.upper()   # 학번은 대문자로 저장한다 (c293252 → C293252)
        password = request.form.get("password", "")
        user = query_one(
            "SELECT login_id, password_hash, role, student_id, dept_id "
            "FROM USER_ACCOUNT WHERE login_id = %s", (login_id,))
        if user and check_password_hash(user["password_hash"], password):
            session.clear()
            session["login_id"] = user["login_id"]
            session["role"] = user["role"]
            session["student_id"] = user["student_id"]
            session["dept_id"] = user["dept_id"]
            execute("UPDATE USER_ACCOUNT SET last_login = NOW() WHERE login_id = %s", (login_id,))
            get_db().commit()
            nxt = request.args.get("next")
            if nxt and nxt.startswith("/") and not nxt.startswith("//"):
                return redirect(nxt)
            return redirect(url_for("index"))
        flash("아이디 또는 비밀번호가 올바르지 않습니다.", "danger")
    return render_template("login.html", reqs=query_all(LANDING_REQS), scholarships=query_all(LANDING_SCH))


# 첫 화면 '판정 기준' 섹션: DB 에 들어 있는 기준을 그대로 보여 준다
LANDING_REQS = """
SELECT r.from_year, r.to_year, r.total_credits,
       (SELECT GROUP_CONCAT(DISTINCT CASE WHEN g.group_code LIKE 'SWD%%' THEN 'SW/데이터활용역량 9학점'
                                         WHEN g.group_code = 'SPECIAL_LA' THEN '특성화교양 3학점' END
                            ORDER BY g.group_code SEPARATOR ' · ')
          FROM GRAD_REQ_GROUP g WHERE g.req_id = r.req_id) AS group_names
FROM GRAD_REQ r ORDER BY r.dept_id DESC, r.from_year DESC
"""
LANDING_SCH = """
SELECT sch_name, amount_desc, min_gpa, max_income, min_volunteer_hours
FROM SCHOLARSHIP WHERE dept_id IS NULL
ORDER BY FIELD(category, '성적우수', '가계지원'), min_gpa DESC
"""


@bp.route("/logout")
def logout():
    session.clear()
    return redirect(url_for("auth.login"))


@bp.route("/account/password", methods=["GET", "POST"])
def password():
    if "login_id" not in session:
        return redirect(url_for("auth.login", next=request.path))
    if request.method == "POST":
        user = query_one("SELECT password_hash FROM USER_ACCOUNT WHERE login_id = %s", (session["login_id"],))
        new = request.form.get("new", "")
        if not user or not check_password_hash(user["password_hash"], request.form.get("current", "")):
            flash("현재 비밀번호가 맞지 않습니다.", "danger")
        elif len(new) < 8 or new != request.form.get("confirm"):
            flash("새 비밀번호는 8자 이상이고, 확인 칸과 같아야 합니다.", "danger")
        else:
            execute("UPDATE USER_ACCOUNT SET password_hash = %s WHERE login_id = %s",
                    (generate_password_hash(new), session["login_id"]))
            get_db().commit()
            flash("비밀번호를 바꿨습니다.", "success")
            return redirect(url_for("index"))
    last = query_one("SELECT last_login FROM USER_ACCOUNT WHERE login_id = %s", (session["login_id"],))
    return render_template("password.html", last=last)


def _int(v):
    v = (v or "").strip()
    return int(v) if re.fullmatch(r"-?\d+", v) else None


def student_fields(form):
    """이름·학년·소득분위·봉사시간 검사. 반환: (값 dict, 오류 목록)"""
    errors = []
    name = form.get("name", "").strip()
    if not 1 <= len(name) <= 30:
        errors.append("이름은 1~30자로 입력해 주세요.")
    lvl = _int(form.get("grade_level"))
    if lvl is None or not 1 <= lvl <= 5:
        errors.append("학년은 1~5 중에서 골라 주세요.")
    income = _int(form.get("income_bracket"))
    if income is None or not 0 <= income <= 10:
        errors.append("소득분위는 0~10 중에서 골라 주세요.")
    vol = _int(form.get("volunteer_hours") or "0")
    if vol is None or not 0 <= vol <= 9999:
        errors.append("봉사시간은 0 이상의 정수로 입력해 주세요.")
    return {"name": name, "lvl": lvl, "income": income, "vol": vol}, errors


@bp.route("/signup", methods=["GET", "POST"])
def signup():
    """회원가입: 학번으로 STUDENT 와 USER_ACCOUNT 를 한 트랜잭션에 만들고 바로 로그인한다."""
    if "login_id" in session:
        return redirect(url_for("index"))
    depts = query_all(Q.DEPT_LIST)
    form = {"student_id": "", "name": "", "admission_year": "", "dept_id": depts[0]["dept_id"] if depts else "",
            "grade_level": "1", "income_bracket": "10", "volunteer_hours": "0"}
    if request.method == "POST":
        for k in form:
            form[k] = request.form.get(k, form[k]).strip()
        v, errors = student_fields(request.form)
        # 홍익대 학번: 영문 1자 + 숫자 6자리 (예: C293252). 입학연도는 학번에서 알 수 없어 따로 받는다.
        sid = form["student_id"] = form["student_id"].upper()
        if not re.fullmatch(r"[A-Z]\d{6}", sid):
            errors.append("학번은 영문 1자와 숫자 6자리로 입력해 주세요 (예: C293252).")
        adm = _int(form["admission_year"])
        if adm is None or not 2000 <= adm <= datetime.now().year:
            errors.append("입학연도를 골라 주세요.")
        if form["dept_id"] not in [d["dept_id"] for d in depts]:
            errors.append("학과를 골라 주세요.")
        pw = request.form.get("password", "")
        if len(pw) < 8 or pw != request.form.get("confirm"):
            errors.append("비밀번호는 8자 이상이고, 확인 칸과 같아야 합니다.")
        if not errors and (query_one(Q.STUDENT_EXISTS, (sid,)) or query_one(Q.LOGIN_EXISTS, (sid,))):
            errors.append("이미 가입된 학번입니다. 로그인해 주세요.")
        if not errors:
            db = get_db()
            try:
                execute(Q.STUDENT_INSERT, (sid, v["name"], form["dept_id"], adm, v["lvl"], v["income"], v["vol"]))
                execute(Q.ACCOUNT_INSERT, (sid, generate_password_hash(pw), sid))
                db.commit()
            except Exception:
                db.rollback()
                raise
            session.clear()
            session.update(login_id=sid, role="student", student_id=sid, dept_id=None)
            flash("가입했습니다. 클래스룸 성적표를 붙여 넣으면 졸업요건과 장학금을 바로 진단합니다.", "success")
            return redirect(url_for("student.import_grades"))
        for m in errors:
            flash(m, "danger")
    return render_template("signup.html", depts=depts, form=form, this_year=datetime.now().year)


@bp.route("/account/profile", methods=["GET", "POST"])
@login_required("student")
def profile():
    """내 정보: 학년·소득분위·봉사시간은 장학 판정에 쓰이므로 학생이 직접 고친다. 탈퇴하면 성적까지 모두 지운다."""
    sid = session["student_id"]
    if request.method == "POST" and request.form.get("action") == "delete":
        user = query_one("SELECT password_hash FROM USER_ACCOUNT WHERE login_id = %s", (session["login_id"],))
        if (not user or not check_password_hash(user["password_hash"], request.form.get("password", ""))
                or request.form.get("confirm_delete") != "1"):
            flash("비밀번호가 맞지 않거나 확인 칸을 체크하지 않았습니다.", "danger")
        else:
            execute(Q.STUDENT_DELETE, (sid,))
            get_db().commit()
            session.clear()
            flash("계정과 성적 기록을 모두 지웠습니다.", "info")
            return redirect(url_for("auth.login"))
    elif request.method == "POST":
        v, errors = student_fields(request.form)
        for m in errors:
            flash(m, "danger")
        if not errors:
            execute(Q.STUDENT_PROFILE_SET, (v["name"], v["lvl"], v["income"], v["vol"], sid))
            get_db().commit()
            flash("내 정보를 저장했습니다. 장학금 판정에 바로 반영됩니다.", "success")
            return redirect(url_for("auth.profile"))
    return render_template("profile.html", s=query_one(Q.STUDENT_INFO, (sid,)))
