-- =====================================================================
-- restore_admin.sql : 담당자(관리자) 계정 admin_sw · admin_ce 를 다시 만든다 (SQL*Plus 용)
--
--   계정이 없으면 새로 넣고, 이미 있으면 비밀번호를 처음 값(admin1234)으로 되돌린다.
--   학생·성적 데이터는 건드리지 않는다. 몇 번 실행해도 결과가 같다.
--
--     export NLS_LANG=AMERICAN_AMERICA.AL32UTF8
--     sqlplus -L "팀계정@//203.249.87.57:1521/orcl" @restore_admin.sql
-- =====================================================================
SET FEEDBACK ON

PROMPT 학과 확인 (SW, CE 두 줄이 나와야 함)
SELECT dept_id, dept_name FROM DEPARTMENT WHERE dept_id IN ('SW', 'CE');

MERGE INTO USER_ACCOUNT u
USING (SELECT 'admin_sw' AS login_id, 'SW' AS dept_id FROM dual
       UNION ALL
       SELECT 'admin_ce', 'CE' FROM dual) s
ON (u.login_id = s.login_id)
WHEN MATCHED THEN UPDATE SET
     u.password_hash = '$2y$10$QYv30MSU.sRamrUWxeAQ8.iThes5W2BJvT5MFhUkoLAl4cL6L.7cS',
     u.role = 'admin', u.student_id = NULL, u.dept_id = s.dept_id
WHEN NOT MATCHED THEN INSERT (login_id, password_hash, role, student_id, dept_id)
     VALUES (s.login_id, '$2y$10$QYv30MSU.sRamrUWxeAQ8.iThes5W2BJvT5MFhUkoLAl4cL6L.7cS', 'admin', NULL, s.dept_id);

COMMIT;

PROMPT 담당자 계정 (비밀번호 admin1234)
SELECT login_id, role, dept_id FROM USER_ACCOUNT WHERE role = 'admin' ORDER BY login_id;
EXIT
