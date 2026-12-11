#!/usr/bin/env python3
"""
Thu âm mẫu giọng nói chuẩn 16kHz 16-bit Mono WAV trực tiếp từ micro của Raspberry Pi
để dùng train từ đánh thức microWakeWord (Colab Bước 4).

Cách dùng:
  python3 record_samples.py --prefix e_cu
  python3 record_samples.py --prefix e_cu --out /home/pi/e_cu_samples --device -1

Thao tác:
  - Nhấn Enter        : Bắt đầu thu âm
  - Nhấn Enter lần nữa: Dừng và LƯU file .wav
  - Gõ 'p' + Enter    : Nghe lại file vừa thu (qua aplay)
  - Gõ 'r' + Enter    : Xóa file vừa thu để thu lại
  - Gõ 'q' + Enter    : Thoát
"""

import argparse
import array
import math
import os
import subprocess
import sys
import threading
import time
import wave
from pathlib import Path

SAMPLE_RATE = 16000
CHANNELS = 1
SAMPLE_WIDTH = 2  # 16-bit PCM
FRAME_LENGTH = 512


def find_next_index(out_dir: Path, prefix: str) -> int:
    max_idx = 0
    for p in out_dir.glob(f"{prefix}_*.wav"):
        stem = p.stem
        suffix = stem[len(prefix) + 1:]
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


class MicSession:
    """Mở PvRecorder đúng 1 lần duy nhất cho cả phiên thu để tránh lỗi mmap() trên Pi 32-bit."""

    def __init__(self, device_index: int, use_arecord: bool, alsa_device: str):
        self.device_index = device_index
        self.use_arecord = use_arecord
        self.alsa_device = alsa_device
        self._rec = None
        if not self.use_arecord:
            try:
                from pvrecorder import PvRecorder

                self._rec = PvRecorder(device_index=device_index, frame_length=FRAME_LENGTH)
                print(f"[MIC] Dùng PvRecorder (mở 1 phiên duy nhất, device={device_index}: {self._rec.selected_device})")
            except Exception as e:
                print(f"  [!] PvRecorder không mở được ({e}) -> tự chuyển sang arecord ({alsa_device})")
                self.use_arecord = True

    def record_clip(self, stop_event: threading.Event) -> bytes:
        chunks = []
        if self._rec is not None and not self.use_arecord:
            self._rec.start()
            try:
                while not stop_event.is_set():
                    pcm = self._rec.read()
                    chunks.append(array.array("h", pcm).tobytes())
            finally:
                self._rec.stop()
            return b"".join(chunks)

        cmd = ["arecord", "-q", "-D", self.alsa_device, "-r", str(SAMPLE_RATE), "-c", "1", "-f", "S16_LE", "-t", "raw"]
        proc = subprocess.Popen(cmd, stdout=subprocess.PIPE)
        try:
            while not stop_event.is_set():
                data = proc.stdout.read(FRAME_LENGTH * SAMPLE_WIDTH)
                if not data:
                    break
                chunks.append(data)
        finally:
            proc.terminate()
            try:
                proc.wait(timeout=2)
            except Exception:
                proc.kill()
        return b"".join(chunks)

    def close(self):
        if self._rec is not None:
            try:
                self._rec.delete()
            except Exception:
                pass
            self._rec = None


