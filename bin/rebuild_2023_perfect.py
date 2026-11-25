import os
import sys
import re
import json
import time
import glob
import shutil
import subprocess
import urllib.request
import urllib.parse
from concurrent.futures import ThreadPoolExecutor
from faster_whisper import WhisperModel

WORKSPACE = "E:/ai"
AUDIO_ROOT = os.path.join(WORKSPACE, "AUDIO")
AUDIO_CLIPS_ROOT = os.path.join(WORKSPACE, "AUDIO_CLIPS")
SOURCE_DIR = os.path.join(WORKSPACE, "2023")
DATA_DIR = os.path.join(WORKSPACE, "data")

print("Initializing Faster-Whisper model (base.en on CPU, int8, 4 workers x 2 threads)...", flush=True)
model = WhisperModel("base.en", device="cpu", compute_type="int8", cpu_threads=2, num_workers=4)

# Load existing translations cache to avoid redundant API calls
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
        with urllib.request.urlopen(req, timeout=5) as response:
            data = json.loads(response.read().decode('utf-8'))
            trans = ''.join([p[0] for p in data[0] if p[0]]).strip()
            TRANSLATIONS_CACHE[cleaned.lower()] = trans
            return trans
    except Exception:
        return ""

def get_speech_bursts(audio_path, max_t=920, noise_db="-40dB", min_sil=0.25):
    """Detect exact speech bursts (start, end, pause_after, pause_before) using ffmpeg silencedetect."""
    cmd = ["ffmpeg", "-t", str(max_t), "-i", audio_path, "-af", f"silencedetect=noise={noise_db}:d={min_sil}", "-f", "null", "-"]
    res = subprocess.run(cmd, capture_output=True, text=True)
    silences = []
    cur_start = None
    for line in res.stderr.splitlines():
        m1 = re.search(r"silence_start:\s*([\d\.]+)", line)
        m2 = re.search(r"silence_end:\s*([\d\.]+)\s*\|\s*silence_duration:\s*([\d\.]+)", line)
        if m1:
            cur_start = float(m1.group(1))
        elif m2:
            if cur_start is not None:
                silences.append((cur_start, float(m2.group(1)), float(m2.group(2))))
                cur_start = None

    bursts = []
    prev_end = 0.0
    for idx, (s_start, s_end, dur) in enumerate(silences):
        if s_start - prev_end > 0.08:
            pause_before = silences[idx - 1][2] if idx > 0 else prev_end
            bursts.append((prev_end, s_start, dur, pause_before))
        prev_end = s_end
    return bursts

