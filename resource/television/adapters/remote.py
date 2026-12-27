"""Protocol clients. All optional imports happen on first use."""
import asyncio
import json
import os
from pathlib import Path
import sys

ANDROID_KEYS = dict(volume_up="VOLUME_UP",volume_down="VOLUME_DOWN",mute="VOLUME_MUTE",
                    play="MEDIA_PLAY",pause="MEDIA_PAUSE",stop="MEDIA_STOP",next="MEDIA_NEXT",
                    previous="MEDIA_PREVIOUS",ok="DPAD_CENTER",power_off="SLEEP",power_on="WAKEUP",
                    **{k:"DPAD_"+k.upper() for k in ("up","down","left","right")})
NATIVE_KEYS = dict(volume_up="VOLUP",volume_down="VOLDOWN",previous="REWIND",next="FF",
                   ok="ENTER",back="RETURN",power_off="POWEROFF")


class Remote:
    client = None
    youtube = None
    pending = False

    def __init__(self, proto, host, folder, timeout):
        self.proto, self.host, self.folder, self.timeout = proto, host, Path(folder), timeout
        self.folder.mkdir(mode=0o700,parents=True,exist_ok=True)

    async def open(self, pair=False):
        ip, base = self.host, self.folder
        if self.proto == "android_tv":
            from androidtvremote2 import AndroidTVRemote
            self.client = AndroidTVRemote("VBot",str(base/"cert.pem"),str(base/"key.pem"),ip)
            await self.client.async_generate_cert_if_missing()
            if pair:
                await self.client.async_start_pairing()
                self.pending = True
            else:
                await self.client.async_connect()
        elif self.proto == "google_cast":
            import pychromecast
            self.client = await asyncio.to_thread(pychromecast.get_chromecast_from_host,
                (ip,8009,None,None,"VBot TV"), tries=1, timeout=self.timeout)
            await asyncio.to_thread(self.client.wait,timeout=self.timeout)
            if self.client.status is None:
                raise ConnectionError()
        elif self.proto == "lg_webos":
            from aiowebostv import WebOsClient
            path = base/"lg.key"
            key = path.read_text() if path.exists() else None
            if not key and not pair:
                raise PermissionError()
            self.client = WebOsClient(ip,client_key=key,timeout_connect=self.timeout)
            await self.client.connect()
            if not self.client.client_key:
                raise PermissionError()
            path.write_text(self.client.client_key)
        elif self.proto == "samsung":
            from samsungtvws import SamsungTVWS
            path = base/"samsung.key"
            if not path.exists() and not pair:
                raise PermissionError()
            self.client = SamsungTVWS(host=ip,port=8002,name="VBot",timeout=30 if pair else self.timeout,
                                      token_file=str(path),key_press_delay=0.2)
            await asyncio.to_thread(self.client.open)
        else:
            raise ValueError()

    async def send(self, action, value):
        c = self.client
        if action == "pin":
            if not self.pending:
                raise PermissionError()
            await c.async_finish_pairing(value)
            self.pending = False
            await c.async_connect()
            return
        if self.pending:
            raise PermissionError()
        if self.proto == "android_tv":
            if action == "status":
                return {"app":c.current_app}
            if action == "youtube":
                c.send_launch_app_command("https://www.youtube.com/watch?v="+value)
            else:
                c.send_key_command(ANDROID_KEYS.get(action,action.upper()))
            await asyncio.sleep(0.1)
        elif self.proto == "google_cast":
            m = c.media_controller
            if action == "status":
                return {"app":c.app_display_name,"state":m.status.player_state}
            if action == "youtube":
                if not self.youtube:
                    from pychromecast.controllers.youtube import YouTubeController
                    self.youtube = YouTubeController()
                    c.register_handler(self.youtube)
                controller = self.youtube
                if not getattr(controller, "_session", None):
                    from ..core import TVError
                    await asyncio.to_thread(controller.start_session_if_none)
                    if not getattr(controller, "_screen_id", None):
                        raise TVError("YouTube trên TV chưa trả mã phiên Cast. Hãy ghép đôi và chọn Android TV nếu TV hỗ trợ.")
                await asyncio.to_thread(controller.play_video,value)
            elif action == "play_url":
                await asyncio.to_thread(m.play_media,value,"audio/mpeg")
            elif action == "set_volume":
                await asyncio.to_thread(c.set_volume,value/100)
            elif action == "mute":
                await asyncio.to_thread(c.set_volume_muted,True)
            elif action in ("volume_up","volume_down"):
                await asyncio.to_thread(getattr(c,action))
            else:
                await asyncio.to_thread(getattr(m,action))
        elif self.proto == "lg_webos":
            if action == "status":
                return {"app":await c.get_current_app()}
            if action == "youtube":
                await c.launch_app_with_content_id("youtube.leanback.v4","v="+value)
            elif action == "set_volume":
                await c.set_volume(value)
            elif action == "mute":
                await c.set_mute(True)
            elif action in ("power_off","volume_up","volume_down","pause","play"):
                await getattr(c,action)()
            else:
                await c.button({"ok":"ENTER","next":"FASTFORWARD","previous":"REWIND"}.get(action,action.upper()))
        elif self.proto == "samsung":
            if action == "status":
                return {"connected":bool(self.client.connection and self.client.connection.connected)}
            await asyncio.to_thread(c.send_key,"KEY_"+NATIVE_KEYS.get(action,action.upper()))

    async def close(self):
        if not self.client:
            return
        if self.proto == "lg_webos":
            await self.client.disconnect()
        elif self.proto == "samsung":
            await asyncio.to_thread(self.client.close)
        elif self.proto == "google_cast":
            await asyncio.to_thread(self.client.disconnect,timeout=2)
        else:
            self.client.disconnect()


async def android_worker():
    # Private import path prevents loading the Android protobuf runtime into VBot.
    sys.path.insert(0,str(Path.home()/".local/share/vbot/television/android_tv"))
    os.umask(0o077)
    client = None
    try:
        while True:
            line = await asyncio.to_thread(sys.stdin.readline)
            if not line:
                break
            p = json.loads(line)
            try:
                if p["op"] == "open":
                    client = Remote("android_tv",p["host"],p["folder"],p["timeout"])
                    await client.open(p["pair"])
                    result = None
                else:
                    result = await client.send(p["op"],p.get("value"))
                print(json.dumps({"ok":True,"data":result}),flush=True)
            except Exception as e:
                print(json.dumps({"error":type(e).__name__}),flush=True)
    finally:
        if client:
            await client.close()


if __name__ == "__main__":
    asyncio.run(android_worker())
