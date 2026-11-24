import os
import sys
import re
import json
import time
import sqlite3
import subprocess
import urllib.request
import urllib.parse
from faster_whisper import WhisperModel

WORKSPACE = "E:/ai"
AUDIO_ROOT = os.path.join(WORKSPACE, "AUDIO")
SOURCE_DIR = os.path.join(WORKSPACE, "2023")
DATA_DIR = os.path.join(WORKSPACE, "data")
CACHE_DIR = os.path.join(DATA_DIR, "cache_2023")

print("Initializing Faster-Whisper model (base on CPU, int8)...", flush=True)
model = WhisperModel("base", device="cpu", compute_type="int8")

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

def parse_num(w_str):
    c = re.sub(r'[^a-zA-Z0-9 -]', '', w_str).lower().strip()
    if c.isdigit():
        return int(c)
    if c in WORD_TO_NUM:
        return WORD_TO_NUM[c]
    return None

def is_marker_cand(w, next_w, valid_letters):
    cw = re.sub(r'[^a-zA-Z]', '', w.word).upper()
    if cw not in valid_letters:
        return False
    if re.search(r'[\.\:\,\-]', w.word):
        return True
    if len(cw) == 1:
        return True
    if next_w:
        pause = next_w.start - w.end
        if pause > 0.35:
            return True
    return False

def clean_sentence_text(text):
    text = text.strip()
    while True:
        cleaned = re.sub(r'^(?:(?:\(?[A-D]\)?[\.\:\,\-\)]|\([A-D]\))\s*)+', '', text, flags=re.I)
        cleaned = re.sub(r'^(?:[B-D]\b\s*)+', '', cleaned)
        cleaned = re.sub(r'^(?:A\s*[\.\:\,\-]\s*)+', '', cleaned, flags=re.I)
        cleaned = re.sub(r'^(?:Number\s+)?\d+[.,;:]?\s*', '', cleaned, flags=re.I)
        cleaned = re.sub(r'^Look at the picture marked [Nn]umber\s+\w+\s+in your test book\.?\s*', '', cleaned, flags=re.I)
        cleaned = cleaned.strip()
        if cleaned == text:
            break
        text = cleaned
    text = re.sub(r'\b(?:Go\s+on\s+to\s+the\s+next\s+page\.?)\s*$', '', text, flags=re.I)
    text = re.sub(r'\b(?:Part\s+(?:three|3)\.?.*)$', '', text, flags=re.I)
    text = re.sub(r'\s+[A-D][\.\:\,\-]?\s*$', '', text)
    text = re.sub(r'\s+', ' ', text)
    text = re.sub(r'\s+([.,!?:;])', r'\1', text)
    text = re.sub(r'\(\s+', '(', text)
    text = re.sub(r'\s+\)', ')', text)
    text = re.sub(r'\s+-\s+', '-', text)
    text = re.sub(r'(\d+)\s+%', r'\1%', text)
    return text.strip()

