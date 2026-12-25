#!/usr/bin/env bash
# Run as the owner of a managed VBot installation.
set -euo pipefail

root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
mode=${1:---check}
owner=$(id -un)
web=www-data

fail() { printf '%s\n' "$*" >&2; exit 1; }
if [[ $mode == --usb-respeaker ]]; then
    (( EUID == 0 )) || fail 'Run --usb-respeaker as root.'
    getent group plugdev >/dev/null || groupadd --system plugdev
    rule=/etc/udev/rules.d/99-vbot-respeaker.rules
    printf '%s\n' 'SUBSYSTEM=="usb", ENV{DEVTYPE}=="usb_device", ATTR{idVendor}=="2886", ATTR{idProduct}=="0018", GROUP="plugdev", MODE="0660"' > "$rule"
    chmod 0644 "$rule"
    udevadm control --reload-rules
    udevadm trigger --action=change --subsystem-match=usb --attr-match=idVendor=2886 --attr-match=idProduct=0018
    udevadm settle --timeout=5
    exit
fi
marker=$root/.vbot-managed-permissions
recover=0
[[ ! -L $marker ]] || fail 'Refusing a symlink permission marker'
if [[ $mode == --recover ]]; then
    [[ ! -e $marker ]] || { [[ -f $marker && -O $marker ]] || fail 'Invalid marker'; exit 0; }
    [[ -f /etc/armbian-release && -f /os_image_created.txt ]] || exit 0
    grep -Eq '^VBot Assistant OS Image Build: .+-Armbian-' /os_image_created.txt || exit 0
    home=$(getent passwd "$owner" | cut -d: -f6)
    [[ $EUID != 0 && $home == /home/"$owner" && $root == "$home/VBot_Offline" &&
       -O $home && -O $root && ! -L $home ]] || fail 'Unexpected Armbian project owner or location'
    site=/etc/apache2/sites-enabled/000-default.conf
    for file in /etc/armbian-release /os_image_created.txt "$site"; do
        [[ -f $file && $(stat -Lc %u "$file") == 0 && -z $(find -L "$file" -maxdepth 0 -perm /022 -print) ]] ||
            fail "Untrusted installation metadata: $file"
    done
    awk -v dir="$root/html" '$1=="DocumentRoot" {gsub(/"/,"",$2); if ($2==dir) found=1} END {exit !found}' "$site" ||
        fail 'Apache does not point to this VBot installation'
    unit=$home/.config/systemd/user/VBot_Offline.service
    grep -Fxq "WorkingDirectory=$root" "$unit" || fail 'Unexpected VBot service directory'
    for file in "$root/Start.py" "$root/Config.json" "$root/resource/VBot_Permissions.sh" "$unit"; do
        [[ -f $file && -O $file && $(realpath -e "$file") == "$file" ]] || fail "Unexpected owner or link: $file"
    done
    exec 9<"$root"
    flock -w 20 9 || fail 'Permission recovery already in progress'
    [[ ! -L $marker ]] || fail 'Invalid marker'
    [[ ! -f $marker ]] || exit 0
    recover=1
    mode=--apply
fi
[[ $mode == --apply || $mode == --check ]] || fail 'Use --apply, --check or --recover'
[[ $recover == 1 || -f $marker ]] || fail "Managed permissions marker missing: $root"
[[ -O $root && $owner != root ]] || fail "Run as the VBot project owner: $root"

write_dirs=(
    "$root/Backup_Upgrade/Backup_Config"
    "$root/html/Backup_Upgrade"
    "$root/html/Backup_Upgrade/"{Download,Extract,Backup_Interface,Backup_Program,Backup_Custom_HomeAssistant}
    "$root/html/includes/other_data/"{VBot_Server_Data,VBot_Client_Data,WebUI_Login_Security}
    "$root/html/includes/cache"
    "$root/html/includes/cache/playlists"
    "$root/Media/Music_Local"
    "$root/TTS_Audio"
    "$root/resource/"{ai_engine,ai_engine/knowledge,voice_routines,calendar_events,wake_on_lan}
    "$root/resource/sound/"{call_ringtone,wakeup_reply}
    "$root/resource/log"
)
read_files=("$root/resource/action_registry.json")
write_files=("$root/BackList.json")

safe_path() {
    local path=$1
    [[ $(realpath -m -- "$path") == "$path" ]] || fail "Symlink in managed path: $path"
}

