# Hướng Dẫn Thu Âm & Train Từ Đánh Thức Tiếng Việt (`microWakeWord v2`)

Quy trình chuẩn đã kiểm chứng thực tế trên Raspberry Pi Zero 2 W (đạt `96.8% – 100%` độ nhạy và `0%` báo nhầm trên 131 mẫu thật cho *"Ê cu"*, *"Vê Bót ơi"*, *"Chào bạn"*).

---

## Phần 1: Thu âm giọng thật & nhiễu môi trường trực tiếp trên Raspberry Pi

> Thu trực tiếp bằng chính micro đang gắn trên loa VBot giúp model khớp đặc tuyến micro và tiếng ồn thực tế trong nhà bạn tốt hơn rất nhiều so với chỉ dùng TTS.

### 1.1. Tạm dừng VBot để nhả micro
SSH vào Raspberry Pi và chạy:
```bash
systemctl --user stop VBot_Offline.service
cd /home/pi/VBot_Offline/resource/microwakeword
```

### 1.2. Thu ~30 mẫu giọng thật cho từ khóa muốn train
Thay `ten_tu_khoa` bằng tên không dấu (vd `chao_ban`, `vbot_oi`, `e_cu`):
```bash
python3 record_samples.py --prefix ten_tu_khoa --out /tmp/recorded_ten_tu_khoa
```
- **`Enter`**: Bắt đầu thu → đọc từ khóa → **`Enter`** lần nữa để lưu.
- **`p` + `Enter`**: Nghe lại file vừa thu • **`r` + `Enter`**: Xóa thu lại • **`q` + `Enter`**: Thoát.
- **Mẹo thu để model siêu nhạy:** Đa dạng khoảng cách (`0.5 m`, `1.5 m`, `3 m`), tốc độ (nhanh / vừa / chậm), âm lượng (nhỏ / to), và nên có thêm giọng người nhà (nam/nữ) nếu có.

### 1.3. Thu 40 mẫu tiếng ồn phòng thật (chỉ cần làm 1 lần, dùng chung cho mọi từ khóa!)
Mở quạt, TV, nhạc nhỏ hoặc nói chuyện bình thường (**TUYỆT ĐỐI không đọc từ đánh thức**):
```bash
python3 auto_record_negatives.py --count 40 --out /tmp/recorded_negatives
```
Script sẽ tự động cắt 40 file WAV `16kHz mono`, mỗi file `3 giây`.

### 1.4. Bật lại VBot & copy 2 thư mục WAV về máy tính
```bash
systemctl --user start VBot_Offline.service
```
Dùng WinSCP / `pscp` copy `/tmp/recorded_ten_tu_khoa` và `/tmp/recorded_negatives` về máy tính.

---

## Phần 2: Huấn luyện trên Google Colab T4 GPU (`train_vietnamese_colab.ipynb`)