def main():
    parser = argparse.ArgumentParser(description="Thu âm mẫu WAV 16kHz mono trực tiếp trên Pi")
    parser.add_argument("--prefix", default="e_cu", help="Tiền tố tên file (mặc định: e_cu -> e_cu_001.wav)")
    parser.add_argument("--out", default="recorded_samples", help="Thư mục lưu file .wav (mặc định: ./recorded_samples)")
    parser.add_argument("--device", type=int, default=-1, help="ID micro PvRecorder (mặc định: -1)")
    parser.add_argument("--arecord", action="store_true", help="Dùng arecord thay cho PvRecorder")
    parser.add_argument("--alsa-device", default="default", help="Thiết bị ALSA khi dùng --arecord")
    args = parser.parse_args()

    out_dir = Path(args.out).resolve()
    out_dir.mkdir(parents=True, exist_ok=True)
    idx = find_next_index(out_dir, args.prefix)
    last_saved = None
    saved_count = 0

    print("============================================================")
    print(" THU ÂM MẪU WAKE WORD (16kHz, 16-bit, Mono WAV)")
    print(f" Thư mục lưu : {out_dir}")
    print(f" Tiền tố file: {args.prefix}_XXX.wav (bắt đầu từ #{idx:03d})")
    print(" Lưu ý: Nếu VBot đang chạy chiếm mic, hãy dừng tạm trước:")
    print("   systemctl --user stop VBot_Offline.service")
    print("------------------------------------------------------------")
    print(" Thao tác:")
    print("   [Enter]     : Bắt đầu thu  --> nhấn [Enter] lần nữa để LƯU")
    print("   [p] + Enter : Nghe lại file vừa thu")
    print("   [r] + Enter : Xóa file vừa thu để thu lại")
    print("   [q] + Enter : Thoát")
    print("============================================================")

    mic = MicSession(args.device, args.arecord, args.alsa_device)
    try:
        while True:
            cmd = input(f"\n>> Nhấn [Enter] để THU file #{idx:03d} (hoặc p=nghe lại, r=xóa vừa thu, q=thoát): ").strip().lower()
            if cmd == "q":
                break
            if cmd == "p":
                if last_saved and last_saved.is_file():
                    print(f"  Đang phát lại {last_saved.name}...")
                    subprocess.run(["aplay", "-q", str(last_saved)], check=False)
                else:
                    print("  Chưa có file nào vừa thu để nghe lại.")
                continue
            if cmd == "r":
                if last_saved and last_saved.is_file():
                    last_saved.unlink()
                    idx = max(1, idx - 1)
                    saved_count = max(0, saved_count - 1)
                    print(f"  Đã xóa {last_saved.name}. Sẵn sàng thu lại #{idx:03d}.")
                    last_saved = None
                else:
                    print("  Chưa có file nào để xóa.")
                continue

            stop_event = threading.Event()
            holder = {"pcm": b"", "error": None}

            def _worker():
                try:
                    holder["pcm"] = mic.record_clip(stop_event)
                except Exception as exc:
                    holder["error"] = exc

            t0 = time.monotonic()
            th = threading.Thread(target=_worker, daemon=True)
            th.start()
            input(f"  [● ĐANG THU #{idx:03d}] Hãy nói từ đánh thức rồi nhấn [Enter] để LƯU... ")
            stop_event.set()
            th.join(timeout=3.0)

            if holder["error"] is not None:
                print(f"  [LỖI] Không thu được âm thanh: {holder['error']}")
                continue

            pcm = holder["pcm"]
            dur, peak, rms = analyze_pcm(pcm)
            if dur < 0.25:
                print(f"  [!] File quá ngắn ({dur:.2f}s), không lưu — hãy thử lại.")
                continue

            out_path = out_dir / f"{args.prefix}_{idx:03d}.wav"
            save_wav(out_path, pcm)
            last_saved = out_path
            saved_count += 1
            idx += 1

            warn = ""
            if peak < 400:
                warn = "  [CẢNH BÁO: Âm lượng rất nhỏ, hãy kiểm tra mic hoặc nói gần hơn]"
            elif peak >= 32700:
                warn = "  [Ghi chú: Hơi rè/clip, thử nói xa mic thêm chút]"

            print(f"  [✓ ĐÃ LƯU] {out_path.name} | dài={dur:.2f}s | peak={peak}/32767 | rms={rms:.0f}{warn}")
    except KeyboardInterrupt:
        print("\nĐã dừng bằng Ctrl+C.")
    finally:
        mic.close()

    total_files = len(list(out_dir.glob(f"{args.prefix}_*.wav")))
    print(f"\nHoàn tất! Phiên này thu thêm {saved_count} file (tổng trong thư mục: {total_files} file WAV).")
    print(f"Đường dẫn: {out_dir}")


if __name__ == "__main__":
    main()
