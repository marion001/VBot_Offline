"""Protocol clients. All optional imports happen on first use."""
import asyncio
import json
import os
from pathlib import Path
import sys
from urllib.parse import quote_plus

ANDROID_KEYS = dict(volume_up="VOLUME_UP",volume_down="VOLUME_DOWN",mute="VOLUME_MUTE",
                    input="TV_INPUT", forward="MEDIA_FAST_FORWARD", rewind="MEDIA_REWIND",
                    play="MEDIA_PLAY",pause="MEDIA_PAUSE",stop="MEDIA_STOP",next="MEDIA_NEXT",
                    previous="MEDIA_PREVIOUS",ok="DPAD_CENTER",power_off="SLEEP",power_on="WAKEUP",
                    **{k:"DPAD_"+k.upper() for k in ("up","down","left","right")})
NATIVE_KEYS = dict(volume_up="VOLUP",volume_down="VOLDOWN",previous="REWIND",next="FF",
                   ok="ENTER",back="RETURN",power_off="POWEROFF",channel_up="CHUP",channel_down="CHDOWN",
                   input="SOURCE",forward="FF",rewind="REWIND")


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
            self.volume_changed=asyncio.Event()
            self.client.add_volume_info_updated_callback(lambda _: self.volume_changed.set())
            def update(_):
                self.snapshot={"app":self.client.current_app,"power":self.client.is_on,
                               "volume":self.client.volume_info}
            self.client.add_current_app_updated_callback(update)
            self.client.add_is_on_updated_callback(update)
            self.client.add_volume_info_updated_callback(update)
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
            path.chmod(0o600)
        elif self.proto == "samsung":
            from samsungtvws import SamsungTVWS
            path = base/"samsung.key"
            if not path.exists() and not pair:
                raise PermissionError()
            self.client = SamsungTVWS(host=ip,port=8002,name="VBot",timeout=30 if pair else self.timeout,
                                      token_file=str(path),key_press_delay=0.2)
            await asyncio.to_thread(self.client.open)
            if path.exists():
                path.chmod(0o600)
        else:
            raise ValueError()

    async def adjust_android(self,action,value):
        c=self.client
        info=c.volume_info or {}
        top,level=info.get("max"),info.get("level")
        if not isinstance(top,int) or top<=0 or not isinstance(level,int) or not 0<=level<=top:
            return {"problem":"TV chưa cung cấp mức âm lượng."}
        if info.get("muted"):
            return {"problem":"TV đang tắt tiếng. Hãy bật tiếng trước khi chỉnh."}
        goal=round(top*value/100)+(level if action=="adjust_volume" else 0)
        goal=max(0,min(goal,top))
        direction=1 if goal>level else -1
        end=asyncio.get_running_loop().time()+9
        for _ in range(100):
            if direction*(goal-level)<=0 or asyncio.get_running_loop().time()>=end:
                break
            self.volume_changed.clear()
            c.send_key_command("VOLUME_UP" if direction>0 else "VOLUME_DOWN")
            try:
                await asyncio.wait_for(self.volume_changed.wait(),.8)
            except asyncio.TimeoutError:
                return {"problem":"TV chưa xác nhận mức âm lượng mới. Đã dừng gửi phím."}
            current=(c.volume_info or {}).get("level")
            if not isinstance(current,int) or direction*(current-level)<=0:
                return {"problem":"TV không thay đổi âm lượng như yêu cầu."}
            level=current
            await asyncio.sleep(.06)
        return {"percent":round(level*100/top),"reached":level==goal}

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
            if action in ("connected","snapshot"):
                protocol=getattr(c,"_remote_message_protocol",None)
                transport=getattr(protocol,"transport",None)
                if not transport or transport.is_closing() or protocol.on_con_lost.done():
                    return False
                if action=="connected":
                    return True
                return getattr(self,"snapshot",None) or {"app":c.current_app,"power":c.is_on,"volume":c.volume_info}
            if action == "status":
                if not c.current_app and c.is_on:
                    await asyncio.sleep(.25)
                return {"app":c.current_app,"power":c.is_on,"volume":c.volume_info}
            if action=="power_on":
                # The connection may already have woken the display.
                if c.is_on is not True:
                    c.send_key_command("WAKEUP")
                consecutive = 0
                for _ in range(32):
                    await asyncio.sleep(.25)
                    consecutive = consecutive + 1 if c.is_on is True else 0
                    if consecutive >= 8:
                        return {"power":True}
                return {"power":False if c.is_on is False else None}
            if action=="power_off" and getattr(self,"bravia",False):
                # POWER toggles on BRAVIA. Never toggle on unknown state or retry.
                for _ in range(10):
                    if c.is_on is not None:
                        break
                    await asyncio.sleep(.1)
                if c.is_on is False:
                    return {"power":False}
                if c.is_on is not True:
                    return {"problem":"TV chưa báo trạng thái nguồn. Chưa gửi phím nguồn để tránh bật lại TV."}
                c.send_key_command("POWER")
                for _ in range(32):
                    await asyncio.sleep(.25)
                    if c.is_on is False:
                        return {"power":False}
                return {"power":None}
            if action in ("adjust_volume","set_volume"):
                return await self.adjust_android(action,value)
            if action=="search":
                c.send_launch_app_command("https://www.youtube.com/results?search_query="+quote_plus(value))
            elif action=="text":
                keys={" ":"SPACE",".":"PERIOD","-":"MINUS"}
                for char in value:
                    c.send_key_command("KEYCODE_"+keys.get(char,char.upper()))
                    await asyncio.sleep(.08)
            elif action == "open_app":
                c.send_launch_app_command(value)
            elif action in ("channel","digit"):
                for digit in str(value):
                    c.send_key_command("KEYCODE_"+digit)
                    await asyncio.sleep(.14)
                if action=="channel":
                    c.send_key_command("DPAD_CENTER")
            elif action=="hdmi":
                c.send_key_command("TV_INPUT_HDMI_"+str(value))
            elif action == "youtube":
                c.send_launch_app_command("https://www.youtube.com/watch?v="+value)
            else:
                c.send_key_command(ANDROID_KEYS.get(action,action.upper()))
            await asyncio.sleep(0.1)
        elif self.proto == "google_cast":
            m = c.media_controller
            if action == "status":
                info={"app":c.app_display_name,"state":m.status.player_state,"title":m.status.title,"artist":m.status.artist}
                level=getattr(c.status,"volume_level",None)
                if isinstance(level,(int,float)) and 0<=level<=1:
                    info["volume"]=dict(level=round(level*100),max=100,muted=getattr(c.status,"volume_muted",None))
                return info
            if action == "youtube":
                if not self.youtube:
                    from pychromecast.controllers.youtube import YouTubeController
                    self.youtube = YouTubeController()
                    c.register_handler(self.youtube)
                controller = self.youtube
                if not getattr(controller, "_session", None):
                    from ..core import TVError
                    for attempt in range(2):
                        await asyncio.to_thread(controller.start_session_if_none)
                        if getattr(controller, "_screen_id", None) or attempt:
                            break
                        await asyncio.sleep(0.6)
                    if not getattr(controller, "_screen_id", None):
                        raise TVError("YouTube trên TV chưa trả mã phiên Cast. Hãy ghép đôi và chọn Android TV nếu TV hỗ trợ.")
                await asyncio.to_thread(controller.play_video,value)
            elif action == "play_url":
                await asyncio.to_thread(m.play_media,value,"audio/mpeg")
            elif action == "seek":
                position=m.status.adjusted_current_time
                if position is None or not m.status.supports_seek:
                    from ..core import TVError
                    raise TVError("Nội dung Cast hiện tại không hỗ trợ tua.")
                await asyncio.to_thread(m.seek,max(0,position+value))
            elif action == "adjust_volume":
                level=c.status.volume_level
                if level is None:
                    return {"problem":"Cast chưa báo mức âm lượng."}
                await asyncio.to_thread(c.set_volume,max(0,min(1,level+value/100)))
            elif action == "set_volume":
                await asyncio.to_thread(c.set_volume,value/100)
            elif action == "mute":
                await asyncio.to_thread(c.set_volume_muted,True)
            elif action in ("volume_up","volume_down"):
                await asyncio.to_thread(getattr(c,action))
            else:
                await asyncio.to_thread(getattr(m,action))
        elif self.proto == "lg_webos":
            if action == "connected":
                return c.is_connected()
            if action == "status":
                app = await c.get_current_app()
                volume = {}
                if type(c.volume) is int and 0 <= c.volume <= 100:
                    volume.update(level=c.volume, max=100)
                if type(c.muted) is bool:
                    volume["muted"] = c.muted
                return {"app":app if c.is_on is not False else None, "volume":volume, "power":c.is_on}
            if action == "open_app":
                await c.launch_app(value)
                return
            if action in ("digit","channel"):
                for digit in str(value):
                    await c.button(digit)
                if action=="channel":
                    await c.button("ENTER")
                return
            if action == "hdmi":
                await c.set_input("HDMI_" + str(value))
                return
            if action in ("channel_up","channel_down","forward","rewind","stop"):
                await getattr(c, "fast_forward" if action=="forward" else action)()
                return
            if action == "youtube":
                await c.launch_app_with_content_id("youtube.leanback.v4","v="+value)
            elif action == "set_volume":
                await c.set_volume(value)
            elif action == "mute":
                muted = await c.get_muted()
                if type(muted) is not bool:
                    raise ConnectionError("No mute state")
                await c.set_mute(not muted)
            elif action in ("power_off","volume_up","volume_down","pause","play"):
                await getattr(c,action)()
            else:
                await c.button({"ok":"ENTER","next":"FASTFORWARD","previous":"REWIND"}.get(action,action.upper()))
        elif self.proto == "samsung":
            if action == "connected":
                return bool(c.connection and c.connection.connected)
            if action == "status":
                if not c.connection or not c.connection.connected:
                    raise ConnectionError("TV disconnected")
                info = await asyncio.wait_for(asyncio.to_thread(c.rest_device_info), 4)
                state = str((info.get("device") or {}).get("PowerState", "")).lower()
                power = {"on":True,"off":False,"standby":False}.get(state)
                result = {"connected":True, "power":power}
                if power is True:
                    app = info["device"].get("currentApp")
                    if isinstance(app,str) and app.strip():
                        result["app"] = app[:120]
                return result
            if action == "open_app":
                await asyncio.to_thread(c.run_app,value)
                return
            if action in ("digit","channel"):
                for digit in str(value):
                    await asyncio.to_thread(c.send_key, "KEY_"+digit)
                if action == "channel":
                    await asyncio.to_thread(c.send_key, "KEY_ENTER")
                return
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
    # Reserve stdout exclusively for replies, including during optional imports.
    replies = sys.stdout
    sys.stdout = sys.stderr
    # The adapter directory only supplies protobuf on legacy installations.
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
                    client.bravia = p.get("bravia") is True
                    await client.open(p["pair"])
                    result = None
                else:
                    result = await client.send(p["op"],p.get("value"))
                print(json.dumps({"ok":True,"data":result}),file=replies,flush=True)
            except Exception as e:
                print(json.dumps({"error":type(e).__name__}),file=replies,flush=True)
    finally:
        if client:
            await client.close()


if __name__ == "__main__":
    asyncio.run(android_worker())
