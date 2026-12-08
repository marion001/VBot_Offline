#!/usr/bin/env python3
"""
Tự động thu âm liên tiếp các đoạn mẫu nền/nhiễu (Hard Negative) dài 3 giây/file
chuẩn 16kHz 16-bit Mono WAV trực tiếp từ micro của Raspberry Pi.

Dùng để thu: phòng im lặng, tiếng quạt/điều hòa, tiếng TV/nhạc, tiếng nói chuyện
bình thường (KHÔNG nói từ đánh thức) giúp model microWakeWord loại triệt để
tình trạng tự kích hoạt nhầm.

Cách dùng:
  python3 auto_record_negatives.py                     # Tự thu 40 file x 3 giây (= 2 phút)
  python3 auto_record_negatives.py --count 60          # Tự thu 60 file x 3 giây (= 3 phút)
  python3 auto_record_negatives.py --duration 3 --prefix neg_tv
"""

import argparse
import array
import math
import subprocess
import sys
import time
import wave
from pathlib import Path

SAMPLE_RATE = 16000
CHANNELS = 1
SAMPLE_WIDTH = 2
FRAME_LENGTH = 512


def find_next_index(out_dir: Path, prefix: str) -> int:
    max_idx = 0
    for p in out_dir.glob(f"{prefix}_*.wav"):
        suffix = p.stem[len(prefix) + 1:]
        if suffix.isdigit():
            max_idx = max(max_idx, int(suffix))
    return max_idx + 1


def save_wav(path: Path, pcm_bytes: bytes):
    with wave.open(str(path), "wb") as wf:
        wf.setnchannels(CHANNELS)
        wf.setsampwidth(SAMPLE_WIDTH)
        wf.setframerate(SAMPLE_RATE)
        wf.writeframes(pcm_bytes)


def analyze_pcm(pcm_bytes: bytes):
    samples = array.array("h")
    samples.frombytes(pcm_bytes)
    n = len(samples)
    if n == 0:
        return 0.0, 0, 0.0
    duration = n / float(SAMPLE_RATE)
    peak = max(abs(s) for s in samples)
    rms = math.sqrt(sum(s * s for s in samples) / n)
    return duration, peak, rms


def open_stream(device_index: int, use_arecord: bool, alsa_device: str):
    if not use_arecord:
        try:
            from pvrecorder import PvRecorder

            rec = PvRecorder(device_index=device_index, frame_length=FRAME_LENGTH)
            rec.start()
            print(f"[MIC] Dùng PvRecorder (device={device_index}: {rec.selected_device})")

            def read_frame():
                return array.array("h", rec.read()).tobytes()

            def close():
                rec.stop()
                rec.delete()

            return read_frame, close
        except Exception as e:
            print(f"[MIC] PvRecorder không mở được ({e}) -> chuyển sang arecord ({alsa_device})")

    cmd = ["arecord", "-q", "-D", alsa_device, "-r", str(SAMPLE_RATE), "-c", "1", "-f", "S16_LE", "-t", "raw"]
    proc = subprocess.Popen(cmd, stdout=subprocess.PIPE)
    print(f"[MIC] Dùng arecord -D {alsa_device} (16kHz mono S16_LE)")

    def read_frame():
        return proc.stdout.read(FRAME_LENGTH * SAMPLE_WIDTH)

    def close():
        proc.terminate()
        try:
            proc.wait(timeout=2)
        except Exception:
            proc.kill()

    return read_frame, close


def main():
    parser = argparse.ArgumentParser(description="Tự động thu mẫu nền/nhiễu (Hard Negative) 3s/file trên Pi")
    parser.add_argument("--count", type=int, default=40, help="Số file cần thu (mặc định: 40 file = 2 phút)")
    parser.add_argument("--duration", type=float, default=3.0, help="Độ dài mỗi file (giây, mặc định: 3.0)")
    parser.add_argument("--prefix", default="neg_room", help="Tiền tố tên file (mặc định: neg_room)")
    parser.add_argument("--out", default="recorded_negatives", help="Thư mục lưu (mặc định: ./recorded_negatives)")
    parser.add_argument("--device", type=int, default=-1, help="ID micro PvRecorder (mặc định: -1)")
    parser.add_argument("--arecord", action="store_true", help="Dùng arecord thay cho PvRecorder")
    parser.add_argument("--alsa-device", default="default", help="Thiết bị ALSA khi dùng --arecord")
    args = parser.parse_args()

    out_dir = Path(args.out).resolve()
    out_dir.mkdir(parents=True, exist_ok=True)
    start_idx = find_next_index(out_dir, args.prefix)
    target_bytes = int(round(args.duration * SAMPLE_RATE)) * SAMPLE_WIDTH

    print("============================================================")
    print(f" TỰ ĐỘNG THU MẪU NỀN/NHIỄU (HARD NEGATIVE) - {args.duration:.1f}s/file")
    print(f" Số lượng   : {args.count} file (tổng ~{args.count * args.duration:.0f} giây)")
    print(f" Thư mục lưu: {out_dir}")
    print(f" Tên file   : {args.prefix}_{start_idx:03d}.wav -> {args.prefix}_{start_idx + args.count - 1:03d}.wav")
    print(" Gợi ý khi máy đang thu (TUYỆT ĐỐI KHÔNG nói từ đánh thức!):")
    print("   - 1/3 đầu : Để phòng im lặng / bật quạt bình thường")
    print("   - 1/3 giữa: Mở TV / nhạc / YouTube tiếng Việt")
    print("   - 1/3 cuối: Nói chuyện tự nhiên các câu gần âm ('ê bạn', 'ế quá', 'kêu cô', 'xe cũ'...)")
    print(" Nhấn Ctrl+C bất cứ lúc nào để dừng sớm.")
    print("============================================================")

    read_frame, close_stream = open_stream(args.device, args.arecord, args.alsa_device)
    saved = 0
    try:
        for i in range(args.count):
            idx = start_idx + i
            buf = bytearray()
            while len(buf) < target_bytes:
                chunk = read_frame()
                if not chunk:
                    raise RuntimeError("Luồng micro kết thúc sớm")
                buf.extend(chunk)
            pcm = bytes(buf[:target_bytes])
            out_path = out_dir / f"{args.prefix}_{idx:03d}.wav"
            save_wav(out_path, pcm)
            dur, peak, rms = analyze_pcm(pcm)
            saved += 1
            print(f"[{saved:02d}/{args.count:02d}] Đã lưu {out_path.name} | {dur:.2f}s | peak={peak:5d} | rms={rms:6.1f}", flush=True)
    except KeyboardInterrupt:
        print("\nĐã dừng sớm bằng Ctrl+C.")
    finally:
        close_stream()

    total_files = len(list(out_dir.glob("*.wav")))
    print(f"\nHoàn tất! Đã thu thêm {saved} file (tổng trong thư mục: {total_files} file WAV).")
    print(f"Đường dẫn: {out_dir}")


if __name__ == "__main__":
    main()
