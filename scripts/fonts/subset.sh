#!/usr/bin/env bash
# Cuts the web fonts down to what Newsforge's pages use, in place, and checks
# the result. Needs fonttools with brotli (`brew install fonttools` or
# `pip install fonttools brotli`). Safe to run again: a subset of a subset is
# the same file.
#
#   scripts/fonts/subset.sh                     # the files in resources/fonts
#   scripts/fonts/subset.sh SourceSerif4.ttf …  # fresh upstream files, written to resources/fonts
#
# Characters: Basic Latin, Latin-1, Latin Extended-A (the EU's Latin-script
# languages), Romanian comma-below ș ț (U+0218–U+021B), dotless j, the spacing
# accents, general punctuation („ ” « » – — …), €, ₽, ™, arrows and minus.
# Features: only what the CSS and the text need (kerning, marks, ligatures,
# Romanian `locl`, case-sensitive forms, tabular/proportional/lining figures).
# Hinting stays: IBM Plex is hinted for small sizes on Windows.
set -euo pipefail

cd "$(dirname "$0")/../.."

UNICODES='U+0000-017F,U+0218-021B,U+0237,U+02C6-02DD,U+2000-206F,U+20AC,U+20BD,U+2122,U+2190-2193,U+2212'
FEATURES='kern,mark,mkmk,liga,locl,ccmp,case,calt,tnum,lnum,pnum'

command -v pyftsubset >/dev/null || { echo 'pyftsubset not found: install fonttools (with brotli).' >&2; exit 1; }

target_for() {
    case "$(basename "$1" | tr '[:upper:]' '[:lower:]')" in
        *plexmono*|*plex-mono*) echo resources/fonts/ibm-plex-mono/ibm-plex-mono-var-roman.woff2 ;;
        *plexsans*|*plex-sans*) echo resources/fonts/ibm-plex-sans/ibm-plex-sans-var-roman.woff2 ;;
        *serif*italic*) echo resources/fonts/source-serif-4/source-serif-4-var-italic.woff2 ;;
        *serif*) echo resources/fonts/source-serif-4/source-serif-4-var-roman.woff2 ;;
        *) echo "Unknown font: $1" >&2; return 1 ;;
    esac
}

if [ "$#" -eq 0 ]; then
    set -- resources/fonts/*/*.woff2
fi

for source in "$@"; do
    target=$(target_for "$source")
    before=$(wc -c < "$target" | tr -d ' ')
    tmp=$(mktemp).woff2
    pyftsubset "$source" --unicodes="$UNICODES" --layout-features="$FEATURES" --flavor=woff2 --output-file="$tmp"
    mv "$tmp" "$target"
    printf '%-62s %7s → %7s bytes\n' "$target" "$before" "$(wc -c < "$target" | tr -d ' ')"
done

node scripts/quality/fonts.mjs
