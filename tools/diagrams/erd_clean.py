# 발표용 Chen 표기 ERD (직교 배선판).
#  - 관계선은 모두 가로·세로 직선(꺾이면 직각)이고, 엔터티는 격자에 맞춰 놓는다.
#  - 속성은 엔터티를 중심으로 부채꼴(방사형)로 놓아 속성선끼리 엇갈리지 않는다.
#  - 그린 뒤 선 교차, 선이 다른 도형을 지나는지, 도형 겹침을 검사한다.
# 사용법: python3 erd_clean.py 출력.svg   →  표준 오류에 "OK: 교차 0, 겹침 0"
#         node render.js 출력.svg 출력.png 2
import math, sys, itertools

W, H = 2400, 1350
RED, INK = '#d8342c', '#161616'
EH, DH, AH = 54, 66, 34
X0, X1, X2, X3 = 290, 740, 1300, 2000            # 열
Y0, Y1, Y2, Y3 = 300, 545, 790, 1035             # 행

E = {  # 이름: (x, y, 폭, 약한엔터티)
 'SEMESTER_RECORD': (X0, Y1, 250, True), 'STUDENT': (X1, Y1, 220, False),
 'USER_ACCOUNT': (1020, Y0, 230, False), 'SCHOLARSHIP': (1660, Y0, 230, False),
 'DEPARTMENT': (X2, Y1, 300, False), 'GRAD_REQ': (X3, Y1, 230, False),
 'COURSE_GROUP': (1400, Y2, 240, False),
 'GRADE_SCALE': (X0, Y3, 230, False), 'ENROLLMENT': (X1, Y3, 220, False),
 'COURSE': (X2, Y3, 300, False), 'AREA': (X3, Y3, 220, False),
}
def L(n): x, y, w, _ = E[n]; return x - w/2
def R(n): x, y, w, _ = E[n]; return x + w/2
def T(n): return E[n][1] - EH/2
def B(n): return E[n][1] + EH/2

# 관계: (이름, [경로 점들], 다이아몬드 위치, 첫 점 쪽 엔터티, 차수, 끝 점 쪽 엔터티, 차수, 식별관계, 다이아몬드 폭)
# 경로는 엔터티 경계에서 시작해 엔터티 경계에서 끝나는 직교 꺾은선. 다이아몬드는 경로 위에 놓는다.
REL = [
 ('기록', [(L('STUDENT'), Y1), (R('SEMESTER_RECORD'), Y1)], ((L('STUDENT')+R('SEMESTER_RECORD'))/2, Y1), 'STUDENT', '1', 'SEMESTER_RECORD', 'N', True, 120),
 ('계정', [(L('USER_ACCOUNT'), Y0), (X1, Y0), (X1, T('STUDENT'))], (X1, (Y0+Y1)/2), 'USER_ACCOUNT', '1', 'STUDENT', '1', False, 120),
 ('담당', [(R('USER_ACCOUNT'), Y0), (1190, Y0), (1190, T('DEPARTMENT'))], (1190, (Y0+Y1)/2), 'USER_ACCOUNT', 'N', 'DEPARTMENT', '1', False, 120),
 ('지원', [(L('SCHOLARSHIP'), Y0), (1410, Y0), (1410, T('DEPARTMENT'))], (1410, (Y0+Y1)/2), 'SCHOLARSHIP', 'N', 'DEPARTMENT', '1', False, 120),
 ('소속', [(R('STUDENT'), Y1), (L('DEPARTMENT'), Y1)], ((R('STUDENT')+L('DEPARTMENT'))/2, Y1), 'STUDENT', 'N', 'DEPARTMENT', '1', False, 120),
 ('요건', [(R('DEPARTMENT'), Y1), (L('GRAD_REQ'), Y1)], ((R('DEPARTMENT')+L('GRAD_REQ'))/2, Y1), 'DEPARTMENT', '1', 'GRAD_REQ', 'N', False, 120),
 ('개설', [(1180, B('DEPARTMENT')), (1180, T('COURSE'))], (1180, Y2), 'DEPARTMENT', '1', 'COURSE', 'N', False, 120),
 ('소유', [(1400, B('DEPARTMENT')), (1400, T('COURSE_GROUP'))], (1400, (B('DEPARTMENT')+T('COURSE_GROUP'))/2), 'DEPARTMENT', '1', 'COURSE_GROUP', 'N', False, 120),
 ('구성', [(1400, B('COURSE_GROUP')), (1400, T('COURSE'))], (1400, (B('COURSE_GROUP')+T('COURSE'))/2), 'COURSE_GROUP', 'M', 'COURSE', 'N', False, 120),
 ('과목군 기준', [(1925, B('GRAD_REQ')), (1925, Y2), (R('COURSE_GROUP'), Y2)], (1790, Y2), 'GRAD_REQ', 'M', 'COURSE_GROUP', 'N', False, 156),
 ('영역 기준', [(2045, B('GRAD_REQ')), (2045, T('AREA'))], (2045, Y2), 'GRAD_REQ', 'M', 'AREA', 'N', False, 146),
 ('분류', [(R('COURSE'), Y3), (L('AREA'), Y3)], (1720, Y3), 'COURSE', 'N', 'AREA', '1', False, 120),
 ('수강', [(X1, B('STUDENT')), (X1, T('ENROLLMENT'))], (X1, Y2), 'STUDENT', '1', 'ENROLLMENT', 'N', False, 120),
 ('대상', [(L('COURSE'), Y3), (R('ENROLLMENT'), Y3)], ((L('COURSE')+R('ENROLLMENT'))/2, Y3), 'COURSE', '1', 'ENROLLMENT', 'N', False, 120),
 ('평가', [(R('GRADE_SCALE'), Y3), (L('ENROLLMENT'), Y3)], ((L('ENROLLMENT')+R('GRADE_SCALE'))/2, Y3), 'GRADE_SCALE', '1', 'ENROLLMENT', 'N', False, 120),
]
# 재귀 관계: AREA 아래에 U 자로 (상위 영역 1 : 하위 영역 N)
SELF_Y = 1165
REL.append(('상위', [(X3-80, B('AREA')), (X3-80, SELF_Y), (X3-55, SELF_Y)], None, 'AREA', '1', None, None, False, 110))
REL.append(('상위', [(X3+80, B('AREA')), (X3+80, SELF_Y), (X3+55, SELF_Y)], (X3, SELF_Y), 'AREA', 'N', None, None, False, 110))

