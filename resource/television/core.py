"""Local TV registry. Never keep credentials in the VBot source tree."""
import asyncio
import contextlib
import ipaddress
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile
import unicodedata
import uuid

HOME = Path.home() / ".local/state/vbot/television"
DEFAULTS = dict(active=False, default_device="", connection_timeout=5, command_timeout=5,
                keep_alive=60, discovery_timeout=8, auto_power_on=False,
                conversation_timeout=90, auto_reconnect=True, ir_fallback=False, show_log=True)
PROTOCOLS = ("android_tv", "google_cast", "samsung", "lg_webos", "dlna", "sony", "ir")
KEYS = ("volume_up","volume_down","mute","play","pause","stop","next","previous",
        "home","back","up","down","left","right","ok","power_off")
ANDROID_APPS = {
    "youtube": ("YouTube", "https://www.youtube.com/"),
    "netflix": ("Netflix", "https://www.netflix.com/browse"),
    "fpt play": ("FPT Play", "https://fptplay.vn/"),
    "vtv go": ("VTV Go", "https://vtvgo.vn/"),
    "spotify": ("Spotify", "https://open.spotify.com/"),
    "prime video": ("Prime Video", "https://www.primevideo.com/"),
    "vieon": ("VieON", "https://vieon.vn/"),
}
NATIVE_APPS = {
    "lg_webos":{"youtube":"youtube.leanback.v4","netflix":"netflix","spotify":"spotify","prime video":"amazon"},
    "samsung":{"youtube":"111299001912","netflix":"11101200001","spotify":"3201606009684","prime video":"3201512006785"},
}
CAPS = {
    "android_tv": KEYS + ("youtube","power_on","status","open_app","channel_up","channel_down",
                          "adjust_volume","set_volume","text","search",
                          "digit","channel","input","hdmi","forward","rewind"),
    "google_cast": ("volume_up","volume_down","set_volume","adjust_volume","mute","play","pause","stop","youtube","status","play_url","seek"),
    "samsung": KEYS + ("open_app","status","channel_up","channel_down","channel","digit","input","forward","rewind"),
    "lg_webos": KEYS + ("open_app","status","set_volume","youtube","channel_up","channel_down","channel","digit","hdmi","forward","rewind"),
    "dlna": ("play","pause","stop","play_url","status"),
    "sony": ("volume_up","volume_down","power_on","power_off","status","set_volume","mute"),
    "ir": (),
}

class TVError(Exception):
    pass


def bounded(value, low, high, default=DEFAULTS["conversation_timeout"]):
    try:
        number = int(value)
    except (ValueError, TypeError, OverflowError):
        number = default
    return max(low, min(high, number))


def normalize(s):
    s = unicodedata.normalize("NFC", str(s).casefold())
    return re.sub(r"\b(?:ti vi|tv|vô tuyến)\b", "tivi", " ".join(re.findall(r"\w+", s)))


def directory():
    HOME.mkdir(mode=0o700, parents=True, exist_ok=True)
    if HOME.is_symlink() or HOME.stat().st_uid != os.geteuid():
        raise TVError("Sai chủ sở hữu thư mục Television.")
    os.chmod(HOME, 0o700)
    return HOME


