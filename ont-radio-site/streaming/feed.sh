#!/usr/bin/env bash
# ONT RADIO -> Icecast besleme.
# 1) Icecast çalışıyor olsun (icecast.yml), source-password'ü eşleşsin.
# 2) ffmpeg kurulu olsun.
# 3) Müzik klasörünü MUSIC_DIR'e ver.
set -euo pipefail

ICECAST_HOST="${ICECAST_HOST:-127.0.0.1}"
ICECAST_PORT="${ICECAST_PORT:-8000}"
SOURCE_PASS="${SOURCE_PASS:-source-hunter2}"
MOUNT="${MOUNT:-/ont.mp3}"
MUSIC_DIR="${MUSIC_DIR:-./music}"
BITRATE="${BITRATE:-128k}"

# karışık sıra + sürekli döngü; tüm mp3'leri icecast'e akıt
exec ffmpeg -hide_banner -nostdin \
  -re \
  -stream_loop -1 \
  -f concat -safe 0 -i <(find "$MUSIC_DIR" -type f \( -iname '*.mp3' -o -iname '*.flac' -o -iname '*.ogg' -o -iname '*.m4a' -o -iname '*.wav' \) | sort | sed 's/^/file /' ) \
  -vn -acodec libmp3lame -b:a "$BITRATE" -ar 44100 -ac 2 \
  -f mp3 "icecast://source:${SOURCE_PASS}@${ICECAST_HOST}:${ICECAST_PORT}${MOUNT}"