# 속성: 엔터티: [(이름, 종류, dx, dy)]  엔터티 중심에서의 위치. 선은 중심 방향으로 그어 서로 엇갈리지 않는다.
# 종류: pk(밑줄) / ppk(약한 엔터티 부분키, 점선 밑줄) / n / d(트리거 계산값, 점선 타원)
A = {
 'SEMESTER_RECORD': [('year', 'ppk', -170, -90), ('term', 'ppk', -120, -165), ('attempted_credits', 'd', 0, -215), ('earned_credits', 'd', 130, -165), ('gpa', 'd', 175, -85)],
 'STUDENT': [('student_id', 'pk', -230, 90), ('name', 'n', -230, 170), ('admission_year', 'n', -160, 250),
             ('grade_level', 'n', 250, 85), ('income_bracket', 'n', 230, 165), ('volunteer_hours', 'n', 170, 250)],
 'USER_ACCOUNT': [('login_id', 'pk', -230, -95), ('password_hash', 'n', -85, -95), ('role', 'n', 55, -95), ('last_login', 'n', 180, -95)],
 'SCHOLARSHIP': [('sch_id', 'pk', -270, -95), ('sch_name', 'n', -135, -95), ('category', 'n', 0, -95), ('min_gpa', 'n', 135, -95), ('min_credits', 'n', 275, -95), ('max_income', 'n', 250, 70)],
 'DEPARTMENT': [('dept_id', 'pk', 225, 110), ('dept_name', 'n', 350, 118), ('campus', 'n', 480, 95)],
 'GRAD_REQ': [('req_id', 'pk', 225, -135), ('from_year', 'n', 255, -81), ('to_year', 'n', 265, -27), ('total_credits', 'n', 265, 27), ('min_gpa', 'n', 255, 81), ('min_design_credits', 'n', 235, 135)],
 'COURSE_GROUP': [('group_code', 'pk', 230, 50), ('group_name', 'n', 200, 125), ('rule_type', 'n', 175, 200)],
 'GRADE_SCALE': [('grade', 'pk', -175, -95), ('grade_point', 'n', -40, -140), ('earns_credit', 'n', -120, 110), ('in_gpa', 'n', 60, 120)],
 'ENROLLMENT': [('enroll_id', 'pk', -130, 105), ('year', 'n', 0, 130), ('term', 'n', 130, 105)],
 'COURSE': [('course_id', 'pk', -190, 105), ('course_name', 'n', -50, 140), ('credits', 'n', 80, 140), ('design_credits', 'n', 235, 100)],
 'AREA': [('area_code', 'pk', 235, -45), ('area_name', 'n', 250, 15), ('sort_order', 'n', 215, 75)],
}
# 속성선이 시작하는 점(엔터티 중심 기준). 없으면 중심 방향. 관계선이 나가는 변을 피할 때 쓴다.
ANCHOR = {'DEPARTMENT': (150, 12), 'AREA': (110, 0)}
RATTR = {'과목군 기준': ('min_credits', (1790, 712)), '영역 기준': ('min_credits', (2215, Y2))}

