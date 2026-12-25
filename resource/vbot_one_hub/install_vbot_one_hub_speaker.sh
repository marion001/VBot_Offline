#!/usr/bin/env bash
# Add ALSA playback and capture PCMs. Never edit the system/user ALSA defaults.
set -euo pipefail
export LC_ALL=C
mode=${1:---install}
case "$mode" in
    --check|--install|--sync-pcm) ;;
    *) echo "Usage: bash $0 [--check|--install|--sync-pcm]" >&2; exit 2 ;;
esac
die() { printf '%s\n' "$*" >&2; exit 1; }
for tool in aplay amixer grep mktemp ln cmp timeout; do
    command -v "$tool" >/dev/null || die "Missing $tool (ALSA tools: alsa-utils)"
done
unset ALSA_CONFIG_PATH ALSA_CONFIG_DIR ALSA_CARD ALSA_PCM_CARD
dir=/etc/alsa/conf.d
pcm=vbot_hub_speaker
name=VBot_One_Hub_Speaker
cards=()
for path in /proc/asound/card[0-9]*; do
    [[ -r "$path/usbid" && -r "$path/stream0" ]] || continue
    [[ $(<"$path/usbid") == cafe:40a3 ]] || continue
    grep -Fq 'VBot One Hub' "$path/stream0" || continue
    cards+=("$path")
