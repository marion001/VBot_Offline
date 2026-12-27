import asyncio
import contextlib
import hashlib
import json
import re
import shutil
import sys
import time
import math
from datetime import datetime, timedelta
from pathlib import Path
from urllib.parse import urlsplit
from . import core
from .core import TVError, bounded
from .adapters import http_tv
from .adapters.remote import Remote


def android_paired(folder, confirm=False):
    """A generated certificate alone does not mean the TV accepted the PIN."""
    try:
        if not (folder/"key.pem").is_file():
            return False
        fingerprint = hashlib.sha256((folder/"cert.pem").read_bytes()).hexdigest()
        marker = folder/"android.paired"
        if confirm:
            marker.write_text(fingerprint, encoding="ascii")
        return marker.read_text(encoding="ascii") == fingerprint
    except (OSError, UnicodeError):
        return False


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
        line = await self.proc.stdout.readline()
        if not line:
            raise TVError("Trình điều khiển Android TV đã dừng. Kiểm tra thư viện Android TV trên loa.")
        try:
            reply = json.loads(line)
        except (ValueError, UnicodeError) as exc:
            raise TVError("Trình điều khiển Android TV trả phản hồi không hợp lệ. Hãy mở lại kết nối.") from exc
        if not isinstance(reply,dict):
            raise TVError("Phản hồi Android TV không đúng định dạng.")
        if reply.get("error") in ("ModuleNotFoundError","ImportError"):
            raise ImportError()
        if reply.get("error")=="InvalidAuth":
            raise TVError("TV chưa chấp nhận khóa. Chọn Android TV / Google TV và ghép đôi lại.")
        if action=="open" and reply.get("error") in ("ConnectionClosed","ConnectionRefusedError","CannotConnect","TimeoutError"):
            raise ConnectionError("Android TV offline")
        if reply.get("error") in ("ConnectionClosed","ConnectionRefusedError","CannotConnect"):
            raise TVError("TV đã đóng hoặc từ chối kết nối. Kiểm tra TV và dịch vụ Android TV Remote.")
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
        self.sleep_jobs = {}
        self.wake_jobs = {}
        self.last_discovery = {}
        self.samples = {}
        self.networks = (0,[])

    def cancel_sleep(self,uid):
        job=self.sleep_jobs.pop(uid,None)
        if job and job[0] is not asyncio.current_task():
            job[0].cancel()

    def cancel_wake(self,uid):
        job=self.wake_jobs.pop(uid,None)
        if job and job[0] is not asyncio.current_task():
            job[0].cancel()

    async def wake_later(self,uid,minutes,cfg,mac):
        try:
            await asyncio.sleep(minutes*60)
            d=core.read().get(uid)
            if d and d.get("mac")==mac and self.wake_jobs.get(uid,(None,))[0] is asyncio.current_task():
                await self.run(dict(action="control",id=uid,command="power_on"),cfg)
        except Exception as exc:
            import logging
            logging.getLogger("vbot.television").warning("TV wake timer: %s",type(exc).__name__)
        finally:
            if self.wake_jobs.get(uid,(None,))[0] is asyncio.current_task():
                self.wake_jobs.pop(uid,None)

    async def sleep_off(self,uid,minutes,cfg):
        try:
            await asyncio.sleep(minutes*60)
            await self.run(dict(action="control",id=uid,command="power_off"),cfg)
        except Exception as exc:
            import logging
            logging.getLogger("vbot.television").warning("TV sleep timer: %s",type(exc).__name__)
        finally:
            if self.sleep_jobs.get(uid,(None,))[0] is asyncio.current_task():
                self.sleep_jobs.pop(uid,None)

    async def refresh_ip(self,d,nets):
        identity=d.get("identity","")
        if not re.search(r"[0-9a-f]{32}\._googlecast\._tcp\.local\.$|^uuid:[0-9a-f-]{32,36}(?:::|$)",identity,re.I):
            return d
        now=time.monotonic()
        if now-self.last_discovery.get(identity,-30)<30:
            return d
        self.last_discovery={key:t for key,t in self.last_discovery.items() if now-t<30}
        self.last_discovery[identity]=now
        if self.scan is None or self.scan.done():
            self.scan=asyncio.create_task(core.discover(3))
        found=await asyncio.shield(self.scan)
        def stable_id(value):
            return str(value).split("::",1)[0].casefold()
        hits=[x for x in found["devices"] if stable_id(x.get("identity"))==stable_id(identity)]
        if len(hits)!=1 or hits[0]["ip"]==d["ip"]:
            return d
        ip=core.local_ip(hits[0]["ip"],nets)
        with core.locked("registry"):
            devices=core.read()
            if devices.get(d["id"])!=d or any(x["ip"]==ip for x in devices.values()):
                return d
            devices[d["id"]]=dict(d,ip=ip)
            core.write(devices)
            return devices[d["id"]]

    async def drop(self,uid):
        self.samples.pop(uid,None)
        timer = self.timers.pop(uid,None)
        if timer:
            timer.cancel()
        self.pending.discard(uid)
        entry = self.clients.pop(uid,None)
        if entry:
            with contextlib.suppress(Exception):
                await asyncio.wait_for(entry[1].close(),3)

    async def close(self):
        tasks=[job[0] for registry in (self.wake_jobs,self.sleep_jobs) for job in registry.values()]
        for uid in list(self.wake_jobs):
            self.cancel_wake(uid)
        for uid in list(self.sleep_jobs):
            self.cancel_sleep(uid)
        if tasks:
            await asyncio.gather(*tasks,return_exceptions=True)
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
            rows = [dict(d, spoken_name=core.spoken_name(d), pin_pending=admin and uid in self.pending,
                         wake_until=self.wake_jobs.get(uid,(None,None))[1],
                         sleep_until=self.sleep_jobs.get(uid,(None,None))[1],
                         paired=[proto for proto,file in (("samsung","samsung.key"),("lg_webos","lg.key"))
                                 if proto in d["protocols"] and (core.directory()/uid/file).is_file()],
                         android_paired="android_tv" in d["protocols"] and
                         android_paired(core.directory()/uid)) for uid,d in devices.items()]
            return dict(devices=rows,active=settings["active"],caps=core.CAPS,
                        apps={k:v[0] for k,v in core.ANDROID_APPS.items()},
                        default_device=settings["default_device"])
        if not settings["active"]:
            raise TVError("Bật Television trong Config.php và khởi động lại VBot.")
        if op=="scan":
            if self.scan is None or self.scan.done():
                self.scan = asyncio.create_task(core.discover(bounded(settings["discovery_timeout"],2,15,core.DEFAULTS["discovery_timeout"])))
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
                        if device["room_default"]:
                            for other in devices.values():
                                if core.normalize(other["room"])==core.normalize(device["room"]):
                                    other["room_default"]=False
                        devices[uid] = device
                    core.write(devices)
                    self.cancel_wake(uid)
                    self.cancel_sleep(uid)
                    if old and (op=="delete" or old["ip"]!=device["ip"] or old.get("identity")!=device.get("identity")):
                        folder = core.directory()/uid
                        if folder.exists():
                            shutil.rmtree(folder)
            return dict(id=uid,message="Đã lưu danh sách TV.")
        if op not in ("control","pair","pin","cancel"):
            raise TVError("Thao tác không hợp lệ.")
        if op=="control" and p.get("command")=="all_off":
            if not devices:
                raise TVError("Chưa lưu TV nào.")
            async def off(key):
                try:
                    await self.run(dict(action="control",id=key,command="power_off"),cfg)
                    return 1
                except Exception:
                    return 0
            count=sum(await asyncio.gather(*(off(key) for key in devices)))
            return dict(message=f"Đã gửi lệnh tắt tới {count} trên {len(devices)} tivi.")
        d = core.select(devices,p.get("id") or p.get("target",""),settings["default_device"])
        uid = d["id"]
        sample=self.samples.get(uid)
        if p.get("command")=="status" and sample and sample[:2]==(admin,p.get("protocol")) and time.monotonic()-sample[2]<1.5:
            return sample[3]
        if p.get("command")!="status":
            self.samples.pop(uid,None)
        if uid in self.busy and p.get("command")!="status":
            for _ in range(40):
                await asyncio.sleep(.05)
                if uid not in self.busy:
                    break
        with core.locked(uid):
            if core.read().get(uid)!=d:
                raise TVError("Thông tin TV đã thay đổi. Hãy thử lại.")
            self.busy.add(uid)
            try:
                result=await self.execute(d,p,settings,cfg,admin)
                if p.get("command")=="status" and result.get("verified"):
                    self.samples[uid]=(admin,p.get("protocol"),time.monotonic(),result)
                return result
            finally:
                self.busy.discard(uid)

    async def execute(self,d,p,s,cfg,admin):
        uid,ip = d["id"],d["ip"]
        op = p["action"]
        action = p.get("command") if op=="control" else op
        if action=="sleep_query":
            until=self.sleep_jobs.get(uid,(None,0))[1]
            remaining=max(0,math.ceil((until-time.time())/60))
            return dict(sleep_until=until,message=(f"Còn {remaining} phút nữa {core.spoken_name(d)} sẽ tắt." if remaining else "TV chưa có hẹn tắt."))
        if action=="wake_query":
            until=self.wake_jobs.get(uid,(None,0))[1]
            remaining=max(0,math.ceil((until-time.time())/60))
            return dict(wake_until=until,message=(f"Còn {remaining} phút nữa sẽ gửi lệnh bật {core.spoken_name(d)}." if remaining else "TV chưa có hẹn bật."))
        if action in ("sleep","sleep_at","wake","wake_at"):
            minutes=p.get("value")
            if action in ("sleep_at","wake_at"):
                if not isinstance(minutes,str) or not re.fullmatch(r"(?:[01]\d|2[0-3]):[0-5]\d",minutes):
                    raise TVError("Giờ hẹn cần có dạng 22:30.")
                now=datetime.now()
                at=now.replace(hour=int(minutes[:2]),minute=int(minutes[3:]),second=0,microsecond=0)
                if at<=now:
                    at+=timedelta(days=1)
                minutes=(at-now).total_seconds()/60
            elif type(minutes) is not int or not 0<=minutes<=1440:
                raise TVError("Hẹn từ 1 đến 1440 phút, dùng 0 để hủy.")
            if action in ("wake","wake_at"):
                mac=d.get("mac","")
                if minutes and (not ip or not mac or mac=="00:00:00:00:00:00" or int(mac[:2],16)&1):
                    raise TVError("Cần địa chỉ IP và MAC hợp lệ của TV để hẹn bật bằng Wake-on-LAN.")
                self.cancel_wake(uid)
                if not minutes:
                    return dict(wake_until=None,message="Đã hủy hẹn bật TV.")
                task=asyncio.create_task(self.wake_later(uid,minutes,cfg,mac))
                until=time.time()+minutes*60
                self.wake_jobs[uid]=(task,until)
                when=f"lúc {at:%H:%M ngày %d/%m}" if action=="wake_at" else f"sau {minutes} phút"
                return dict(wake_until=until,message=f"Đã hẹn gửi lệnh bật {core.spoken_name(d)} {when}.")
            if minutes and not ("power_off" in d["ir"] or any("power_off" in core.CAPS[x] for x in d["protocols"])):
                raise TVError("TV chưa hỗ trợ lệnh tắt nguồn.")
            self.cancel_sleep(uid)
            if minutes:
                task=asyncio.create_task(self.sleep_off(uid,minutes,cfg))
                self.sleep_jobs[uid]=(task,time.time()+minutes*60)
            if action=="sleep_at":
                return dict(sleep_until=self.sleep_jobs[uid][1],message=f"Đã hẹn tắt {core.spoken_name(d)} lúc {at:%H:%M ngày %d/%m}.")
            return dict(sleep_until=self.sleep_jobs.get(uid,(None,None))[1],
                        message=(f"Đã hẹn tắt {core.spoken_name(d)} sau {minutes} phút." if minutes else "Đã hủy hẹn tắt TV."))
        if op=="cancel":
            await self.drop(uid)
            return dict(message="Đã đóng kết nối.")
        if uid in self.pending and op not in ("pin","pair"):
            raise TVError("Đang chờ PIN Android TV.")
        if op=="pin" and uid not in self.pending:
            raise TVError("Phiên ghép đôi đã hết. Hãy ghép lại.")
        protocols = d["protocols"]
        folder = core.directory()/uid
        proto = "android_tv" if op=="pin" else p.get("protocol")
        if action=="now_playing":
            action="status"
            if not proto and "google_cast" in protocols:
                proto="google_cast"
        if proto and proto not in protocols:
            raise TVError("Giao thức chưa được gán cho TV.")
        nets = []
        if ip:
            if action=="status" and uid in self.clients and self.networks[0]>time.monotonic():
                nets=self.networks[1]
            else:
                nets=await asyncio.to_thread(core.interfaces)
                self.networks=(time.monotonic()+10,nets)
        if ip:
            core.local_ip(ip,nets)
        if not proto and protocols==["ir"]:
            proto="ir"
        if not proto and action=="power_on" and d.get("mac") and ip:
            http_tv.wake(d["mac"],nets,ip)
            return dict(message="Đã gửi Wake-on-LAN, chưa xác nhận nguồn.",protocol="wol")
        if not proto:
            order = list(protocols)
            if action in ("youtube","set_volume","adjust_volume","status") and "android_tv" in order and android_paired(folder):
                order.remove("android_tv")
                order.insert(0,"android_tv")
            elif action in ("youtube","play_url") and "google_cast" in order:
                order.remove("google_cast")
                order.insert(0,"google_cast")
            proto = next((x for x in order if action in core.CAPS[x]),None)
            if not proto and s["ir_fallback"] and "ir" in protocols:
                proto = "ir"
        value = p.get("value")
        if proto=="ir" and action in d["ir"]:
            await asyncio.to_thread(ir_send,cfg,d["ir"][action])
            if action=="power_off":
                self.cancel_sleep(uid)
            return dict(message="Đã gửi IR, chưa xác nhận trạng thái.",protocol=proto)
        if not proto or (action not in core.CAPS[proto] and not (op=="pair" and proto in ("android_tv","sony","lg_webos","samsung")) and op!="pin"):
            raise TVError("TV chưa hỗ trợ lệnh này qua giao thức đã chọn.")
        if action=="open_app":
            apps=core.applications(d)
            if isinstance(value,str):
                value=core.normalize(value)
            if not isinstance(value,str) or value not in apps:
                raise TVError("Ứng dụng chưa có trong danh sách hỗ trợ.")
            app_label,value = apps[value]
        if action in ("digit","channel","hdmi","seek"):
            low,high={"digit":(0,9),"channel":(0,9999),"hdmi":(1,4),"seek":(-3600,3600)}[action]
            if type(value) is not int or not low<=value<=high or (action=="seek" and not value):
                raise TVError("Giá trị điều khiển TV ngoài giới hạn.")
        if action=="text" and (not admin or not isinstance(value,str) or not re.fullmatch(r"[a-z0-9 .-]{1,64}",value)):
            raise TVError("Chỉ nhập từ WebUI, tối đa 64 ký tự thường không dấu, số, dấu cách, chấm và gạch ngang.")
        if action=="search" and (not isinstance(value,str) or not value.strip() or len(value)>200):
            raise TVError("Nhập từ khóa tìm kiếm từ 1 đến 200 ký tự.")
        if action=="adjust_volume" and (type(value) is not int or not 1<=abs(value)<=100):
            raise TVError("Mức thay đổi âm lượng từ 1 đến 100%.")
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
        folder.mkdir(mode=0o700,exist_ok=True)
        timeout = bounded(s["connection_timeout"],2,15,core.DEFAULTS["connection_timeout"])
        limit = bounded(s["command_timeout"],2,20,core.DEFAULTS["command_timeout"])
        if action in ("text","set_volume","adjust_volume"):
            limit=max(limit,12)
        if op=="pin":
            limit = max(limit, 15)
        if proto == "google_cast" and action == "youtube":
            # PyChromecast can spend 10 seconds negotiating the MDX screen ID.
            limit = max(limit, 25)
        keep = bounded(s["keep_alive"],-1,3600,core.DEFAULTS["keep_alive"])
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
                if (proto in ("android_tv","samsung","lg_webos") and op=="control" and uid in self.clients
                        and self.clients[uid][0]==signature):
                    try:
                        alive=await asyncio.wait_for(self.clients[uid][1].send("snapshot" if proto=="android_tv" and action=="status" else "connected",None),1)
                        if action=="status" and isinstance(alive,dict) and alive:
                            data=alive
                    except (OSError,asyncio.TimeoutError,TVError):
                        alive=False
                    if not alive:
                        await self.drop(uid)
                        if not s["auto_reconnect"]:
                            raise TVError("TV đã ngắt kết nối. Hãy kết nối lại.")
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
                        d=await self.refresh_ip(d,nets)
                        ip=d["ip"]
                        signature=(proto,ip,d.get("identity"))
                        await asyncio.sleep(1)
                        client = Android() if proto=="android_tv" else Remote(proto,ip,folder,timeout)
                        self.clients[uid]=(signature,client)
                        opening = client.open(d,folder,timeout,False) if proto=="android_tv" else client.open()
                        try:
                            await asyncio.wait_for(opening,timeout)
                        except (OSError,asyncio.TimeoutError) as retry_error:
                            if (isinstance(retry_error,PermissionError) or p.get("protocol")
                                    or not s["ir_fallback"] or "ir" not in protocols or action not in d["ir"]):
                                raise
                            await self.drop(uid)
                            await asyncio.to_thread(ir_send,cfg,d["ir"][action])
                            if action=="power_off":
                                self.cancel_sleep(uid)
                            return dict(message="Đã gửi IR dự phòng, chưa xác nhận trạng thái.",protocol="ir")
                client = self.clients[uid][1]
                if op=="pair" and proto=="android_tv":
                    self.pending.add(uid)
                    self.expire(uid,90)
                    return dict(pin_required=True,message="Nhập mã trên TV trong 90 giây.")
                if op!="pair" and data is None:
                    data = await asyncio.wait_for(client.send(action,value),limit)
                    if proto=="android_tv" and not android_paired(folder):
                        android_paired(folder,confirm=True)
                if op=="pin":
                    self.pending.discard(uid)
                if keep==0 or action=="power_off":
                    await self.drop(uid)
                else:
                    self.expire(uid,keep)
        except BaseException:
            await self.drop(uid)
            raise
        if action=="power_off":
            self.cancel_sleep(uid)
        name = d["name"] if admin else core.spoken_name(d)
        message = "Đã gửi lệnh tới "+name+"."
        if op in ("pair","pin"):
            message = "Đã ghép đôi "+d["name"]+"."
        elif action=="status":
            message = "Trạng thái "+name+": "+json.dumps(data,ensure_ascii=False)
            if not admin:
                info = data if isinstance(data,dict) else {}
                app = {"youtube.leanback.v4":"YouTube","com.webos.app.livetv":"truyền hình","com.google.android.youtube.tv":"YouTube","com.google.android.tvlauncher":"trang chủ Android TV",
                       "com.netflix.ninja":"Netflix"}.get(str(info.get("app")))
                state = {"PLAYING":"đang phát","PAUSED":"đang tạm dừng","BUFFERING":"đang tải",
                         "IDLE":"đang chờ"}.get(str(info.get("state")))
                power = info.get("power")
                volume = info.get("volume") or {}
                sound = "đã tắt tiếng" if volume.get("muted") else ""
                if not sound and volume.get("level") is not None and volume.get("max"):
                    sound = f"âm lượng {volume['level']} trên {volume['max']}"
                title=str(info.get("title") or "")[:150] if info.get("state") in ("PLAYING","PAUSED","BUFFERING") else ""
                detail = ", ".join(x for x in ("đang mở "+app if app else "đang bật" if power is True else "",state,title,sound) if x)
                if power is False:
                    detail = "đang tắt"
                message = name.capitalize()+" "+detail+"." if detail else "Đã kết nối tới "+name+"."
        verified = action=="status" and bool(data)
        if verified and proto in ("android_tv","google_cast","samsung","lg_webos"):
            verified = bool(data.get("app") or data.get("state") not in (None,"","UNKNOWN")
                            or isinstance(data.get("power"),bool) or data.get("volume"))
            if not verified:
                message = "Đã kết nối tới "+name+" nhưng TV chưa báo ứng dụng hoặc trạng thái phát."
        if action=="youtube":
            message = "Đã gửi yêu cầu YouTube tới "+name+"."
        if action=="open_app":
            message = "Đã gửi yêu cầu mở "+app_label+" tới "+name+"."
        if isinstance(data,dict) and data.get("problem"):
            raise TVError(data["problem"])
        if action in ("adjust_volume","set_volume") and isinstance(data,dict) and "percent" in data:
            message=f"Âm lượng {name} hiện là {data['percent']} phần trăm."
            if not data["reached"]:
                message+=" TV chưa đạt đúng mức yêu cầu."
        result = dict(message=message,device_id=uid,protocol=proto,status=data,verified=verified)
        if op=="pair" and proto in ("samsung","lg_webos"):
            result["paired"]=[x for x,key in (("samsung","samsung.key"),("lg_webos","lg.key"))
                              if x in protocols and (folder/key).is_file()]
        if op=="pin":
            result["android_paired"] = android_paired(folder)
        return result
