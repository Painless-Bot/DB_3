# Chen 표기 ERD 생성기: 좌표를 직접 정하고, 선 교차·도형 겹침을 자동 검사한다.
# 사용법: python3 erd.py 출력.svg   (검사 결과는 표준 오류로 "OK: 교차 0, 겹침 0" 이 나와야 한다)
import math, sys, itertools
W, H = 1780, 1200
EW, EH = 178, 44          # entity box
DW, DH = 112, 56          # diamond
AW, AH = 118, 30          # attribute ellipse
RED = '#d8342c'

E = {  # name: (x, y, weak)
 'SEMESTER_RECORD': (340, 160, True), 'USER_ACCOUNT': (720, 160, False), 'SCHOLARSHIP': (1150, 160, False),
 'STUDENT': (340, 430, False), 'DEPARTMENT': (920, 430, False), 'GRAD_REQ': (1450, 430, False),
 'COURSE_GROUP': (1170, 630, False),
 'ENROLLMENT': (340, 810, False), 'COURSE': (920, 810, False), 'AREA': (1450, 810, False),
 'GRADE_SCALE': (340, 1070, False),
}
# relationship: (label, entA, cardA, entB, cardB, (x,y) or None=midpoint, identifying)
R = [
 ('기록', 'STUDENT', '1', 'SEMESTER_RECORD', 'N', None, True),
 ('계정', 'USER_ACCOUNT', '1', 'STUDENT', '1', None, False),
 ('담당', 'USER_ACCOUNT', 'N', 'DEPARTMENT', '1', None, False),
 ('지원', 'SCHOLARSHIP', 'N', 'DEPARTMENT', '1', None, False),
 ('소속', 'STUDENT', 'N', 'DEPARTMENT', '1', None, False),
 ('요건', 'DEPARTMENT', '1', 'GRAD_REQ', 'N', None, False),
 ('개설', 'DEPARTMENT', '1', 'COURSE', 'N', None, False),
 ('소유', 'DEPARTMENT', '1', 'COURSE_GROUP', 'N', None, False),
 ('구성', 'COURSE_GROUP', 'M', 'COURSE', 'N', None, False),
 ('과목군 기준', 'GRAD_REQ', 'M', 'COURSE_GROUP', 'N', None, False),
 ('영역 기준', 'GRAD_REQ', 'M', 'AREA', 'N', None, False),
 ('분류', 'COURSE', 'N', 'AREA', '1', None, False),
 ('수강', 'STUDENT', '1', 'ENROLLMENT', 'N', None, False),
 ('대상', 'COURSE', '1', 'ENROLLMENT', 'N', None, False),
 ('평가', 'GRADE_SCALE', '1', 'ENROLLMENT', 'N', None, False),
]
SELF = ('상위', 'AREA', (1450, 960))   # 재귀 관계 (상위 영역 1 : 하위 영역 N)

# attributes: owner -> list of (name, kind) kind: pk / pfk / norm / derived ; layout: ('L'|'R', x) vertical stack or ('T'|'B', y) row
A = {
 'SEMESTER_RECORD': (('L', 205), [('year', 'pk'), ('term', 'pk'), ('attempted_credits', 'derived'), ('earned_credits', 'derived'), ('gpa', 'derived')]),
 'STUDENT': (('L', 205), [('student_id', 'pk'), ('name', 'n'), ('admission_year', 'n'), ('grade_level', 'n'), ('income_bracket', 'n'), ('volunteer_hours', 'n')]),
 'USER_ACCOUNT': (('T', 52), [('login_id', 'pk'), ('password_hash', 'n'), ('role', 'n'), ('last_login', 'n')]),
 'SCHOLARSHIP': (('T', 52), [('sch_id', 'pk'), ('sch_name', 'n'), ('category', 'n'), ('min_gpa', 'n'), ('min_credits', 'n')]),
 'DEPARTMENT': (('BL', 790), [('dept_id', 'pk'), ('dept_name', 'n'), ('campus', 'n')]),
 'GRAD_REQ': (('R', 1580), [('req_id', 'pk'), ('from_year', 'n'), ('to_year', 'n'), ('total_credits', 'n'), ('min_design_credits', 'n')]),
 'COURSE_GROUP': (('R', 1285), [('group_code', 'pk'), ('group_name', 'n'), ('rule_type', 'n')]),
 'COURSE': (('B', 930), [('course_id', 'pk'), ('course_name', 'n'), ('credits', 'n'), ('design_credits', 'n')]),
 'AREA': (('R', 1580), [('area_code', 'pk'), ('area_name', 'n'), ('sort_order', 'n')]),
 'ENROLLMENT': (('L', 205), [('enroll_id', 'pk'), ('year', 'n'), ('term', 'n')]),
 'GRADE_SCALE': (('L', 205), [('grade', 'pk'), ('grade_point', 'n'), ('earns_credit', 'n'), ('in_gpa', 'n')]),
}
RATTR = {'과목군 기준': [('min_credits', 'n', (1180, 515))], '영역 기준': [('min_credits', 'n', (1590, 690))]}
# 수직 스택 간격, 가로 줄 간격
VS, HS = 38, 140
# 가로 줄의 중심 x (없으면 엔터티 x)
ROWX = {'SCHOLARSHIP': 1270, 'USER_ACCOUNT': 650}
# 세로 스택의 중심 y (없으면 엔터티 y)
COLY = {'DEPARTMENT': 545, 'COURSE_GROUP': 715, 'SEMESTER_RECORD': 140}

