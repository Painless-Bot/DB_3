# 관계 스키마(물리 설계) 그림: 실제 Oracle 사전(user_tab_columns 등)에서 읽어 그린다.
# 사용법: ORA_USER=팀계정 ORA_PASS=비번 ORA_DSN=호스트:1521/서비스 python3 schema.py 출력.svg   (pip install oracledb)
import oracledb, os, sys
c = oracledb.connect(user=os.environ['ORA_USER'], password=os.environ['ORA_PASS'], dsn=os.environ['ORA_DSN']).cursor()
cols = {}
c.execute("""select table_name, column_name, data_type, data_length, data_precision, data_scale, nullable
             from user_tab_columns where table_name in (select table_name from user_tables) order by table_name, column_id""")
for t, n, dt, ln, p, sc, nl in c:
    if dt == 'NUMBER': ty = f'NUMBER({p})' if p and not sc else (f'NUMBER({p},{sc})' if p else 'NUMBER')
    elif dt in ('VARCHAR2', 'CHAR'): ty = f'{dt}({ln})'
    else: ty = dt
    cols.setdefault(t, []).append({'name': n.lower(), 'type': ty, 'null': nl == 'Y', 'pk': False, 'fk': None})
c.execute("select cc.table_name, cc.column_name from user_constraints k join user_cons_columns cc on cc.constraint_name=k.constraint_name where k.constraint_type='P'")
for t, n in c:
    for x in cols[t]:
        if x['name'] == n.lower(): x['pk'] = True
c.execute("""select cc.table_name, cc.column_name, r.table_name from user_constraints k join user_cons_columns cc on cc.constraint_name=k.constraint_name
             join user_constraints r on r.constraint_name=k.r_constraint_name where k.constraint_type='R'""")
for t, n, rt in c:
    for x in cols[t]:
        if x['name'] == n.lower(): x['fk'] = rt
GROUP = {  # 색 그룹: 학사(노랑) / 졸업 기준(살구) / 기본·계정·장학(연두)
 'STUDENT': 'y', 'ENROLLMENT': 'y', 'SEMESTER_RECORD': 'y', 'COURSE': 'y', 'GRADE_SCALE': 'y',
 'AREA': 'p', 'GRAD_REQ': 'p', 'GRAD_REQ_AREA': 'p', 'GRAD_REQ_GROUP': 'p', 'COURSE_GROUP': 'p', 'COURSE_GROUP_MEMBER': 'p',
 'DEPARTMENT': 'g', 'USER_ACCOUNT': 'g', 'SCHOLARSHIP': 'g'}
COLOR = {'y': ('#f6d36b', '#fff7d6'), 'p': ('#f2a98a', '#fdebe2'), 'g': ('#9fd3a8', '#e7f5e9')}
LAYOUT = [['STUDENT', 'ENROLLMENT', 'SEMESTER_RECORD'],
          ['COURSE', 'GRADE_SCALE', 'AREA', 'DEPARTMENT'],
          ['GRAD_REQ', 'GRAD_REQ_AREA', 'GRAD_REQ_GROUP', 'SCHOLARSHIP'],
          ['COURSE_GROUP', 'COURSE_GROUP_MEMBER', 'USER_ACCOUNT']]
CW, RH, HH, GAP, X0, Y0, CG = 372, 25, 32, 26, 34, 34, 22
heights = [sum(HH + RH*len(cols[t]) + 10 for t in col) + GAP*(len(col)-1) for col in LAYOUT]
W = X0*2 + CW*4 + CG*3; H = Y0 + max(heights) + 110
o = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">',
 '''<style>text{font-family:"NanumSquareRound","Malgun Gothic","Apple SD Gothic Neo",sans-serif;fill:#161616}
 .card{stroke:#161616;stroke-width:1.6}.hd{font-size:15px;font-weight:800}.cn{font-size:13px}.pk{font-weight:800}
 .ty{font-size:12.5px;font-family:Consolas,"D2Coding",monospace;fill:#3b3b3b}.rf{font-size:11.5px;fill:#6f6b62}
 .sep{stroke:#161616;stroke-width:1.2}.row{stroke:#161616;stroke-opacity:.12}
 .frame{fill:#fff;stroke:#161616;stroke-width:2;stroke-dasharray:2 5;stroke-linecap:round}.lg{font-size:13px}</style>''',
 f'<rect class="frame" x="8" y="8" width="{W-16}" height="{H-16}" rx="22"/>']
for ci, col in enumerate(LAYOUT):
    x = X0 + ci*(CW + CG); y = Y0
    for t in col:
        hc, bc = COLOR[GROUP[t]]; rows = cols[t]; h = HH + RH*len(rows) + 10
        o.append(f'<rect class="card" x="{x}" y="{y}" width="{CW}" height="{h}" rx="10" fill="{bc}"/>')
        o.append(f'<path class="card" d="M{x},{y+HH} V{y+10} a10,10 0 0 1 10,-10 H{x+CW-10} a10,10 0 0 1 10,10 V{y+HH} Z" fill="{hc}"/>')
        o.append(f'<text class="hd" x="{x+CW/2}" y="{y+21}" text-anchor="middle">{t}</text>')
        for i, r in enumerate(rows):
            ry = y + HH + 5 + RH*i + 17
            if i: o.append(f'<line class="row" x1="{x+10}" x2="{x+CW-10}" y1="{ry-17}" y2="{ry-17}"/>')
            tag = ' (PK)' if r['pk'] else ''
            u = ' text-decoration="underline"' if r['pk'] else ''
            ref = f'<tspan class="rf" font-weight="400"> FK→{r["fk"]}</tspan>' if r['fk'] else ''
            o.append(f'<text class="cn{" pk" if r["pk"] else ""}" x="{x+14}" y="{ry}"><tspan{u}>{r["name"]}</tspan>{tag}{ref}</text>')
            o.append(f'<text class="ty" x="{x+CW-12}" y="{ry}" text-anchor="end">{r["type"]}{"" if r["null"] else " ●"}</text>')
        y += h + GAP
ly = H - 62
o.append(f'<g transform="translate({X0},{ly})">')
for i, (g, lab) in enumerate([('y', '학사: 학생·과목·수강·학기기록·등급'), ('p', '졸업 기준: 요건·영역·과목군'), ('g', '기본·계정·장학')]):
    hc, bc = COLOR[g]; xx = i*330
    o.append(f'<rect x="{xx}" y="0" width="26" height="18" rx="4" fill="{hc}" stroke="#161616" stroke-width="1.4"/><text class="lg" x="{xx+36}" y="14">{lab}</text>')
o.append('<text class="lg" x="0" y="44"><tspan font-weight="800" text-decoration="underline">밑줄</tspan> 기본키(PK) · FK→ 참조 테이블 · ● NOT NULL · 테이블 14개, 외래키 19개 (3정규형)</text></g>')
o.append('</svg>')
open(sys.argv[1], 'w').write('\n'.join(o))
print(W, H, heights)
