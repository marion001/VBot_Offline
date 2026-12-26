#!/bin/bash
set -eu
exec /usr/bin/python3 -I -B -S "$(dirname "$0")/vbot_image.py" prepare "$@"
