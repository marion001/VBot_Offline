'''
Code By: Vũ Tuyển
GitHub VBot: https://github.com/marion001/VBot_Offline.git
Facebook Group: https://www.facebook.com/groups/1148385343358824
Facebook: https://www.facebook.com/TWFyaW9uMDAx
Mail: VBot.Assistant@gmail.com
'''

import email.utils
import json
import struct
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

VBOT_ROOT = Path(__file__).resolve().parents[3]
DEFAULT_OUTPUT_FILE = VBOT_ROOT / "html" / "includes" / "other_data" / "list_voices_tts_edge.json"

TRUSTED_TOKEN = "6A5AA1D4EAFF4E9FB37E23D68491D6F4"
GEC_VERSION = "2-143.0.3650.75"
WIN_EPOCH = 11644473600

SHA256_INITIAL = (
    0x6A09E667, 0xBB67AE85, 0x3C6EF372, 0xA54FF53A,
    0x510E527F, 0x9B05688C, 0x1F83D9AB, 0x5BE0CD19,
)
SHA256_STATE = (
    0xFD9FBEA2, 0x91243CE7, 0xBE499094, 0xCD2E1E0A,
    0x6C006F49, 0x04BD35AB, 0xFEB0A7E4, 0x03EFFBD2,
)
SHA256_SCHEDULE = (
    0xEB24BF9E, 0x1558691F, 0xA0C09EE2, 0x0CFA32BA,
    0xA622EE8C, 0xD1DD9491, 0xC0DD25A0, 0xF9E70AB6,
    0xF0C31573, 0x7058CE4E, 0x7188E606, 0x00E5AB33,
    0xD258B060, 0x72766564,
)
SHA256_K = (
    0x428A2F98, 0x71374491, 0xB5C0FBCF, 0xE9B5DBA5, 0x3956C25B, 0x59F111F1, 0x923F82A4, 0xAB1C5ED5,
    0xD807AA98, 0x12835B01, 0x243185BE, 0x550C7DC3, 0x72BE5D74, 0x80DEB1FE, 0x9BDC06A7, 0xC19BF174,
    0xE49B69C1, 0xEFBE4786, 0x0FC19DC6, 0x240CA1CC, 0x2DE92C6F, 0x4A7484AA, 0x5CB0A9DC, 0x76F988DA,
    0x983E5152, 0xA831C66D, 0xB00327C8, 0xBF597FC7, 0xC6E00BF3, 0xD5A79147, 0x06CA6351, 0x14292967,
    0x27B70A85, 0x2E1B2138, 0x4D2C6DFC, 0x53380D13, 0x650A7354, 0x766A0ABB, 0x81C2C92E, 0x92722C85,
    0xA2BFE8A1, 0xA81A664B, 0xC24B8B70, 0xC76C51A3, 0xD192E819, 0xD6990624, 0xF40E3585, 0x106AA070,
    0x19A4C116, 0x1E376C08, 0x2748774C, 0x34B0BCB5, 0x391C0CB3, 0x4ED8AA4A, 0x5B9CCA4F, 0x682E6FF3,
    0x748F82EE, 0x78A5636F, 0x84C87814, 0x8CC70208, 0x90BEFFFA, 0xA4506CEB, 0xBEF9A3F7, 0xC67178F2,
)
CS64_COEFFS = (
    (0xE82E91B1, 0xB32700D0), (0x44DE24C6, 0x88DFF51D), (0x3BEB65BC, 0x29514038),
    (0xC89C5933, 0xB328CBDF), (0x8D1EC211, 0xD405B4D5), (0x314EF5D5, 0x26E55F3C),
    (0xE92491B1, 0x607801C6), (0xF0A5B9D5, 0x82B2C1FB), (0x06064CF3, 0xFA51A3DA),
    (0xDA79FA60, 0x207CC464), (0xBED20560, 0x3C3C74F3), (0x89F9C9F8, 0xD2D14B61),
    (0x35FA38C6, 0xBB04A2C1), (0xCB49E3C6, 0xC5626167),
)


def _ror32(v, s):
    v &= 0xFFFFFFFF
    return ((v >> s) | (v << (32 - s))) & 0xFFFFFFFF


def _rol16(v):
    v &= 0xFFFFFFFF
    return ((v << 16) | (v >> 16)) & 0xFFFFFFFF


def _sigma0(v):
    v &= 0xFFFFFFFF
    return _ror32(v, 7) ^ _ror32(v, 18) ^ (v >> 3)


def _sigma1(v):
    v &= 0xFFFFFFFF
    return _ror32(v, 17) ^ _ror32(v, 19) ^ (v >> 10)


def _expand(words, first_word):
    for i in range(first_word, 64):
        words[i] = (_sigma1(words[i - 2]) + words[i - 7] + _sigma0(words[i - 15]) + words[i - 16]) & 0xFFFFFFFF


