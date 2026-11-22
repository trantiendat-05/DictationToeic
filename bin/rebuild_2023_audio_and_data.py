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

def clean_text_spacing(text):
    text = re.sub(r'^(?:[A-D]\.?\s*)+', '', text, flags=re.I)
    text = re.sub(r'\s+', ' ', text)
    text = re.sub(r'\s+([.,!?:;])', r'\1', text)
    text = re.sub(r'\(\s+', '(', text)
    text = re.sub(r'\s+\)', ')', text)
    text = re.sub(r'\s+-\s+', '-', text)
    text = re.sub(r'(\d+)\s+%', r'\1%', text)
    return text.strip()

def strip_intro(text):
    text = re.sub(r'Look at the picture marked [Nn]umber\s+\w+\s+in your test book\.?', '', text, flags=re.I)
    text = re.sub(r'Go on to the next page\.?', '', text, flags=re.I)
    return clean_text_spacing(text)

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

        opts = [
            ('A', slice_w[idx_a:idx_b], slice_w[idx_a]['start'], slice_w[idx_b]['start'] - 0.15),
            ('B', slice_w[idx_b:idx_c], slice_w[idx_b]['start'], slice_w[idx_c]['start'] - 0.15),
            ('C', slice_w[idx_c:idx_d], slice_w[idx_c]['start'], slice_w[idx_d]['start'] - 0.15),
            ('D', slice_w[idx_d:], slice_w[idx_d]['start'], slice_w[-1]['end'] + 0.1)
        ]

        for opt_letter, w_slice, st, en in opts:
            raw_txt = ' '.join(w['word'] for w in w_slice)
            clean_txt = strip_intro(raw_txt)
            clean_txt = re.sub(r'Go on to the next page\.?', '', clean_txt, flags=re.I).strip()
            if not clean_txt:
                continue

            clip_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
            clip_path = os.path.join(audio_test_dir, clip_name)
            if not os.path.exists(clip_path):
                cut_clip(p1_audio_path, clip_path, max(0, st - 0.05), en)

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
    for i, w in enumerate(words):
        clean = re.sub(r'[^a-zA-Z0-9]', '', w['word']).lower()
        if clean == 'number' and i + 1 < len(words):
            w1 = re.sub(r'[^a-zA-Z0-9]', '', words[i+1]['word']).lower()
            w2 = re.sub(r'[^a-zA-Z0-9]', '', words[i+2]['word']).lower() if i + 2 < len(words) else ''
            two_w = f'{w1} {w2}'.strip()
            num = parse_num(two_w) or parse_num(w1)
            if num and 7 <= num <= 31 and not any(m[0] == num for m in markers):
                markers.append((num, i, words[i]['start']))
        else:
            w1 = re.sub(r'[^a-zA-Z0-9]', '', w['word']).lower()
            w2 = re.sub(r'[^a-zA-Z0-9]', '', words[i+1]['word']).lower() if i + 1 < len(words) else ''
            two_w = f'{w1} {w2}'.strip()
            num = parse_num(two_w) or parse_num(w1)
            if num and 7 <= num <= 31 and not any(m[0] == num for m in markers):
                prev_w = words[i-1] if i > 0 else None
                pause = (w['start'] - prev_w['end']) if prev_w else 10
                if pause > 1.2 or (prev_w and re.search(r'[.!?]', prev_w['word'])):
                    markers.append((num, i, w['start']))
    markers.sort(key=lambda x: x[0])
    return markers

