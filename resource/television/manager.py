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
        bravia=bool(re.search(r"\b(?:BRAVIA|KDL-|KD-|XR-)", " ".join(
            str(device.get(k) or "") for k in ("identity","name")), re.I))
        await self.send("open",host=device["ip"],folder=str(folder),timeout=timeout,pair=pair,bravia=bravia)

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
        path=u.path.strip("/")
        if u.hostname=="youtu.be":
            video=path
        elif path=="watch":
            video=parse_qs(u.query).get("v",[""])[0]
        else:
            match=re.fullmatch(r"(?:shorts|live|embed)/([A-Za-z0-9_-]{11})",path)
            video=match[1] if match else ""
        if u.hostname in ("youtube.com","www.youtube.com","m.youtube.com","music.youtube.com","youtu.be") and re.fullmatch(r"[A-Za-z0-9_-]{11}",video):
            return video
        raise TVError("Liên kết YouTube không hợp lệ.")
    key = cfg.get("media_player",{}).get("youtube",{}).get("google_apis_key")
    if not key:
        raise TVError("Cấu hình Google API YouTube hoặc nhập ID video.")
    import aiohttp
    async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=8)) as s:
        async with s.get("https://www.googleapis.com/youtube/v3/search",allow_redirects=False,
                         params=dict(q=query,key=key,type="video",part="id,snippet",order="relevance",maxResults=5)) as r:
            if r.status != 200:
                raise TVError("Tìm kiếm YouTube thất bại. Kiểm tra khóa và hạn mức API.")
            items = (await r.json()).get("items",[])
            return select_video(query,items)


def select_video(query,items):
    import html
    terms=set(core.normalize(query).split())
    choices=[]
    for item in items:
        snippet=item.get("snippet") or {}
        video=(item.get("id") or {}).get("videoId")
        if not video or not re.fullmatch(r"[A-Za-z0-9_-]{11}",video) or snippet.get("liveBroadcastContent")=="upcoming":
            continue
        title=html.unescape(snippet.get("title","")+" "+snippet.get("channelTitle",""))
        choices.append((len(terms.intersection(core.normalize(title).split())),video))
    if not choices:
        raise TVError("Không tìm thấy video phù hợp.")
    return max(choices,key=lambda row:row[0])[1]


def ir_send(cfg,name):
    from Lib_VBot_RP2040 import control
    path = Path(cfg.get("internal_ir",{}).get("json_file","resource/internal_ir/commands.json"))
    matches = [c["data"] for c in json.loads(path.read_text(encoding="utf8"))["commands"]
               if c.get("name")==name and c.get("active",True)]
    if len(matches)!=1:
        raise TVError("Kiểm tra tên lệnh IR đã học.")
    control({"action":"ir_send","command":matches[0]})


def next_daily(clock):
    now=datetime.now()
    hour,minute=map(int,clock.split(":"))
    at=now.replace(hour=hour,minute=minute,second=0,microsecond=0)
    return (at if at>now else at+timedelta(days=1)).timestamp()


def stable_id(value):
    value=str(value).casefold()
    cast=re.search(r"(?<![0-9a-f])([0-9a-f]{32})\._googlecast\._tcp\.local\.?$",value)
    if cast and int(cast[1],16):
        return "cast:"+cast[1]
    uuid=value.split("::",1)[0]
    if re.fullmatch(r"uuid:(?:[0-9a-f]{32}|[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12})",uuid) and uuid[5:].strip("0-"):
        return uuid

def same_tv(old,new,scan):
    """Keep credentials on a LAN address change only after unique rediscovery."""
    if old.get("mac") and new.get("mac") and old["mac"] != new["mac"]:
        return False
    key=stable_id(old.get("identity"))
    if old["ip"]==new["ip"] and old.get("identity")==new.get("identity"):
        return True
    if not key or key!=stable_id(new.get("identity")):
        return False
    if old["ip"]==new["ip"]:
        return True
    expires,observations=scan
    return expires>time.monotonic() and observations.get(key)==[new["ip"]]


