<?php
/**
 * 성적 텍스트·캡처 사진을 OpenAI API 로 읽어, importer.php 가 이해하는 탭 구분 텍스트로 바꾼다.
 * 이 텍스트가 기존 미리보기·저장 흐름(imp_parse → resolve_rows)에 그대로 들어간다.
 * 키와 모델은 .env 의 OPENAI_API_KEY, OPENAI_MODEL.
 */
defined('APP_ROOT') || exit;

const AI_MAX_IMAGES = 5;
const AI_MAX_IMAGE_BYTES = 8 * 1024 * 1024;
const AI_IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

const AI_PROMPT = <<<'TXT'
다음은 대학교 성적표(홍익대 클래스룸 성적 조회 화면 등)의 텍스트 또는 캡처 사진이다.
화면에 보이는 모든 수강 과목을 한 줄씩 빠짐없이 추출하라. 규칙:
- year: 수강 년도(예: 2024). "2024학년도 1학기" 같은 제목 줄이 있으면 그 아래 과목들에 적용한다.
- term: 1=1학기, 2=2학기, 3=여름(하계)학기, 4=겨울(동계)학기.
- course_id: 학수번호가 보이면 그대로, 없으면 빈 문자열.
- course_name: 과목명. 보이는 그대로 (영문 과목명 칸은 쓰지 않는다).
- area: 이수구분(전필, 전선, 교필, 일교1 등)이 보이면 그대로, 없으면 빈 문자열.
- credits: 학점 (숫자).
- grade: 성적 등급 그대로 (A+, A0, B+, ..., F, P, NP). 성적이 아직 없는 과목은 제외한다.
합계·평균·신청학점 같은 요약 줄은 과목이 아니므로 제외한다. 보이지 않는 값은 지어내지 말라.
재수강 표시가 있어도 줄은 모두 포함한다.
TXT;

function ai_available()
{
    return env('OPENAI_API_KEY') !== null;
}

/** 업로드된 사진 파일들($_FILES['images'])을 [data URL, ...] 로 바꾼다. 문제가 있으면 InvalidArgumentException */
function ai_collect_images()
{
    $out = [];
    $f = $_FILES['images'] ?? null;
    if (!$f || !is_array($f['name'])) {
        return $out;
    }
    $fi = new finfo(FILEINFO_MIME_TYPE);
    foreach ($f['name'] as $i => $name) {
        $err = $f['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException("'{$name}' 파일이 서버 업로드 한도를 넘습니다. 더 작게 캡처해 주세요.");
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$i])) {
            throw new InvalidArgumentException("'{$name}' 파일을 올리지 못했습니다.");
        }
        if ($f['size'][$i] > AI_MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException("'{$name}' 파일이 8MB 를 넘습니다.");
        }
        $mime = $fi->file($f['tmp_name'][$i]);
        if (!in_array($mime, AI_IMAGE_TYPES, true)) {
            throw new InvalidArgumentException("'{$name}' 은(는) 사진(PNG, JPG, WEBP)이 아닙니다.");
        }
        $out[] = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($f['tmp_name'][$i]));
    }
    if (count($out) > AI_MAX_IMAGES) {
        throw new InvalidArgumentException('사진은 한 번에 ' . AI_MAX_IMAGES . '장까지 올릴 수 있습니다.');
    }
    return $out;
}

/** OpenAI 호출. 반환: 과목 배열. 실패하면 RuntimeException (메시지는 화면에 그대로 보여도 되는 문장) */
function ai_extract($text, array $images)
{
    $key = env('OPENAI_API_KEY');
    if ($key === null) {
        throw new RuntimeException('.env 에 OPENAI_API_KEY 가 없습니다. 서버의 .env 파일에 API 키를 넣어 주세요.');
    }
    $content = [['type' => 'text', 'text' => AI_PROMPT . (trim($text) !== '' ? "\n\n[성적표 텍스트]\n" . $text : '')]];
    foreach ($images as $url) {
        $content[] = ['type' => 'image_url', 'image_url' => ['url' => $url]];
    }
    $schema = [
        'type' => 'object', 'additionalProperties' => false, 'required' => ['rows'],
        'properties' => ['rows' => ['type' => 'array', 'items' => [
            'type' => 'object', 'additionalProperties' => false,
            'required' => ['year', 'term', 'course_id', 'course_name', 'area', 'credits', 'grade'],
            'properties' => [
                'year' => ['type' => 'integer'], 'term' => ['type' => 'integer'],
                'course_id' => ['type' => 'string'], 'course_name' => ['type' => 'string'],
                'area' => ['type' => 'string'], 'credits' => ['type' => 'number'], 'grade' => ['type' => 'string'],
            ],
        ]]],
    ];
    $body = json_encode([
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'messages' => [['role' => 'user', 'content' => $content]],
        'response_format' => ['type' => 'json_schema',
            'json_schema' => ['name' => 'transcript', 'strict' => true, 'schema' => $schema]],
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init(rtrim(env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/') . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        error_log('[hgc] openai curl: ' . $cerr);
        throw new RuntimeException('OpenAI 서버에 연결하지 못했습니다. 잠시 뒤 다시 시도해 주세요.');
    }
    $j = json_decode($resp, true);
    if ($code !== 200 || !is_array($j)) {
        $msg = $j['error']['message'] ?? ('HTTP ' . $code);
        error_log('[hgc] openai ' . $code . ': ' . $msg);
        if ($code === 401) {
            throw new RuntimeException('OpenAI API 키가 올바르지 않습니다. .env 의 OPENAI_API_KEY 를 확인해 주세요.');
        }
        if ($code === 429) {
            throw new RuntimeException('OpenAI 사용 한도를 넘었거나 요청이 몰렸습니다. 잠시 뒤 다시 시도해 주세요.');
        }
        throw new RuntimeException('OpenAI 가 요청을 처리하지 못했습니다: ' . mb_substr($msg, 0, 200));
    }
    $msg = $j['choices'][0]['message'] ?? [];
    if (!empty($msg['refusal'])) {
        throw new RuntimeException('AI 가 이 내용을 읽기를 거부했습니다.');
    }
    $data = json_decode($msg['content'] ?? '', true);
    if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
        throw new RuntimeException('AI 응답을 해석하지 못했습니다. 다시 시도해 주세요.');
    }
    return $data['rows'];
}

/** AI 가 준 과목 배열 → importer.php 가 읽는 탭 구분 텍스트 */
function ai_rows_to_text(array $rows)
{
    $term_word = [1 => '1학기', 2 => '2학기', 3 => '여름학기', 4 => '겨울학기'];
    $clean = function ($s) { return trim(preg_replace('/[\t\r\n]+/u', ' ', (string)$s)); };
    $lines = ["년도\t학기\t학수번호\t과목명\t이수구분\t학점\t성적"];
    foreach ($rows as $r) {
        $t = $term_word[(int)($r['term'] ?? 0)] ?? '';
        $lines[] = implode("\t", [(int)($r['year'] ?? 0) ?: '', $t, $clean($r['course_id'] ?? ''),
            $clean($r['course_name'] ?? ''), $clean($r['area'] ?? ''), $clean($r['credits'] ?? ''), $clean($r['grade'] ?? '')]);
    }
    return implode("\n", $lines);
}
