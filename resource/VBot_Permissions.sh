#!/usr/bin/env bash
# Run as the owner of a managed VBot installation.
set -euo pipefail

root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
mode=${1:---check}
owner=$(id -un)
web=www-data

fail() { printf '%s\n' "$*" >&2; exit 1; }
[[ $mode == --apply || $mode == --check ]] || fail 'Use --apply or --check'
[[ -f $root/.vbot-managed-permissions ]] || fail "Managed permissions marker missing: $root"
[[ -O $root && $owner != root ]] || fail "Run as the VBot project owner: $root"

write_dirs=(
    "$root/Backup_Upgrade/Backup_Config"
    "$root/html/Backup_Upgrade"
    "$root/html/Backup_Upgrade/"{Download,Extract,Backup_Interface,Backup_Program,Backup_Custom_HomeAssistant}
    "$root/html/includes/other_data/"{VBot_Server_Data,VBot_Client_Data,WebUI_Login_Security}
    "$root/resource/log"
)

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
        (umask 077; touch -- "$root/Config.json.lock")
    fi
    setfacl -m "u:$web:--x" "$(dirname -- "$root")"
    setfacl -m "u:$web:r-x" "$root" "$root/html" "$root/html/includes" "$root/html/includes/other_data"
    setfacl -m "u:$web:--x" "$root/resource"
    setfacl -m "u:$web:r--" "$root/Config.json"
    setfacl -m "u:$web:rw-" "$root/Config.json.lock"
    safe_path "$root/resource/hass"
    setfacl -m "u:$web:--x" "$root/resource/hass"
    custom_hass=$root/resource/hass/Home_Assistant_Custom.json
    safe_path "$custom_hass"
    if [[ -f $custom_hass ]]; then setfacl -m "u:$web:r--" "$custom_hass"; fi
    safe_path "$root/Backup_Upgrade"
    mkdir -p -- "$root/Backup_Upgrade"
    setfacl -m "u:$web:--x" "$root/Backup_Upgrade"
    for path in "${write_dirs[@]}"; do
        safe_path "$path"
        if [[ ! -d $path ]]; then mkdir -m 2750 -- "$path"; fi
        setfacl -m "u:$web:rwx,d:u:$web:rwx,d:u:$owner:rwx" "$path"
    done
    for path in "$root/html/includes/other_data/"{VBot_Server_Data,VBot_Client_Data,WebUI_Login_Security} "$root/resource/log"; do
        find "$path" -maxdepth 1 -type f -user "$owner" \( -name '*.json' -o -name '*.json.lock' -o -name '*.log' \) \
            -exec setfacl -m "u:$web:rw-" -- {} +
    done
fi

require_acl "$(dirname -- "$root")" --x
for path in "$root" "$root/html" "$root/html/includes" "$root/html/includes/other_data"; do
    require_acl "$path" r-x
done
require_acl "$root/resource" --x
require_acl "$root/Backup_Upgrade" --x
require_acl "$root/Config.json" r--
require_acl "$root/Config.json.lock" rw-
require_acl "$root/resource/hass" --x
if [[ -f $root/resource/hass/Home_Assistant_Custom.json ]]; then
    require_acl "$root/resource/hass/Home_Assistant_Custom.json" r--
fi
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
