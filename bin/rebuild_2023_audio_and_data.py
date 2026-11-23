import os
import sys
import re
import json
import time
import sqlite3
import subprocess
import urllib.request
import urllib.parse

WORKSPACE = "E:/ai"
AUDIO_ROOT = os.path.join(WORKSPACE, "AUDIO")
DATA_DIR = os.path.join(WORKSPACE, "data")
CACHE_WORDS_DIR = os.path.join(DATA_DIR, "cache_2023_words")
os.makedirs(CACHE_WORDS_DIR, exist_ok=True)

WORD_TO_NUM = {
    'one': 1, 'two': 2, 'three': 3, 'four': 4, 'five': 5, 'six': 6,
    'seven': 7, 'eight': 8, 'nine': 9, 'ten': 10,
    'eleven': 11, 'twelve': 12, 'thirteen': 13, 'fourteen': 14, 'fifteen': 15,
    'sixteen': 16, 'seventeen': 17, 'eighteen': 18, 'nineteen': 19, 'twenty': 20,
    'twenty-one': 21, 'twenty-two': 22, 'twenty-three': 23, 'twenty-four': 24, 'twenty-five': 25,
    'twenty-six': 26, 'twenty-seven': 27, 'twenty-eight': 28, 'twenty-nine': 29, 'thirty': 30, 'thirty-one': 31,
    'twenty one': 21, 'twenty two': 22, 'twenty three': 23, 'twenty four': 24, 'twenty five': 25,
    'twenty six': 26, 'twenty seven': 27, 'twenty eight': 28, 'twenty nine': 29, 'thirty one': 31
}

TRANSLATIONS_CACHE = {}
for cache_src in ["ets_2023_lessons.json", "ets_2023_lessons_clean.json"]:
    p = os.path.join(DATA_DIR, cache_src)
    if os.path.exists(p):
        try:
            with open(p, "r", encoding="utf-8") as f:
                old_lessons = json.load(f)
                for l in old_lessons:
                    for s in l.get("sentences", []):
                        t = s.get("text", "").strip()
                        v = s.get("vi_translation", "").strip()
                        if t and v:
                            TRANSLATIONS_CACHE[t.lower()] = v
        except Exception:
            pass

def translate_to_vietnamese(text):
    cleaned = text.strip()
    if not cleaned:
        return ""
    if cleaned.lower() in TRANSLATIONS_CACHE:
        return TRANSLATIONS_CACHE[cleaned.lower()]
    try:
        url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=vi&dt=t&q=' + urllib.parse.quote(cleaned)
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(req, timeout=4) as response:
            data = json.loads(response.read().decode('utf-8'))
            trans = ''.join([p[0] for p in data[0] if p[0]]).strip()
            TRANSLATIONS_CACHE[cleaned.lower()] = trans
            return trans
    except Exception:
        return ""

def clean_sentence_text(text):
    while True:
        cleaned = re.sub(r'^(?:(?:\(?[A-D]\)?[\.\:\,\-\)]|\([A-D]\))\s*)+', '', text, flags=re.I)
        cleaned = re.sub(r'^(?:[B-D]\b\s*)+', '', cleaned)
        cleaned = re.sub(r'^(?:A\s*[\.\:\,\-]\s*)+', '', cleaned, flags=re.I)
        cleaned = re.sub(r'^(?:Number\s+)?\d+[.,;:]?\s*', '', cleaned, flags=re.I)
        cleaned = re.sub(r'^Look at the picture marked [Nn]umber\s+\w+\s+in your test book\.?\s*', '', cleaned, flags=re.I)
        if cleaned == text:
            break
        text = cleaned

    text = re.sub(r'\b(?:Go\s+on\s+to\s+the\s+next\s+page\.?)\s*$', '', text, flags=re.I)
    text = re.sub(r'\s+[A-D]\.\s+.*$', '', text)
    text = re.sub(r'\s+[A-D][\.\:\,\-]?\s*$', '', text)
    text = re.sub(r'\s+', ' ', text)
    text = re.sub(r'\s+([.,!?:;])', r'\1', text)
    text = re.sub(r'\(\s+', '(', text)
    text = re.sub(r'\s+\)', ')', text)
    text = re.sub(r'\s+-\s+', '-', text)
    text = re.sub(r'(\d+)\s+%', r'\1%', text)
    return text.strip()