class Manager:
    def __init__(self):
        self.clients = {}
        self.timers = {}
        self.pending = set()
        self.scan = None
        self.busy = set()
        self.sleep_jobs = {}
        self.wake_jobs = {}
        self.next_discovery = {}
        self.last_scan = (0,{})
        self.power_guard = {}
        self.command_ids = {}
        self.samples = {}
        self.networks = (0,[])

    def save_deadline(self,d,kind,until,daily=None):
        uid=d["id"]
        if not re.fullmatch("[0-9a-f]{32}",uid):
            raise TVError("ID TV không hợp lệ.")
        name="timer_"+uid+"_"+kind
        if until:
            core.write(dict(until=until,daily=daily,mac=d.get("mac"),identity=d.get("identity")),name)
        else:
            (core.directory()/(name+".json")).unlink(missing_ok=True)

    async def restore(self,cfg):
        if not cfg.get("television",{}).get("active"):
            return
        for uid,d in core.read().items():
            if not re.fullmatch("[0-9a-f]{32}",uid):
                continue
            for kind,jobs in (("wake",self.wake_jobs),("sleep",self.sleep_jobs)):
                if uid in jobs:
                    continue
                try:
                    entry=core.read("timer_"+uid+"_"+kind)
                    if not entry or any(entry.get(k)!=d.get(k) for k in ("identity","mac")):
                        continue
                    until=float(entry["until"])
                    daily=entry.get("daily")
                    if daily and (kind!="wake" or not re.fullmatch(r"(?:[01][0-9]|2[0-3]):[0-5][0-9]",daily)):
                        continue
                    if daily:
                        until=next_daily(daily)
                    minutes=(until-time.time())/60
                    if not 0<minutes<=1500:
                        self.save_deadline(d,kind,None)
                        continue
                    coro=self.wake_later(uid,minutes,cfg,d["mac"],daily) if kind=="wake" else self.sleep_off(uid,minutes,cfg)
                    jobs[uid]=(asyncio.create_task(coro),until)
                except (ValueError,KeyError,TypeError,OSError,TVError):
                    import logging
                    logging.getLogger("vbot.television").warning("Không thể khôi phục lịch TV %s",uid)

    def cancel_sleep(self,uid):
        job=self.sleep_jobs.pop(uid,None)
        if job and job[0] is not asyncio.current_task():
            job[0].cancel()

    def cancel_wake(self,uid):
        job=self.wake_jobs.pop(uid,None)
        if job and job[0] is not asyncio.current_task():
            job[0].cancel()

    async def wake_later(self,uid,minutes,cfg,mac,daily=None):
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
                if daily:
                    until=next_daily(daily)
                    task=asyncio.create_task(self.wake_later(uid,(until-time.time())/60,cfg,mac,daily))
                    self.wake_jobs[uid]=(task,until)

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
        identity=stable_id(d.get("identity"))
        if not identity:
            return d
        now=time.monotonic()
        if now < self.next_discovery.get(identity,0):
            return d
        self.next_discovery={key:t for key,t in self.next_discovery.items() if t>now}
        self.next_discovery[identity]=now+30
        if self.scan is None or self.scan.done():
            self.scan=asyncio.create_task(core.discover(3))
        found=await asyncio.shield(self.scan)
        hits=[x for x in found["devices"] if stable_id(x.get("identity"))==identity]
        if len(hits)!=1:
            # A TV still booting can miss the first discovery window.
            self.next_discovery[identity]=time.monotonic()+5
            return d
        if hits[0]["ip"]==d["ip"]:
            return d
        ip=core.local_ip(hits[0]["ip"],nets)
        with core.locked("registry"):
            devices=core.read()
            if devices.get(d["id"])!=d or any(x["ip"]==ip or stable_id(x.get("identity"))==identity
                                               for key,x in devices.items() if key!=d["id"]):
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
        # Each manager runs on one event loop. Reserve before any await, including
        # transport timeouts where we cannot know whether the TV received a key.
        if not isinstance(p,dict):
            raise TVError("Yêu cầu không hợp lệ.")
        rid=p.get("request_id")
        if rid is not None and (not isinstance(rid,str) or not re.fullmatch(r"[A-Za-z0-9_.-]{1,64}",rid)):
            raise TVError("Mã yêu cầu TV không hợp lệ.")
        if rid and p.get("action")=="control" and p.get("command") not in ("status","now_playing"):
            now=time.monotonic()
            self.command_ids={k:t for k,t in self.command_ids.items() if t>now}
            key=(bool(admin),rid)
            if key in self.command_ids:
                raise TVError("Mã lệnh TV đã được tiếp nhận. Kiểm tra trạng thái trước khi gửi lại.")
            if len(self.command_ids)>=1024:
                raise TVError("Quá nhiều lệnh TV. Vui lòng thử lại sau.")
            self.command_ids[key]=now+90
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
            return dict(devices=rows,active=settings["active"],caps=core.CAPS,native_apps={k:list(v) for k,v in core.NATIVE_APPS.items()},
                        apps={k:v[0] for k,v in core.ANDROID_APPS.items()},
                        default_device=settings["default_device"])
        if not settings["active"]:
            raise TVError("Bật Television trong Config.php và khởi động lại VBot.")
        if op=="scan":
            if self.scan is None or self.scan.done():
                self.scan = asyncio.create_task(core.discover(bounded(settings["discovery_timeout"],2,15,core.DEFAULTS["discovery_timeout"])))
            found=await asyncio.shield(self.scan)
            observations={}
            for row in found["devices"]:
                key=stable_id(row.get("identity"))
                if key:
                    observations.setdefault(key,[]).append(row["ip"])
            self.last_scan=(time.monotonic()+90,observations)
            return found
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
                    for kind in ("wake","sleep"):
                        self.save_deadline({"id":uid},kind,None)
                    self.cancel_wake(uid)
                    self.cancel_sleep(uid)
                    if old and (op=="delete" or not same_tv(old,device,self.last_scan)):
                        folder = core.directory()/uid
                        if folder.exists():
                            shutil.rmtree(folder)
            return dict(id=uid,message="Đã lưu danh sách TV.")
        if op not in ("control","pair","pin","cancel"):
            raise TVError("Thao tác không hợp lệ.")
        if op=="control" and p.get("command") in ("all_off","all_on"):
            power="power_on" if p["command"]=="all_on" else "power_off"
            if not devices:
                raise TVError("Chưa lưu TV nào.")
            async def off(key):
                try:
                    await self.run(dict(action="control",id=key,command=power),cfg)
                    return 1
                except Exception:
                    return 0
            count=sum(await asyncio.gather(*(off(key) for key in devices)))
            label="bật" if power=="power_on" else "tắt"
            return dict(message=f"Đã gửi lệnh {label} tới {count} trên {len(devices)} tivi.")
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
                key = p.get("command")
                if op == "control" and key in ("power_on","power_off"):
                    previous, until = self.power_guard.get(uid, (None, 0))
                    if previous == key and time.monotonic() < until:
                        raise TVError("Đã gửi lệnh nguồn. Chờ TV phản hồi rồi kiểm tra trạng thái.")
                    self.power_guard[uid] = (key, time.monotonic()+3)
                result=await self.execute(d,p,settings,cfg,admin)
                if op == "control" and key in ("power_on","power_off"):
                    self.power_guard[uid] = (key, time.monotonic()+3)
                if p.get("command")=="power_off" and re.fullmatch("[0-9a-f]{32}",uid):
                    self.save_deadline(d,"sleep",None)
                result.setdefault("device_id",uid)
                if p.get("command") in ("status","now_playing"):
                    result.update(sleep_until=self.sleep_jobs.get(uid,(None,None))[1],
                                  wake_until=self.wake_jobs.get(uid,(None,None))[1])
                if p.get("command")=="status" and result.get("verified"):
                    self.samples[uid]=(admin,p.get("protocol"),time.monotonic(),result)
                return result
            finally:
                self.busy.discard(uid)

    async def execute(self,d,p,s,cfg,admin):
        uid,ip = d["id"],d["ip"]
        op = p["action"]
        action = p.get("command") if op=="control" else op
        if action=="station":
            key=core.normalize(p.get("value","")).replace(" ","")
            if key not in d.get("stations",{}):
                raise TVError("Hãy gán số kênh trên TV này trong mục Ánh xạ kênh VTV.")
            p=dict(p,command="channel",value=d["stations"][key])
            action="channel"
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
                daily=p["value"] if action=="wake_at" and p.get("daily") is True else None
                until=next_daily(daily) if daily else time.time()+minutes*60
                self.save_deadline(d,"wake",until if minutes else None,daily)
                self.cancel_wake(uid)
                if not minutes:
                    return dict(wake_until=None,message="Đã hủy hẹn bật TV.")
                task=asyncio.create_task(self.wake_later(uid,minutes,cfg,mac,daily))
                self.wake_jobs[uid]=(task,until)
                when=f"lúc {at:%H:%M ngày %d/%m}" if action=="wake_at" else f"sau {minutes} phút"
                if daily:
                    when="lúc "+daily+" mỗi ngày"
                return dict(wake_until=until,message=f"Đã hẹn gửi lệnh bật {core.spoken_name(d)} {when}.")
            if minutes and not ("power_off" in d["ir"] or any("power_off" in core.CAPS[x] for x in d["protocols"])):
                raise TVError("TV chưa hỗ trợ lệnh tắt nguồn.")
            self.save_deadline(d,"sleep",time.time()+minutes*60 if minutes else None)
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
        order=[]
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
            keys={"sony":"sony.key","lg_webos":"lg.key","samsung":"samsung.key"}
            def rank(protocol):
                if protocol=="android_tv" and android_paired(folder):
                    return 0
                if protocol in keys and (folder/keys[protocol]).is_file():
                    return 1
                return 2 if protocol in ("google_cast","dlna") else 3
            order.sort(key=rank)
            if action in ("youtube","set_volume","adjust_volume","status") and "android_tv" in order and android_paired(folder):
                order.remove("android_tv")
                order.insert(0,"android_tv")
            elif action in ("youtube","play_url") and "google_cast" in order:
                order.remove("google_cast")
                order.insert(0,"google_cast")
            proto = next((x for x in order if action in core.CAPS[x] and
                          (action!="open_app" or x not in core.NATIVE_APPS or p.get("value") in core.NATIVE_APPS[x])),None)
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
            app_label,link = apps[value]
            if proto in core.NATIVE_APPS:
                if value not in core.NATIVE_APPS[proto]:
                    raise TVError("Chưa có mã ứng dụng cho dòng TV này.")
                value=core.NATIVE_APPS[proto][value]
            else:
                value=link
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
        if action in ("text","set_volume","adjust_volume") or (action in ("power_on","power_off") and proto=="android_tv"):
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
                            if not isinstance(retry_error,PermissionError) and not p.get("protocol") and op=="control":
                                # Only switch before any command has been sent.
                                for alt in order:
                                    if alt==proto or action not in core.CAPS[alt] or rank(alt)>2:
                                        continue
                                    if action=="open_app" and alt in core.NATIVE_APPS and p.get("value") not in core.NATIVE_APPS[alt]:
                                        continue
                                    await self.drop(uid)
                                    return await self.execute(d,dict(p,protocol=alt),dict(s,auto_reconnect=False,auto_power_on=False),cfg,admin)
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
        if isinstance(data,dict) and data.get("problem"):
            raise TVError(data["problem"])
        if action=="power_off":
            self.cancel_sleep(uid)
        name = d["name"] if admin else core.spoken_name(d)
        message = "Đã gửi lệnh tới "+name+"."
        if op in ("pair","pin"):
            message = "Đã ghép đôi "+d["name"]+"."
        elif action=="status":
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
            message = name+" "+detail+"." if detail else "Đã kết nối tới "+name+"."
        verified = action=="status" and bool(data)
        if verified and proto in ("android_tv","google_cast","samsung","lg_webos"):
            verified = bool(data.get("app") or data.get("state") not in (None,"","UNKNOWN")
                            or isinstance(data.get("power"),bool) or data.get("volume"))
            if not verified:
                message = "Đã kết nối tới "+name+" nhưng TV chưa báo ứng dụng hoặc trạng thái phát."
        if action=="power_on" and proto=="android_tv":
            verified=isinstance(data,dict) and data.get("power") is True
            message=(name+" đã bật." if verified else "Chưa xác nhận được "+name+" đang bật. Kiểm tra trạng thái TV.")
            if uid in self.sleep_jobs:
                message+=" TV vẫn có lịch hẹn tắt."
        if action=="power_off" and proto=="android_tv" and isinstance(data,dict):
            verified=data.get("power") is False
            message=(name+" đã tắt." if verified else "Đã gửi lệnh tắt nhưng chưa xác nhận được trạng thái "+name+".")
        if action=="youtube":
            message = "Đã gửi yêu cầu YouTube tới "+name+"."
        if action=="open_app":
            message = "Đã gửi yêu cầu mở "+app_label+" tới "+name+"."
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
