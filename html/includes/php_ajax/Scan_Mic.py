#Code By: Vũ Tuyển
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

import json
from pathlib import Path

def connected_hubs(root=Path("/proc/asound")):
    count = 0
    for card in root.glob("card[0-9]*"):
        try:
            if (card / "usbid").read_text().strip().lower() != "cafe:40a3":
                continue
            stream = (card / "stream0").read_text(errors="replace")
            if "VBot One Hub" in stream and "Capture:" in stream:
                count += 1
        except OSError:
            continue  # Card removed during enumeration.
    return count

def connected_lites(root=Path("/proc/asound")):
    ids = []
    for card in root.glob("card[0-9]*"):
        try:
            if ((card / "usbid").read_text().strip().lower() == "2886:0019"
                    and "Capture:" in (card / "stream0").read_text(errors="replace")):
                ids.append((card / "id").read_text().strip())
        except OSError:
            continue
    return ids


def microphone_choices(devices):
    hubs = connected_hubs()
    lites = connected_lites()
    # PvRecorder uses the original index even when ALSA exposes empty hints.
    for index, device in enumerate(devices or ()):
        name = (device or "").strip()
        if (name.startswith("VBot ") and name.endswith(" USB Speaker")) or (
                name.startswith("vbot_") and name.endswith("_speaker")):
            continue
        if not name or name in (
            "VBot One Hub USB Speaker",
            "Discard all samples (playback) or generate zero samples (capture)",
        ):
            continue
        if name in ("VBot ReSpeaker Lite USB Microphone", "vbot_respeaker_lite_microphone"):
            if len(lites) != 1:
                continue
            name = "VBot ReSpeaker Lite USB Microphone • ALSA Mixer (Khuyên dùng)"
        elif name == "ReSpeaker Lite, USB Audio":
            if not lites:
                continue
            name = "ReSpeaker Lite • Mic trực tiếp (PvRecorder)"
        elif name == "VBot One Hub, USB Audio":
            if not hubs:
                continue
            name = "VBot One Hub - USB • Mic trực tiếp (PvRecorder)"
        elif name in ("VBot One Hub USB Microphone", "vbot_hub_microphone"):
            if hubs != 1:
                continue
            name = "VBot One Hub USB Microphone • ALSA Mixer (Khuyên Dùng)"
        yield {"ID": index, "Tên": name}

def show_micro_devices():
    try:
        from pvrecorder import PvRecorder
        devices = list(microphone_choices(PvRecorder.get_available_devices()))
        
        if devices:
            devices_list = [{"ID": -1, "Tên": "Sử Dụng Mặc Định Trên Hệ Thống"}]
            devices_list.extend(devices)
            response = {
                "success": True,
                "message": "Danh sách thiết bị Micro được lấy thành công.",
                "devices": devices_list
            }
        else:
            response = {
                "success": False,
                "message": "Không tìm thấy thiết bị Micro nào.",
                "devices": []
            }
        
    except Exception as e:
        response = {
            "success": False,
            "message": f"Đã xảy ra lỗi: {str(e)}",
            "devices": []
        }
    
    # Trả về chuỗi JSON
    return json.dumps(response, ensure_ascii=False, indent=4)

# Gọi hàm và in kết quả JSON
if __name__ == "__main__":
    print(show_micro_devices())
