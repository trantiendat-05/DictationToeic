import os
import sqlite3
import json
import re
import subprocess
import urllib.request
import urllib.parse
from faster_whisper import WhisperModel

AUDIO_DIR = "E:/ai/AUDIO"
CLIPS_DIR = "E:/ai/AUDIO_CLIPS"
DB_PATH = "E:/ai/data/dictation.sqlite"

def get_db():
    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn

def translate_to_vietnamese(text):
    try:
        cleaned = text.strip()
        if not cleaned:
            return ""
        url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=vi&dt=t&q=' + urllib.parse.quote(cleaned)
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(req, timeout=4) as response:
            data = json.loads(response.read().decode('utf-8'))
            return ''.join([p[0] for p in data[0] if p[0]]).strip()
    except Exception as e:
        return ""

def cut_audio_clip(src_path, dst_path, start_t, end_t):
    os.makedirs(os.path.dirname(dst_path), exist_ok=True)
    duration = max(0.5, end_t - start_t)
    cmd = [
        "ffmpeg", "-y",
        "-ss", str(max(0, start_t)),
        "-t", str(duration),
        "-i", src_path,
        "-c", "copy",
        dst_path
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

def reset_database():
    conn = get_db()
    cursor = conn.cursor()
    cursor.execute("DELETE FROM practice_records")
    cursor.execute("DELETE FROM lessons")
    cursor.execute("DELETE FROM categories")
    cursor.execute("""
        INSERT INTO categories (id, name, slug, description) 
        VALUES (1, '2026', 'toeic-2026', 'Luyện nghe chép chính tả đề thi thật 2026 giọng bản xứ')
    """)
    conn.commit()
    conn.close()
    print("Database cleared. Ready to rebuild clean merged lessons.")

def extract_part1_clips(model, test_name, audio_path, q_num):
    segments, info = model.transcribe(audio_path, language='en', word_timestamps=True)
    all_words = []
    for s in segments:
        for w in s.words:
            all_words.append(w)
    
    total_duration = info.duration

    idx_a = None
    idx_b = None
    idx_c = None
    idx_d = None

    for i, w in enumerate(all_words):
        cleaned = re.sub(r'[^a-zA-Z]', '', w.word).upper()
        if cleaned == 'A' and idx_a is None:
            idx_a = i
        elif cleaned == 'B' and idx_a is not None and idx_b is None:
            idx_b = i
        elif cleaned == 'C' and idx_b is not None and idx_c is None:
            idx_c = i
        elif cleaned == 'D' and idx_c is not None and idx_d is None:
            idx_d = i

    items = []
    base_name = os.path.splitext(os.path.basename(audio_path))[0]

    def make_clip(label, letter, words_slice, end_time_limit):
        if not words_slice:
            return None
        content_words = words_slice
        first_clean = re.sub(r'[^a-zA-Z]', '', words_slice[0].word).upper()
        if first_clean in ['A', 'B', 'C', 'D'] and len(words_slice) > 1:
            content_words = words_slice[1:]
        
        text = ' '.join([w.word.strip() for w in content_words]).strip()
        text = re.sub(r'\s+-\s+', '-', text)
        start_t = round(max(0, float(content_words[0].start) - 0.05), 2)
        end_t = round(float(end_time_limit), 2)

        # Cắt file MP3 độc lập
        clip_fname = f"{base_name}_{letter}.mp3"
        clip_dst = os.path.join(CLIPS_DIR, test_name, clip_fname)
        cut_audio_clip(audio_path, clip_dst, start_t, end_t)

        stream_url = f"index.php?route=stream-audio&test={test_name}&file={clip_fname}"
        vi_trans = translate_to_vietnamese(text)

        return {
            'label': label,
            'text': text,
            'audio_url': stream_url,
            'word_count': len(text.split()),
            'vi_translation': vi_trans
        }

    if idx_a is not None and idx_b is not None:
        it = make_clip(f'Mô tả A (Tranh {q_num})', 'A', all_words[idx_a:idx_b], all_words[idx_b].start - 0.1)
        if it: items.append(it)

    if idx_b is not None and idx_c is not None:
        it = make_clip(f'Mô tả B (Tranh {q_num})', 'B', all_words[idx_b:idx_c], all_words[idx_c].start - 0.1)
        if it: items.append(it)

    if idx_c is not None and idx_d is not None:
        it = make_clip(f'Mô tả C (Tranh {q_num})', 'C', all_words[idx_c:idx_d], all_words[idx_d].start - 0.1)
        if it: items.append(it)

    if idx_d is not None:
        it = make_clip(f'Mô tả D (Tranh {q_num})', 'D', all_words[idx_d:], total_duration)
        if it: items.append(it)

    return items

def clean_text_spacing(text):
    text = re.sub(r'\s+', ' ', text)
    text = re.sub(r'\s+([.,!?:;])', r'\1', text)
    text = re.sub(r'\(\s+', '(', text)
    text = re.sub(r'\s+\)', ')', text)
    text = re.sub(r'\s+-\s+', '-', text)
    text = re.sub(r'(\d+)\s+%', r'\1%', text)
    return text.strip()

def strip_prefix(text, prefix_type):
    text = clean_text_spacing(text)
    if prefix_type == 'A':
        text = re.sub(r'^(Hey|Eh|Ay|A)[\s.,!?-]+', '', text, flags=re.I)
    elif prefix_type == 'B':
        text = re.sub(r'^(Be|Bee|B)[\s.,!?-]+', '', text, flags=re.I)
    elif prefix_type == 'C':
        text = re.sub(r'^(See|Sea|C)[\s.,!?-]+', '', text, flags=re.I)
    return text.strip()

def split_part2_file(all_words, total_duration):
    if not all_words:
        return None

    def clean_word(w):
        return re.sub(r'[^a-zA-Z]', '', w).upper()

    start_q = 0
    for i in range(min(4, len(all_words))):
        if re.search(r'Number|\b\d+\b', all_words[i].word, re.I):
            start_q = i + 1

    cand_c = []
    for i in range(len(all_words) - 1, start_q + 2, -1):
        cw = clean_word(all_words[i].word)
        if cw == 'C':
            cand_c.append(i)
        elif cw in ['SEE', 'SEA']:
            pause = (all_words[i].start - all_words[i-1].end) if i > 0 else 0
            if pause >= 0.35:
                cand_c.append(i)

    for c in cand_c:
        if c >= len(all_words) - 1:
            continue
        cand_b = []
        for i in range(c - 1, start_q + 1, -1):
            cw = clean_word(all_words[i].word)
            if cw == 'B':
                cand_b.append(i)
            elif cw in ['BE', 'BEE']:
                pause = (all_words[i].start - all_words[i-1].end) if i > 0 else 0
                if pause >= 0.35:
                    cand_b.append(i)

        for b in cand_b:
            if b <= start_q:
                continue
            cand_a = []
            for i in range(start_q, b):
                cw = clean_word(all_words[i].word)
                if cw in ['HEY', 'EH', 'AY', 'HAY', 'EIGHT', 'EI', 'A']:
                    cand_a.append(i)

            if not cand_a:
                continue

            has_upper = any(all_words[a].word.strip().startswith(('A', 'H', 'E')) for a in cand_a)
            filtered_cand_a = [a for a in cand_a if all_words[a].word.strip().startswith(('A', 'H', 'E'))] if has_upper else cand_a

            best_a = None
            for a in filtered_cand_a:
                cw = clean_word(all_words[a].word)
                if cw in ['HEY', 'EH', 'AY', 'HAY'] or re.search(r'[.,!?]', all_words[a].word):
                    best_a = a
                    break
                if a > 0 and re.search(r'[.?]', all_words[a-1].word):
                    best_a = a
                    break
            if best_a is None:
                best_a = max(filtered_cand_a, key=lambda idx: (all_words[idx].start - all_words[idx-1].end) if idx > 0 else 0)

            q_w = all_words[start_q:best_a]
            a_w = all_words[best_a+1:b]
            b_w = all_words[b+1:c]
            c_w = all_words[c+1:]

            for k in range(1, len(c_w)):
                if c_w[k].start - c_w[k-1].end > 2.0:
                    c_w = c_w[:k]
                    break

            if q_w and a_w and b_w and c_w:
                return {
                    'start_q': start_q,
                    'idx_a': best_a,
                    'idx_b': b,
                    'idx_c': c,
                    'q_words': q_w,
                    'a_words': a_w,
                    'b_words': b_w,
                    'c_words': c_w
                }
    return None

def extract_part2_clips(model, test_name, audio_path, q_num):
    base_name = os.path.splitext(os.path.basename(audio_path))[0]
    segments, info = model.transcribe(audio_path, language='en', word_timestamps=True)
    all_words = [w for s in segments for w in s.words]
    total_duration = info.duration

    split = split_part2_file(all_words, total_duration)
    if not split:
        raise ValueError(f"Failed to cleanly split Part 2 question {q_num} ({audio_path})")

    q_words = split['q_words']
    a_words = split['a_words']
    b_words = split['b_words']
    c_words = split['c_words']
    idx_a = split['idx_a']
    idx_b = split['idx_b']
    idx_c = split['idx_c']

    # 1. Câu hỏi (_Q.mp3)
    q_txt = clean_text_spacing(' '.join(w.word for w in q_words))
    q_start = max(0, q_words[0].start - 0.05)
    q_end = all_words[idx_a].start - 0.08
    clip_q_fname = f"{base_name}_Q.mp3"
    clip_q_path = os.path.join(CLIPS_DIR, test_name, clip_q_fname)
    cut_audio_clip(audio_path, clip_q_path, q_start, q_end)

    # 2. Phương án A (_A.mp3)
    a_txt = strip_prefix(' '.join(w.word for w in a_words), 'A')
    a_start = max(0, a_words[0].start - 0.05)
    a_end = all_words[idx_b].start - 0.08
    clip_a_fname = f"{base_name}_A.mp3"
    clip_a_path = os.path.join(CLIPS_DIR, test_name, clip_a_fname)
    cut_audio_clip(audio_path, clip_a_path, a_start, a_end)

    # 3. Phương án B (_B.mp3)
    b_txt = strip_prefix(' '.join(w.word for w in b_words), 'B')
    b_start = max(0, b_words[0].start - 0.05)
    b_end = all_words[idx_c].start - 0.08
    clip_b_fname = f"{base_name}_B.mp3"
    clip_b_path = os.path.join(CLIPS_DIR, test_name, clip_b_fname)
    cut_audio_clip(audio_path, clip_b_path, b_start, b_end)

    # 4. Phương án C (_C.mp3)
    c_txt = strip_prefix(' '.join(w.word for w in c_words), 'C')
    c_start = max(0, c_words[0].start - 0.05)
    c_end = min(total_duration, c_words[-1].end + 0.15)
    clip_c_fname = f"{base_name}_C.mp3"
    clip_c_path = os.path.join(CLIPS_DIR, test_name, clip_c_fname)
    cut_audio_clip(audio_path, clip_c_path, c_start, c_end)

    return [
        {
            'label': f'Câu hỏi {q_num}',
            'text': q_txt,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_q_fname}",
            'word_count': len(q_txt.split()),
            'vi_translation': translate_to_vietnamese(q_txt)
        },
        {
            'label': f'Đáp án A (Câu {q_num})',
            'text': a_txt,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_a_fname}",
            'word_count': len(a_txt.split()),
            'vi_translation': translate_to_vietnamese(a_txt)
        },
        {
            'label': f'Đáp án B (Câu {q_num})',
            'text': b_txt,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_b_fname}",
            'word_count': len(b_txt.split()),
            'vi_translation': translate_to_vietnamese(b_txt)
        },
        {
            'label': f'Đáp án C (Câu {q_num})',
            'text': c_txt,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_c_fname}",
            'word_count': len(c_txt.split()),
            'vi_translation': translate_to_vietnamese(c_txt)
        }
    ]

