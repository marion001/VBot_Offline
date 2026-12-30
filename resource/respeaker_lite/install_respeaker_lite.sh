#!/usr/bin/env bash
# Additive ALSA profile for Seeed ReSpeaker Lite USB Audio.
set -euo pipefail
export LC_ALL=C
unset ALSA_CONFIG_PATH ALSA_CONFIG_DIR ALSA_CARD ALSA_PCM_CARD
die() { echo "$*" >&2; exit 1; }
mode=${1:---install}
[[ $# -le 1 ]] || die "Chỉ dùng một tham số."
case "$mode" in
    --check|--verify) ;;
    --install|--remove) (( EUID == 0 )) || die "Chạy sudo bash $0 $mode" ;;
    *) die "Usage: bash $0 [--check|--install|--verify|--remove]" ;;
esac
dir=/etc/alsa/conf.d
target=$dir/95-vbot-respeaker-lite.conf
mic=vbot_respeaker_lite_microphone
out=vbot_respeaker_lite_speaker
legacy_profile() {
    local kind label io
    for kind in microphone speaker; do
        if [[ $kind == microphone ]]; then label=Microphone; io=Input
        else label=Speaker; io=Output; fi
        cat <<EOF
# VBot ReSpeaker Lite USB 2886:0019
pcm.vbot_respeaker_lite_$kind {
    type softvol
    slave.pcm "plughw:$card,0"
    control {
        name "VBot_ReSpeaker_Lite_$label"
        card "$card"
        count 2
    }
    min_dB -60.0
    max_dB 0.0
    resolution 256
    hint {
        show on
        description "VBot ReSpeaker Lite USB $label"
        ioid "$io"
    }
}
EOF
    done
}
# Keep softvol at the USB native rate. Resample outside it to avoid
# libasound crashing on 48 kHz reads from a 16 kHz Lite.
profile() {
    legacy_profile | awk '
        /^pcm[.]vbot_respeaker_lite_microphone / { mic=1; print; print "    type plug"; print "    slave.pcm {"; next }
        mic && /^    hint / { print "    }"; mic=0 }
        mic { sub(/plughw:/,"hw:"); print "    " $0; next }
        { print }
    '
}
if [[ $mode == --remove ]]; then
    [[ -e $target || -L $target ]] || { echo "Chưa cài cấu hình Lite."; exit 0; }
    [[ -f $target && ! -L $target ]] || die "Không gỡ tệp bất thường."
    card=$(sed -n 's/^    slave[.]pcm "plughw:\([a-zA-Z0-9_]*\),0"$/\1/p' "$target" | head -1)
    [[ $card =~ ^[a-zA-Z_][a-zA-Z0-9_]*$ ]] && { profile | cmp -s - "$target" || legacy_profile | cmp -s - "$target"; } ||
        die "Tệp đã chỉnh sửa, giữ nguyên."
    unlink "$target"
    echo "Đã gỡ $target. Mở lại ứng dụng. Mixer tạm có thể còn tới khi cắm lại USB."
    exit 0
fi
if [[ $mode == --install ]]; then
    for tool in arecord aplay amixer; do
        if ! command -v "$tool" >/dev/null; then
            command -v apt-get >/dev/null || die "Cần cài alsa-utils."
            apt-get install -y --no-install-recommends alsa-utils ||
                { apt-get update && apt-get install -y --no-install-recommends alsa-utils; }
            break
        fi
    done
fi
for tool in arecord aplay amixer timeout cmp mktemp grep ln awk; do
    command -v "$tool" >/dev/null || die "Thiếu $tool. Hãy chạy sudo bash $0 --install"
done
cards=()
for path in /proc/asound/card[0-9]*; do
    [[ -r $path/usbid && $(<"$path/usbid") == 2886:0019 ]] || continue
    cards+=("$path")
