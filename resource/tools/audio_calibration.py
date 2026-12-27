"""ALSA measurement and explicit Hub mixer reset. No audio is written to disk."""
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor

RATE = 48000
PROC = Path('/proc/asound')


def resolve(name, direction):
    alias = 'vbot_hub_microphone' if direction == 'capture' else 'vbot_hub_speaker'
    matches = []
    for folder in PROC.glob('card[0-9]*'):
        card = (folder/'id').read_text().strip()
        if not re.fullmatch('[a-zA-Z0-9_-]+', card) or card == 'Loopback':
            continue
        hub = ((folder/'usbid').is_file() and (folder/'usbid').read_text().strip().lower() == 'cafe:40a3'
               and 'VBot One Hub' in (folder/'stream0').read_text())
        for line in (PROC/'pcm').read_text().splitlines():
            m = re.match(r'^(\d+)-(\d+):', line)
            if not m or int(m[1]) != int(folder.name[4:]) or not re.search(r':\s*'+direction+r'\s+[1-9]',line):
                continue
            dev = card+','+str(int(m[2]))
            if name == dev or (hub and name == alias and int(m[2]) == 0):
                matches.append((name if name == alias else 'plughw:'+dev, card, hub))
    if len(matches) != 1:
        raise ValueError('Thiết bị ALSA không có hoặc không xác định được duy nhất.')
    return matches[0]


def reset_mixer(capture, playback):
    controls = []
    for name, direction in ((capture,'capture'),(playback,'playback')):
        if not name:
            continue
        _, card, hub = resolve(name,direction)
        if not hub:
            raise ValueError('Chỉ hỗ trợ đặt lại mixer của One Hub.')
        if direction == 'playback':
            controls.append((card,'PCM,0','0dB'))
            if name == 'vbot_hub_speaker':
                controls.append((card,'VBot_One_Hub_Speaker','250'))
        elif name == 'vbot_hub_microphone':
            controls.append((card,'VBot_One_Hub_Microphone','255'))
    if not controls:
        raise ValueError('Mic trực tiếp không đi qua mixer mềm.')
    def mixer(card, *args):
        return subprocess.run(['amixer','-c',card,*args],timeout=3,capture_output=True,
                              check=True,text=True,env=dict(os.environ, LC_ALL='C')).stdout
    pending = []
    for card, control, target in controls:
        state = mixer(card,'sget',control)
        values = re.findall(r'Front (?:Left|Right):\s*(?:(?:Playback|Capture) )?(\d+) ',state)
        if len(values)!=2 or (control!='PCM,0' and '0 - 255' not in state):
            raise ValueError('Mixer không đúng cấu trúc stereo dự kiến.')
        pending.append((card,control,target,','.join(values)))
    applied = []
    try:
        for card, control, target, old in pending:
            applied.append((card,control,old))
            state = mixer(card,'sset',control,target)
            if (state.count('[0.00dB]') != 2 if target=='0dB' else
                    len(re.findall(r'Front (?:Left|Right):\s*(?:(?:Playback|Capture) )?'+target+r' ',state)) != 2):
                raise ValueError('Không xác nhận được mức mixer mới.')
    except Exception:
        for card, control, old in reversed(applied):
            mixer(card,'sset',control,old)
        raise
    return {'controls':[name+' = '+value for _,name,value in controls]}


