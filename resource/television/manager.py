import asyncio
import contextlib
import json
import re
import shutil
import sys
import time
from pathlib import Path
from urllib.parse import urlsplit
from . import core
from .core import TVError
from .adapters import http_tv
from .adapters.remote import Remote


def bounded(value,low,high):
    return max(low,min(high,int(value)))


class Android:
    proc = None

    async def open(self, device, folder, timeout, pair):
        self.proc = await asyncio.create_subprocess_exec(
            sys.executable,"-B",str(Path(__file__).parent/"adapters/remote.py"),
            stdin=asyncio.subprocess.PIPE,stdout=asyncio.subprocess.PIPE,
            stderr=asyncio.subprocess.DEVNULL)
        await self.send("open",host=device["ip"],folder=str(folder),timeout=timeout,pair=pair)

    async def send(self,action,value=None,**kw):
        self.proc.stdin.write((json.dumps(dict(op=action,value=value,**kw))+"\n").encode())
        await self.proc.stdin.drain()
        reply = json.loads(await self.proc.stdout.readline())
        if reply.get("error") in ("ModuleNotFoundError","ImportError"):
            raise ImportError()
        if not reply.get("ok"):
            raise TVError("Không kết nối được Android TV. Kiểm tra ghép đôi và mã PIN.")
        return reply.get("data")

    async def close(self):
        if self.proc and self.proc.returncode is None:
            self.proc.stdin.close()
            try:
                await asyncio.wait_for(self.proc.wait(),1)
            except asyncio.TimeoutError:
                self.proc.kill()
                await self.proc.wait()


async def video_id(query, cfg):
    if re.fullmatch(r"[A-Za-z0-9_-]{11}", query):
        return query
    if query.startswith(("http://","https://")):
        from urllib.parse import parse_qs
        u = urlsplit(query)
        video = u.path.strip("/") if u.hostname=="youtu.be" else parse_qs(u.query).get("v",[""])[0]
        if u.hostname in ("youtube.com","www.youtube.com","m.youtube.com","youtu.be") and re.fullmatch(r"[A-Za-z0-9_-]{11}",video):
            return video
        raise TVError("Liên kết YouTube không hợp lệ.")
    key = cfg.get("media_player",{}).get("youtube",{}).get("google_apis_key")
    if not key:
        raise TVError("Cấu hình Google API YouTube hoặc nhập ID video.")
    import aiohttp
    async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=8)) as s:
        async with s.get("https://www.googleapis.com/youtube/v3/search",allow_redirects=False,
                         params=dict(q=query,key=key,type="video",part="id",maxResults=1)) as r:
            if r.status != 200:
                raise TVError("Tìm kiếm YouTube thất bại. Kiểm tra khóa và hạn mức API.")
            items = (await r.json()).get("items",[])
            if not items:
                raise TVError("Không tìm thấy video phù hợp.")
            return items[0]["id"]["videoId"]


def ir_send(cfg,name):
    from Lib_VBot_RP2040 import control
    path = Path(cfg.get("internal_ir",{}).get("json_file","resource/internal_ir/commands.json"))
    matches = [c["data"] for c in json.loads(path.read_text(encoding="utf8"))["commands"]
               if c.get("name")==name and c.get("active",True)]
    if len(matches)!=1:
        raise TVError("Kiểm tra tên lệnh IR đã học.")
    control({"action":"ir_send","command":matches[0]})