require_acl() {
    local path=$1 rights=$2 entry="user:$web" effective
    safe_path "$path"
    effective=$(getfacl -cpe -- "$path" | awk -v entry="$entry" '
        index($1, entry ":") == 1 {
            if ($2 ~ /^#effective:/) { sub(/^#effective:/, "", $2); print $2 }
            else { split($1, fields, ":"); print fields[3] }
        }')
    [[ $effective == $rights || ($rights == --x && $effective == ??x) ]] ||
        fail "Expected ACL $rights for $web: $path (effective: ${effective:-missing})"
}

if [[ $mode == --apply ]]; then
    for path in "$root/.." "$root" "$root/html" "$root/html/includes" "$root/html/includes/other_data" "$root/resource" "$root/Config.json" "$root/Config.json.lock"; do
        safe_path "$(realpath -ms -- "$path")"
    done
    [[ -f $root/Config.json ]] || fail "Missing $root/Config.json"
    if [[ ! -e $root/Config.json.lock ]]; then
        (umask 077; set -C; : > "$root/Config.json.lock")
    fi
    [[ -f $root/Config.json.lock && $(stat -c %h "$root/Config.json.lock") == 1 ]] || fail 'Invalid Config.json.lock'
    setfacl -m "u:$web:--x" "$(dirname -- "$root")"
    setfacl -m "u:$web:r-x" "$root" "$root/html" "$root/html/includes" "$root/html/includes/other_data"
    pycache=$root/__pycache__
    safe_path "$pycache"
    if [[ ! -d $pycache ]]; then mkdir -m750 -- "$pycache"; fi
    if [[ ! -O $pycache ]]; then
        sudo -n chown --no-dereference "$owner" -- "$pycache" ||
            fail "Cannot repair owner of $pycache. Run chown for this directory as an administrator."
    fi
    setfacl -m "u:$web:r-x" "$pycache"
    setfacl -m "u:$web:--x" "$root/resource"
    if ((recover)); then
        [[ $(stat -c %h "$root/Config.json") == 1 ]] || fail 'Unexpected Config.json hard link'
        chmod 0600 "$root/Config.json"
    fi
    setfacl -m "u:$web:r--" "$root/Config.json"
    if [[ -O $root/Config.json.lock ]]; then
        setfacl -m "u:$web:rw-" "$root/Config.json.lock"
    elif [[ $(stat -c %U "$root/Config.json.lock") == "$web" ]]; then
        sudo -n -u "$web" -- /usr/bin/setfacl -m "u:$owner:rw-,u:$web:rw-" -- "$root/Config.json.lock"
    else
        fail 'Unexpected Config.json.lock owner'
    fi
    for path in "${read_files[@]}"; do
        safe_path "$path"
        if [[ -f $path ]]; then setfacl -m "u:$web:r--" -- "$path"; fi
    done
    for path in "${write_files[@]}"; do
        safe_path "$path"
        if [[ -f $path ]]; then setfacl -m "u:$web:rw-" -- "$path"; fi
    done
    safe_path "$root/resource/hass"
    setfacl -m "u:$web:--x" "$root/resource/hass"
    for hass_file in "$root/resource/hass/"{Home_Assistant,Home_Assistant_Custom}.json; do
        safe_path "$hass_file"
        if [[ -f $hass_file ]]; then setfacl -m "u:$web:r--" "$hass_file"; fi
    done
    safe_path "$root/Backup_Upgrade"
    mkdir -p -- "$root/Backup_Upgrade"
    setfacl -m "u:$web:--x" "$root/Backup_Upgrade"
    for path in "$root/Media" "$root/resource/sound"; do
        safe_path "$path"
        mkdir -p -- "$path"
        setfacl -m "u:$web:--x" "$path"
    done
    welcome=$root/resource/sound/welcome
    safe_path "$welcome"
    mkdir -p -- "$welcome"
    setfacl -m "u:$web:r-x,d:u:$web:r-x" "$welcome"
    find "$welcome" -maxdepth 1 -type f -user "$owner" -exec setfacl -m "u:$web:r--" -- {} +
    for path in "${write_dirs[@]}"; do
        safe_path "$path"
        if [[ ! -d $path ]]; then mkdir -m 2750 -- "$path"; fi
        if [[ -O $path ]]; then
            setfacl -m "u:$web:rwx,d:u:$web:rwx,d:u:$owner:rwx" "$path"
        elif [[ $(stat -c %U "$path") == "$web" ]]; then
            sudo -n -u "$web" -- /usr/bin/setfacl -m "u:$owner:rwx,u:$web:rwx,d:u:$web:rwx,d:u:$owner:rwx" -- "$path"
        else
            fail "Unexpected data directory owner: $path"
        fi
    done
    for path in "${write_dirs[@]}"; do
        find "$path" -maxdepth 1 -type f -user "$owner" \( -name '*.json' -o -name '*.json.lock' -o -name '*.log' \) \
            -exec setfacl -m "u:$web:rw-" -- {} +
    done
fi

require_acl "$(dirname -- "$root")" --x
for path in "$root" "$root/html" "$root/html/includes" "$root/html/includes/other_data"; do
    require_acl "$path" r-x
done
require_acl "$root/resource" --x
require_acl "$root/resource/sound/welcome" r-x
require_acl "$root/__pycache__" r-x
require_acl "$root/Backup_Upgrade" --x
require_acl "$root/Config.json" r--
require_acl "$root/Config.json.lock" rw-
for path in "${read_files[@]}"; do
    if [[ -f $path ]]; then require_acl "$path" r--; fi
done
for path in "${write_files[@]}"; do
    if [[ -f $path ]]; then require_acl "$path" rw-; fi
done
require_acl "$root/resource/hass" --x
for hass_file in "$root/resource/hass/"{Home_Assistant,Home_Assistant_Custom}.json; do
    if [[ -f $hass_file ]]; then require_acl "$hass_file" r--; fi
done
for path in "${write_dirs[@]}"; do
    require_acl "$path" rwx
    getfacl -cp -- "$path" | awk -v entry="default:user:$web:rwx" '
        $0 == entry { present = 1 }
        END { exit !present }' || fail "Missing default ACL for $web: $path"
done

# A real Apache-user probe is available on installations with passwordless sudo.
if sudo -n -u "$web" -- /usr/bin/true 2>/dev/null; then
    sudo -n -u "$web" -- /usr/bin/test -r "$root/Config.json"
    for path in "${write_dirs[@]}"; do
        sudo -n -u "$web" -- bash -c '
            set -eu
            file=$(mktemp -- "$1/.vbot-access.XXXXXX")
            rm -- "$file"
        ' bash "$path" || fail "Apache write probe failed: $path"
    done
    echo 'VBot permissions verified, including Apache write probes.'
else
    echo 'VBot ACLs verified. Apache write probes require passwordless sudo.'
fi
if ((recover)); then
    (umask 077; set -C; : > "$marker")
    echo 'VBot managed permissions restored.'
fi
