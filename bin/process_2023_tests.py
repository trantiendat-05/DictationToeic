import os
import sys
import re
import json
import time
import argparse
import subprocess
import urllib.request
import urllib.parse

WORKSPACE = "E:/ai"
AUDIO_ROOT = os.path.join(WORKSPACE, "AUDIO")
SOURCE_DIR = os.path.join(WORKSPACE, "2023")
DATA_DIR = os.path.join(WORKSPACE, "data")
CACHE_DIR = os.path.join(DATA_DIR, "cache_2023")
os.makedirs(CACHE_DIR, exist_ok=True)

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

def translate_to_vietnamese(text):
    try:
        cleaned = text.strip()
        if not cleaned:
            return ""
        url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=vi&dt=t&q=' + urllib.parse.quote(cleaned)
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(req, timeout=3) as response:
            data = json.loads(response.read().decode('utf-8'))
            return ''.join([p[0] for p in data[0] if p[0]]).strip()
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

def normalize_text(text):
    text = re.sub(r'Look at the picture marked [Nn]umber\s+\w+\s+in your test book\.?', '', text, flags=re.I)
    for w, n in sorted(WORD_TO_NUM.items(), key=lambda x: -len(x[0])):
        text = re.sub(rf'\bNumber\s+{w}\b\.?', f'Number {n}.', text, flags=re.I)
    text = re.sub(r'\bNumber\s+([1-9]|[12][0-9]|3[01])(?!\.)\b', r'Number \1.', text, flags=re.I)
    return text