class Manager:
    def __init__(self):
        self.clients = {}
        self.timers = {}
        self.pending = set()
        self.scan = None
        self.busy = set()

    async def drop(self,uid):
        timer = self.timers.pop(uid,None)
        if timer:
            timer.cancel()
        self.pending.discard(uid)
        entry = self.clients.pop(uid,None)
        if entry:
            with contextlib.suppress(Exception):
                await asyncio.wait_for(entry[1].close(),3)

    async def close(self):
        if self.scan and not self.scan.done():
            self.scan.cancel()
            await asyncio.gather(self.scan,return_exceptions=True)
        await asyncio.gather(*(self.drop(uid) for uid in list(self.clients)))

    def expire(self,uid,seconds):
        if seconds > 0:
            def expire_now():
                if uid in self.busy:
                    self.expire(uid,1)
                else:
                    asyncio.create_task(self.drop(uid))
            self.timers[uid] = asyncio.get_running_loop().call_later(seconds,expire_now)

    async def run(self,p,cfg,admin=False):
        if not isinstance(p,dict):
            raise TVError("Yêu cầu không hợp lệ.")
        settings = dict(core.DEFAULTS,**cfg.get("television",{}))
        op = p.get("action")
        if not admin and op not in ("list","control"):
            raise TVError("Chỉ quản lý thiết bị từ WebUI.")
        devices = core.read()
        if op=="list":
            return dict(devices=list(devices.values()),active=settings["active"],caps=core.CAPS,
                        default_device=settings["default_device"])
        if not settings["active"]:
            raise TVError("Bật Television trong Config.php và khởi động lại VBot.")
        if op=="scan":
            if self.scan is None or self.scan.done():
                self.scan = asyncio.create_task(core.discover(bounded(settings["discovery_timeout"],2,15)))
            return await asyncio.shield(self.scan)
        if op in ("save","delete"):
            nets = await asyncio.to_thread(core.interfaces)
            with core.locked("registry"):
                devices = core.read()
                if op=="save":
                    device = core.record(p,devices,nets)
                    uid = device["id"]
                else:
                    uid = p.get("id")
                    if uid not in devices:
                        raise TVError("TV không tồn tại.")
                with core.locked(uid):
                    await self.drop(uid)
                    old = devices.pop(uid,None)
                    if op=="save":
                        devices[uid] = device
                    core.write(devices)
                    if old and (op=="delete" or old["ip"]!=device["ip"] or old.get("identity")!=device.get("identity")):
                        folder = core.directory()/uid
                        if folder.exists():
                            shutil.rmtree(folder)
            return dict(id=uid,message="Đã lưu danh sách TV.")
        if op not in ("control","pair","pin","cancel"):
            raise TVError("Thao tác không hợp lệ.")
        d = core.select(devices,p.get("id") or p.get("target",""),settings["default_device"])
        uid = d["id"]
        with core.locked(uid):
            if core.read().get(uid)!=d:
                raise TVError("Thông tin TV đã thay đổi. Hãy thử lại.")
            self.busy.add(uid)
            try:
                return await self.execute(d,p,settings,cfg,admin)
            finally:
                self.busy.discard(uid)

    async def execute(self,d,p,s,cfg,admin):
        uid,ip = d["id"],d["ip"]
        op = p["action"]
        action = p.get("command") if op=="control" else op
        if op=="cancel":
            await self.drop(uid)
            return dict(message="Đã đóng kết nối.")
        if uid in self.pending and op not in ("pin","pair"):
            raise TVError("Đang chờ PIN Android TV.")
        if op=="pin" and uid not in self.pending:
            raise TVError("Phiên ghép đôi đã hết. Hãy ghép lại.")
        protocols = d["protocols"]
        proto = "android_tv" if op=="pin" else p.get("protocol")
        if proto and proto not in protocols:
            raise TVError("Giao thức chưa được gán cho TV.")
        nets = await asyncio.to_thread(core.interfaces) if ip else []
        if ip:
            core.local_ip(ip,nets)
        if not proto and protocols==["ir"]:
            proto="ir"
        if not proto and action=="power_on" and d.get("mac") and ip:
            http_tv.wake(d["mac"],nets,ip)
            return dict(message="Đã gửi Wake-on-LAN, chưa xác nhận nguồn.",protocol="wol")
        if not proto:
            order = list(protocols)
            if action in ("youtube","play_url") and "google_cast" in order:
                order.remove("google_cast")
                order.insert(0,"google_cast")
            proto = next((x for x in order if action in core.CAPS[x]),None)
            if not proto and s["ir_fallback"] and "ir" in protocols:
                proto = "ir"
        value = p.get("value")
        if proto=="ir" and action in d["ir"]:
            await asyncio.to_thread(ir_send,cfg,d["ir"][action])
            return dict(message="Đã gửi IR, chưa xác nhận trạng thái.",protocol=proto)
        if not proto or (action not in core.CAPS[proto] and not (op=="pair" and proto in ("android_tv","sony","lg_webos","samsung")) and op!="pin"):
            raise TVError("TV chưa hỗ trợ lệnh này qua giao thức đã chọn.")
        if action=="set_volume":
            if type(value) is not int or not 0<=value<=100:
                raise TVError("Âm lượng hợp lệ từ 0 đến 100.")
        if op=="pin" and not re.fullmatch("[0-9a-fA-F]{6}",str(value)):
            raise TVError("PIN Android TV gồm 6 ký tự.")
        if op=="pair" and proto=="sony" and not re.fullmatch("[ -~]{1,64}",str(value or "")):
            raise TVError("Nhập PSK Sony.")
        if action in ("youtube","play_url") and s["auto_power_on"] and d.get("mac") and ip:
            http_tv.wake(d["mac"],nets,ip)
        if action=="youtube":
            if not isinstance(value,str) or not 0<len(value.strip())<=250:
                raise TVError("Nhập tên hoặc ID video.")
            value = await video_id(value.strip(),cfg)
        if action=="play_url":
            u = urlsplit(str(value))
            if not admin or u.scheme not in ("http","https") or not u.hostname or u.username or not u.path.lower().endswith(".mp3"):
                raise TVError("Chỉ nhập URL MP3 trực tiếp từ WebUI.")
        folder = core.directory()/uid
        folder.mkdir(mode=0o700,exist_ok=True)
        timeout = bounded(s["connection_timeout"],2,15)
        limit = bounded(s["command_timeout"],2,20)
        if proto == "google_cast" and action == "youtube":
            # PyChromecast can spend 10 seconds negotiating the MDX screen ID.
            limit = max(limit, 25)
        keep = bounded(s["keep_alive"],-1,3600)
        timer = self.timers.pop(uid,None)
        if timer:
            timer.cancel()
        data = None
        try:
            if proto in ("sony","dlna"):
                await self.drop(uid)
                data = await asyncio.wait_for(http_tv.command(proto,ip,action,value,folder,limit),limit)
            else:
                signature = (proto,ip,d.get("identity"))
                if op=="pair" or self.clients.get(uid,(None,))[0]!=signature:
                    await self.drop(uid)
                    if proto=="android_tv":
                        client = Android()
                        opening = client.open(d,folder,timeout,op=="pair")
                    else:
                        client = Remote(proto,ip,folder,timeout)
                        opening = client.open(op=="pair")
                    self.clients[uid]=(signature,client)
                    try:
                        await asyncio.wait_for(opening,35 if op=="pair" else timeout)
                    except (OSError,asyncio.TimeoutError) as exc:
                        if not s["auto_reconnect"] or op=="pair" or isinstance(exc,PermissionError):
                            raise
                        # Retry only the connection. Never replay a submitted command.
                        await self.drop(uid)
                        await asyncio.sleep(1)
                        client = Android() if proto=="android_tv" else Remote(proto,ip,folder,timeout)
                        self.clients[uid]=(signature,client)
                        opening = client.open(d,folder,timeout,False) if proto=="android_tv" else client.open()
                        await asyncio.wait_for(opening,timeout)
                client = self.clients[uid][1]
                if op=="pair" and proto=="android_tv":
                    self.pending.add(uid)
                    self.expire(uid,90)
                    return dict(pin_required=True,message="Nhập mã trên TV trong 90 giây.")
                if op!="pair":
                    data = await asyncio.wait_for(client.send(action,value),limit)
                if op=="pin":
                    self.pending.discard(uid)
                if keep==0:
                    await self.drop(uid)
                else:
                    self.expire(uid,keep)
        except BaseException:
            await self.drop(uid)
            raise
        message = "Đã gửi lệnh tới "+d["name"]+"."
        if op in ("pair","pin"):
            message = "Đã ghép đôi "+d["name"]+"."
        elif action=="status":
            message = "Trạng thái "+d["name"]+": "+json.dumps(data,ensure_ascii=False)
        return dict(message=message,device_id=uid,protocol=proto,status=data,verified=action=="status" and bool(data))