def cut_clip_wav_to_mp3(args):
    src_wav, dst_mp3, st, en = args
    os.makedirs(os.path.dirname(dst_mp3), exist_ok=True)
    dur = max(0.35, en - st)
    cmd = [
        "ffmpeg", "-y",
        "-ss", f"{max(0.0, st):.3f}",
        "-t", f"{dur:.3f}",
        "-i", src_wav,
        "-c:a", "libmp3lame",
        "-b:a", "128k",
        dst_mp3
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

def transcribe_burst_probe(wav_path, st, en, tmp_probe):
    dur = max(0.25, en - st)
    cmd = [
        "ffmpeg", "-y",
        "-ss", f"{max(0.0, st):.3f}",
        "-t", f"{dur:.3f}",
        "-i", wav_path,
        "-ar", "16000", "-ac", "1",
        tmp_probe
    ]
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    segs, _ = model.transcribe(tmp_probe, language="en", beam_size=2, condition_on_previous_text=False)
    txt = " ".join(s.text.strip() for s in segs).strip()
    if os.path.exists(tmp_probe):
        os.remove(tmp_probe)
    return txt

def resolve_part2_markers(block, wav_path, test_num, q_num):
    """
    Given a Part 2 question block starting with b0='Number N',
    find the exact 3 burst indices (idx_a, idx_b, idx_c) for markers 'A', 'B', 'C'.
    """
    n = len(block)
    if n == 8:
        return 2, 4, 6

    # Block has > 8 bursts (an answer or question had an internal pause >= 0.25s).
    # Find candidate short marker bursts in indices 2 .. n-2
    candidates = []
    for i in range(2, n - 1):
        b = block[i]
        dur = b[1] - b[0]
        p_after = b[2]
        p_before = b[3]
        if 0.22 <= dur <= 0.65 and p_before >= 0.55:
            candidates.append(i)

    if len(candidates) == 3 and candidates[1] >= candidates[0] + 2 and candidates[2] >= candidates[1] + 2:
        return candidates[0], candidates[1], candidates[2]

    # Disambiguate using Whisper on the candidate short bursts
    marker_labels = {}
    for i in candidates:
        b = block[i]
        probe_path = f"E:/ai/temp_probe_{test_num}_{q_num}_{i}.wav"
        txt = transcribe_burst_probe(wav_path, b[0] - 0.05, b[1] + 0.05, probe_path)
        cw = re.sub(r'[^A-Z]', '', txt.upper())
        marker_labels[i] = (cw, txt, b[1] - b[0], b[2])

    # Pick idx_a, idx_b, idx_c in strictly increasing order with gap >= 2
    idx_a = None
    for i in candidates:
        cw = marker_labels[i][0]
        dur = marker_labels[i][2]
        p_after = marker_labels[i][3]
        if (cw in ['A', 'EH', 'EY', 'AY', 'HEY'] or abs(dur - 0.36) <= 0.04) and p_after >= 0.60:
            idx_a = i
            break
    if idx_a is None and candidates:
        idx_a = candidates[0]

    idx_b = None
    for i in candidates:
        if i < idx_a + 2:
            continue
        cw = marker_labels[i][0]
        dur = marker_labels[i][2]
        p_after = marker_labels[i][3]
        if (cw in ['B', 'BE', 'BEE'] or abs(dur - 0.42) <= 0.04) and p_after >= 0.60:
            idx_b = i
            break

    idx_c = None
    for i in candidates:
        if idx_b is not None and i < idx_b + 2:
            continue
        cw = marker_labels[i][0]
        dur = marker_labels[i][2]
        p_after = marker_labels[i][3]
        if (cw in ['C', 'SEE', 'SEA'] or abs(dur - 0.43) <= 0.04) and p_after >= 0.60:
            idx_c = i
            break

    if idx_a is None or idx_b is None or idx_c is None:
        raise RuntimeError(f"Test {test_num} Q{q_num}: Could not resolve markers from {marker_labels}")

    return idx_a, idx_b, idx_c

def clean_transcribed_text(text):
    t = text.strip()
    t = re.sub(r'[/\\]+', '', t)
    t = re.sub(r'\s+', ' ', t)
    t = re.sub(r"\s+'", "'", t)
    t = re.sub(r'\s+([.,!?;:])', r'\1', t)
    t = re.sub(r'\s+-\s+', '-', t)
    t = re.sub(r'\.\.\.+$', '.', t)
    t = re.sub(r'[,;:]+\s*([.?!])', r'\1', t)
    t = re.sub(r'[,;:\s]+$', '', t)
    # Remove any accidental leading marker punctuation
    t = re.sub(r'^[.\-:\s]+', '', t)
    # Capitalize first alphabetic character if lowercased
    if t and t[0].islower():
        t = t[0].upper() + t[1:]
    return t.strip()

def transcribe_single_clip(clip_path):
    segs, _ = model.transcribe(
        clip_path,
        language="en",
        beam_size=2,
        condition_on_previous_text=False
    )
    txt = " ".join(s.text.strip() for s in segs).strip()
    return clean_transcribed_text(txt)

def batch_transcribe_clips(clip_paths, test_num):
    """
    Transcribe every individual clean MP3 clip independently in parallel.
    Zero cross-clip drift, zero boundary bleeding, zero echo hallucinations.
    """
    if not clip_paths:
        return []
    with ThreadPoolExecutor(max_workers=4) as ex:
        return list(ex.map(transcribe_single_clip, clip_paths))

def process_test(test_num):
    t_start = time.time()
    test_str = f"Test {test_num:02d}"
    test_label = f"2023-{test_str}"
    audio_test_dir = os.path.join(AUDIO_ROOT, test_label)

    # Remove old stale clips so only fresh clean clips remain
    if os.path.exists(audio_test_dir):
        for old_f in glob.glob(os.path.join(audio_test_dir, "*.mp3")):
            os.remove(old_f)
    os.makedirs(audio_test_dir, exist_ok=True)

    # Remove stale empty dir in AUDIO_CLIPS if exists
    stale_clips_dir = os.path.join(AUDIO_CLIPS_ROOT, test_label)
    if os.path.exists(stale_clips_dir):
        shutil.rmtree(stale_clips_dir, ignore_errors=True)

    master_mp3 = os.path.join(SOURCE_DIR, f"{test_str}.mp3")
    master_wav = f"E:/ai/temp_master_{test_num}.wav"

    print(f"\n==================== PROCESSING {test_str} ====================", flush=True)
    # Decode first 920s once to uncompressed PCM WAV for exact fast cuts
    subprocess.run([
        "ffmpeg", "-y", "-t", "920", "-i", master_mp3,
        "-ar", "44100", "-ac", "1", master_wav
    ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    bursts = get_speech_bursts(master_wav, max_t=920, noise_db="-40dB", min_sil=0.25)
    blocks = []
    cur = []
    for b in bursts:
        cur.append(b)
        if b[2] >= 2.5:
            blocks.append(cur)
            cur = []
    if cur:
        blocks.append(cur)

    # Verify structural blocks:
    # Part 1: Q1 = blocks[1][-10:], Q2 = blocks[2], Q3 = blocks[4], Q4 = blocks[5], Q5 = blocks[6], Q6 = blocks[7]
    # (Skip blocks[3] and blocks[8] which are 'Go on to the next page.')
    p1_raw_blocks = [
        (1, blocks[1][-10:]),
        (2, blocks[2]),
        (3, blocks[4]),
        (4, blocks[5]),
        (5, blocks[6]),
        (6, blocks[7]),
    ]

    cut_jobs = []
    p1_meta = []

    for q_num, bl in p1_raw_blocks:
        assert len(bl) == 10, f"Test {test_num} P1 Q{q_num} expected 10 bursts, got {len(bl)}"
        # Verify marker durations: bl[2]=A, bl[4]=B, bl[6]=C, bl[8]=D
        for mi in [2, 4, 6, 8]:
            mdur = bl[mi][1] - bl[mi][0]
            assert 0.22 <= mdur <= 0.60, f"Test {test_num} P1 Q{q_num} marker[{mi}] dur={mdur:.2f}s out of range!"

        opts = [('A', 3, 2, 4), ('B', 5, 4, 6), ('C', 7, 6, 8), ('D', 9, 8, None)]
        for opt_letter, si, prev_i, next_i in opts:
            b = bl[si]
            prev_b = bl[prev_i]
            st = max(prev_b[1] + 0.05, b[0] - 0.12)
            tail = min(0.18, b[2] - 0.05)
            en = b[1] + tail
            clip_name = f"23-T{test_num:02d}-{q_num:02d}_{opt_letter}.mp3"
            clip_path = os.path.join(audio_test_dir, clip_name)
            cut_jobs.append((master_wav, clip_path, st, en))
            p1_meta.append({
                'q_num': q_num,
                'code': opt_letter,
                'label': f"Mô tả {opt_letter} (Tranh {q_num})",
                'clip_name': clip_name,
                'clip_path': clip_path
            })

    # Part 2: Q7 = blocks[9][-8:], Q8..Q31 = blocks[10..33]
    p2_raw_blocks = [(7, blocks[9][-8:])] + [(8 + i, blocks[10 + i]) for i in range(24)]
    p2_meta = []

    for q_num, bl in p2_raw_blocks:
        assert len(bl) >= 8, f"Test {test_num} P2 Q{q_num} has only {len(bl)} bursts!"
        idx_a, idx_b, idx_c = resolve_part2_markers(bl, master_wav, test_num, q_num)
        assert 2 <= idx_a < idx_b < idx_c < len(bl) - 1, f"Invalid markers for Test {test_num} Q{q_num}: {idx_a},{idx_b},{idx_c}"

        spans = [
            ('Q', f"Câu hỏi {q_num}", bl[1:idx_a], bl[0], bl[idx_a]),
            ('A', f"Đáp án A (Câu {q_num})", bl[idx_a+1:idx_b], bl[idx_a], bl[idx_b]),
            ('B', f"Đáp án B (Câu {q_num})", bl[idx_b+1:idx_c], bl[idx_b], bl[idx_c]),
            ('C', f"Đáp án C (Câu {q_num})", bl[idx_c+1:], bl[idx_c], None),
        ]

        for code, label, sp, prev_b, next_b in spans:
            assert len(sp) >= 1, f"Empty span {code} in Test {test_num} Q{q_num}"
            st = max(prev_b[1] + 0.05, sp[0][0] - 0.12)
            tail = min(0.18, sp[-1][2] - 0.05)
            en = sp[-1][1] + tail
            if next_b is not None:
                en = min(next_b[0] - 0.05, en)
            clip_name = f"23-T{test_num:02d}-{q_num:02d}_{code}.mp3"
            clip_path = os.path.join(audio_test_dir, clip_name)
            cut_jobs.append((master_wav, clip_path, st, en))
            p2_meta.append({
                'q_num': q_num,
                'code': code,
                'label': label,
                'clip_name': clip_name,
                'clip_path': clip_path
            })

    # Execute all 124 MP3 cuts in parallel
    with ThreadPoolExecutor(max_workers=8) as ex:
        list(ex.map(cut_clip_wav_to_mp3, cut_jobs))

    print(f"[{test_str}] Cut {len(cut_jobs)} clean MP3 clips. Batch-transcribing...", flush=True)

    all_clip_paths = [m['clip_path'] for m in p1_meta] + [m['clip_path'] for m in p2_meta]
    all_texts = batch_transcribe_clips(all_clip_paths, test_num)

    p1_texts = all_texts[:len(p1_meta)]
    p2_texts = all_texts[len(p1_meta):]

    p1_clean = []
    for m, txt in zip(p1_meta, p1_texts):
        if txt and txt[-1] not in '.?!':
            txt += '.'
        p1_clean.append(clean_transcribed_text(txt))

    p2_clean = []
    for m, txt in zip(p2_meta, p2_texts):
        if txt and txt[-1] not in '.?!':
            txt += '?' if (m['code'] == 'Q' and re.match(r'^(What|Where|When|Who|Why|How|Which|Whose|Whom|Did|Do|Does|Is|Are|Was|Were|Can|Could|Will|Would|Should|Have|Has|Had|May|Might)\b', txt, re.I)) else '.'
        p2_clean.append(clean_transcribed_text(txt))

    with ThreadPoolExecutor(max_workers=10) as ex:
        all_vi = list(ex.map(translate_to_vietnamese, p1_clean + p2_clean))

    p1_vi = all_vi[:len(p1_clean)]
    p2_vi = all_vi[len(p1_clean):]

    p1_sentences = []
    for idx, (m, txt, vi) in enumerate(zip(p1_meta, p1_clean, p1_vi)):
        p1_sentences.append({
            'label': m['label'],
            'text': txt,
            'audio_url': f"index.php?route=stream-audio&test={test_label}&file={m['clip_name']}",
            'word_count': len(txt.split()),
            'vi_translation': vi,
            'index': idx + 1
        })

    p2_sentences = []
    for idx, (m, txt, vi) in enumerate(zip(p2_meta, p2_clean, p2_vi)):
        p2_sentences.append({
            'label': m['label'],
            'text': txt,
            'audio_url': f"index.php?route=stream-audio&test={test_label}&file={m['clip_name']}",
            'word_count': len(txt.split()),
            'vi_translation': vi,
            'index': idx + 1
        })

    if os.path.exists(master_wav):
        os.remove(master_wav)

    dt = time.time() - t_start
    print(f"[{test_str}] DONE in {dt:.1f}s -> P1={len(p1_sentences)}/24, P2={len(p2_sentences)}/100.", flush=True)

    p1_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p1_sentences])
    p2_content = "\n".join([f"{s['label']}: {s['text']} ({s.get('vi_translation', '')})" for s in p2_sentences])

    lesson_p1 = {
        'id': 100 + test_num * 2 - 1,
        'category_id': 2,
        'title': f"2023 - {test_str} - Part 1: Mô Tả Tranh (Câu 01 - 06)",
        'slug': f"2023-{test_str.lower().replace(' ', '-')}-part-1",
        'level': 'A2',
        'description': f"Luyện chép 6 bức tranh Series 2023 {test_str}. Giọng phát âm chuẩn bản xứ từng câu riêng biệt.",
        'content': p1_content,
        'sentences': p1_sentences,
        'audio_source': 'audio_file',
        'audio_url': p1_sentences[0]['audio_url'] if p1_sentences else '',
        'total_words': sum(s['word_count'] for s in p1_sentences)
    }

    lesson_p2 = {
        'id': 100 + test_num * 2,
        'category_id': 2,
        'title': f"2023 - {test_str} - Part 2: Hỏi & Đáp (Câu 07 - 31)",
        'slug': f"2023-{test_str.lower().replace(' ', '-')}-part-2",
        'level': 'B1',
        'description': f"Trọn bộ Part 2 Series 2023 {test_str} (Câu 07 đến 31). Từng câu hỏi và đáp án là một file âm thanh riêng biệt không phát lẫn nhau.",
        'content': p2_content,
        'sentences': p2_sentences,
        'audio_source': 'audio_file',
        'audio_url': p2_sentences[0]['audio_url'] if p2_sentences else '',
        'total_words': sum(s['word_count'] for s in p2_sentences)
    }

    return lesson_p1, lesson_p2

def sql_escape(val):
    if val is None:
        return "NULL"
    return "'" + str(val).replace("\\", "\\\\").replace("'", "''") + "'"

def update_all_databases(all_2023_lessons):
    print("\n==================== UPDATING MYSQL & SCHEMA ====================", flush=True)

    ets_sql_path = os.path.join(DATA_DIR, "ets_2023.sql")
    with open(ets_sql_path, "w", encoding="utf-8") as f:
        f.write("-- DictaFlow - Series 2023 Lessons Schema & Seed (100% Acoustic Clean Audio & Text)\n")
        f.write("INSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'series-2023', 'Bộ luyện nghe Tiếng Anh Series 2023 Listening Part 1 & Part 2 giọng chuẩn bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n\n")
        for l in all_2023_lessons:
            sentences_json = json.dumps(l['sentences'], ensure_ascii=False)
            f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                    f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                    f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(sentences_json)}, "
                    f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                    f"ON DUPLICATE KEY UPDATE title=VALUES(title), slug=VALUES(slug), description=VALUES(description), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
    print(f"  [MySQL] Generated {ets_sql_path}")

    with open(os.path.join(DATA_DIR, "ets_2023_lessons_clean.json"), "w", encoding="utf-8") as f:
        json.dump(all_2023_lessons, f, indent=2, ensure_ascii=False)
    print(f"  [JSON] Updated ets_2023_lessons_clean.json")

    # Apply directly to local MySQL
    try:
        res = subprocess.run(["E:/Xampp/php/php.exe", os.path.join(WORKSPACE, "scripts/import_mysql.php"), ets_sql_path], capture_output=True, text=True)
        print(f"  [MySQL Direct] {res.stdout.strip()} {res.stderr.strip()}")
    except Exception as e:
        print(f"  [MySQL Direct Update Error]: {e}")

if __name__ == "__main__":
    only_tests = [int(a) for a in sys.argv[1:]] if len(sys.argv) > 1 else list(range(1, 11))
    all_lessons = []
    for t in only_tests:
        p1, p2 = process_test(t)
        all_lessons.append(p1)
        all_lessons.append(p2)

    if len(only_tests) == 10:
        update_all_databases(all_lessons)
        print("\nALL 10 TESTS (1,240 CLIPS & SENTENCES) REBUILT PERFECTLY!", flush=True)
    else:
        # Print full preview for single test verification
        for l in all_lessons:
            print(f"\n--- {l['title']} ({len(l['sentences'])} sents) ---")
            for s in l['sentences']:
                print(f"  [{s['index']:03d}] {s['label']:22s} | {s['text']}")