def process_test(model, test_name):
    test_path = os.path.join(AUDIO_DIR, test_name)
    if not os.path.isdir(test_path):
        return

    print(f"\n==========================================")
    print(f"Processing Clean Cut Clips: {test_name}...")
    print(f"==========================================")

    # 1. Part 1: Mô tả tranh (Câu 01 - 06)
    p1_files = [f for f in sorted(os.listdir(test_path)) if re.match(r'.*-0[1-6]\.mp3$', f)]
    if p1_files:
        p1_sentences = []
        for idx, fname in enumerate(p1_files, start=1):
            fpath = os.path.join(test_path, fname)
            items = extract_part1_clips(model, test_name, fpath, idx)
            p1_sentences.extend(items)

        for i, s in enumerate(p1_sentences, start=1):
            s['index'] = i

        title = f"{test_name} - Part 1: Mô Tả Tranh (Câu 01 - 06)"
        slug = f"{test_name.lower().replace(' ', '-')}-part-1"
        desc = f"Luyện chép 6 bức tranh đề {test_name}. Mỗi câu mô tả là 1 file audio riêng biệt, không chứa tiền tố A/B/C/D."
        save_lesson(title, slug, 'A2', desc, p1_sentences)
        print(f"  [SAVED] {title} ({len(p1_sentences)} clip sentences)")

    # 2. Part 2: GỘP CHUNG TOÀN BỘ CÂU 07 ĐẾN 31 LẠI VÀO 1 BÀI DUY NHẤT!
    p2_files = [f for f in sorted(os.listdir(test_path)) if re.match(r'.*-(0[7-9]|[12][0-9]|3[01])\.mp3$', f)]
    if p2_files:
        p2_sentences = []
        for idx, fname in enumerate(p2_files, start=7):
            fpath = os.path.join(test_path, fname)
            items = extract_part2_clips(model, test_name, fpath, idx)
            p2_sentences.extend(items)
            print(f"  [{test_name}] Processed Q{idx}: created independent clips for Question & Options A, B, C")

        for i, s in enumerate(p2_sentences, start=1):
            s['index'] = i

        title = f"{test_name} - Part 2: Hỏi & Đáp (Câu 07 - 31)"
        slug = f"{test_name.lower().replace(' ', '-')}-part-2"
        desc = f"Trọn bộ Part 2 đề {test_name} (Câu 07 đến 31). Từng câu hỏi và đáp án là một file âm thanh riêng biệt, không phát lẫn nhau."
        save_lesson(title, slug, 'B1', desc, p2_sentences)
        print(f"  [SAVED MERGED] {title} ({len(p2_sentences)} clean clip sentences)")

def save_lesson(title, slug, level, desc, sentences):
    conn = get_db()
    cursor = conn.cursor()
    total_words = sum(s['word_count'] for s in sentences)
    full_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in sentences])

    cursor.execute("""
        INSERT INTO lessons (category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words)
        VALUES (1, ?, ?, ?, ?, ?, ?, 'audio_file', ?, ?)
    """, (title, slug, level, desc, full_content, json.dumps(sentences, ensure_ascii=False), sentences[0]['audio_url'], total_words))
    conn.commit()
    conn.close()

def main():
    print("Initializing Faster-Whisper Model...")
    model = WhisperModel('base', device='cpu', compute_type='int8')
    reset_database()

    # Xử lý các Test từ Test 1 đến Test 8
    tests = [f"Test {i}" for i in range(1, 9)]
    for t in tests:
        process_test(model, t)

    print("\nAll ETS tests (Part 1 & Merged Part 2 Q07-31) with cut independent clips completed successfully!")

if __name__ == '__main__':
    main()
