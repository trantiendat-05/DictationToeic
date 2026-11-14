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

def extract_part2_clips(model, test_name, audio_path, q_num):
    segments, info = model.transcribe(audio_path, language='en', word_timestamps=True)
    all_words = []
    for s in segments:
        for w in s.words:
            all_words.append(w)
    
    total_duration = info.duration

    idx_a = None
    idx_b = None
    idx_c = None

    for i, w in enumerate(all_words):
        cleaned = re.sub(r'[^a-zA-Z]', '', w.word).upper()
        if cleaned == 'A' and idx_a is None:
            idx_a = i
        elif cleaned == 'B' and idx_a is not None and idx_b is None:
            idx_b = i
        elif cleaned == 'C' and idx_b is not None and idx_c is None:
            idx_c = i

    items = []
    base_name = os.path.splitext(os.path.basename(audio_path))[0]

    # 1. Câu hỏi (Tách thành file _Q.mp3 riêng biệt!)
    q_words = all_words[:idx_a] if idx_a else all_words
    start_q = 0
    for j, w in enumerate(q_words):
        if re.search(r'Number|\d+', w.word, re.I):
            start_q = j + 1
    real_q_words = q_words[start_q:]
    if real_q_words:
        q_text = ' '.join([w.word.strip() for w in real_q_words]).strip()
        q_text = re.sub(r'\s+-\s+', '-', q_text)
        q_start = round(max(0, float(real_q_words[0].start) - 0.05), 2)
        q_end = round(float(all_words[idx_a].start) - 0.1, 2) if idx_a else round(total_duration, 2)

        clip_q_fname = f"{base_name}_Q.mp3"
        clip_q_dst = os.path.join(CLIPS_DIR, test_name, clip_q_fname)
        cut_audio_clip(audio_path, clip_q_dst, q_start, q_end)

        items.append({
            'label': f'Câu hỏi {q_num}',
            'text': q_text,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_q_fname}",
            'word_count': len(q_text.split()),
            'vi_translation': translate_to_vietnamese(q_text)
        })

    def make_answer_clip(label, letter, words_slice, end_time_limit):
        if not words_slice:
            return None
        content_words = words_slice
        first_clean = re.sub(r'[^a-zA-Z]', '', words_slice[0].word).upper()
        if first_clean in ['A', 'B', 'C'] and len(words_slice) > 1:
            content_words = words_slice[1:]

        text = ' '.join([w.word.strip() for w in content_words]).strip()
        text = re.sub(r'\s+-\s+', '-', text)
        start_t = round(max(0, float(content_words[0].start) - 0.05), 2)
        end_t = round(float(end_time_limit), 2)

        clip_fname = f"{base_name}_{letter}.mp3"
        clip_dst = os.path.join(CLIPS_DIR, test_name, clip_fname)
        cut_audio_clip(audio_path, clip_dst, start_t, end_t)

        return {
            'label': label,
            'text': text,
            'audio_url': f"index.php?route=stream-audio&test={test_name}&file={clip_fname}",
            'word_count': len(text.split()),
            'vi_translation': translate_to_vietnamese(text)
        }

    # 2. Phương án A (Tách thành file _A.mp3 riêng biệt!)
    if idx_a is not None:
        end_idx = idx_b if idx_b is not None else len(all_words)
        item = make_answer_clip(f'Đáp án A (Câu {q_num})', 'A', all_words[idx_a:end_idx], all_words[idx_b].start - 0.1 if idx_b is not None else total_duration)
        if item: items.append(item)

    # 3. Phương án B (Tách thành file _B.mp3 riêng biệt!)
    if idx_b is not None:
        end_idx = idx_c if idx_c is not None else len(all_words)
        item = make_answer_clip(f'Đáp án B (Câu {q_num})', 'B', all_words[idx_b:end_idx], all_words[idx_c].start - 0.1 if idx_c is not None else total_duration)
        if item: items.append(item)

    # 4. Phương án C (Tách thành file _C.mp3 riêng biệt!)
    if idx_c is not None:
        item = make_answer_clip(f'Đáp án C (Câu {q_num})', 'C', all_words[idx_c:], total_duration)
        if item: items.append(item)

    return items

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