def _rounds(state, words, first_round):
    a, b, c, d, e, f, g, h = (x & 0xFFFFFFFF for x in state)
    for i in range(first_round, 64):
        k = 0xC9DC06A7 if (first_round == 14 and i == 14) else SHA256_K[i]
        s1 = _ror32(e, 6) ^ _ror32(e, 11) ^ _ror32(e, 25)
        ch = (g ^ (e & (f ^ g))) & 0xFFFFFFFF
        t1 = (h + s1 + ch + k + words[i]) & 0xFFFFFFFF
        s0 = _ror32(a, 2) ^ _ror32(a, 13) ^ _ror32(a, 22)
        maj = ((a & b) | (c & (a | b))) & 0xFFFFFFFF
        t2 = (s0 + maj) & 0xFFFFFFFF
        h, g, f, e, d, c, b, a = g, f, e, (d + t1) & 0xFFFFFFFF, c, b, a, (t1 + t2) & 0xFFFFFFFF
    return [a, b, c, d, e, f, g, h]


def _generate_sec_ms_gec(skew_seconds=0.0):
    unix_ts = int(time.time() + skew_seconds) + WIN_EPOCH
    unix_ts -= unix_ts % 300
    data = f"{unix_ts * 10_000_000}{TRUSTED_TOKEN}".encode("ascii")

    words = [0] * 64
    words[14] = ((data[0] << 16) | (data[1] << 8) | data[2]) & 0xFFFFFFFF
    words[15] = ((data[3] << 24) | (data[4] << 16) | (data[5] << 8) | data[6]) & 0xFFFFFFFF
    for i in range(16, 30):
        val = SHA256_SCHEDULE[i - 16]
        if i - 2 >= 14:
            s1v = _sigma1(words[i - 2])
            val = (val + ((s1v ^ 0x000B92C0) if i == 16 else s1v)) & 0xFFFFFFFF
        if i - 7 >= 14:
            val = (val + words[i - 7]) & 0xFFFFFFFF
        if i - 15 >= 14:
            s0v = _sigma0(words[i - 15])
            val = (val + ((s0v ^ 0x059C0B80) if i == 29 else s0v)) & 0xFFFFFFFF
        words[i] = val
    words[30] = (_sigma1(words[28]) + words[23] + _sigma0(words[15]) + words[14] + 0xC9DC06A7 - SHA256_K[14]) & 0xFFFFFFFF
    _expand(words, 31)
    working = _rounds(SHA256_STATE, words, 14)
    state = [(SHA256_INITIAL[i] + working[i]) & 0xFFFFFFFF for i in range(8)]

    length = 57 + len(data)
    rem = data[7:]
    zero_pad = ((55 - length) % 64 + 64) % 64
    padded = rem + b"\x80" + (b"\x00" * zero_pad) + struct.pack(">Q", length * 8)
    for offset in range(0, len(padded), 64):
        w = list(struct.unpack(">16I", padded[offset:offset + 64])) + [0] * 48
        _expand(w, 16)
        wk = _rounds(state, w, 0)
        state = [(state[i] + wk[i]) & 0xFFFFFFFF for i in range(8)]
    digest = struct.pack(">8I", *state)

    key_a, key_b = struct.unpack("<2I", digest[:8])
    key_a = (key_a | 1) & 0xFFFFFFFF
    key_b = (key_b | 1) & 0xFFFFFFFF
    factor0 = (key_a * 0x82893933) & 0xFFFFFFFF
    factor1 = (key_b * 0x82893933) & 0xFFFFFFFF
    p2 = b"\x00" + data
    pad_len = (4 - (len(p2) % 4)) % 4
    if pad_len:
        p2 += b"\x00" * pad_len
    extra = list(struct.unpack(f"<{len(p2) // 4}I", p2))
    if len(extra) % 2 == 1:
        extra.append(0)
    terms, offsets = [], []
    for i, (c0, c1) in enumerate(CS64_COEFFS):
        terms.append((c0 * (factor0 if i % 2 == 0 else factor1)) & 0xFFFFFFFF)
        offsets.append(c1 & 0xFFFFFFFF)
    for i, w in enumerate(extra):
        term = (w * (key_a if i % 2 == 0 else key_b)) & 0xFFFFFFFF
        off = (_rol16(w) * (0xEF0569FB if i % 2 == 0 else 0xC31713DB)) & 0xFFFFFFFF
        if i == 0:
            term = (term + ((0xF2F90B1A * factor0) & 0xFFFFFFFF)) & 0xFFFFFFFF
            off = (off + 0x0B1A0000) & 0xFFFFFFFF
        terms.append(term)
        offsets.append(off)
    swap_acc = swap_last = st = acc = 0
    for i in range(0, len(terms), 2):
        x, y = terms[i], terms[i + 1]
        t = _rol16((offsets[i] + x) & 0xFFFFFFFF)
        q = (t * 0x76F50F34) & 0xFFFFFFFF
        swap_acc = (swap_acc + ((_rol16(q) * 0xC3EFEA97) & 0xFFFFFFFF) + q) & 0xFFFFFFFF
        t = _rol16((offsets[i + 1] + y) & 0xFFFFFFFF)
        q = (t * 0x1881CE3C) & 0xFFFFFFFF
        swap_last = (((_rol16(q) * 0x35BD1EC9) & 0xFFFFFFFF) + q) & 0xFFFFFFFF
        swap_acc = (swap_acc + swap_last) & 0xFFFFFFFF
        st = (((st * key_a) & 0xFFFFFFFF) + x) & 0xFFFFFFFF
        st = (_rol16(st) * 0xCF98B111) & 0xFFFFFFFF
        st = (_rol16(st) * 0x87085B9F) & 0xFFFFFFFF
        st = (_rol16(st) * 0x12CEB96D) & 0xFFFFFFFF
        st = (_rol16(st) * 0x257E1D83) & 0xFFFFFFFF
        acc = (acc + st) & 0xFFFFFFFF
        t = (((st * key_b) & 0xFFFFFFFF) + y) & 0xFFFFFFFF
        t = (_rol16(t) * 0xA27416F5) & 0xFFFFFFFF
        t = (_rol16(t) * 0xD38396FF) & 0xFFFFFFFF
        ti = (_rol16(t) * 0x7C932B89) & 0xFFFFFFFF
        st = (_rol16(ti) * 0xBFA49F69) & 0xFFFFFFFF
        acc = (acc + st) & 0xFFFFFFFF
    cs64 = struct.pack("<2I", (swap_last ^ st) & 0xFFFFFFFF, (swap_acc ^ acc) & 0xFFFFFFFF)
    return f"{cs64.hex().upper()}-{digest.hex().upper()}"