# ---------------------------------------------------------------- 그리기
shapes, segs = [], []          # shapes: (종류, 이름, cx, cy, w, h) / segs: (x1,y1,x2,y2, a, b)
sv_lines, sv_shapes, sv_text = [], [], []
def esc(s): return s.replace('&', '&amp;').replace('<', '&lt;')
def wof(name): return max(104, 9.4*len(name) + 30)

def box_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx-cx, ty-cy
    s = min((w/2)/abs(dx) if dx else 1e9, (h/2)/abs(dy) if dy else 1e9)
    return cx+dx*s, cy+dy*s
def ell_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx-cx, ty-cy
    s = 1/math.sqrt((dx/(w/2))**2 + (dy/(h/2))**2)
    return cx+dx*s, cy+dy*s
def diamond_edge(cx, cy, w, h, tx, ty):
    dx, dy = tx-cx, ty-cy
    s = 1/((abs(dx)/(w/2)) + (abs(dy)/(h/2)))
    return cx+dx*s, cy+dy*s

def seg(p, q, a, b, cls='ln'):
    segs.append((p[0], p[1], q[0], q[1], a, b))
    sv_lines.append(f'<line class="{cls}" x1="{p[0]:.1f}" y1="{p[1]:.1f}" x2="{q[0]:.1f}" y2="{q[1]:.1f}"/>')

for n, (x, y, w, weak) in E.items():
    shapes.append(('E', n, x, y, w, EH))
    sv_shapes.append(f'<rect class="ent" x="{x-w/2}" y="{y-EH/2}" width="{w}" height="{EH}" rx="4"/>')
    if weak: sv_shapes.append(f'<rect class="ent2" x="{x-w/2+5}" y="{y-EH/2+5}" width="{w-10}" height="{EH-10}" rx="2"/>')
    sv_shapes.append(f'<text class="et" x="{x}" y="{y+6}">{n}</text>')

def card(pt, nxt, c):
    # 엔터티 쪽 끝점 바로 옆(선의 왼쪽/위쪽)에 빨간 차수
    dx, dy = nxt[0]-pt[0], nxt[1]-pt[1]
    if dx == 0:   # 세로선 → 선 오른쪽
        tx, ty = pt[0]+15, pt[1] + (20 if dy > 0 else -10)
    else:         # 가로선 → 선 위
        tx, ty = pt[0] + (16 if dx > 0 else -16), pt[1]-10
    sv_text.append(f'<text class="card" x="{tx:.1f}" y="{ty:.1f}">{c}</text>')

def split_at_diamond(path, d, dw):
    # 다이아몬드가 놓인 구간을 둘로 끊는다 → (앞쪽 꺾은선, 뒤쪽 꺾은선)
    for i in range(len(path)-1):
        (x1, y1), (x2, y2) = path[i], path[i+1]
        if min(x1, x2)-.1 <= d[0] <= max(x1, x2)+.1 and min(y1, y2)-.1 <= d[1] <= max(y1, y2)+.1:
            e1 = diamond_edge(d[0], d[1], dw, DH, x1, y1); e2 = diamond_edge(d[0], d[1], dw, DH, x2, y2)
            return path[:i+1] + [e1], [e2] + path[i+1:]
    raise ValueError(f'diamond not on path {d}')

