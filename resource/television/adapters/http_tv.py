import asyncio
import re
import socket
from urllib.parse import urlsplit,urljoin
from xml.etree import ElementTree as ET
from xml.sax.saxutils import escape


def checked(url,host):
    u = urlsplit(url)
    if u.scheme != "http" or u.hostname != host or u.username is not None or u.password is not None:
        raise ValueError("Unexpected TV endpoint")
    return url


async def description(ip):
    loop = asyncio.get_running_loop()
    with socket.socket(socket.AF_INET,socket.SOCK_DGRAM) as sock:
        sock.setblocking(False)
        sock.sendto(b'M-SEARCH * HTTP/1.1\r\nHOST: 239.255.255.250:1900\r\nMAN: "ssdp:discover"\r\nMX: 1\r\nST: urn:schemas-upnp-org:device:MediaRenderer:1\r\n\r\n',(ip,1900))
        while True:
            data,src = await loop.sock_recvfrom(sock,8192)
            m = re.search(br"(?im)^location:\s*([^\r\n]+)",data)
            if src[0] == ip and m:
                return checked(m[1].decode().strip(),ip)


async def xml(resp):
    resp.raise_for_status()
    if resp.status != 200:
        raise ValueError()
    data = bytearray()
    async for block in resp.content.iter_chunked(8192):
        data.extend(block)
        if len(data)>262144:
            raise ValueError()
    text = data.decode("utf-8-sig")
    if "<!"+"DOCTYPE" in text or "<!ENTITY" in text:
        raise ValueError()
    return ET.fromstring(text)


async def dlna(session,ip,action,value):
    url = await description(ip)
    async with session.get(url,allow_redirects=False) as response:
        root = await xml(response)
    for service in root.findall(".//{*}service"):
        urn = service.findtext("{*}serviceType") or ""
        if re.fullmatch(r"urn:schemas-upnp-org:service:AVTransport:\d+",urn):
            endpoint = checked(urljoin(url,service.findtext("{*}controlURL")),ip)
            break
    else:
        raise ValueError()
    async def send(cmd,fields=""):
        body = ('<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/" s:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/">'
                f'<s:Body><u:{cmd} xmlns:u="{urn}"><InstanceID>0</InstanceID>{fields}</u:{cmd}></s:Body></s:Envelope>')
        headers = {"SOAPAction":f'"{urn}#{cmd}"',"Content-Type":'text/xml; charset="utf-8"'}
        async with session.post(endpoint,data=body.encode(),headers=headers,allow_redirects=False) as resp:
            return await xml(resp)
    if action == "status":
        return {"state":(await send("GetTransportInfo")).findtext(".//{*}CurrentTransportState")}
    if action == "play_url":
        await send("SetAVTransportURI","<CurrentURI>"+escape(value)+"</CurrentURI><CurrentURIMetaData/>")
        action = "play"
    await send(action.title(),"<Speed>1</Speed>" if action == "play" else "")


async def command(protocol,ip,action,value,folder,timeout):
    import aiohttp
    async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=timeout)) as session:
        if protocol == "dlna":
            return await dlna(session,ip,action,value)
        psk = folder/"sony.key"
        if action == "pair":
            key = value
        else:
            key = psk.read_text()
        path, method, params = {
            "pair":("system","getPowerStatus",[]),
            "status":("system","getPowerStatus",[]),
            "power_on":("system","setPowerStatus",[{"status":True}]),
            "power_off":("system","setPowerStatus",[{"status":False}]),
            "volume_up":("audio","setAudioVolume",[{"target":"speaker","volume":"+1"}]),
            "volume_down":("audio","setAudioVolume",[{"target":"speaker","volume":"-1"}]),
            "mute":("audio","setAudioMute",[{"status":True}]),
            "set_volume":("audio","setAudioVolume",[{"target":"speaker","volume":str(value)}]),
        }[action]
        async with session.post("http://"+ip+"/sony/"+path,allow_redirects=False,headers={"X-Auth-PSK":key},
                json={"method":method,"params":params,"id":1,"version":"1.0"}) as resp:
            resp.raise_for_status()
            result = await resp.json()
            if "result" not in result:
                raise PermissionError()
            if action=="pair":
                psk.write_text(key)
            if action=="status":
                state=result["result"][0].get("status")
                return {"power":{"active":True,"standby":False,"off":False}.get(state)}


def wake(mac,nets,ip):
    from ipaddress import ip_address
    network = next(n.network for n in nets if ip_address(ip) in n.network)
    packet = b"\xff"*6 + bytes.fromhex(mac.replace(":",""))*16
    with socket.socket(socket.AF_INET,socket.SOCK_DGRAM) as sock:
        sock.setsockopt(socket.SOL_SOCKET,socket.SO_BROADCAST,1)
        sock.sendto(packet,(str(network.broadcast_address),9))
