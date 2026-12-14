#!/usr/bin/env bash
set -euo pipefail

root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
target=${1:-"$root/src/public/assets/vendor/ai-detection"}
mkdir -p -- "$target"
staging=$(mktemp -d -- "$target/.install.XXXXXX")
trap 'rm -rf -- "$staging"' EXIT

install_asset() {
    local name=$1 url=$2 hash=$3
    if [[ -f "$target/$name" ]] && printf '%s  %s\n' "$hash" "$target/$name" | sha256sum --check --status; then
        return
    fi

    curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' \
        --retry 2 --max-time 120 --output "$staging/$name" "$url"
    if ! printf '%s  %s\n' "$hash" "$staging/$name" | sha256sum --check --status; then
        echo "AI detection asset failed integrity check: $name" >&2
        exit 1
    fi
    chmod 0644 "$staging/$name"
    mv -f -- "$staging/$name" "$target/$name"
}

runtime=https://cdn.jsdelivr.net/npm/onnxruntime-web@1.26.0/dist
runtime_source=https://raw.githubusercontent.com/microsoft/onnxruntime/v1.26.0
install_asset ort.wasm.min.mjs "$runtime/ort.wasm.min.mjs" \
    aeb30d22447d16a48d2e2f94acf1b85526d9af8dd9791f921482277d78de89c6
install_asset ort-wasm-simd-threaded.mjs "$runtime/ort-wasm-simd-threaded.mjs" \
    2de262ca1fe2d6e0ef9236bf77632fa01de232ce7b6a33071c37637ee53f4669
install_asset ort-wasm-simd-threaded.wasm "$runtime/ort-wasm-simd-threaded.wasm" \
    040d52ce5066707a10d45cb9500c35e70a9c2fb33c4fb63428da9ae45b956b97
install_asset LICENSE-onnxruntime.txt "$runtime_source/LICENSE" \
    2f07c72751aed99790b8a4869cf2311df85a860b22ded05fa22803587a48922c
install_asset NOTICES-onnxruntime.txt "$runtime_source/ThirdPartyNotices.txt" \
    0e07b95f3a8d6230037707c5c4a2b554d12c4cb67369669ac255635528ffcee2

# Community Forensics ViT-S/384, quantized by Sero from the upstream ONNX export.
install_asset image.onnx https://github.com/djw55/sero/releases/download/models-v1/communityforensics-vits.int8.onnx \
    7a49f4844274687802f158781878717a7c95e4b7f2489e916e4519b1f472c2c6
install_asset LICENSE-community-forensics.txt \
    https://raw.githubusercontent.com/Feuerhammer/clearframe/ffbf752ae44854f3bb39c98078dd8d6352ef6344/public/THIRD_PARTY_NOTICES.txt \
    e319818659f3de72669777a1298c64ec45e051fb50d55eb220c39a977cc94c1e

install_asset sieve-v0.14.onnx \
    https://github.com/Phineas1500/sieve-ai-image-detector/releases/download/v0.14.0/w5810_best_fp16.onnx \
    8392faaf0191c339ed76cf68861b1f4fac15da67e8669fa222e3181c59b2d748
install_asset LICENSE-sieve.txt \
    https://raw.githubusercontent.com/Phineas1500/sieve-ai-image-detector/e7ed6842c597c180e6512e4cd1941b5fb978da95/LICENSE \
    ba56aeeec78fc91993c5ab19ef51405c956ab2d62b3a1d254962785df7d4ea84

rawnet=https://raw.githubusercontent.com/ZapataFrame/Audio-Deepfake-Detector/ea1d63f634b79edc6fa86d48f057daa8cf9051b3
install_asset speech.onnx "$rawnet/App/app/src/main/assets/models/rawnetlite_legacy.onnx" \
    aa8f05b5a6e37c555f2f74630d02de7068057fb246dffaae62458e49b928dccc
install_asset LICENSE-rawnet-export.txt "$rawnet/LICENSE" \
    1b393cdd29e62121c5c0de5145b5ceb738df24b98952c76eb243c0c6ed6a5168
install_asset LICENSE-rawnetlite.txt \
    https://raw.githubusercontent.com/adipiz99/rawnetlite/fcb0fe8d0f40146d110e322c00a0723ba27d5520/LICENSE \
    a1b50d0bafbc262bd6bf8a192e58f3357b704f4e07d9c292b3405e96944bc7b8

silero=https://raw.githubusercontent.com/snakers4/silero-vad/7e30209a3e901f9842f81b225f3e93d8199902b1
install_asset vad.onnx "$silero/src/silero_vad/data/silero_vad_16k_op15.onnx" \
    7ed98ddbad84ccac4cd0aeb3099049280713df825c610a8ed34543318f1b2c49
install_asset LICENSE-silero-vad.txt "$silero/LICENSE" \
    2e63e9a38b6e8fc0c7bc37ce174caca1862870856c6daf5697cfb785e925520b