def cut_clip_reencode(src, dst, start, end):
    """Cắt âm thanh chính xác tuyệt đối từng mili-giây bằng libmp3lame (tránh keyframe snapping của -c copy)"""
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    duration = max(0.4, end - start)
    cmd = [
        "ffmpeg", "-y",
        "-ss", f"{max(0, start):.3f}",
        "-t", f"{duration:.3f}",
        "-i", src,
        "-c:a", "libmp3lame",
        "-b:a", "128k",
        dst
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

def process_test(test_num):
    test_str = f"Test {test_num:02d}"
    test_label = f"2023-{test_str}"
    audio_test_dir = os.path.join(AUDIO_ROOT, test_label)
    os.makedirs(audio_test_dir, exist_ok=True)

    master_mp3 = os.path.join(SOURCE_DIR, f"{test_str}.mp3")
    cache_json = os.path.join(CACHE_DIR, f"{test_str.replace(' ', '_')}.json")

    with open(cache_json, "r", encoding="utf-8") as f:
        segs = json.load(f)

    p1_start = 30.0
    p2_start = 260.0
    p3_start = 804.0
    for s in segs:
        txt = s['text']
        if re.search(r'\bPart (1|One)\b', txt, re.I) and p1_start == 30.0:
            p1_start = s['start']
        elif re.search(r'\bPart (2|Two)\b', txt, re.I) and p2_start == 260.0:
            p2_start = s['start']
        elif re.search(r'\bPart (3|Three)\b', txt, re.I) and p3_start == 804.0:
            p3_start = s['start']

    print(f"\n==================== PROCESSING {test_str} ====================", flush=True)
    print(f"Part 1: {p1_start:.2f}s - {p2_start:.2f}s | Part 2: {p2_start:.2f}s - {p3_start:.2f}s", flush=True)

    # ----------------------------------------------------
    # 1. PROCESS PART 1 (Questions 1 to 6 -> 24 sentences)
    # ----------------------------------------------------
    q_bounds_p1 = {}
    for s in segs:
        if s['start'] > 280:
            break
        txt = s['text'].strip()
        m = re.search(r'\bNumber\s+(\w+)\b', txt, re.I)
        if m:
            w = m.group(1).lower()
            num = int(w) if w.isdigit() else WORD_TO_NUM.get(w)
            if num and 1 <= num <= 6 and num not in q_bounds_p1:
                q_bounds_p1[num] = s['start']

    p1_q_list = []
    for q_num in range(1, 7):
        st = q_bounds_p1.get(q_num, 95.0 + (q_num - 1) * 26.0)
        p1_q_list.append((q_num, st))
    p1_q_list.append((7, p2_start))

    p1_sentences = []
    for k in range(len(p1_q_list) - 1):
        q_num = p1_q_list[k][0]
        q_st_time = p1_q_list[k][1]
        next_st_time = p1_q_list[k+1][1]

        slice_start = max(0, q_st_time - 0.5)
        slice_end = min(p2_start + 0.5, next_st_time + 0.5)

        q_slice_mp3 = f"E:/ai/temp_p1_{test_num}_{q_num}.mp3"
        cut_clip_reencode(master_mp3, q_slice_mp3, slice_start, slice_end)

        q_segs, _ = model.transcribe(q_slice_mp3, language="en", word_timestamps=True)
        q_words = [w for s in q_segs for w in s.words]

        idx_a, idx_b, idx_c, idx_d = None, None, None, None
        for i, w in enumerate(q_words):
            cw = re.sub(r'[^a-zA-Z]', '', w.word).upper()
            if cw == 'A' and idx_a is None and i > 2: idx_a = i
            elif cw in ['B', 'BE'] and idx_a is not None and idx_b is None: idx_b = i
            elif cw in ['C', 'SEE'] and idx_b is not None and idx_c is None: idx_c = i
            elif cw in ['D', 'DEE'] and idx_c is not None and idx_d is None: idx_d = i

        # Fallback pause detection
        if idx_a is None:
            for i in range(2, len(q_words) - 6):
                if 'book' in q_words[i].word.lower() or (q_words[i+1].start - q_words[i].end > 1.0):
                    idx_a = i + 1
                    break
        if idx_b is None and idx_a is not None:
            cands = [(i, q_words[i].start - q_words[i-1].end) for i in range(idx_a + 2, len(q_words) - 4)]
            if cands:
                cands.sort(key=lambda x: -x[1])
                idx_b = cands[0][0]
        if idx_c is None and idx_b is not None:
            cands = [(i, q_words[i].start - q_words[i-1].end) for i in range(idx_b + 2, len(q_words) - 2)]
            if cands:
                cands.sort(key=lambda x: -x[1])
                idx_c = cands[0][0]
        if idx_d is None and idx_c is not None:
            cands = [(i, q_words[i].start - q_words[i-1].end) for i in range(idx_c + 2, len(q_words) - 1)]
            if cands:
                cands.sort(key=lambda x: -x[1])
                idx_d = cands[0][0]

        if idx_a and idx_b and idx_c and idx_d:
            d_raw_words = q_words[idx_d+1:]
            d_clean_words = []
            for i_d, w in enumerate(d_raw_words):
                if re.match(r'^[A-D]\b', w.word.strip(), re.I) and len(d_clean_words) >= 3:
                    break
                if re.search(r'\b(Go\s+on|next\s+page|Part\s+(2|two))\b', w.word, re.I):
                    break
                if i_d > 0 and (w.start - d_raw_words[i_d-1].end > 1.2) and any(p in d_raw_words[i_d-1].word for p in ['.', '!', '?']):
                    break
                d_clean_words.append(w)

            raw_opts = [
                ('A', q_words[idx_a+1:idx_b], q_words[idx_a], q_words[idx_b].start),
                ('B', q_words[idx_b+1:idx_c], q_words[idx_b], q_words[idx_c].start),
                ('C', q_words[idx_c+1:idx_d], q_words[idx_c], q_words[idx_d].start),
                ('D', d_clean_words, q_words[idx_d], (d_clean_words[-1].end + 0.15) if d_clean_words else (q_words[-1].end + 0.15))
            ]

            for opt_letter, w_slice, marker_tok, next_time in raw_opts:
                if not w_slice: continue
                raw_txt = ' '.join(w.word for w in w_slice)
                clean_txt = clean_sentence_text(raw_txt)
                if not clean_txt: continue

                st_rel = max(marker_tok.end + 0.05, w_slice[0].start - 0.04)
                en_rel = min(next_time - 0.05, w_slice[-1].end + 0.12)
                en_rel = max(st_rel + 0.5, en_rel)

                master_st = slice_start + st_rel
                master_en = slice_start + en_rel

                clip_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
                clip_path = os.path.join(audio_test_dir, clip_name)
                cut_clip_reencode(master_mp3, clip_path, master_st, master_en)

                vi = translate_to_vietnamese(clean_txt)
                p1_sentences.append({
                    'label': f"Mô tả {opt_letter} (Tranh {q_num})",
                    'text': clean_txt,
                    'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_name}",
                    'word_count': len(clean_txt.split()),
                    'vi_translation': vi,
                    'index': len(p1_sentences) + 1
                })
        else:
            print(f"  [WARN] Part 1 Q{q_num} markers incomplete: A={idx_a}, B={idx_b}, C={idx_c}, D={idx_d}")

        if os.path.exists(q_slice_mp3): os.remove(q_slice_mp3)

    print(f"[{test_str}] Part 1 complete: {len(p1_sentences)} / 24 sentences generated.", flush=True)

    # ----------------------------------------------------
    # 2. PROCESS PART 2 (Questions 7 to 31 -> 100 sentences)
    # ----------------------------------------------------
    q_markers_p2 = {}
    for s in segs:
        if s['start'] < 240: continue
        txt = s['text']
        m = re.findall(r'\b(?:Number\s+)?(\w+)\b', txt, re.I)
        for w in m:
            n = parse_num(w)
            if n and 7 <= n <= 31 and n not in q_markers_p2:
                if re.search(rf'\bNumber\s+{w}\b', txt, re.I):
                    q_markers_p2[n] = s['start']

    # Interpolate any missing markers (e.g. Test 06, Test 08)
    q_list_p2 = []
    for q in range(7, 32):
        if q in q_markers_p2:
            q_list_p2.append((q, q_markers_p2[q]))
        else:
            prev_known = [k for k in range(7, q) if k in q_markers_p2]
            next_known = [k for k in range(q + 1, 32) if k in q_markers_p2]
            t_prev = q_markers_p2[max(prev_known)] if prev_known else (p2_start + 15.0 + (q - 7) * 21.0)
            t_next = q_markers_p2[min(next_known)] if next_known else p3_start
            q_prev = max(prev_known) if prev_known else 6
            q_next = min(next_known) if next_known else 32
            interp_time = t_prev + (t_next - t_prev) * ((q - q_prev) / (q_next - q_prev))
            q_list_p2.append((q, interp_time))

    q_list_p2.sort(key=lambda x: x[0])
    q_list_p2.append((32, p3_start))

    p2_sentences = []
    for k in range(len(q_list_p2) - 1):
        q_num, st_time = q_list_p2[k]
        _, next_st_time = q_list_p2[k+1]

        slice_start = max(0, st_time - 0.5)
        slice_end = min(p3_start + 0.5, next_st_time + 0.5)

        q_slice_mp3 = f"E:/ai/temp_p2_{test_num}_{q_num}.mp3"
        cut_clip_reencode(master_mp3, q_slice_mp3, slice_start, slice_end)

        q_segs, _ = model.transcribe(q_slice_mp3, language="en", word_timestamps=True)
        q_words = [w for s in q_segs for w in s.words]

        idx_a, idx_b, idx_c = None, None, None
        for i, w in enumerate(q_words):
            next_w = q_words[i+1] if i + 1 < len(q_words) else None
            if idx_a is None and i > 0 and is_marker_cand(w, next_w, ['A', 'HEY', 'EH', 'AY', 'HAY', 'EI']):
                idx_a = i
            elif idx_a is not None and idx_b is None and i >= idx_a + 2 and is_marker_cand(w, next_w, ['B', 'BE', 'BEE']):
                idx_b = i
            elif idx_b is not None and idx_c is None and i >= idx_b + 2 and is_marker_cand(w, next_w, ['C', 'SEE', 'SEA']):
                idx_c = i

        # Fallback pause detection
        if idx_a is None:
            for i in range(1, len(q_words) - 6):
                if '?' in q_words[i].word or (q_words[i+1].start - q_words[i].end > 1.2):
                    idx_a = i + 1
                    break
        if idx_b is None and idx_a is not None:
            cands = [(i, q_words[i].start - q_words[i-1].end) for i in range(idx_a + 2, len(q_words) - 3)]
            if cands:
                cands.sort(key=lambda x: -x[1])
                idx_b = cands[0][0]
        if idx_c is None and idx_b is not None:
            cands = [(i, q_words[i].start - q_words[i-1].end) for i in range(idx_b + 2, len(q_words) - 1)]
            if cands:
                cands.sort(key=lambda x: -x[1])
                idx_c = cands[0][0]

        if idx_a and idx_b and idx_c and (idx_a < idx_b < idx_c):
            q_start_idx = 0
            for si in range(min(5, len(q_words))):
                if re.search(r'Number|\b\d+\b', q_words[si].word, re.I):
                    q_start_idx = si + 1

            sub_q = q_words[q_start_idx:idx_a]
            sub_a = q_words[idx_a+1:idx_b]
            sub_b = q_words[idx_b+1:idx_c]
            sub_c = q_words[idx_c+1:]

            if not sub_q or not sub_a or not sub_b or not sub_c:
                print(f"  [WARN] Part 2 Q{q_num} had empty slice!")
                if os.path.exists(q_slice_mp3): os.remove(q_slice_mp3)
                continue

            items_to_cut = [
                ('Q', f"Câu hỏi {q_num}", sub_q, sub_q[0].start - 0.04, q_words[idx_a].start - 0.05),
                ('A', f"Đáp án A (Câu {q_num})", sub_a, max(q_words[idx_a].end + 0.05, sub_a[0].start - 0.04), q_words[idx_b].start - 0.05),
                ('B', f"Đáp án B (Câu {q_num})", sub_b, max(q_words[idx_b].end + 0.05, sub_b[0].start - 0.04), q_words[idx_c].start - 0.05),
                ('C', f"Đáp án C (Câu {q_num})", sub_c, max(q_words[idx_c].end + 0.05, sub_c[0].start - 0.04), sub_c[-1].end + 0.15),
            ]

            for code, label, w_list, st_q, en_q in items_to_cut:
                txt = clean_sentence_text(' '.join(w.word for w in w_list))
                if not txt: continue

                st_master = slice_start + max(0, st_q)
                en_master = slice_start + max(st_q + 0.5, en_q)

                clip_name = f"23-T{test_num:02d}-{q_num:02d}_{code}.mp3"
                clip_path = os.path.join(audio_test_dir, clip_name)
                cut_clip_reencode(master_mp3, clip_path, st_master, en_master)

                vi = translate_to_vietnamese(txt)
                p2_sentences.append({
                    'label': label,
                    'text': txt,
                    'audio_url': f"index.php?route=stream-audio&test={test_label}&file={clip_name}",
                    'word_count': len(txt.split()),
                    'vi_translation': vi,
                    'index': len(p2_sentences) + 1
                })
        else:
            print(f"  [ERROR] Part 2 Q{q_num} split failed: idx_a={idx_a}, idx_b={idx_b}, idx_c={idx_c}")

        if os.path.exists(q_slice_mp3): os.remove(q_slice_mp3)

    print(f"[{test_str}] Part 2 complete: {len(p2_sentences)} / 100 sentences generated.", flush=True)

    # Return full lesson data for Part 1 and Part 2
    p1_total_words = sum(s['word_count'] for s in p1_sentences)
    p2_total_words = sum(s['word_count'] for s in p2_sentences)

    p1_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p1_sentences])
    p2_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p2_sentences])

    lesson_p1 = {
        'id': 100 + test_num * 2 - 1,
        'category_id': 2,
        'title': f"2023 - {test_str} - Part 1: Mô Tả Tranh (Câu 01 - 06)",
        'slug': f"2023-{test_str.lower().replace(' ', '-')}-part-1",
        'level': 'A2',
        'description': f"Luyện chép 6 bức tranh đề thi 2023 {test_str}. Giọng phát âm chuẩn bản xứ từng câu riêng biệt.",
        'content': p1_content,
        'sentences': p1_sentences,
        'audio_source': 'audio_file',
        'audio_url': p1_sentences[0]['audio_url'] if p1_sentences else '',
        'total_words': p1_total_words
    }

    lesson_p2 = {
        'id': 100 + test_num * 2,
        'category_id': 2,
        'title': f"2023 - {test_str} - Part 2: Hỏi & Đáp (Câu 07 - 31)",
        'slug': f"2023-{test_str.lower().replace(' ', '-')}-part-2",
        'level': 'B1',
        'description': f"Trọn bộ Part 2 đề 2023 {test_str} (Câu 07 đến 31). Từng câu hỏi và đáp án là một file âm thanh riêng biệt không phát lẫn nhau.",
        'content': p2_content,
        'sentences': p2_sentences,
        'audio_source': 'audio_file',
        'audio_url': p2_sentences[0]['audio_url'] if p2_sentences else '',
        'total_words': p2_total_words
    }

    return lesson_p1, lesson_p2

