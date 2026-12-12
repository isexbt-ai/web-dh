#!/usr/bin/env bash
# 把静态 ffmpeg 下载到 tools/bin/（不进 git，随项目目录一起部署即可）。
# 用法：bash tools/fetch_ffmpeg.sh [版本]   版本默认 release（johnvansickle 的最新静态版）
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BIN="$DIR/bin/ffmpeg"
mkdir -p "$DIR/bin"

if [ -x "$BIN" ]; then
    echo "已存在，跳过下载：$("$BIN" -version 2>/dev/null | head -1)"
    exit 0
fi

case "$(uname -m)" in
    x86_64|amd64) ARCH=amd64 ;;
    aarch64|arm64) ARCH=arm64 ;;
    *) echo "不支持的架构：$(uname -m)"; exit 1 ;;
esac

case "${1:-release}" in
    release) TAG=release ;;
    *) TAG="$1" ;;
esac

URLS=(
    "https://johnvansickle.com/ffmpeg/releases/ffmpeg-${TAG}-${ARCH}-static.tar.xz"
)
if [ "$ARCH" = "amd64" ]; then
    URLS+=("https://github.com/BtbN/FFmpeg-Builds/releases/download/latest/ffmpeg-master-latest-linux64-gpl.tar.xz")
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

OK=0
for url in "${URLS[@]}"; do
    echo "下载：$url"
    if curl -fsSL --retry 3 --connect-timeout 15 -o "$TMP/ff.tar.xz" "$url"; then
        if tar -xJf "$TMP/ff.tar.xz" -C "$TMP" 2>/dev/null; then
            FOUND="$(find "$TMP" -type f -name ffmpeg -perm -u+x | head -1)"
            if [ -n "${FOUND:-}" ] && [ ! -d "$FOUND" ]; then
                cp "$FOUND" "$BIN"
                chmod 755 "$BIN"
                OK=1
                break
            fi
        fi
    fi
    echo "这个源不可用，换下一个…"
done

if [ "$OK" != "1" ]; then
    echo "全部下载源都失败了。可以手动把 ffmpeg 二进制放到 tools/bin/ffmpeg 并 chmod 755。"
    exit 1
fi

echo "完成：$("$BIN" -version 2>/dev/null | head -1)"