def cut_clip(src, dst, start, duration):
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    cmd = [
        "ffmpeg", "-y",
        "-ss", f"{max(0, start):.2f}",
        "-t", f"{max(0.5, duration):.2f}",
        "-i", src,
        "-c", "copy",
        dst
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

def process_single_test(test_num):
    test_str = f"Test {test_num:02d}"
    src_file = os.path.join(SOURCE_DIR, f"{test_str}.mp3")
    cache_file = os.path.join(CACHE_DIR, f"{test_str.replace(' ', '_')}.json")

    if not os.path.exists(cache_file):
        print(f"[SKIP] Chưa có cache: {cache_file}", flush=True)
        return None

    with open(cache_file, 'r', encoding='utf-8') as f:
        segments = json.load(f)

    # 1. Mốc thời gian
    p1_start = 30.0
    p2_start = 260.0
    p3_start = 804.0

    for s in segments:
        txt = s['text']
        if re.search(r'\bPart (1|One)\b', txt, re.I) and p1_start == 30.0:
            p1_start = s['start']
        elif re.search(r'\bPart (2|Two)\b', txt, re.I) and p2_start == 260.0:
            p2_start = s['start']
        elif re.search(r'\bPart (3|Three)\b', txt, re.I) and p3_start == 804.0:
            p3_start = s['start']

    # 2. Cắt audio Part 1 & Part 2 vào thư mục AUDIO
    audio_test_dir = os.path.join(AUDIO_ROOT, f"2023-{test_str}")
    os.makedirs(audio_test_dir, exist_ok=True)
    p1_audio_path = os.path.join(audio_test_dir, "Part 1.mp3")
    p2_audio_path = os.path.join(audio_test_dir, "Part 2.mp3")

    if os.path.exists(src_file):
        if not os.path.exists(p1_audio_path):
            cut_clip(src_file, p1_audio_path, p1_start, p2_start - p1_start)
        if not os.path.exists(p2_audio_path):
            cut_clip(src_file, p2_audio_path, p2_start, p3_start - p2_start)

    # 3. Chuẩn hóa text
    p1_raw = ' '.join(s['text'] for s in segments if p1_start <= s['start'] < p2_start)
    p2_raw = ' '.join(s['text'] for s in segments if p2_start <= s['start'] < p3_start)

    p1_text = normalize_text(p1_raw)
    p2_text = normalize_text(p2_raw)

    # 4. Trích xuất Part 1 (Questions 1 - 6)
    p1_sentences = []
    p1_chunks = re.split(r'(Number\s+[1-6]\.)', p1_text)
    for k in range(1, len(p1_chunks), 2):
        q_hdr = p1_chunks[k]
        q_body = p1_chunks[k+1] if k+1 < len(p1_chunks) else ""
        full_q = q_hdr + " " + q_body
        m = re.match(r'Number\s+(\d+)\.\s*A\.?\s*(.*?)\s+B\.?\s*(.*?)\s+C\.?\s*(.*?)\s+D\.?\s*(.*?)(?=(?:Go on to the next page|Number|\Z))', full_q, re.I | re.S)
        if m:
            q_num, a, b, c, d = m.groups()
            q_num = int(q_num)
            for opt_letter, opt_txt in [('A', a), ('B', b), ('C', c), ('D', d)]:
                clean_opt = clean_text_spacing(opt_txt)
                if not clean_opt: continue
                vi = translate_to_vietnamese(clean_opt)
                p1_sentences.append({
                    'label': f"Mô tả {opt_letter} (Tranh {q_num})",
                    'text': clean_opt,
                    'audio_url': f"index.php?route=stream-audio&test=2023-{test_str}&file=Part 1.mp3",
                    'word_count': len(clean_opt.split()),
                    'vi_translation': vi,
                    'index': len(p1_sentences) + 1
                })

    # 5. Trích xuất Part 2 (Questions 7 - 31)
    p2_sentences = []
    p2_chunks = re.split(r'(Number\s+(?:[7-9]|[12][0-9]|3[01])\.)', p2_text)
    for k in range(1, len(p2_chunks), 2):
        q_hdr = p2_chunks[k]
        q_body = p2_chunks[k+1] if k+1 < len(p2_chunks) else ""
        full_q = q_hdr + " " + q_body
        m = re.match(r'Number\s+(\d+)\.\s*(.*?)\s+A\.?\s*(.*?)\s+B\.?\s*(.*?)\s+C\.?\s*(.*?)(?=(?:Number|\Z))', full_q, re.I | re.S)
        if m:
            q_num, q_question, a, b, c = m.groups()
            q_num = int(q_num)
            clean_q = clean_text_spacing(q_question)
            if clean_q:
                p2_sentences.append({
                    'label': f"Câu hỏi {q_num}",
                    'text': clean_q,
                    'audio_url': f"index.php?route=stream-audio&test=2023-{test_str}&file=Part 2.mp3",
                    'word_count': len(clean_q.split()),
                    'vi_translation': translate_to_vietnamese(clean_q),
                    'index': len(p2_sentences) + 1
                })
            for opt_letter, opt_txt in [('A', a), ('B', b), ('C', c)]:
                clean_opt = clean_text_spacing(opt_txt)
                if not clean_opt: continue
                p2_sentences.append({
                    'label': f"Đáp án {opt_letter} (Câu {q_num})",
                    'text': clean_opt,
                    'audio_url': f"index.php?route=stream-audio&test=2023-{test_str}&file=Part 2.mp3",
                    'word_count': len(clean_opt.split()),
                    'vi_translation': translate_to_vietnamese(clean_opt),
                    'index': len(p2_sentences) + 1
                })

    print(f"[{test_str}] Part 1: {len(p1_sentences)} câu | Part 2: {len(p2_sentences)} câu", flush=True)

    p1_total_words = sum(s['word_count'] for s in p1_sentences)
    p2_total_words = sum(s['word_count'] for s in p2_sentences)

    p1_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p1_sentences])
    p2_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p2_sentences])

    lesson_p1 = {
        'id': 100 + test_num * 2 - 1,
        'category_id': 2,
        'title': f"ETS 2023 - {test_str} - Part 1: Mô Tả Tranh (Câu 01 - 06)",
        'slug': f"ets-2023-{test_str.lower().replace(' ', '-')}-part-1",
        'level': 'A2',
        'description': f"Luyện chép 6 bức tranh đề thi ETS 2023 {test_str}. Giọng phát âm chuẩn bản xứ có phụ đề và bản dịch song ngữ.",
        'content': p1_content,
        'sentences': p1_sentences,
        'audio_source': 'audio_file',
        'audio_url': f"index.php?route=stream-audio&test=2023-{test_str}&file=Part 1.mp3",
        'total_words': p1_total_words
    }

    lesson_p2 = {
        'id': 100 + test_num * 2,
        'category_id': 2,
        'title': f"ETS 2023 - {test_str} - Part 2: Hỏi & Đáp (Câu 07 - 31)",
        'slug': f"ets-2023-{test_str.lower().replace(' ', '-')}-part-2",
        'level': 'B1',
        'description': f"Trọn bộ Part 2 đề ETS 2023 {test_str} (Câu 07 đến 31). Luyện nghe phản xạ hỏi đáp trực diện và gián tiếp có bản dịch.",
        'content': p2_content,
        'sentences': p2_sentences,
        'audio_source': 'audio_file',
        'audio_url': f"index.php?route=stream-audio&test=2023-{test_str}&file=Part 2.mp3",
        'total_words': p2_total_words
    }

    return (lesson_p1, lesson_p2)

