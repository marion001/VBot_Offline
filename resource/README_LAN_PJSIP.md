# LAN calls integrated into VBot

Call control and PJSIP audio are now in the single root module `LAN_Calls.py`.
`LAN_PJSIP.py` has been removed. Import `PJSIPCallManager`, `CallAudio` and
`check_dependencies` from `LAN_Calls`; rebuild `LAN_Calls.so` if distributing
compiled Python extensions. Do not ship the old `LAN_PJSIP.so`.

The existing LAN WebUI, authenticated HTTP control, ringing, buttons and voice
commands remain the call controls. PJSIP provides SIP, G.722, RTP/RTCP and the
jitter buffer. The old raw PCM UDP path is not started by VBot's runtime.

`lan_calls.active` enables startup. When false, no PJSIP binding or call audio
is initialized. Libraries remain under `/home/pi/VBot_AEC3/`; source can move.
The `lan_calls.pjsip.runtime` binding root defaults to
`/home/pi/VBot_AEC3/pjsip`. SIP uses UDP 5060, RTP starts at UDP 40000;
the existing HTTP call controls use TCP 5010. Legacy audio_port is unused.
Control TCP 5010 and SIP UDP 5060 are fixed for every speaker and peer. The WebUI is read-only for these ports; runtime and save handlers normalize older values. Both ends need this
integration; the old terminal SIP test does not implement its authenticated
HTTP invitation/session handshake.

Audio path during a call:

1. Acquire existing VBot processing/mic ownership and audio focus.
2. Read raw PCM from the existing PvRecorder gateway, without wake/STT filters.
3. Apply call capture_gain and one AEC with output normal, NS disabled.
4. Apply the existing shared WebRTC MIC NS/digital AGC once.
5. Pass PCM into PJSIP's audio media port. PJMEDIA AEC is disabled.
6. Feed actual accepted speaker PCM, after output_gain, to call AEC reference.

The music AEC handle is released during the call. Its speaker/reference
transport remains available, and a fresh handle warms up when wake resumes.
No second PvRecorder is constructed. The shared NS/AGC handle persists across
ownership changes and reframes its pending samples for the new owner.
Ending, timeout and errors stop call workers before returning mic ownership
and releasing focus. Existing I2S keepalive services are preserved.

NS, AGC, HPF and AEC library/enabled state come from
`smart_config.audio_processing`. The call AEC ignores music wake_gain and
linear output; call gains/delay/clock correction are in `lan_calls.pjsip`.
Digital gain never changes alsamixer. Call capture_gain defaults to 3 and
output_gain to 0.5. The previous standalone capture gain 10 clipped during
the shared-AGC hardware probe; input gain is reduced before AEC so the AGC
can work with an unclipped signal. Confirm loudness with actual speech.

Start VBot normally with `python3 Start.py`, then use the LAN calls page or
configured call buttons/voice commands. Do not run calls_pjsip_test concurrently
with VBot. An active call owns the mic; wake/STT do not listen during it.

`snapshot()` exposes transport=pjsip, per-call AEC timing, FIFO drops,
underflows, clipping and ALSA underruns. RTP inactivity is measured using
PJSIP packet statistics, not PLC-generated playback frames.

The hardware probe `resource/test_device/Test_LAN_PJSIP.py` exercises the same
production media manager with an independent one-recorder adapter. It does
not initialize VBot, Porcupine, STT, LEDs or the real media focus controller;
full application transitions still require an actual VBot run.

Each peer in resource/call_lan/Devices.json can set `auto_accept: true`.
Missing/false means manual acceptance using a button, WebUI or the existing
voice command. This is the receiving speaker's policy for calls FROM that
peer, never a policy advertised by the caller or network scanner. For example,
on .132 enable auto acceptance for the .175 row to let .132 accept .175 calls.
Save the speaker list and restart VBot to apply changes. Only authenticated,
allowlisted invitations can auto accept. No ringtone is played for auto calls;
busy handling, microphone focus, timeouts and SIP session checks remain active.
# Nhận cuộc gọi và nút Mic

Trong Config.php, `ringtone` chọn chuông cuộc gọi đến, `outgoing_ringtone`
chọn chuông phát trên loa gọi đi trong lúc chờ nhận. Cả hai dùng chung thư mục
`resource/sound/call_ringtone/` và một ô tải file; mỗi select có nút nghe thử
bằng trình duyệt. File ngắn được phát lặp tới khi nhận, từ chối, hủy hoặc hết
`ring_timeout`; chuông dừng từ trạng thái `connecting`, trước khi mở âm thanh gọi.

## Thư viện tùy chọn khi khởi động

VBot kiểm tra wrapper WebRTC Audio Processing 2.1, ABI và các hàm AEC/NS/AGC
trước khi dùng bộ lọc. Nếu thiếu file, thiếu thư viện phụ thuộc hoặc không tương
thích, lần chạy đó dùng mic gốc và bỏ qua bộ lọc; vẫn giữ nguyên Config.json.
Thông báo được in qua hệ thống log và ghi vào resource/log/Vbot_error.log.
Khởi tạo lại recorder không thử nạp lại thư viện thiếu trong cùng lần chạy.

Call LAN kiểm tra thêm Python binding PJSUA2 trước khi mở endpoint/cổng gọi.
Thiếu PJSIP hoặc WebRTC 2.1 thì Call LAN không khởi động, có thông báo lý do
và các chức năng khác của VBot tiếp tục. Cài đủ thư viện rồi khởi động lại
VBot để dùng lại các tính năng đã bật. Không tự cài thư viện hoặc đổi cấu hình
ALSA/dịch vụ âm thanh khi phát hiện thiếu thư viện.

Wake word và conversation bị chặn từ lúc gọi đi (`dialing`), trong lúc kết nối
và suốt cuộc gọi, tới khi mic được giải phóng. Nếu gọi đi thất bại, bị từ chối
hoặc không có người nhận trước khi kết nối thành công, conversation tiếp tục
theo hai tùy chọn `conversation_mode` và `continue_listening_after_commands`.
Kết thúc cuộc gọi đã kết nối hoặc chủ động hủy gọi không tự mở lượt STT mới.

Trong Config.php → Gọi Điện Trong Mạng Nội Bộ, thời gian tự nhận mặc định là
3 giây (có thể chọn 0–30, nhỏ hơn thời gian chờ cuộc gọi). Chỉ các loa có
`auto_accept: true` trong danh sách loa trên thiết bị nhận mới được tự nhận.
Hủy cuộc gọi trong thời gian chờ sẽ hủy việc tự nhận.

`accept_button_active`, `accept_button`, `accept_button_press` chọn nút và
thao tác nhận: `short`, `hold`, `double`. Mặc định WakeUp nhấn nhả; ngưỡng giữ
và khoảng nhấn đúp dùng cấu hình Button. Có thể chọn nút nhấn Encoder khi
đang dùng phần cứng Encoder. Ngoài cuộc gọi đến, nút giữ chức năng thường.

`mic_button_mute` mặc định bật: nhấn nhả Mic chỉ bật/tắt âm thanh gửi trong
cuộc gọi, vẫn nghe bên kia và không thay đổi trạng thái mic toàn hệ thống.
Nếu chọn Mic để kết thúc, nhấn giữ rồi thả để kết thúc; khi lưu, kiểu kết thúc
được chuẩn hóa thành `hold`. Khi bật chức năng này, không chọn Mic làm nút PTT.
Các thiết lập đọc khi khởi động VBot; lưu và khởi động lại để áp dụng.