def measure(capture, playback):
    import numpy as np
    mic = resolve(capture,'capture')[0]
    speaker = resolve(playback,'playback')[0] if playback else None
    def cmd(tool, device):
        return [tool,'-q','-N','-D',device,'-t','raw','-f','S16_LE','-c','2','-r',str(RATE)]
    probe = None
    if speaker:
        probe = np.random.default_rng(71).normal(size=4800)
        probe = np.convolve(probe,np.ones(8)/8,mode='same') * np.hanning(len(probe))
        probe = (probe * (1300/max(abs(probe)))).astype('<i2')
    with subprocess.Popen(cmd('arecord',mic)+['-d','3'],stdout=subprocess.PIPE,
                          stderr=subprocess.DEVNULL) as proc:
        try:
            initial = proc.stdout.read(RATE*4)
            if len(initial) != RATE*4:
                raise ValueError('Không mở được mic stereo. Dừng VBot hoặc ứng dụng đang thu rồi thử lại.')
            # Keep draining the capture pipe while aplay opens and drains ALSA.
            with ThreadPoolExecutor(max_workers=1) as pool:
                play = None
                if speaker:
                    play = pool.submit(subprocess.run,cmd('aplay',speaker),
                                       input=np.repeat(probe,2).tobytes(),
                                       capture_output=True,check=True,timeout=3)
                rest = proc.stdout.read(RATE*8)
                if play:
                    play.result()
            if proc.wait(timeout=2) or len(rest)!=RATE*8:
                raise ValueError('Không thu đủ 3 giây.')
        finally:
            if proc.poll() is None:
                proc.kill()
    result = analyze(initial+rest, probe if speaker else None)
    if playback:
        _, card, hub = resolve(playback,'playback')
        if hub:
            state = subprocess.run(['amixer','-c',card,'sget','PCM,0'],timeout=2,
                                   capture_output=True,text=True,env=dict(os.environ,LC_ALL='C'))
            result['pcm_db'] = [float(x) for x in re.findall(r'\[(-?\d+(?:\.\d+)?)dB\]',state.stdout)]
    return result


def analyze(raw, probe=None):
    import numpy as np
    signal = np.frombuffer(raw,dtype='<i2').reshape(-1,2).astype(float)
    quiet = signal[RATE//5:RATE]
    def db(x):
        return round(float(20*np.log10(max(1., x)/32768)),1)
    channels = [dict(rms=db(np.sqrt(np.mean(q*q))),peak=db(max(abs(x))),
                     clip=int(np.count_nonzero(abs(x)>=32767))) for q,x in zip(quiet.T, signal.T)]
    delay = None
    if probe is not None:
        ref = probe.astype(float)
        samples = signal[RATE:RATE+RATE//2+len(ref)]
        peaks = []
        for x in samples.T:
            size = 1 << (len(x)+len(ref)-1).bit_length()
            corr = np.fft.irfft(np.fft.rfft(x,size)*np.fft.rfft(ref[::-1],size),size)
            energy = np.cumsum(np.r_[0.,x*x])
            norm = np.sqrt(np.maximum(1,energy[len(ref):]-energy[:-len(ref)])*np.dot(ref,ref))
            score = abs(corr[len(ref)-1:len(x)])/norm
            peak = int(np.argmax(score))
            if score[peak] >= .20 and peak > 0:
                peaks.append(peak)
        if len(peaks)==2 and abs(peaks[0]-peaks[1]) < RATE*.005:
            delay = round(sum(peaks)*500/RATE,1)
    diff = round(abs(channels[0]['rms']-channels[1]['rms']),1)
    # Only recommend amplification when the speech segment clearly exceeds
    # the ambient noise on both channels. Keep at least 6 dB headroom.
    gain = 1.
    snr = None
    if probe is None:
        speech = signal[RATE:3*RATE]
        snr = round(min(db(np.sqrt(np.mean(x*x)))-c['rms']
                        for x,c in zip(speech.T,channels)),1)
        if snr >= 12 and diff <= 10 and min(c['rms'] for c in channels)>-90:
            gain = max(.5,min(2., int(10*16384/max(1.,np.max(abs(signal))))/10))
    if any(c['clip'] for c in channels):
        gain = .8
    return dict(channels=channels, difference=diff, delay_ms=delay, gain=gain, speech_delta_db=snr)


if __name__ == '__main__':
    if sys.argv[1:] == ['--check']:
        import shutil
        import numpy
        for tool in ('arecord','aplay','amixer','timeout'):
            if not shutil.which(tool):
                sys.exit('Missing '+tool)
        print('Audio calibration dependencies OK')
        sys.exit(0)
    try:
        mode, capture, playback = sys.argv[1:]
        folder = Path.home()/'.local/state/vbot-audio'
        folder.mkdir(mode=0o700,parents=True,exist_ok=True)
        with (folder/'calibration.lock').open('a') as lock:
            fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
            if mode not in ('measure','reset'):
                raise ValueError('Invalid operation')
            result = (reset_mixer if mode=='reset' else measure)(capture,playback)
            print(json.dumps(dict(success=True,data=result)))
    except Exception as exc:
        print(json.dumps(dict(success=False,message=str(exc) if isinstance(exc,ValueError) else
            'Thiết bị bận hoặc thiếu mixer, ALSA hay NumPy. Kiểm tra lại thiết bị và dừng luồng âm thanh.')))