def split_part2_slice(slice_w):
    q_start_sub = 0
    for si in range(min(5, len(slice_w))):
        if re.search(r'Number|\b\d+\b', slice_w[si]['word'], re.I) or parse_num(slice_w[si]['word']):
            q_start_sub = si + 1

    cand_c = [i for i in range(len(slice_w)-1, q_start_sub+2, -1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['C', 'SEE', 'SEA']]
    cand_b = [i for i in range(len(slice_w)-1, q_start_sub+1, -1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['B', 'BE', 'BEE']]
    cand_a = [i for i in range(q_start_sub, len(slice_w)-1) if re.sub(r'[^a-zA-Z]', '', slice_w[i]['word']).upper() in ['A', 'HEY', 'EH', 'AY', 'HAY', 'EI']]

    if cand_b and not cand_c:
        b_min = min(cand_b)
        for i in range(b_min + 3, len(slice_w) - 1):
            pause = slice_w[i]['start'] - slice_w[i-1]['end']
            if pause >= 0.65:
                cand_c.append(i)

    if cand_b and not cand_a:
        b_first = min(cand_b)
        for i in range(q_start_sub + 2, b_first):
            pause = slice_w[i]['start'] - slice_w[i-1]['end']
            if re.search(r'[?.]', slice_w[i-1]['word']) and pause >= 0.45:
                cand_a.append(i)
                break
            elif pause >= 0.7:
                cand_a.append(i)
                break

    for c in cand_c:
        for b in [x for x in cand_b if x < c]:
            for a in [x for x in cand_a if q_start_sub <= x < b]:
                q_w = slice_w[q_start_sub:a]
                a_w = slice_w[a+1:b] if re.sub(r'[^a-zA-Z]', '', slice_w[a]['word']).upper() in ['A', 'HEY', 'EH', 'AY'] else slice_w[a:b]
                b_w = slice_w[b+1:c] if re.sub(r'[^a-zA-Z]', '', slice_w[b]['word']).upper() in ['B', 'BE', 'BEE'] else slice_w[b:c]
                c_w = slice_w[c+1:] if re.sub(r'[^a-zA-Z]', '', slice_w[c]['word']).upper() in ['C', 'SEE', 'SEA'] else slice_w[c:]
                if len(q_w) >= 2 and len(a_w) >= 1 and len(b_w) >= 1 and len(c_w) >= 1:
                    return {
                        'q_w': q_w, 'a_w': a_w, 'b_w': b_w, 'c_w': c_w,
                        'q_st': q_w[0]['start'], 'q_en': slice_w[a]['start'] - 0.12,
                        'a_st': slice_w[a]['start'], 'a_en': slice_w[b]['start'] - 0.12,
                        'b_st': slice_w[b]['start'], 'b_en': slice_w[c]['start'] - 0.12,
                        'c_st': slice_w[c]['start'], 'c_en': c_w[-1]['end'] + 0.15
                    }

    # Fallback by top 3 speech pauses
    pauses = []
    for i in range(q_start_sub + 2, len(slice_w) - 1):
        p_len = slice_w[i]['start'] - slice_w[i-1]['end']
        pauses.append((i, p_len))
    pauses.sort(key=lambda x: -x[1])
    top_3 = sorted([p[0] for p in pauses[:3]])
    if len(top_3) == 3:
        p_a, p_b, p_c = top_3
        q_w = slice_w[q_start_sub:p_a]
        a_w = slice_w[p_a:p_b]
        b_w = slice_w[p_b:p_c]
        c_w = slice_w[p_c:]
        if len(q_w) >= 2 and len(a_w) >= 1 and len(b_w) >= 1 and len(c_w) >= 1:
            return {
                'q_w': q_w, 'a_w': a_w, 'b_w': b_w, 'c_w': c_w,
                'q_st': q_w[0]['start'], 'q_en': slice_w[p_a]['start'] - 0.12,
                'a_st': slice_w[p_a]['start'], 'a_en': slice_w[p_b]['start'] - 0.12,
                'b_st': slice_w[p_b]['start'], 'b_en': slice_w[p_c]['start'] - 0.12,
                'c_st': slice_w[p_c]['start'], 'c_en': c_w[-1]['end'] + 0.15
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

        # 1. Question (_Q.mp3)
        raw_q = ' '.join(w['word'] for w in split['q_w'])
        clean_q = clean_text_spacing(raw_q)
        clip_q_name = f"23-T{test_num:02d}-{q_num:02d}_Q.mp3"
        clip_q_path = os.path.join(audio_test_dir, clip_q_name)
        if not os.path.exists(clip_q_path):
            cut_clip(p2_audio_path, clip_q_path, max(0, split['q_st'] - 0.05), split['q_en'])

        sentences.append({
            'label': f"Câu hỏi {q_num}",
            'text': clean_q,
            'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_q_name}",
            'word_count': len(clean_q.split()),
            'vi_translation': translate_to_vietnamese(clean_q),
            'index': len(sentences) + 1
        })

        # Options A, B, C
        opts_data = [
            ('A', split['a_w'], split['a_st'], split['a_en']),
            ('B', split['b_w'], split['b_st'], split['b_en']),
            ('C', split['c_w'], split['c_st'], split['c_en'])
        ]

        for opt_letter, w_sub, st, en in opts_data:
            raw_opt = ' '.join(w['word'] for w in w_sub)
            clean_opt = clean_text_spacing(raw_opt)
            clip_opt_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
            clip_opt_path = os.path.join(audio_test_dir, clip_opt_name)
            if not os.path.exists(clip_opt_path):
                cut_clip(p2_audio_path, clip_opt_path, max(0, st - 0.05), en)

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
        cur.execute("UPDATE categories SET name = '2026', description = 'Bộ đề thi thật 2026 Listening Part 1 & Part 2 giọng chuẩn bản xứ' WHERE id = 1")
        cur.execute("INSERT OR REPLACE INTO categories (id, name, slug, description) VALUES (2, '2023', 'toeic-2023', 'Bộ đề thi thật 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ')")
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
        f.write("-- DictaFlow - TOEIC 2023 Lessons Schema & Seed\n")
        f.write("INSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'toeic-2023', 'Bộ đề thi thật 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name);\n\n")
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
    print("=== REBUILDING 2023 AUDIO & LESSONS (EXACT SENTENCE CLIPS) ===", flush=True)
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
        print(f"  Part 2 sentences: {len(p2_sentences)}/100")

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
            'description': f"Luyện chép 6 bức tranh đề thi 2023 {test_str}. Giọng phát âm chuẩn bản xứ có phụ đề và bản dịch song ngữ.",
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

        # Xóa Part 1.mp3 và Part 2.mp3 sau khi đã cắt xong để giảm dung lượng git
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