def _extract_language_label(item):
    locale_name = str(item.get("LocaleName") or "").strip()
    if locale_name:
        return locale_name
    friendly = str(item.get("FriendlyName") or "").strip()
    if " - " in friendly:
        return friendly.split(" - ", 1)[1].strip()
    return str(item.get("Locale") or "Unknown").strip()


def _extract_short_display(item):
    friendly = str(item.get("FriendlyName") or "").strip()
    if friendly.startswith("Microsoft "):
        friendly = friendly[len("Microsoft "):]
    if " - " in friendly:
        friendly = friendly.split(" - ", 1)[0].strip()
    friendly = friendly.replace("Online (Natural)", "").strip()
    return friendly or str(item.get("ShortName") or "")


def fetch_edge_voices_from_web(output_file=None):
    skew = 0.0
    output_path = Path(output_file) if output_file else DEFAULT_OUTPUT_FILE
    output_path.parent.mkdir(parents=True, exist_ok=True)

    raw_items = None
    last_err = None
    for _ in range(2):
        gec = _generate_sec_ms_gec(skew)
        url = (
            "https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list"
            f"?trustedclienttoken={TRUSTED_TOKEN}&Sec-MS-GEC={gec}&Sec-MS-GEC-Version={GEC_VERSION}"
        )
        req = urllib.request.Request(
            url,
            headers={
                "User-Agent": (
                    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                    "(KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0"
                ),
                "Origin": "chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold",
                "Accept": "application/json, */*",
            },
        )
        try:
            with urllib.request.urlopen(req, timeout=20) as resp:
                raw_items = json.loads(resp.read().decode("utf-8"))
                break
        except urllib.error.HTTPError as http_err:
            last_err = http_err
            if http_err.code == 403 and http_err.headers:
                date_hdr = http_err.headers.get("Date")
                if date_hdr:
                    try:
                        dt = email.utils.parsedate_to_datetime(date_hdr.strip())
                        if dt is not None:
                            skew = dt.timestamp() - time.time()
                            continue
                    except Exception:
                        pass
            break
        except Exception as err:
            last_err = err
            break

    if not isinstance(raw_items, list) or not raw_items:
        return {
            "success": False,
            "message": f"Không lấy được danh sách giọng đọc Microsoft Edge: {last_err}",
            "count": 0,
        }

    voices = []
    seen = set()
    for item in raw_items:
        if not isinstance(item, dict):
            continue
        short_name = str(item.get("ShortName") or "").strip()
        locale = str(item.get("Locale") or "").strip()
        if not short_name or not locale or short_name in seen:
            continue
        seen.add(short_name)
        gender_raw = str(item.get("Gender") or "").strip()
        voice_type = "Multilingual Neural" if "Multilingual" in short_name else "Neural"
        voices.append({
            "language": _extract_language_label(item),
            "language_code": locale,
            "name": short_name,
            "display_name": _extract_short_display(item),
            "type": voice_type,
            "gender": gender_raw.upper() if gender_raw else "NEUTRAL",
        })

    voices.sort(key=lambda x: (0 if x["language_code"] == "vi-VN" else 1, x["language"], x["name"]))
    with open(output_path, "w", encoding="utf-8") as f:
        json.dump(voices, f, ensure_ascii=False, indent=2)
    try:
        output_path.chmod(0o777)
    except Exception:
        pass

    return {
        "success": True,
        "message": f"Đã cập nhật {len(voices)} giọng đọc Microsoft Edge TTS.",
        "count": len(voices),
    }


if __name__ == "__main__":
    result = fetch_edge_voices_from_web()
    print(json.dumps(result, ensure_ascii=False))
    sys.exit(0)