shapes = []   # (kind, name, cx, cy, w, h)
segs = []     # (x1,y1,x2,y2, a_shape, b_shape)
svg = []
def esc(s): return s.replace('&', '&amp;').replace('<', '&lt;')

def box_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx - cx, ty - cy
    if dx == 0 and dy == 0: return cx, cy
    s = min((w/2)/abs(dx) if dx else 1e9, (h/2)/abs(dy) if dy else 1e9)
    return cx + dx*s, cy + dy*s
def diamond_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx - cx, ty - cy
    s = 1/((abs(dx)/(w/2)) + (abs(dy)/(h/2)))
    return cx + dx*s, cy + dy*s
def ell_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx - cx, ty - cy
    s = 1/math.sqrt((dx/(w/2))**2 + (dy/(h/2))**2)
    return cx + dx*s, cy + dy*s

lines_svg, shape_svg, label_svg = [], [], []
def line(p, q, a, b, cls='ln'):
    segs.append((p[0], p[1], q[0], q[1], a, b))
    lines_svg.append(f'<line class="{cls}" x1="{p[0]:.1f}" y1="{p[1]:.1f}" x2="{q[0]:.1f}" y2="{q[1]:.1f}"/>')

for n, (x, y, weak) in E.items():
    shapes.append(('E', n, x, y, EW, EH))
    shape_svg.append(f'<rect class="ent" x="{x-EW/2}" y="{y-EH/2}" width="{EW}" height="{EH}"/>')
    if weak: shape_svg.append(f'<rect class="ent2" x="{x-EW/2+4}" y="{y-EH/2+4}" width="{EW-8}" height="{EH-8}"/>')
    shape_svg.append(f'<text class="et" x="{x}" y="{y+5}">{n}</text>')

def card_label(ex, ey, dx, dy, card):
    # 엔터티 경계 바로 바깥, 선 옆에 빨간 숫자
    px, py = box_edge(ex, ey, EW, EH, dx, dy)
    L = math.hypot(dx-ex, dy-ey); ux, uy = (dx-ex)/L, (dy-ey)/L
    nx, ny = -uy, ux
    if ny > 0 or (ny == 0 and nx < 0): nx, ny = -nx, -ny   # 위쪽(또는 오른쪽)에 붙인다
    tx, ty = px + ux*14 + nx*11, py + uy*14 + ny*11
    label_svg.append(f'<text class="card" x="{tx:.1f}" y="{ty+5:.1f}">{card}</text>')

for lab, a, ca, b, cb, pos, ident in R:
    ax, ay, _ = E[a]; bx, by, _ = E[b]
    x, y = pos or ((ax+bx)/2, (ay+by)/2)
    shapes.append(('D', lab, x, y, DW, DH))
    pts = f'{x},{y-DH/2} {x+DW/2},{y} {x},{y+DH/2} {x-DW/2},{y}'
    shape_svg.append(f'<polygon class="rel" points="{pts}"/>')
    if ident:
        k = 6; shape_svg.append(f'<polygon class="rel2" points="{x},{y-DH/2+k} {x+DW/2-k*1.6},{y} {x},{y+DH/2-k} {x-DW/2+k*1.6},{y}"/>')
    shape_svg.append(f'<text class="rt" x="{x}" y="{y+5}">{lab}</text>')
    for (en, ex, ey, c) in ((a, ax, ay, ca), (b, bx, by, cb)):
        line(box_edge(ex, ey, EW, EH, x, y), diamond_edge(x, y, DW, DH, ex, ey), en, lab)
        card_label(ex, ey, x, y, c)
