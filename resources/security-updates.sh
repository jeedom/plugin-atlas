#!/bin/sh
set -eu

# Image Atlas native Debian 12 uniquement.
[ -d /run/systemd/system ] && [ -f /etc/jeedom_board ] || exit 0
grep -qx Atlas /etc/jeedom_board || exit 0
. /etc/os-release
[ "$ID" = debian ] && [ "${VERSION_CODENAME:-}" = bookworm ] || exit 0

policy=99jeedom-atlas-security
source_file="$(dirname "$0")/$policy"
target="/etc/apt/apt.conf.d/$policy"

if [ "${1:-}" = --check ]; then
    command -v unattended-upgrade >/dev/null
    cmp -s "$source_file" "$target"
    for timer in apt-daily.timer apt-daily-upgrade.timer; do
        systemctl is-enabled --quiet "$timer"
        systemctl is-active --quiet "$timer"
    done
    exit 0
fi

# Poser la restriction avant que le paquet puisse activer les mises à jour.
install -C -m 0644 "$source_file" "$target"
if ! command -v unattended-upgrade >/dev/null; then
    apt-get update || echo "Échec de l’actualisation APT. Tentative d’installation avec les index disponibles." >&2
    DEBIAN_FRONTEND=noninteractive apt-get -o DPkg::Lock::Timeout=60 \
        -y --no-remove --no-install-recommends install unattended-upgrades
fi
systemctl enable --now apt-daily.timer apt-daily-upgrade.timer