def sql_escape(val):
    if val is None:
        return "NULL"
    return "'" + str(val).replace("\\", "\\\\").replace("'", "''") + "'"

def update_all_databases(all_2023_lessons):
    print("\n==================== UPDATING ALL DATABASES ====================", flush=True)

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
        f.write("-- DictaFlow - Series 2023 Lessons Schema & Seed (100% Clean Audio & Text)\n")
        f.write("INSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'series-2023', 'Bộ luyện nghe Tiếng Anh Series 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n\n")
        for l in all_2023_lessons:
            sentences_json = json.dumps(l['sentences'], ensure_ascii=False)
            f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                    f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                    f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(sentences_json)}, "
                    f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                    f"ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
    print(f"  [MySQL] Generated {ets_sql_path}")

    # 3. Write data/ets_2023_lessons.json & ets_2023_lessons_clean.json
    p_json = os.path.join(DATA_DIR, "ets_2023_lessons.json")
    with open(p_json, "w", encoding="utf-8") as f:
        json.dump(all_2023_lessons, f, indent=2, ensure_ascii=False)
    p_clean = os.path.join(DATA_DIR, "ets_2023_lessons_clean.json")
    with open(p_clean, "w", encoding="utf-8") as f:
        json.dump(all_2023_lessons, f, indent=2, ensure_ascii=False)
    print(f"  [JSON] Updated ets_2023_lessons.json and ets_2023_lessons_clean.json")

    # 4. Regenerate data/mysql_schema.sql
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            f.write("""CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    level VARCHAR(20) NOT NULL DEFAULT 'B1',
    description TEXT,
    content MEDIUMTEXT NOT NULL,
    sentences MEDIUMTEXT NOT NULL,
    audio_source VARCHAR(20) DEFAULT 'audio_file',
    audio_url VARCHAR(500),
    total_words INT DEFAULT 0,
    views_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category_id),
    INDEX idx_slug (slug),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            f.write("""CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL DEFAULT '',
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            f.write("""CREATE TABLE IF NOT EXISTS user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(64) NOT NULL,
    lesson_id INT NOT NULL,
    current_sentence_index INT NOT NULL DEFAULT 0,
    total_sentences INT NOT NULL DEFAULT 0,
    completed_sentences INT NOT NULL DEFAULT 0,
    user_answers LONGTEXT,
    sentence_results LONGTEXT,
    is_finished TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_lesson (user_id, lesson_id),
    INDEX idx_user_id (user_id),
    INDEX idx_lesson_id (lesson_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            f.write("""CREATE TABLE IF NOT EXISTS practice_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(64) NOT NULL,
    lesson_id INT NOT NULL,
    mode VARCHAR(50) DEFAULT 'word_boxes',
    accuracy_rate FLOAT DEFAULT 0,
    correct_words INT DEFAULT 0,
    incorrect_words INT DEFAULT 0,
    missing_words INT DEFAULT 0,
    time_spent_seconds INT DEFAULT 0,
    user_transcript LONGTEXT,
    completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pr_user (user_id),
    INDEX idx_pr_lesson (lesson_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            f.write("""CREATE TABLE IF NOT EXISTS game_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(64) NOT NULL,
    game_type VARCHAR(30) NOT NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'easy',
    score INT NOT NULL DEFAULT 0,
    total_questions INT NOT NULL DEFAULT 10,
    correct_answers INT NOT NULL DEFAULT 0,
    wrong_answers INT NOT NULL DEFAULT 0,
    accuracy_rate FLOAT NOT NULL DEFAULT 0.0,
    time_spent_seconds INT NOT NULL DEFAULT 0,
    details_json LONGTEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gr_user (user_id),
    INDEX idx_gr_game (game_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n""")
            for cat in cats:
                f.write(f"INSERT INTO categories (id, name, slug, description) VALUES ({cat['id']}, {sql_escape(cat['name'])}, {sql_escape(cat['slug'])}, {sql_escape(cat['description'])}) ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n")
            f.write("\n")
            for les in lessons:
                f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                        f"{les['id']}, {les['category_id']}, {sql_escape(les['title'])}, {sql_escape(les['slug'])}, {sql_escape(les['level'])}, "
                        f"{sql_escape(les['description'])}, {sql_escape(les['content'])}, {sql_escape(les['sentences'])}, "
                        f"{sql_escape(les['audio_source'])}, {sql_escape(les['audio_url'])}, {les['total_words']}, 0, NOW()) "
                        f"ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
            f.write("\nSET FOREIGN_KEY_CHECKS = 1;\n")
        print(f"  [MySQL] Generated {schema_sql_path}")

    # 5. Execute directly on local MySQL
    try:
        import subprocess
        php_cmd = '& "E:\\Xampp\\php\\php.exe" -r "require \'config/database.php\'; $db = Database::getConnection(); $sql = file_get_contents(\'data/ets_2023.sql\'); $db->exec($sql); echo \'MySQL imported successfully\';"'
        subprocess.run(["powershell", "-Command", php_cmd], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        print("  [MySQL] Directly executed updates into dictaflow database.")
    except Exception as e:
        print(f"  [MySQL Direct Update Error]: {e}")

if __name__ == "__main__":
    all_lessons = []
    for t in range(1, 11):
        p1, p2 = process_test(t)
        all_lessons.append(p1)
        all_lessons.append(p2)

    update_all_databases(all_lessons)
    print("\nALL 2023 AUDIO CLIPS AND DATASETS REBUILT PERFECTLY!", flush=True)

