# ERD · 관계 스키마 그림

발표 자료 스타일(노란 엔터티, 살구색 관계 마름모, 회색 속성 타원, 빨간 관계 차수)로 그린 그림입니다.

| 파일 | 내용 |
|---|---|
| `erd.svg` / `erd.png` | 개념적 설계 E-R 다이어그램 (Chen 표기). 엔터티 11개, 관계 16개. M:N 관계(구성·과목군 기준·영역 기준)는 논리 설계에서 COURSE_GROUP_MEMBER·GRAD_REQ_GROUP·GRAD_REQ_AREA 테이블이 됩니다. |
| `relation_schema.svg` / `relation_schema.png` | 물리적 설계 관계 스키마. 테이블 14개의 칼럼·타입·PK·FK·NOT NULL 을 Oracle 사전(user_tab_columns 등)에서 그대로 읽어 그렸습니다. |

다시 그리기 (`tools/diagrams/`):

```bash
python3 tools/diagrams/erd.py docs/diagrams/erd.svg          # "OK: 교차 0, 겹침 0" 이 나와야 함
ORA_USER=... ORA_PASS=... ORA_DSN=호스트:1521/서비스 python3 tools/diagrams/schema.py docs/diagrams/relation_schema.svg
node tools/diagrams/render.js docs/diagrams/erd.svg docs/diagrams/erd.png 2
```

`erd.py`는 좌표를 직접 정하고, 그린 뒤 모든 선 쌍의 교차·선이 다른 도형을 지나는지·도형끼리 겹치는지를 검사합니다. 배치를 고칠 때 이 검사가 OK 인지 확인하세요.
