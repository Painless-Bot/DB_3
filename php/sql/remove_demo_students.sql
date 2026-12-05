-- =====================================================================
-- remove_demo_students.sql : 시연용 가상 학생 6명과 그 성적을 지운다 (SQL*Plus 용)
--
--   실제 학생이 회원가입(index.php?r=signup)으로 들어와 쓰기 시작할 때 한 번 실행한다.
--   과목·졸업요건·과목군·장학금 기준(홍익대 공개 자료)과 담당자 계정은 그대로 둔다.
--   STUDENT 를 지우면 ON DELETE CASCADE 로 ENROLLMENT · SEMESTER_RECORD · USER_ACCOUNT 가 같이 지워진다.
--
--     export NLS_LANG=AMERICAN_AMERICA.AL32UTF8
--     sqlplus -L "팀계정@//203.249.87.57:1521/orcl" @remove_demo_students.sql
--
--   되돌리려면 install.sql 을 다시 실행한다 (단, 그때까지 가입한 실제 학생 데이터도 지워진다).
-- =====================================================================
SET FEEDBACK ON

DELETE FROM STUDENT
WHERE student_id IN ('20211001', '20211003', '20221005', '20241002', '20251004', '20229999');

COMMIT;

PROMPT 남은 학생 수 (가입한 실제 학생만 남아야 정상)
SELECT COUNT(*) AS students FROM STUDENT;
PROMPT 담당자 계정 (admin_sw, admin_ce). 공개 저장소에 있는 처음 비밀번호이므로 로그인 후 꼭 바꾸세요.
SELECT login_id, role, dept_id FROM USER_ACCOUNT WHERE role = 'admin' ORDER BY login_id;