# self relationship
lab, en, (x, y) = SELF
ex, ey, _ = E[en]
shapes.append(('D', lab, x, y, DW, DH))
shape_svg.append(f'<polygon class="rel" points="{x},{y-DH/2} {x+DW/2},{y} {x},{y+DH/2} {x-DW/2},{y}"/>')
shape_svg.append(f'<text class="rt" x="{x}" y="{y+5}">{lab}</text>')
for side, c in ((-1, '1'), (1, 'N')):
    p = (ex + side*48, ey + EH/2); q = diamond_edge(x, y, DW, DH, p[0], p[1])
    line(p, q, en, lab)
    label_svg.append(f'<text class="card" x="{p[0]+side*12:.1f}" y="{p[1]+18:.1f}">{c}</text>')

def wof(name): return max(96, 8.6*len(name) + 24)
def draw_attr(owner, name, kind, cx, cy, w, anchor, target):
    shapes.append(('A', owner + '.' + name, cx, cy, w, AH))
    dash = ' stroke-dasharray="5 4"' if kind == 'derived' else ''
    shape_svg.append(f'<ellipse class="att" cx="{cx}" cy="{cy}" rx="{w/2}" ry="{AH/2}"{dash}/>')
    u = ' text-decoration="underline"' if kind == 'pk' else ''
    shape_svg.append(f'<text class="at" x="{cx}" y="{cy+4.5}"{u}>{esc(name)}</text>')
    line(target, anchor, owner, owner + '.' + name, 'ln at-ln')

def spread(a, b, n):
    return [(a+b)/2] if n == 1 else [a + (b-a)*i/(n-1) for i in range(n)]

for en, ((side, v), lst) in A.items():
    ex, ey, _ = E[en]
    n = len(lst); w = max(wof(nm) for nm, _ in lst)
    L, Rt, T, B = ex-EW/2, ex+EW/2, ey-EH/2, ey+EH/2
    ws = [wof(nm) for nm, _ in lst]
    if side in ('L', 'R', 'BL'):
        cy0 = COLY.get(en, ey) - (n-1)*VS/2
        cys = [cy0 + i*VS for i in range(n)]
        # v = 엔터티 쪽 끝선 (L/BL: 타원 오른쪽 끝, R: 왼쪽 끝) → 선이 이웃 타원을 지나지 않는다
        if side == 'R':
            cxs = [v + w/2 for w in ws]; anc = [(v, y) for y in cys]; ts = [(Rt, y) for y in spread(T+7, B-7, n)]
        else:
            cxs = [v - w/2 for w in ws]; anc = [(v, y) for y in cys]
            ts = [(L, y) for y in spread(T+7, B-7, n)] if side == 'L' else [(x, B) for x in spread(L+14, L+74, n)]
        for (nm, k), cx, cy, w, a, t in zip(lst, cxs, cys, ws, anc, ts): draw_attr(en, nm, k, cx, cy, w, a, t)
    else:
        total = sum(ws) + 14*(n-1); x = ROWX.get(en, ex) - total/2; cxs = []
        for w in ws: cxs.append(x + w/2); x += w + 14
        ys = v + AH/2 if side == 'T' else v - AH/2
        edge = T if side == 'T' else B
        ts = [(x, edge) for x in spread(L+14, Rt-14, n)]; anc = [(x, ys) for x in cxs]
        for (nm, k), cx, w, a, t in zip(lst, cxs, ws, anc, ts): draw_attr(en, nm, k, cx, v, w, a, t)
for lab, lst in RATTR.items():
    sh = [x for x in shapes if x[0] == 'D' and x[1] == lab][0]
    for nm, k, (cx, cy) in lst:
        w = wof(nm)
        t = diamond_edge(sh[2], sh[3], DW, DH, cx, cy); a = ell_edge(cx, cy, w, AH, sh[2], sh[3])
        draw_attr(lab, nm, k, cx, cy, w, a, t)