def diamond(lab, x, y, dw, ident):
    shapes.append(('D', lab, x, y, dw, DH))
    sv_shapes.append(f'<polygon class="rel" points="{x},{y-DH/2} {x+dw/2},{y} {x},{y+DH/2} {x-dw/2},{y}"/>')
    if ident:
        k = 7; sv_shapes.append(f'<polygon class="rel2" points="{x},{y-DH/2+k} {x+dw/2-k*1.8},{y} {x},{y+DH/2-k} {x-dw/2+k*1.8},{y}"/>')
    sv_shapes.append(f'<text class="rt" x="{x}" y="{y+6}">{lab}</text>')

for lab, path, d, ea, ca, eb, cb, ident, dw in REL:
    if eb is None:   # 재귀 관계 한쪽 다리
        if d: diamond(lab, d[0], d[1], dw, ident)
        for p, q in zip(path, path[1:]): seg(p, q, ea, lab)
        card(path[0], path[1], ca)
        continue
    diamond(lab, d[0], d[1], dw, ident)
    a, b = split_at_diamond(path, d, dw)
    for part in (a, b):
        for p, q in zip(part, part[1:]): seg(p, q, ea if part is a else eb, lab)
    card(path[0], path[1], ca); card(path[-1], path[-2], cb)

def attr(owner, name, kind, cx, cy, frm):
    w = wof(name)
    shapes.append(('A', owner+'.'+name, cx, cy, w, AH))
    dash = ' stroke-dasharray="5 4"' if kind == 'd' else ''
    sv_shapes.append(f'<ellipse class="att" cx="{cx:.1f}" cy="{cy:.1f}" rx="{w/2:.1f}" ry="{AH/2}"{dash}/>')
    deco = ''
    if kind in ('pk', 'ppk'):
        tw = 8.1*len(name)
        st = ' stroke-dasharray="4 3"' if kind == 'ppk' else ''
        sv_shapes.append(f'<line class="ul" x1="{cx-tw/2:.1f}" y1="{cy+9:.1f}" x2="{cx+tw/2:.1f}" y2="{cy+9:.1f}"{st}/>')
    sv_shapes.append(f'<text class="at" x="{cx:.1f}" y="{cy+5:.1f}"{deco}>{esc(name)}</text>')
    seg(frm, ell_edge(cx, cy, w, AH, frm[0], frm[1]), owner, owner+'.'+name, 'ln at-ln')

for en, lst in A.items():
    x, y, w, _ = E[en]
    for nm, k, dx, dy in lst:
        cx, cy = x+dx, y+dy
        o = ANCHOR.get(en)
        attr(en, nm, k, cx, cy, (x+o[0], y+o[1]) if o else box_edge(x, y, w, EH, cx, cy))
for lab, (nm, (cx, cy)) in RATTR.items():
    sh = [s for s in shapes if s[0] == 'D' and s[1] == lab][0]
    attr(lab, nm, 'n', cx, cy, diamond_edge(sh[2], sh[3], sh[4], DH, cx, cy))

# ---------------------------------------------------------------- 검사
def inter(p1, p2, p3, p4):
    def o(a, b, c): return (b[0]-a[0])*(c[1]-a[1]) - (b[1]-a[1])*(c[0]-a[0])
    d1, d2, d3, d4 = o(p3, p4, p1), o(p3, p4, p2), o(p1, p2, p3), o(p1, p2, p4)
    return d1*d2 < 0 and d3*d4 < 0
errs = []
for s, t in itertools.combinations(segs, 2):
    if inter((s[0], s[1]), (s[2], s[3]), (t[0], t[1]), (t[2], t[3])): errs.append(f'cross: {s[4]}-{s[5]} x {t[4]}-{t[5]}')
def hits(s, sh, pad=4):
    k, n, cx, cy, w, h = sh
    for i in range(1, 60):
        u = i/60; x = s[0]+(s[2]-s[0])*u; y = s[1]+(s[3]-s[1])*u
        if abs(x-cx) < w/2+pad and abs(y-cy) < h/2+pad: return True
    return False
for s in segs:
    for sh in shapes:
        if sh[1] in (s[4], s[5]): continue
        if hits(s, sh): errs.append(f'line {s[4]}-{s[5]} hits {sh[1]}')