def cut_clip(src, dst, start, end):
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    duration = max(0.4, end - start)
    cmd = [
        "ffmpeg", "-y",
        "-ss", f"{max(0, start):.2f}",
        "-t", f"{duration:.2f}",
        "-i", src,
        "-c", "copy",
        dst
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

def parse_num(w_str):
    c = re.sub(r'[^a-zA-Z0-9 -]', '', w_str).lower().strip()
    if c.isdigit():
        return int(c)
    if c in WORD_TO_NUM:
        return WORD_TO_NUM[c]
    return None

def ensure_part_mp3(test_num, part_num):
    test_str = f"Test {test_num:02d}"
    audio_test_dir = os.path.join(AUDIO_ROOT, f"2023-{test_str}")
    os.makedirs(audio_test_dir, exist_ok=True)
    target_mp3 = os.path.join(audio_test_dir, f"Part {part_num}.mp3")
    if os.path.exists(target_mp3):
        return target_mp3

    src_raw = os.path.join(WORKSPACE, "2023", f"{test_str}.mp3")
    cache_seg = os.path.join(DATA_DIR, "cache_2023", f"{test_str.replace(' ', '_')}.json")
    if not os.path.exists(src_raw) or not os.path.exists(cache_seg):
        return None
    with open(cache_seg, "r", encoding="utf-8") as f:
        segs = json.load(f)
    p1_start, p2_start, p3_start = 30.0, 260.0, 804.0
    for s in segs:
        txt = s['text']
        if re.search(r'\bPart (1|One)\b', txt, re.I) and p1_start == 30.0:
            p1_start = s['start']
        elif re.search(r'\bPart (2|Two)\b', txt, re.I) and p2_start == 260.0:
            p2_start = s['start']
        elif re.search(r'\bPart (3|Three)\b', txt, re.I) and p3_start == 804.0:
            p3_start = s['start']

    if part_num == 1:
        st, dur = p1_start, p2_start - p1_start
    else:
        st, dur = p2_start, p3_start - p2_start

    cut_clip(src_raw, target_mp3, st, st + dur)
    return target_mp3

def clean_choice_slice(w_slice, next_start_time, is_option_d=False, marker_token=None):
    if not w_slice:
        return [], 0, 0
    marker_end = marker_token['end'] if marker_token else w_slice[0]['end']

    ci = 0
    while ci < len(w_slice):
        w_txt = w_slice[ci]['word'].strip()
        cw = re.sub(r'[^a-zA-Z]', '', w_txt).upper()
        if cw in ['A', 'B', 'C', 'D'] and (ci + 1 < len(w_slice)):
            if '.' in w_txt or re.sub(r'[^a-zA-Z]', '', w_slice[ci+1]['word']).upper() in ['A', 'B', 'C', 'D']:
                marker_end = max(marker_end, w_slice[ci]['end'])
                ci += 1
                continue
        break

    content = w_slice[ci:]

    clean_content = []
    for idx, w in enumerate(content):
        w_txt = w['word'].strip()
        cw = re.sub(r'[^a-zA-Z]', '', w_txt).upper()
        if idx > 1 and cw in ['A', 'B', 'C', 'D'] and ('.' in w_txt or ':' in w_txt):
            break
        clean_content.append(w)
    content = clean_content

    if is_option_d and content:
        cutoff = len(content)
        for i in range(len(content)):
            sub = ' '.join(re.sub(r'[^a-zA-Z]', '', w['word']).lower() for w in content[i:i+6])
            if sub.startswith(('go on to', 'go on', 'next page')):
                cutoff = i
                break
        content = content[:cutoff]

    if not content:
        return [], 0, 0

    st = max(marker_end + 0.05, content[0]['start'] - 0.03)
    if is_option_d:
        en = content[-1]['end'] + 0.15
    else:
        en = min(content[-1]['end'] + 0.15, next_start_time - 0.08)

    en = max(st + 0.5, en)
    return content, round(st, 2), round(en, 2)

def process_part1(test_num, p1_words, p1_audio_path, audio_test_dir, test_label):
    q_markers = []
    for i, w in enumerate(p1_words):
        clean = re.sub(r'[^a-zA-Z0-9]', '', w['word']).lower()
        if clean == 'number' and i + 1 < len(p1_words):
            next_num = parse_num(p1_words[i+1]['word'])
            if next_num is not None and 1 <= next_num <= 6:
                if not any(qm[0] == next_num for qm in q_markers):
                    q_markers.append((next_num, i, p1_words[i]['start']))

    q_markers.append((7, len(p1_words), p1_words[-1]['end']))
    
    sentences = []
    for k in range(len(q_markers) - 1):
        q_num, start_idx, _ = q_markers[k]
        _, end_idx, _ = q_markers[k+1]
        slice_w = p1_words[start_idx:end_idx]

        letter_indices = {}
        for i, w in enumerate(slice_w):
            cw = re.sub(r'[^a-zA-Z]', '', w['word']).upper()
            if cw == 'A' and 'A' not in letter_indices:
                letter_indices['A'] = i
            elif cw == 'B' and 'A' in letter_indices and 'B' not in letter_indices:
                letter_indices['B'] = i
            elif cw == 'C' and 'B' in letter_indices and 'C' not in letter_indices:
                letter_indices['C'] = i
            elif cw == 'D' and 'C' in letter_indices and 'D' not in letter_indices:
                letter_indices['D'] = i

        if len(letter_indices) != 4:
            continue

        idx_a = letter_indices['A']
        idx_b = letter_indices['B']
        idx_c = letter_indices['C']
        idx_d = letter_indices['D']

        raw_opts = [
            ('A', slice_w[idx_a+1:idx_b], slice_w[idx_b]['start'], False, slice_w[idx_a]),
            ('B', slice_w[idx_b+1:idx_c], slice_w[idx_c]['start'], False, slice_w[idx_b]),
            ('C', slice_w[idx_c+1:idx_d], slice_w[idx_d]['start'], False, slice_w[idx_c]),
            ('D', slice_w[idx_d+1:], slice_w[-1]['end'] + 0.1, True, slice_w[idx_d])
        ]

        for opt_letter, w_slice, next_time, is_d, marker_tok in raw_opts:
            content, st, en = clean_choice_slice(w_slice, next_time, is_option_d=is_d, marker_token=marker_tok)
            if not content:
                continue

            raw_txt = ' '.join(w['word'] for w in content)
            clean_txt = clean_sentence_text(raw_txt)
            if not clean_txt:
                continue

            clip_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
            clip_path = os.path.join(audio_test_dir, clip_name)
            cut_clip(p1_audio_path, clip_path, max(0, st), en)

            vi = translate_to_vietnamese(clean_txt)
            sentences.append({
                'label': f"Mô tả {opt_letter} (Tranh {q_num})",
                'text': clean_txt,
                'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_name}",
                'word_count': len(clean_txt.split()),
                'vi_translation': vi,
                'index': len(sentences) + 1
            })

    return sentences

def find_q_markers_part2(words):
    markers = []
    curr_q = 7
    for i, w in enumerate(words):
        clean = re.sub(r'[^a-zA-Z0-9]', '', w['word']).lower()
        if clean == 'number' and i + 1 < len(words):
            w1 = re.sub(r'[^a-zA-Z0-9]', '', words[i+1]['word']).lower()
            w2 = re.sub(r'[^a-zA-Z0-9]', '', words[i+2]['word']).lower() if i + 2 < len(words) else ''
            two_w = f'{w1} {w2}'.strip()
            num = parse_num(two_w) or parse_num(w1)
            if num and 7 <= num <= 31 and num >= curr_q:
                markers.append((num, i, words[i]['start']))
                curr_q = num + 1
        elif curr_q <= 31:
            w1 = re.sub(r'[^a-zA-Z0-9]', '', w['word']).lower()
            w2 = re.sub(r'[^a-zA-Z0-9]', '', words[i+1]['word']).lower() if i + 1 < len(words) else ''
            two_w = f'{w1} {w2}'.strip()
            num = parse_num(two_w) or parse_num(w1)
            if num == curr_q:
                prev_w = words[i-1] if i > 0 else None
                pause = (w['start'] - prev_w['end']) if prev_w else 10
                if pause > 1.8:
                    markers.append((num, i, w['start']))
                    curr_q = num + 1

    final_markers = []
    for k in range(len(markers)):
        final_markers.append(markers[k])
        if k + 1 < len(markers):
            diff = markers[k+1][0] - markers[k][0]
            if diff == 2:
                missing_num = markers[k][0] + 1
                sl = words[markers[k][1] + 5 : markers[k+1][1] - 3]
                max_p, max_idx = 0, None
                for j in range(1, len(sl)):
                    p = sl[j]['start'] - sl[j-1]['end']
                    if p > max_p:
                        max_p = p
                        max_idx = markers[k][1] + 5 + j
                if max_p > 3.0:
                    final_markers.append((missing_num, max_idx, words[max_idx]['start']))

    final_markers.sort(key=lambda x: x[0])
    return final_markers

def split_part2_slice(slice_w):
    q_start_sub = 0
    for si in range(min(5, len(slice_w))):
        if re.search(r'Number|\b\d+\b', slice_w[si]['word'], re.I) or parse_num(slice_w[si]['word']):
            q_start_sub = si + 1

    cand_c = [i for i in range(len(slice_w)-1, q_start_sub+2, -1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['C', 'SEE', 'SEA']]
    cand_b = [i for i in range(len(slice_w)-1, q_start_sub+1, -1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['B', 'BE', 'BEE']]
    cand_a = [i for i in range(q_start_sub, len(slice_w)-1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['A', 'HEY', 'EH', 'AY', 'HAY', 'EI']]

    # Case 1: Standard A, B, C found
    for c in cand_c:
        for b in [x for x in cand_b if x < c]:
            for a in [x for x in cand_a if q_start_sub <= x < b]:
                q_w = slice_w[q_start_sub:a]
                a_w = slice_w[a+1:b]
                b_w = slice_w[b+1:c]
                c_w = slice_w[c+1:]

                a_content, a_st, a_en = clean_choice_slice(a_w, slice_w[b]['start'], is_option_d=False, marker_token=slice_w[a])
                b_content, b_st, b_en = clean_choice_slice(b_w, slice_w[c]['start'], is_option_d=False, marker_token=slice_w[b])
                c_content, c_st, c_en = clean_choice_slice(c_w, slice_w[-1]['end'] + 0.2, is_option_d=True, marker_token=slice_w[c])

                if len(q_w) >= 2 and a_content and b_content and c_content:
                    num_end = slice_w[q_start_sub-1]['end'] if q_start_sub > 0 else q_w[0]['start']
                    q_st = max(num_end + 0.05, q_w[0]['start'] - 0.03)
                    q_en = max(q_st + 0.5, min(q_w[-1]['end'] + 0.15, slice_w[a]['start'] - 0.08))
                    return {
                        'q_w': q_w, 'q_st': round(q_st, 2), 'q_en': round(q_en, 2),
                        'opts': [
                            ('A', a_content, a_st, a_en),
                            ('B', b_content, b_st, b_en),
                            ('C', c_content, c_st, c_en)
                        ]
                    }

    # Case 2: Missing A label but B and C exist
    if cand_b and cand_c:
        b = cand_b[0]
        c_cands = [x for x in cand_c if x > b]
        if c_cands:
            c = c_cands[0]
            q_end = None
            for idx in range(b - 1, q_start_sub + 1, -1):
                if '?' in slice_w[idx]['word']:
                    q_end = idx + 1
                    break
            if not q_end:
                pauses = [(idx, slice_w[idx]['start'] - slice_w[idx-1]['end']) for idx in range(q_start_sub + 2, b)]
                if pauses:
                    pauses.sort(key=lambda x: -x[1])
                    q_end = pauses[0][0]
            if q_end and q_start_sub < q_end < b:
                q_w = slice_w[q_start_sub:q_end]
                a_w = slice_w[q_end:b]
                b_w = slice_w[b+1:c]
                c_w = slice_w[c+1:]

                a_content, a_st, a_en = clean_choice_slice(a_w, slice_w[b]['start'], is_option_d=False, marker_token=None)
                b_content, b_st, b_en = clean_choice_slice(b_w, slice_w[c]['start'], is_option_d=False, marker_token=slice_w[b])
                c_content, c_st, c_en = clean_choice_slice(c_w, slice_w[-1]['end'] + 0.2, is_option_d=True, marker_token=slice_w[c])

                if len(q_w) >= 2 and a_content and b_content and c_content:
                    num_end = slice_w[q_start_sub-1]['end'] if q_start_sub > 0 else q_w[0]['start']
                    q_st = max(num_end + 0.05, q_w[0]['start'] - 0.03)
                    q_en = max(q_st + 0.5, min(q_w[-1]['end'] + 0.15, a_w[0]['start'] - 0.08))
                    return {
                        'q_w': q_w, 'q_st': round(q_st, 2), 'q_en': round(q_en, 2),
                        'opts': [
                            ('A', a_content, a_st, a_en),
                            ('B', b_content, b_st, b_en),
                            ('C', c_content, c_st, c_en)
                        ]
                    }

    # Case 3: Missing B label but A and C exist
    if cand_a and cand_c:
        a = cand_a[0]
        c_cands = [x for x in cand_c if x > a]
        if c_cands:
            c = c_cands[0]
            q_w = slice_w[q_start_sub:a]
            a_w = slice_w[a+1:c]
            c_w = slice_w[c+1:]

            a_content, a_st, a_en = clean_choice_slice(a_w, slice_w[c]['start'], is_option_d=False, marker_token=slice_w[a])
            c_content, c_st, c_en = clean_choice_slice(c_w, slice_w[-1]['end'] + 0.2, is_option_d=True, marker_token=slice_w[c])

            if len(q_w) >= 2 and a_content and c_content:
                num_end = slice_w[q_start_sub-1]['end'] if q_start_sub > 0 else q_w[0]['start']
                q_st = max(num_end + 0.05, q_w[0]['start'] - 0.03)
                q_en = max(q_st + 0.5, min(q_w[-1]['end'] + 0.15, slice_w[a]['start'] - 0.08))
                return {
                    'q_w': q_w, 'q_st': round(q_st, 2), 'q_en': round(q_en, 2),
                    'opts': [
                        ('A', a_content, a_st, a_en),
                        ('B', c_content, c_st, c_en)
                    ]
                }
    return None

def process_part2(test_num, p2_words, p2_audio_path, audio_test_dir, test_label):
    q_markers = find_q_markers_part2(p2_words)
    q_markers.append((32, len(p2_words), p2_words[-1]['end']))

    sentences = []
    for k in range(len(q_markers) - 1):
        q_num, start_idx, _ = q_markers[k]
        _, end_idx, _ = q_markers[k+1]
        slice_w = p2_words[start_idx:end_idx]

        split = split_part2_slice(slice_w)
        if not split:
            print(f"  [WARN] Part 2 Test {test_num:02d} Q{q_num} split failed")
            continue

        raw_q = ' '.join(w['word'] for w in split['q_w'])
        clean_q = clean_sentence_text(raw_q)
        if clean_q:
            clip_q_name = f"23-T{test_num:02d}-{q_num:02d}_Q.mp3"
            clip_q_path = os.path.join(audio_test_dir, clip_q_name)
            cut_clip(p2_audio_path, clip_q_path, max(0, split['q_st']), split['q_en'])

            sentences.append({
                'label': f"Câu hỏi {q_num}",
                'text': clean_q,
                'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_q_name}",
                'word_count': len(clean_q.split()),
                'vi_translation': translate_to_vietnamese(clean_q),
                'index': len(sentences) + 1
            })

        for opt_letter, w_sub, st, en in split['opts']:
            raw_opt = ' '.join(w['word'] for w in w_sub)
            clean_opt = clean_sentence_text(raw_opt)
            if clean_opt:
                clip_opt_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
                clip_opt_path = os.path.join(audio_test_dir, clip_opt_name)
                cut_clip(p2_audio_path, clip_opt_path, max(0, st), en)

                sentences.append({
                    'label': f"Đáp án {opt_letter} (Câu {q_num})",
                    'text': clean_opt,
                    'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_opt_name}",
                    'word_count': len(clean_opt.split()),
                    'vi_translation': translate_to_vietnamese(clean_opt),
                    'index': len(sentences) + 1
                })

    return sentences

def sql_escape(val):
    if val is None:
        return "NULL"
    return "'" + str(val).replace("\\", "\\\\").replace("'", "''") + "'"

def update_databases(all_2023_lessons):
    print("\n=== UPDATING DATABASES (SQLITE & MYSQL) ===", flush=True)

    # 1. Update SQLite
    sqlite_path = os.path.join(DATA_DIR, "dictation.sqlite")
    if os.path.exists(sqlite_path):
        conn = sqlite3.connect(sqlite_path)
        cur = conn.cursor()
        cur.execute("UPDATE categories SET name = '2026', slug = 'series-2026', description = 'Bộ luyện nghe Tiếng Anh Series 2026 Listening Part 1 & Part 2 giọng chuẩn bản xứ' WHERE id = 1")
        cur.execute("INSERT OR REPLACE INTO categories (id, name, slug, description) VALUES (2, '2023', 'series-2023', 'Bộ luyện nghe Tiếng Anh Series 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ')")
        cur.execute("DELETE FROM lessons WHERE category_id = 2")
        for l in all_2023_lessons:
            cur.execute("""
                INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, CURRENT_TIMESTAMP)
            """, (
                l['id'], l['category_id'], l['title'], l['slug'], l['level'],
                l['description'], l['content'], json.dumps(l['sentences'], ensure_ascii=False),
                l['audio_source'], l['audio_url'], l['total_words']
            ))
        conn.commit()
        conn.close()
        print(f"  [SQLite] Updated dictation.sqlite with {len(all_2023_lessons)} lessons.")

    # 2. Write data/ets_2023.sql
    ets_sql_path = os.path.join(DATA_DIR, "ets_2023.sql")
    with open(ets_sql_path, "w", encoding="utf-8") as f:
        f.write("-- DictaFlow - Series 2023 Lessons Schema & Seed\n")
        f.write("INSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'series-2023', 'Bộ luyện nghe Tiếng Anh Series 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n\n")
        for l in all_2023_lessons:
            sentences_json = json.dumps(l['sentences'], ensure_ascii=False)
            f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                    f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                    f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(sentences_json)}, "
                    f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                    f"ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
    print(f"  [MySQL] Generated {ets_sql_path}")

    # 3. Regenerate data/mysql_schema.sql
    schema_sql_path = os.path.join(DATA_DIR, "mysql_schema.sql")
    if os.path.exists(sqlite_path):
        conn = sqlite3.connect(sqlite_path)
        conn.row_factory = sqlite3.Row
        cur = conn.cursor()
        cats = cur.execute("SELECT * FROM categories ORDER BY id").fetchall()
        lessons = cur.execute("SELECT * FROM lessons ORDER BY id").fetchall()
        conn.close()

        with open(schema_sql_path, "w", encoding="utf-8") as f:
            f.write("-- =====================================================\n")
            f.write("-- DICTAFLOW - FULL PRODUCTION MYSQL SCHEMA & SEED\n")
            f.write("-- Generated for Dedicated MySQL Engine\n")
            f.write("-- =====================================================\n\n")
            f.write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n")
            f.write("""CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    level VARCHAR(20) DEFAULT 'B1',
    description TEXT,
    content MEDIUMTEXT,
    sentences MEDIUMTEXT,
    audio_source VARCHAR(50) DEFAULT 'tts',
    audio_url VARCHAR(500),
    total_words INT DEFAULT 0,
    views_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

""")
            for c in cats:
                f.write(f"INSERT INTO categories (id, name, slug, description) VALUES ({c['id']}, {sql_escape(c['name'])}, {sql_escape(c['slug'])}, {sql_escape(c['description'])}) ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description);\n")
            f.write("\n")
            for l in lessons:
                f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                        f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                        f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(l['sentences'])}, "
                        f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                        f"ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
            f.write("\nSET FOREIGN_KEY_CHECKS = 1;\n")
        print(f"  [MySQL] Regenerated {schema_sql_path} with {len(lessons)} total lessons.")

def main():
    print("=== REBUILDING 2023 AUDIO & LESSONS (EXACT SENTENCE CLIPS - NO A/B/C/D) ===", flush=True)
    t0 = time.time()

    all_lessons = []
    lesson_id_base = 100

    for test_num in range(1, 11):
        test_str = f"Test {test_num:02d}"
        test_label = f"2023-{test_str}"
        audio_test_dir = os.path.join(AUDIO_ROOT, test_label)
        os.makedirs(audio_test_dir, exist_ok=True)

        p1_src = ensure_part_mp3(test_num, 1)
        p2_src = ensure_part_mp3(test_num, 2)

        print(f"\nProcessing {test_label}...", flush=True)

        # Part 1
        p1_cache = os.path.join(CACHE_WORDS_DIR, f"Test_{test_num:02d}_p1.json")
        with open(p1_cache, "r", encoding="utf-8") as f:
            p1_words = json.load(f)
        p1_sentences = process_part1(test_num, p1_words, p1_src, audio_test_dir, test_label)
        print(f"  Part 1 sentences: {len(p1_sentences)}/24")

        # Part 2
        p2_cache = os.path.join(CACHE_WORDS_DIR, f"Test_{test_num:02d}_p2.json")
        with open(p2_cache, "r", encoding="utf-8") as f:
            p2_words = json.load(f)
        p2_sentences = process_part2(test_num, p2_words, p2_src, audio_test_dir, test_label)
        print(f"  Part 2 sentences: {len(p2_sentences)}")

        # Create Lesson objects
        lesson_id_base += 1
        p1_total_words = sum(s['word_count'] for s in p1_sentences)
        p1_content = '\n'.join(f"{s['label']}: {s['text']} ({s['vi_translation']})" for s in p1_sentences)
        p1_lesson = {
            'id': lesson_id_base,
            'category_id': 2,
            'title': f"2023 - {test_str} - Part 1: Mô Tả Tranh (Câu 01 - 06)",
            'slug': f"2023-test-{test_num:02d}-part-1",
            'level': "A2",
            'description': f"Luyện chép 6 bức tranh đề 2023 {test_str}. Giọng phát âm chuẩn bản xứ có phụ đề và bản dịch song ngữ.",
            'content': p1_content,
            'sentences': p1_sentences,
            'audio_source': 'audio_file',
            'audio_url': p1_sentences[0]['audio_url'] if p1_sentences else "",
            'total_words': p1_total_words
        }
        all_lessons.append(p1_lesson)

        lesson_id_base += 1
        p2_total_words = sum(s['word_count'] for s in p2_sentences)
        p2_content = '\n'.join(f"{s['label']}: {s['text']} ({s['vi_translation']})" for s in p2_sentences)
        p2_lesson = {
            'id': lesson_id_base,
            'category_id': 2,
            'title': f"2023 - {test_str} - Part 2: Hỏi & Đáp (Câu 07 - 31)",
            'slug': f"2023-test-{test_num:02d}-part-2",
            'level': "B1",
            'description': f"Trọn bộ Part 2 đề 2023 {test_str} (Câu 07 đến 31). Luyện nghe phản xạ hỏi đáp trực diện và gián tiếp có bản dịch.",
            'content': p2_content,
            'sentences': p2_sentences,
            'audio_source': 'audio_file',
            'audio_url': p2_sentences[0]['audio_url'] if p2_sentences else "",
            'total_words': p2_total_words
        }
        all_lessons.append(p2_lesson)

        # Xóa file Part 1.mp3 và Part 2.mp3 trung gian để không phình repo
        if len(p1_sentences) == 24 and os.path.exists(p1_src):
            try: os.remove(p1_src)
            except: pass
        if len(p2_sentences) >= 90 and os.path.exists(p2_src):
            try: os.remove(p2_src)
            except: pass

    # Save to json and update databases
    with open(os.path.join(DATA_DIR, "ets_2023_lessons_clean.json"), "w", encoding="utf-8") as f:
        json.dump(all_lessons, f, indent=2, ensure_ascii=False)

    update_databases(all_lessons)
    print(f"\nALL 10 TESTS PROCESSED SUCCESSFULLY in {time.time()-t0:.2f}s!")

if __name__ == "__main__":
    main()