@contextlib.contextmanager
def locked(name):
    import fcntl
    if not re.fullmatch(r"registry|[0-9a-f]{32}",str(name)):
        raise TVError("ID không hợp lệ.")
    with (directory() / (name+".lock")).open("a") as f:
        try:
            fcntl.flock(f, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise TVError("TV đang bận. Hãy thử lại.")
        yield


def read(name="television_devices"):
    try:
        data = json.loads((directory() / (name+".json")).read_text(encoding="utf8"))
    except FileNotFoundError:
        return {}
    if not isinstance(data, dict):
        raise TVError("Danh sách TV không hợp lệ.")
    return data


def write(data, name="television_devices"):
    path = directory() / (name+".json")
    fd, tmp = tempfile.mkstemp(dir=HOME)
    try:
        with os.fdopen(fd, "w", encoding="utf8") as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
            f.flush()
            os.fsync(f.fileno())
        os.replace(tmp, path)
    finally:
        Path(tmp).unlink(missing_ok=True)


def interfaces():
    raw = subprocess.check_output(["ip","-j","-4","addr","show","up"], timeout=3)
    return [ipaddress.ip_interface("%s/%s" % (a["local"],a["prefixlen"]))
            for nic in json.loads(raw) for a in nic["addr_info"] if a.get("scope") == "global"]


def local_ip(value, nets):
    try:
        ip = ipaddress.IPv4Address(str(value))
    except ValueError:
        raise TVError("Cần địa chỉ IPv4 LAN.")
    if (not ip.is_private or ip.is_loopback or ip.is_link_local or ip.is_multicast or ip.is_reserved
            or ip.is_unspecified or any(ip == n.ip for n in nets)
            or not any(ip in n.network and ip not in (n.network.network_address,n.network.broadcast_address) for n in nets)):
        raise TVError("Chỉ chấp nhận TV trong mạng LAN trực tiếp.")
    return str(ip)


def spoken_name(d):
    name = normalize(d["name"])
    if name.startswith("tivi "):
        return name
    if d.get("aliases"):
        name = normalize(d["aliases"][0])
    elif normalize(d.get("room") or ""):
        name = normalize(d["room"])
    return name if name.startswith("tivi ") else "tivi " + name


def names(d):
    return {normalize(x) for x in [d["name"], *d["aliases"]]}


def select(devices, target, default=""):
    if target in devices:
        return devices[target]
    if not target or normalize(target) == "tivi":
        if default in devices:
            return devices[default]
        if len(devices) == 1 and not default:
            return next(iter(devices.values()))
        raise TVError("Hãy nói rõ tên TV hoặc chọn TV mặc định.")
    key = normalize(target)
    matches = [d for d in devices.values() if key in names(d) or "tivi "+key in names(d)]
    if not matches and key.startswith("tivi "):
        matches = [d for d in devices.values() if key[5:] in names(d)]
    # Explicit names and aliases take priority. Several TVs may share a room.
    if not matches:
        location = re.sub(r"^tivi ", "", key)
        for device in devices.values():
            room = normalize(device.get("room") or "")
            if room and location in (room, room if room.startswith("phòng ") else "phòng " + room):
                matches.append(device)
        if len(matches) > 1:
            favorites=[d for d in matches if d.get("room_default")]
            if len(favorites)==1:
                return favorites[0]
            raise TVError("Có nhiều TV trong phòng này. Hãy nói tên hoặc biệt danh của TV.")
    if len(matches) != 1:
        raise TVError("Chưa xác định được TV. Kiểm tra tên và phòng trong VBot Smart TV.")
    return matches[0]


def applications(device):
    apps = dict(ANDROID_APPS)
    custom = device.get("apps", {})
    if not isinstance(custom,dict) or len(custom)>16:
        raise TVError("Tối đa 16 ứng dụng tùy chỉnh.")
    for title,url in custom.items():
        if (not isinstance(title,str) or not 1<=len(title)<=80 or not isinstance(url,str)
                or len(url)>512 or not re.fullmatch(r"https://[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(?:/[^\s\\]*)?",url)):
            raise TVError("Nhập tên ứng dụng và liên kết HTTPS hợp lệ.")
        for alias in title.split("|"):
            key=normalize(alias)
            if not key or key in apps:
                raise TVError("Tên ứng dụng trống hoặc trùng.")
            apps[key]=(title.split("|")[0].strip(),url)
    return apps


def record(p, devices, nets):
    uid = p.get("id") or uuid.uuid4().hex
    if p.get("id") and uid not in devices:
        raise TVError("Không tìm thấy TV.")
    name = str(p.get("name","")).strip()
    aliases = [a.strip() for a in str(p.get("aliases","")).split(",") if a.strip()]
    protocols = p.get("protocols", [])
    if not normalize(name) or len(aliases)>12 or any(len(x)>80 or normalize(x) in ("","tivi") for x in [name,*aliases]):
        raise TVError("Đặt tên TV cụ thể, ví dụ Tivi phòng ngủ.")
    if not isinstance(protocols,list) or not protocols or not all(x in PROTOCOLS for x in protocols):
        raise TVError("Chọn giao thức.")
    mac = str(p.get("mac") or "").lower().replace("-",":")
    if mac and not re.fullmatch(r"(?:[0-9a-f]{2}:){5}[0-9a-f]{2}",mac):
        raise TVError("Địa chỉ MAC không hợp lệ.")
    d = dict(id=uid, name=name, aliases=aliases, room=str(p.get("room",""))[:80],
             ip=local_ip(p.get("ip"),nets) if protocols != ["ir"] else "",
             protocols=list(dict.fromkeys(protocols)), mac=mac)
    d["ir"] = p.get("ir",{})
    if not isinstance(d["ir"],dict) or any(k not in KEYS+("power_on",) or not isinstance(v,str) or len(v)>120 for k,v in d["ir"].items()):
        raise TVError("Ánh xạ IR không hợp lệ.")
    d["identity"] = str(p.get("identity") or "")[:240]
    stations=p.get("stations",devices.get(uid,{}).get("stations",{}))
    if not isinstance(stations,dict) or any(not re.fullmatch(r"vtv[0-9]{1,2}",key) or type(number) is not int or not 1<=number<=9999 for key,number in stations.items()):
        raise TVError("Tên kênh cần có dạng VTV3 và số kênh từ 1 đến 9999.")
    d["stations"]=stations
    d["apps"]=p.get("apps",devices.get(uid,{}).get("apps",{}))
    d["room_default"]=p.get("room_default",devices.get(uid,{}).get("room_default",False)) is True
    if d["room_default"] and not normalize(d["room"]):
        raise TVError("Nhập tên phòng trước khi đặt TV ưu tiên.")
    applications(d)
    for other in devices.values():
        if uid != other["id"] and (names(d) & names(other) or (d["ip"] and d["ip"] == other["ip"])):
            raise TVError("Tên hoặc IP trùng. Sửa thiết bị đã lưu để thêm giao thức.")
    return d


def cast_speaker(name, props):
    model = (props.get(b"md") or b"").decode("utf8","replace")
    try:
        capabilities = int(props.get(b"ca",b"-1"))
    except (ValueError,TypeError):
        capabilities = -1
    return ((capabilities >= 0 and not capabilities & 1) or
            bool(re.search(r"google[ -]home|nest[ -](?:mini|audio)|chromecast[ -]audio|google[ -]cast[ -]group",name+" "+model,re.I)))


async def discover(seconds):
    import socket
    from urllib.parse import urlsplit
    nets = await asyncio.to_thread(interfaces)
    found, sockets, tasks = {}, [], []
    loop = asyncio.get_running_loop()
    def add(host, name, proto, identity):
        try:
            host = local_ip(host,nets)
        except TVError:
            return
        d = found.setdefault(host,dict(ip=host,name=name[:80],protocols=[],identity=identity[:240]))
        if proto not in d["protocols"]:
            d["protocols"].append(proto)
        # Cast and Android Remote can advertise the same TV in either order.
        if proto=="google_cast":
            d["name"] = name[:80]
            d["identity"] = identity[:240]
        elif identity.startswith("uuid:") and "google_cast" not in d["protocols"]:
            d["identity"] = identity[:240]
    async def listen(s):
        while True:
            data, addr = await loop.sock_recvfrom(s,8192)
            lines = data.decode("utf8","replace").splitlines()
            h = {k.lower():v.strip() for k,sep,v in (l.partition(":") for l in lines) if sep}
            st = h.get("st","").lower()
            usn = h.get("usn","").split("::")[0]
            if not usn or not h.get("location","").startswith("http://"+addr[0]+":"):
                continue
            for match,proto in [("mediarenderer","dlna"),("samsung","samsung"),("webos","lg_webos"),("sony","sony")]:
                if match in st:
                    add(addr[0],h.get("server",proto),proto,usn)
    for net in nets:
        s = socket.socket(socket.AF_INET,socket.SOCK_DGRAM)
        sockets.append(s)
        try:
            s.bind((str(net.ip),0))
            s.setblocking(False)
            s.setsockopt(socket.IPPROTO_IP,socket.IP_MULTICAST_TTL,2)
            for st in ["urn:schemas-upnp-org:device:MediaRenderer:1","urn:samsung.com:device:MainTVAgent2:1","urn:lge-com:service:webos-second-screen:1","urn:schemas-sony-com:service:ScalarWebAPI:1"]:
                s.sendto(('M-SEARCH * HTTP/1.1\r\nHOST: 239.255.255.250:1900\r\nMAN: "ssdp:discover"\r\nMX: 2\r\nST: '+st+'\r\n\r\n').encode(),("239.255.255.250",1900))
            tasks.append(asyncio.create_task(listen(s)))
        except OSError:
            s.close()
    zc = browser = None
    warning = ""
    try:
        try:
            from zeroconf.asyncio import AsyncZeroconf, AsyncServiceBrowser, AsyncServiceInfo
            types = {"_googlecast._tcp.local.":"google_cast","_androidtvremote2._tcp.local.":"android_tv",
                     "_samsungmsf._tcp.local.":"samsung","_webostv._tcp.local.":"lg_webos"}
            async def resolve(kind,name):
                info = AsyncServiceInfo(kind,name)
                if await info.async_request(zc.zeroconf,2000):
                    if types[kind]=="google_cast" and cast_speaker(name,info.properties):
                        return
                    title = (info.properties.get(b"fn") or b"").decode("utf8","replace") or name.split("._")[0]
                    for host in info.parsed_addresses():
                        add(host,title,types[kind],name)
            def changed(zeroconf, service_type, name, state_change):
                if state_change.name == "Added" and len(tasks)<128:
                    tasks.append(loop.create_task(resolve(service_type,name)))
            zc = AsyncZeroconf()
            browser = AsyncServiceBrowser(zc.zeroconf,list(types),handlers=[changed])
        except (ImportError,OSError):
            warning = "Chỉ quét SSDP. Kiểm tra thư viện zeroconf."
        await asyncio.sleep(seconds)
    finally:
        if browser:
            await browser.async_cancel()
        for task in tasks:
            task.cancel()
        await asyncio.gather(*tasks,return_exceptions=True)
        for s in sockets:
            s.close()
        if zc:
            await zc.async_close()
    for d in found.values():
        hint=(d["name"]+" "+d["identity"]).lower()
        for proto,pattern,label in (("samsung",r"samsung|tizen","Samsung"),("lg_webos",r"webos|lg smart","LG"),
                                    ("sony",r"bravia|sony|kdl-","Sony")):
            if proto in d["protocols"] or re.search(pattern,hint):
                d["brand"]=label
                break
    return dict(devices=list(found.values()), warning=warning)