for a, b in itertools.combinations(shapes, 2):
    if a[1] == b[1]: continue
    if abs(a[2]-b[2]) < (a[4]+b[4])/2+10 and abs(a[3]-b[3]) < (a[5]+b[5])/2+6: errs.append(f'overlap {a[1]} / {b[1]}')
# 평행선이 너무 가까이 붙지 않게 (같은 방향 선 간격 18px 미만이면 경고)
for s, t in itertools.combinations([x for x in segs if 'at-' not in x[5] and '.' not in x[5]], 2):
    if s[0] == s[2] and t[0] == t[2] and abs(s[0]-t[0]) < 18 and s[0] != t[0]:
        if max(min(s[1], s[3]), min(t[1], t[3])) < min(max(s[1], s[3]), max(t[1], t[3])): errs.append(f'near-parallel {s[5]} / {t[5]}')
for sh in shapes:
    if sh[2]-sh[4]/2 < 50 or sh[2]+sh[4]/2 > W-50 or sh[3]-sh[5]/2 < 105 or sh[3]+sh[5]/2 > H-60: errs.append(f'out {sh[1]}')
print('\n'.join(errs) or 'OK: 교차 0, 겹침 0', file=sys.stderr)

# ---------------------------------------------------------------- 출력
# 테마: premium(기본, 남색·금색 무채색 계열) / canva(연노랑·살구색 발표 스타일)
THEME = sys.argv[2] if len(sys.argv) > 2 else 'premium'
if THEME == 'canva':
    P = dict(bg='#f2f0ea', ink=INK, ent='#fff1b8', ent_t=INK, ent2=INK, rel='#f9d3c0', att='#efede6', att_s=INK,
             att_t=INK, at_ln='#3a3a3a', card=RED, sub='#555', eyebrow=INK)
else:
    P = dict(bg='#fbfaf7', ink='#1f2a44', ent='#1f2a44', ent_t='#ffffff', ent2='#c9b07a', rel='#ffffff', att='#ffffff',
             att_s='#9aa3b5', att_t='#3d4760', at_ln='#b4bbc9', card='#a8874f', sub='#6b7387', eyebrow='#a8874f')
INK = P['ink']
style = f"""<style>
 text{{font-family:"NanumSquareRound","Malgun Gothic","Apple SD Gothic Neo",sans-serif;text-anchor:middle;fill:{INK}}}
 .ln{{stroke:{INK};stroke-width:1.8;fill:none}}
 .at-ln{{stroke-width:1.1;stroke:{P['at_ln']}}}
 .ul{{stroke:{P['att_t']};stroke-width:1.2}}
 .ent{{fill:{P['ent']};stroke:{INK};stroke-width:2}}
 .ent2{{fill:none;stroke:{P['ent2']};stroke-width:1.3}}
 .rel{{fill:{P['rel']};stroke:{INK};stroke-width:1.8}}
 .rel2{{fill:none;stroke:{INK};stroke-width:1.1}}
 .att{{fill:{P['att']};stroke:{P['att_s']};stroke-width:1.2}}
 .et{{font-size:18px;font-weight:800;letter-spacing:1px;fill:{P['ent_t']}}}
 .rt{{font-size:17px;font-weight:700}}
 .at{{font-size:14.5px;font-weight:400;fill:{P['att_t']}}}
 .card{{font-size:18px;font-weight:800;fill:{P['card']}}}
 .lg{{font-size:15px;text-anchor:start;fill:{P['sub']}}}
 .ttl{{font-size:32px;font-weight:800;text-anchor:start;letter-spacing:.5px}}
 .sub{{font-size:16px;text-anchor:start;fill:{P['sub']}}}
 .eb{{font-size:14px;font-weight:800;text-anchor:start;letter-spacing:3px;fill:{P['eyebrow']}}}
 .tab{{font-size:14px;font-weight:700;text-anchor:end;letter-spacing:2px;fill:{P['sub']}}}
</style>"""
if THEME == 'canva':
    frame = [
     f'<rect x="0" y="0" width="{W}" height="{H}" fill="{P["bg"]}"/>',
     f'<rect x="32" y="30" width="{W-56}" height="{H-52}" rx="22" fill="{INK}"/>',
     f'<rect x="22" y="20" width="{W-56}" height="{H-52}" rx="22" fill="#fff" stroke="{INK}" stroke-width="3"/>',
     f'<path d="M22 42 a22 22 0 0 1 22 -22 H{W-56} a22 22 0 0 1 22 22 V70 H22 Z" fill="#fff1b8" stroke="{INK}" stroke-width="3"/>',
     ''.join(f'<circle cx="{52+i*24}" cy="45" r="7" fill="{INK}"/>' for i in range(3)),
     f'<text class="tab" x="{W-60}" y="51">III. 데이터베이스 설계 · 개념적 설계(ERD)</text>',
     f'<text class="ttl" x="60" y="122">장학·졸업 요건 진단 시스템 E-R 다이어그램</text>',
     f'<text class="sub" x="62" y="153">Chen 표기 · 엔터티 11 · 관계 16 · M:N 관계 3개(구성·과목군 기준·영역 기준)는 논리 설계에서 연결 테이블이 됩니다</text>']
