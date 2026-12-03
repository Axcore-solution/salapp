"""Collects every translatable English string used in the app (__('...'), trans_choice('...')) and writes
lang/en_US.json (US spelling) and lang/en_GB.json (UK spelling). Existing translations in it/de/pt.json are kept,
keys without a translation are simply left out (Laravel then falls back to the English text).

Usage: python tools/extract_lang.py [--check]   (--check only reports, never writes)
"""
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SCAN = ['app', 'resources/views', 'routes', 'database/seeders']
CALL = re.compile(r"""(?:__|trans_choice)\(\s*(?:'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)")""", re.S)
SKIP = re.compile(r'^[a-z0-9_\-]+(?:::)?(?:\.[a-z0-9_\-]+)+$|^core-saas::')

# UK -> US spelling for the en_US values (keys are written in UK English where they differ).
US = [('colour', 'color'), ('Colour', 'Color'), ('favourite', 'favorite'), ('Favourite', 'Favorite'), ('organisation', 'organization'), ('Cancelled', 'Canceled'),
      ('cancelled', 'canceled'), ('Cancellation', 'Cancellation'), ('licence', 'license'), ('centre', 'center'), ('Centre', 'Center'), ('programme', 'program')]
# Words that must stay as they are even in en_US because they are part of fixed product copy.
KEEP_UK = {'Cancelled'}  # status label shown in the app stays "Cancelled" in both English variants


def unescape(s, quote):
    return s.replace("\\'", "'").replace('\\"', '"').replace('\\\\', '\\') if quote == "'" else s.replace('\\"', '"')


def collect():
    found = {}
    for base in SCAN:
        for dp, _, files in os.walk(os.path.join(ROOT, base)):
            for f in files:
                if not f.endswith('.php'):
                    continue
                p = os.path.join(dp, f)
                src = open(p, encoding='utf-8').read()
                for m in CALL.finditer(src):
                    k = unescape(m.group(1), "'") if m.group(1) is not None else unescape(m.group(2), '"')
                    if not k or SKIP.match(k) or k.startswith('$'):
                        continue
                    found.setdefault(k, os.path.relpath(p, ROOT))
    return found


def us(v):
    if v in KEEP_UK:
        return v
    for a, b in US:
        v = v.replace(a, b)
    return v


def load(path):
    if os.path.exists(path):
        try:
            return json.load(open(path, encoding='utf-8'))
        except Exception as e:
            print('INVALID JSON', path, e)
            sys.exit(1)
    return {}


def main():
    check = '--check' in sys.argv
    keys = collect()
    lang = os.path.join(ROOT, 'lang')
    os.makedirs(lang, exist_ok=True)
    out = {}
    for code in ['en_US', 'en_GB', 'it', 'de', 'pt']:
        path = os.path.join(lang, code + '.json')
        old = load(path)
        new = {}
        for k in sorted(keys, key=lambda s: s.lower()):
            if code == 'en_US':
                new[k] = us(k)
            elif code == 'en_GB':
                new[k] = k
            elif old.get(k):
                new[k] = old[k]  # only real translations; a missing key falls back to English at runtime
        out[code] = (path, new, old)
    print(f'{len(keys)} strings found')
    missing = [k for k in keys if k not in out['en_US'][2]]
    if check:
        print(f'{len(missing)} not yet in lang/en_US.json')
        sys.exit(1 if missing else 0)
    for code, (path, new, old) in out.items():
        with open(path, 'w', encoding='utf-8', newline='\n') as f:
            json.dump(new, f, ensure_ascii=False, indent=4)
            f.write('\n')
    print('written lang/{en_US,en_GB,it,de,pt}.json')


if __name__ == '__main__':
    main()