done
[[ ${#cards[@]} == 1 ]] || die 'Cắm đúng một ReSpeaker Lite USB (2886:0019).'
path=${cards[0]}
card=$(<"$path/id")
[[ $card =~ ^[a-zA-Z_][a-zA-Z0-9_]*$ ]] || die 'Tên card ALSA không hợp lệ.'
for direction in c p; do
    [[ -d $path/pcm0$direction || -c /dev/snd/pcmC${path##*card}D0$direction ]] ||
        die "Thiếu PCM 0$direction của $card."
done
stream=$path/stream0
[[ -r $stream ]] || die "Không đọc được thông số USB Audio."
declare -A rates busy
for side in Capture Playback; do
    rates[$side]=$(awk -v side="$side:" '
        /^(Capture|Playback):/ {active=($1==side)}
        active && $1=="Rates:" {
            gsub(/,/," ")
            for(i=2;i<=NF;i++) if ($i ~ /^[1-9][0-9]+$/ && $i>=8000 && $i<=384000) {
                if(!rate || $i==16000) rate=$i
            }
        }
        END {print rate}' "$stream")
    [[ -n ${rates[$side]} ]] || die "Không xác định được tần số $side."
    busy[$side]=0
    if awk -v side="$side:" '/^(Capture|Playback):/ {active=($1==side)}
        active && $1=="Status:" && $2!="Stop" {found=1} END {exit !found}' "$stream"; then
        busy[$side]=1
        echo "$side đang được sử dụng. Giữ nguyên luồng hiện tại."
    fi
    echo "$side: ${rates[$side]} Hz"
done
visible() {
    local capture playback
    capture=$(arecord -L) && playback=$(aplay -L) &&
        grep -Fxq "$mic" <<<"$capture" && grep -Fxq "$out" <<<"$playback"
}
echo "ReSpeaker Lite USB 2886:0019 | ALSA $card,0 | $(uname -m)"
tmp=
trap 'if [[ -n $tmp ]]; then unlink "$tmp"; fi' EXIT
if [[ -e $target || -L $target ]]; then
    [[ -f $target && ! -L $target ]] || die "Tệp ALSA bất thường."
    if ! profile | cmp -s - "$target"; then
        legacy_profile | cmp -s - "$target" || die "Đã có cấu hình khác tại $target. Giữ nguyên tệp."
        [[ $mode == --install ]] || die "Cấu hình Lite cũ. Chạy sudo bash $0 --install để sửa thu âm 48 kHz."
        tmp=$(mktemp "$dir/.vbot-lite.XXXXXXXX")
        profile > "$tmp"
        chmod 0644 "$tmp"
        backup="$tmp.bak"
        ln -T "$target" "$backup"
        legacy_profile | cmp -s - "$target" || die "Cấu hình đã thay đổi."
        mv -T "$tmp" "$target"
        tmp=
        if ! visible; then
            mv -T "$backup" "$target"
            die "Không nạp được ALSA. Đã khôi phục."
        fi
        echo "Đã nâng cấp PCM mic Lite. Bản cũ: $backup"
    fi
    visible || die "ALSA chưa nạp $target."
    echo "Đã cài $target."
else
    [[ $mode != --verify ]] || die "Chưa cài $target."
    for file in /etc/asound.conf "$dir"/*.conf /usr/share/alsa/alsa.conf.d/*.conf "$HOME/.asoundrc" /home/*/.asoundrc; do
        [[ -f $file ]] || continue
        [[ -r $file ]] || die "Không đọc được $file."
        if grep -Eq '^[[:space:]]*pcm[.]!?vbot_respeaker_lite_(microphone|speaker)([[:space:]{.]|$)' "$file" ||
           { ! grep -qxF '# VBot managed playback v1' "$file" && grep -Eq 'VBot_ReSpeaker_Lite_(Microphone|Speaker)' "$file"; }; then
            die "Trùng cấu hình trong $file. Giữ nguyên tệp."
        fi
    done
    [[ -r /usr/share/alsa/alsa.conf ]] || die 'Thiếu cấu hình nền ALSA.'
    tmp=$(mktemp)
    { echo '</usr/share/alsa/alsa.conf>'; profile; } > "$tmp"
    ALSA_CONFIG_PATH="$tmp" visible || die 'ALSA không nhận hai PCM thử.'
    unlink "$tmp"
    tmp=
    echo "Đã kiểm tra hai PCM bằng cấu hình tạm."
    [[ $mode == --install ]] || exit 0
    mkdir -p "$dir"
    tmp=$(mktemp "$dir/.vbot-lite.XXXXXXXX")
    profile > "$tmp"
    chmod 0644 "$tmp"
    ln -T "$tmp" "$target" || die "Không thể thêm $target."
    if ! visible; then
        if [[ $tmp -ef $target ]]; then unlink "$target"; fi
        die "ALSA không nạp thư mục $dir. Đã hủy lần cài này."
    fi
    echo "Đã thêm $target."
fi
[[ $mode != --check ]] || exit 0
# First open creates the mixer controls. Never set an existing volume.
for label in Microphone Speaker; do
    name=VBot_ReSpeaker_Lite_$label
    if ! amixer -c "$card" sget "$name" 2>/dev/null; then
        [[ $mode == --install ]] || die "Chưa có mixer $name. Chạy lại --install khi thiết bị rảnh."
        side=Playback
        if [[ $label == Microphone ]]; then side=Capture; fi
        if (( busy[$side] )); then
            echo "Chưa tạo $name. Đóng ứng dụng dùng $side rồi chạy lại --install." >&2
            exit 3
        fi
        rate=${rates[$side]}
        if [[ $label == Microphone ]]; then
            timeout 4 arecord -N -q -D "$mic" -t raw -f S16_LE -r "$rate" -c2 -s "$((rate / 10))" /dev/null
        else
            timeout 4 aplay -N -q -D "$out" -t raw -f S16_LE -r "$rate" -c2 -d1 /dev/zero
        fi || { echo 'Đã thêm PCM. Hãy chạy lại khi mic và loa rảnh.' >&2; exit 3; }
        amixer -c "$card" sget "$name"
    fi
done
if (( ! busy[Capture] )); then
    timeout 4 arecord -N -q -D "$mic" -t raw -f S16_LE -r 48000 -c2 -s 24000 /dev/null ||
        die "Không thu được mic Lite ở 48 kHz."
    echo "Đã kiểm tra thu stereo 48 kHz."
fi
echo "Đã sẵn sàng: $mic và $out. Thiết bị mặc định giữ nguyên."