else:
    frame = [
     f'<rect x="0" y="0" width="{W}" height="{H}" fill="{P["bg"]}"/>',
     f'<rect x="24" y="24" width="{W-48}" height="{H-48}" fill="none" stroke="{INK}" stroke-width="1.2"/>',
     f'<rect x="32" y="32" width="{W-64}" height="{H-64}" fill="none" stroke="{P["card"]}" stroke-width="0.8"/>',
     f'<text class="eb" x="64" y="82">CONCEPTUAL DESIGN · ENTITY–RELATIONSHIP DIAGRAM</text>',
     f'<text class="ttl" x="62" y="124">장학·졸업 요건 진단 시스템</text>',
     f'<text class="sub" x="64" y="156">Chen 표기 · 엔터티 11 · 관계 16 · M:N 관계 3개(구성 · 과목군 기준 · 영역 기준)는 논리 설계에서 연결 테이블이 됩니다</text>',
     f'<text class="tab" x="{W-64}" y="82">DATABASE TEAM 3</text>',
     f'<line x1="{W-64-180}" y1="96" x2="{W-64}" y2="96" stroke="{P["card"]}" stroke-width="1.5"/>']
lx, ly = 64, 1262
lt = 'fill:#fff;font-size:11px;font-weight:800;text-anchor:middle' if THEME != 'canva' else 'display:none'
legend = [f'<line x1="{lx}" y1="{ly-38}" x2="{W-64}" y2="{ly-38}" stroke="{P["at_ln"]}" stroke-width="0.8"/>' if THEME != 'canva' else '',
 f'<g transform="translate({lx},{ly})">',
 '<rect class="ent" x="0" y="-15" width="44" height="28" rx="3"/><text class="lg" x="56" y="6">엔터티</text>',
 '<rect class="ent" x="140" y="-15" width="44" height="28" rx="3"/><rect class="ent2" x="144" y="-11" width="36" height="20"/><text class="lg" x="196" y="6">약한 엔터티</text>',
 '<polygon class="rel" points="335,-17 365,0 335,17 305,0"/><text class="lg" x="376" y="6">관계</text>',
 '<polygon class="rel" points="475,-17 505,0 475,17 445,0"/><polygon class="rel2" points="475,-11 496,0 475,11 454,0"/><text class="lg" x="516" y="6">식별 관계</text>',
 '<ellipse class="att" cx="640" cy="0" rx="30" ry="15"/><text class="lg" x="682" y="6">속성</text>',
 '<text class="lg" x="750" y="6" text-decoration="underline">key</text><text class="lg" x="788" y="6">기본키</text>',
 '<text class="lg" x="862" y="6">year</text><line class="ul" x1="862" y1="12" x2="896" y2="12" stroke-dasharray="4 3"/><text class="lg" x="904" y="6">부분키</text>',
 '<ellipse class="att" cx="1012" cy="0" rx="30" ry="15" stroke-dasharray="5 4"/><text class="lg" x="1054" y="6">트리거가 계산하는 값</text>',
 f'<text class="lg" x="1240" y="6" style="fill:{P["card"]};font-weight:800">1 · N · M</text><text class="lg" x="1330" y="6">관계 차수 (대응 수)</text>',
 '</g>']
out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">', style] + frame + sv_lines + sv_shapes + sv_text + legend + ['</svg>']
open(sys.argv[1], 'w').write('\n'.join(out))