done
[[ ${#cards[@]} == 1 ]] || die 'Connect exactly one VBot One Hub (cafe:40a3).'
card=$(<"${cards[0]}/id")
# Some Armbian kernels omit per-PCM procfs directories.
index=${cards[0]##*/card}
[[ "$card" =~ ^[a-zA-Z0-9_-]+$ && "$index" =~ ^[0-9]+$ &&
   ( -d "${cards[0]}/pcm0p" || -c "/dev/snd/pcmC${index}D0p" ) ]] ||
    die 'Invalid Hub playback device.'
printf 'Hub: %s,0\n' "$card"
# The USB stereo gain precedes the amplifier. Leave the master switch,
# PCM,1 and the user-facing VBot softvol untouched.
sync_pcm() {
    local state
    local -a mixer=(timeout 3 amixer -c "$card")
    state=$("${mixer[@]}" sget PCM,0) || die 'Cannot read USB PCM,0.'
    [[ "$state" == *'Limits: Playback 0 - 25600'* &&
       "$state" == *'Front Left: Playback '* && "$state" == *'Front Right: Playback '* ]] ||
        die 'Unexpected Hub stereo control. No changes.'
    if [[ "$mode" == --check ]]; then
        printf '%s\n' "$state"
        return
    fi
    if [[ $(grep -Fc '[0.00dB]' <<< "$state") != 2 ]]; then
        [[ $(<"${cards[0]}/id") == "$card" && $(<"${cards[0]}/usbid") == cafe:40a3 ]] ||
            die 'Hub disconnected.'
        "${mixer[@]}" sset PCM,0 0dB >/dev/null || die 'Cannot set Hub stereo to 0 dB.'
        state=$("${mixer[@]}" sget PCM,0) || die 'Cannot verify USB volume.'
        [[ $(grep -Fc '[0.00dB]' <<< "$state") == 2 ]] || die 'USB stereo verification failed.'
    fi
    echo 'Hub PCM,0 stereo: 0 dB'
}
if [[ "$mode" == --sync-pcm ]]; then sync_pcm; exit 0; fi
if [[ "$mode" == --check ]]; then sync_pcm; fi
install_levels() {
    # A VBot-managed profile can put the softvol on the default I2S card.
    local -a mixer=(-c "$card")
    local controls state
    if amixer sget "$name" >/dev/null 2>&1; then
        mixer=()
    elif ! amixer -c "$card" sget "$name" >/dev/null 2>&1; then
        controls=$(amixer -c "$card" scontrols) || die 'Cannot inspect Hub mixer.'
        [[ "$controls" != *"'$name'"* ]] || die 'Existing Hub volume cannot be read.'
        # First open creates the control. Do not set a level on a failed open.
        timeout 4 aplay -N -q -D "$pcm" -t raw -f S16_LE -r48000 -c2 -s4800 /dev/zero ||
            { echo 'PCM installed. Retry when playback is idle.' >&2; exit 3; }
        if ! amixer -c "$card" sget "$name" >/dev/null 2>&1; then mixer=(); fi
        state=$(amixer "${mixer[@]}" sget "$name") || die 'Cannot find new mixer.'
        [[ "$state" == *'Limits: 0 - 255'* ]] || die 'Unexpected softvol range.'
        amixer "${mixer[@]}" sset "$name" 250 >/dev/null
        state=$(amixer "${mixer[@]}" sget "$name")
        [[ $(grep -Ec 'Front (Left|Right): 250 ' <<< "$state") == 2 ]] ||
            die 'New Hub mixer verification failed.'
    fi
    sync_pcm
    printf '\n[1/3] USB PCM Stereo\n$ amixer -c %s sget PCM,0\n' "$card"
    amixer -c "$card" sget PCM,0
    printf '\n[2/3] VBot One Hub Speaker\n$ amixer'
    printf ' %s' "${mixer[@]}" sget "$name"
    printf '\n'
    amixer "${mixer[@]}" sget "$name"
}
definition() {
    cat <<EOF
# VBot One Hub $kind v1. $comment
pcm.$pcm {
    type softvol
    slave.pcm "plughw:$card,0"
    control {
        name "$name"
        card "$card"
        count 2
    }
    min_dB -60.0
    max_dB 0.0
    resolution 256
    hint {
        show on
        description "VBot One Hub USB $label"
        ioid "$io"
    }
}
EOF
}

# Use a subshell so the temporary file and cleanup trap belong to one PCM.
ensure_pcm() (
    local kind=$1 label=$2 io=$3 tool=$4 comment=$5
    local target="$dir/95-vbot-one-hub-$kind.conf" pcm="vbot_hub_$kind"
    local name="VBot_One_Hub_$label" file list tmp
    if [[ -e "$target" || -L "$target" ]]; then
        [[ -f "$target" && ! -L "$target" ]] && definition | cmp -s - "$target" ||
            die "Conflict: $target already exists. No changes."
        echo "Already installed: $target"
        exit 0
    fi
    for file in /etc/asound.conf /etc/alsa/conf.d/*.conf /usr/share/alsa/alsa.conf.d/*.conf "$HOME/.asoundrc" /home/*/.asoundrc; do
        [[ -f "$file" ]] || continue
        [[ -r "$file" ]] || die "Cannot verify $file. Run with sudo."
        # Managed user routes are regenerated by Audio_Devices, not global PCMs.
        if [[ $file == */.asoundrc ]] && grep -qx '# VBot managed playback v1' "$file"; then continue; fi
        if grep -Eq "^[[:space:]]*pcm[.]!?$pcm([[:space:]]|[{.]|$)" "$file"; then
            if grep -Fq "$name" "$file" && grep -Fq "hw:$card,0" "$file"; then
                echo "Existing $pcm in $file. Keeping it unchanged."
                exit 0
            fi
            die "Existing $pcm in $file. No changes."
        fi
    done
    list=$("$tool" -L) || die 'Cannot read ALSA configuration.'
    if grep -Fxq "$pcm" <<< "$list"; then die "PCM $pcm already in use. No changes."; fi
    grep -Fq '"/etc/alsa/conf.d"' /usr/share/alsa/alsa.conf || die 'ALSA conf.d not supported.'
    if [[ "$mode" == --check ]]; then echo "Ready to add $target"; exit 0; fi
    [[ $EUID == 0 ]] || die "Run sudo bash $0 --install"
    mkdir -p "$dir"
    tmp=$(mktemp "$dir/.vbot-hub.XXXXXXXX")
    trap 'rm -f -- "$tmp"' EXIT
    definition > "$tmp"
    chmod 0644 "$tmp"
    ln -T -- "$tmp" "$target" || die 'Cannot create new drop-in.'
    if ! list=$("$tool" -L) || ! grep -Fxq "$pcm" <<< "$list"; then
        if [[ "$tmp" -ef "$target" ]]; then unlink "$target"; fi
        die "ALSA did not load $pcm. Installation rolled back."
    fi
    echo "Added $target"
)

command -v arecord >/dev/null || die 'Missing arecord (alsa-utils).'
[[ -d "${cards[0]}/pcm0c" || -c "/dev/snd/pcmC${index}D0c" ]] || die 'Invalid Hub capture device.'
ensure_pcm speaker Speaker Output aplay 'Playback only. No default or capture overrides.'
ensure_pcm microphone Microphone Input arecord 'Capture only. No default or playback overrides.'
[[ "$mode" == --install ]] || exit 0
install_levels
echo '[3/3] VBot One Hub Microphone'
mic=VBot_One_Hub_Microphone
# ALSA creates the softvol only on first open. Never reset existing levels.
if ! amixer -c "$card" sget "$mic" 2>/dev/null && ! amixer sget "$mic" 2>/dev/null; then
    timeout 4 arecord -N -q -D vbot_hub_microphone -t raw -f S16_LE -r48000 -c2 -s4800 /dev/null ||
        { echo 'PCM installed. Retry when microphone is idle.' >&2; exit 3; }
    amixer -c "$card" sget "$mic" 2>/dev/null || amixer sget "$mic"
fi