1. Mở [Google Colab](https://colab.research.google.com/) → **File → Upload notebook** → chọn `train_vietnamese_colab.ipynb`.
2. Vào **Runtime → Change runtime type → Hardware accelerator: `T4 GPU`** → bấm **Save**.
3. **Bước 1:** Bấm chạy để cài thư viện (script tự kiểm tra `nvidia-smi` xác nhận có GPU T4). Xong vào **Runtime → Restart session** (chỉ 1 lần).
4. **Bước 2:** Chỉnh 4 mục chính:
   - `MODEL_ID`: tên file không dấu (vd `"chao_ban"`).
   - `WAKE_WORD_NAME`: tên hiển thị (vd `"Chào bạn"`).
   - `POSITIVE_PHRASES`: 5–6 biến thể cách viết/dấu câu của từ khóa.
   - `HARD_NEGATIVE_PHRASES`: 30–50 câu tiếng Việt phát âm gần giống, câu TV hay nói, và **tên các từ khóa khác** để chống nhận nhầm chéo.
   - **QUAN TRỌNG (tránh xung đột nhãn):** Tuyệt đối **KHÔNG** đưa câu có chứa nguyên vẹn từ khóa vào `HARD_NEGATIVE_PHRASES` (ví dụ khi train `"Chào bạn"`, không được để `"Chào bạn nhé"` hay `"Chào bạn ơi"` trong `HARD_NEGATIVE_PHRASES`).
5. **Bước 3 (Sinh TTS 4 nguồn):**
   - Chạy tự động Edge-TTS + gTTS + TTS Mặc Định Free + **Google Cloud TTS (10 giọng Bắc/Nam)**.
   - Khi được hỏi, chọn file `tts_token_google_cloud.json` (lấy từ thư mục VBot) hoặc dán API Key vào `GOOGLE_CLOUD_TTS_API_KEY` ở Bước 2 (~5.000 ký tự/lần train = miễn phí trong Free Tier).
6. **Bước 4 (Giọng thật):** Chọn toàn bộ ~30 file WAV giọng thật vừa thu (tự nhân `×3`).
7. **Bước 5:** Sinh Hard Negatives tiếng Việt.
8. **Bước 5b (Môi trường thật):** Chọn toàn bộ 40 file trong `recorded_negatives/` (tự lưu vào `real_negative_samples/`, nhân `×3` vào tập Hard Negative và tự trộn làm nhiễu nền ở Bước 7).
9. **Bước 6:** Tải dữ liệu tiếng vang phòng (`MIT RIRs`), nhiễu nền (`AudioSet`, `FMA`) và tập Negative chuẩn (không tải `dinner_party_eval` để tránh tràn RAM).
10. **Bước 7:** Tăng cường âm thanh & tạo Spectrogram mmap.
11. **Bước 8:** Train MixedNet **15.000 bước chia 2 chặng** (`12.000` bước `lr = 0.001` + `3.000` bước cuối `lr = 0.0002` để tinh chỉnh mịn trọng số; `hard_negative`: `sampling_weight = 4.0`, `penalty_weight = 2.0`, `random`; `negative_class_weight = 20`; chọn `maximization_metric = "auc"`). Mất khoảng `15 – 22 phút` trên T4.
12. **Bước 9:** Tự xuất **cả 2 bản** `best_weights` (`{MODEL_ID}_best.tflite`) và `last_weights` (`{MODEL_ID}_last.tflite`) kèm `{MODEL_ID}.json`, **chấm điểm so sánh trực tiếp trên giọng thật + phòng thật**, in gợi ý bản thắng và tải cả 3 file về máy.
13. **Mẹo tiết kiệm quota T4:**
    - Muốn train nối tiếp từ khóa thứ 2 trên cùng tab Colab: chỉ cần quay lên **Bước 2** đổi `MODEL_ID` (Bước 2 tự dọn mẫu cũ, giữ nguyên bộ dữ liệu nền & 40 file môi trường) → chạy Bước `2 → 3 → 4 → 5 → 5b` → **bỏ qua Bước 6** → chạy `7 → 8 → 9` (~15 phút/từ).
    - Tải xong nhớ bấm **Runtime → Disconnect and delete runtime** để Google không tính tiếp thời gian giữ GPU nhàn rỗi.

---

## Phần 3: Nạp model vào VBot (hoặc ESPHome)

1. Xem kết quả so sánh ở Bước 9, chọn bản thắng (`_best.tflite` hoặc `_last.tflite` — thường `_last.tflite` sau chặng hạ `lr = 0.0002` rất sạch) rồi đổi tên thành **`{MODEL_ID}.tflite`** (không dấu).
2. **Nạp vào VBot:**
   - Mở **WebUI VBot → Cấu hình → Hotword Engine → chọn `microWakeWord (Offline)`**.
   - Bấm **Danh Sách Model microWakeWord** → chọn file `.tflite` → bấm **Tải Lên**.
   - Bật công tắc **Kích Hoạt**, đặt **Ngưỡng (`Cutoff`) = `0.95`**, **Cửa sổ trượt = `5` (từ ngắn 2 âm tiết)** hoặc **`6` (từ 2–3 âm tiết)** → bấm **Lưu Cài Đặt Và Restart VBot**.
3. **Nạp vào ESPHome / Home Assistant (tùy chọn):**
   - Dùng chung cặp `{MODEL_ID}.tflite` + `{MODEL_ID}.json` đã tải ở Bước 9 (nhớ tên file `.tflite` phải khớp trường `"model"` trong file `.json`).