def generate_sql_and_save(all_lessons):
    sql_path = os.path.join(DATA_DIR, "mysql_schema.sql")
    
    cat_sql = "\nINSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'toeic-2023', 'Bộ đề thi thật ETS TOEIC 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name);\n\n"

    def esc(val):
        if val is None:
            return 'NULL'
        s = str(val).replace("'", "''").replace("\\", "\\\\")
        return f"'{s}'"

    lessons_sql = ""
    for l in all_lessons:
        lid = l['id']
        cid = l['category_id']
        title = esc(l['title'])
        slug = esc(l['slug'])
        lvl = esc(l['level'])
        desc = esc(l['description'])
        content = esc(l['content'])
        sentences = esc(json.dumps(l['sentences'], ensure_ascii=False))
        audio_src = esc(l['audio_source'])
        audio_url = esc(l['audio_url'])
        tw = l['total_words']
        lessons_sql += f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ({lid}, {cid}, {title}, {slug}, {lvl}, {desc}, {content}, {sentences}, {audio_src}, {audio_url}, {tw}, 0, NOW()) ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n"

    with open(os.path.join(DATA_DIR, "ets_2023.sql"), 'w', encoding='utf-8') as f:
        f.write("SET FOREIGN_KEY_CHECKS = 0;\n" + cat_sql + lessons_sql + "\nSET FOREIGN_KEY_CHECKS = 1;\n")
    print(f"Đã xuất file SQL: {os.path.join(DATA_DIR, 'ets_2023.sql')}", flush=True)

    if os.path.exists(sql_path):
        with open(sql_path, 'r', encoding='utf-8') as f:
            base_sql = f.read()
        base_sql = re.sub(r'SET FOREIGN_KEY_CHECKS\s*=\s*1\s*;', '', base_sql, flags=re.I)
        # Bỏ các lệnh insert 2023 cũ nếu có
        base_sql = re.sub(r'INSERT INTO (?:categories|lessons).*?(?:toeic-2023|ets-2023).*?;\n', '', base_sql, flags=re.I)
        new_sql = base_sql + cat_sql + lessons_sql + "\nSET FOREIGN_KEY_CHECKS = 1;\n"
        with open(sql_path, 'w', encoding='utf-8') as f:
            f.write(new_sql)
        print(f"Đã cập nhật mysql_schema.sql ({len(new_sql)} bytes)", flush=True)

def main():
    print("Xử lý toàn bộ 10 đề ETS 2023 từ dữ liệu cache...", flush=True)
    all_lessons = []
    for num in range(1, 11):
        res = process_single_test(num)
        if res:
            all_lessons.extend(res)

    print(f"\n========================================================", flush=True)
    print(f"Hoàn tất: {len(all_lessons)} bài học cho 10 đề ETS 2023.", flush=True)
    print(f"========================================================", flush=True)

    json_out = os.path.join(DATA_DIR, "ets_2023_lessons.json")
    with open(json_out, 'w', encoding='utf-8') as f:
        json.dump(all_lessons, f, ensure_ascii=False, indent=2)
    print(f"Đã cập nhật file: {json_out}", flush=True)

    generate_sql_and_save(all_lessons)

if __name__ == '__main__':
    main()