# ---------------------------------------------------------------- 검사
def inter(p1, p2, p3, p4):
    def o(a, b, c): return (b[0]-a[0])*(c[1]-a[1]) - (b[1]-a[1])*(c[0]-a[0])
    d1, d2, d3, d4 = o(p3, p4, p1), o(p3, p4, p2), o(p1, p2, p3), o(p1, p2, p4)
    return d1*d2 < 0 and d3*d4 < 0
errs = []
for s, t in itertools.combinations(segs, 2):
    if inter((s[0], s[1]), (s[2], s[3]), (t[0], t[1]), (t[2], t[3])): errs.append(f'cross: {s[4]}-{s[5]} x {t[4]}-{t[5]}')
def seg_hits_rect(s, sh, pad=3):
    k, n, cx, cy, w, h = sh
    for i in range(1, 40):
        t = i/40; x = s[0] + (s[2]-s[0])*t; y = s[1] + (s[3]-s[1])*t
        if abs(x-cx) < w/2+pad and abs(y-cy) < h/2+pad: return True
    return False
for s in segs:
    for sh in shapes:
        if sh[1] in (s[4], s[5]): continue
        if seg_hits_rect(s, sh): errs.append(f'line {s[4]}-{s[5]} hits {sh[1]}')
for a, b in itertools.combinations(shapes, 2):
    if abs(a[2]-b[2]) < (a[4]+b[4])/2 + 6 and abs(a[3]-b[3]) < (a[5]+b[5])/2 + 4: errs.append(f'overlap {a[1]} / {b[1]}')
for sh in shapes:
    if sh[2]-sh[4]/2 < 20 or sh[2]+sh[4]/2 > W-20 or sh[3]-sh[5]/2 < 20 or sh[3]+sh[5]/2 > H-20: errs.append(f'out {sh[1]}')
print('\n'.join(errs) or 'OK: 교차 0, 겹침 0', file=sys.stderr)

style = '''<style>
 text{font-family:"NanumSquareRound","Malgun Gothic","Apple SD Gothic Neo",sans-serif;text-anchor:middle;fill:#161616}
 .ln{stroke:#161616;stroke-width:1.4}
 .ent{fill:#fff1b8;stroke:#161616;stroke-width:1.8}
 .ent2{fill:none;stroke:#161616;stroke-width:1.2}
 .rel{fill:#f9d3c0;stroke:#161616;stroke-width:1.5}
 .rel2{fill:none;stroke:#161616;stroke-width:1.1}
 .att{fill:#efede6;stroke:#161616;stroke-width:1.2}
 .et{font-size:15px;font-weight:800}
 .rt{font-size:13.5px;font-weight:700}
 .at{font-size:12.5px}
 .card{font-size:15px;font-weight:800;fill:#d8342c}
 .frame{fill:#fff;stroke:#161616;stroke-width:2;stroke-dasharray:2 5;stroke-linecap:round}
 .lg{font-size:13px;text-anchor:start}
</style>'''
legend = [
 f'<g transform="translate(1180,1080)">',
 '<rect class="ent" x="0" y="-12" width="34" height="22"/><text class="lg" x="44" y="4">엔터티</text>',
 '<rect class="ent" x="110" y="-12" width="34" height="22"/><rect class="ent2" x="113" y="-9" width="28" height="16"/><text class="lg" x="154" y="4">약한 엔터티</text>',
 '<polygon class="rel" points="275,-12 295,0 275,12 255,0"/><text class="lg" x="304" y="4">관계</text>',
 '<ellipse class="att" cx="22" cy="40" rx="22" ry="11"/><text class="lg" x="52" y="45" text-decoration="underline">키</text><text class="lg" x="68" y="45"> 기본키</text>',
 '<ellipse class="att" cx="152" cy="40" rx="22" ry="11" stroke-dasharray="5 4"/><text class="lg" x="182" y="45">트리거가 계산하는 값</text>',
 f'<text class="lg" x="0" y="82" style="fill:{RED};font-weight:800">1 · N · M</text><text class="lg" x="78" y="82">관계 차수 (대응 수)</text>',
 '</g>']
out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">', style,
       f'<rect class="frame" x="8" y="8" width="{W-16}" height="{H-16}" rx="22"/>'] + lines_svg + shape_svg + label_svg + legend + ['</svg>']
open(sys.argv[1], 'w').write('\n'.join(out))
