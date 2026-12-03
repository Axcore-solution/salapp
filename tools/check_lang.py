"""Consistency check for the Salapp language files. Usage: python tools/check_lang.py

 - every lang/*.json is valid JSON
 - every key used in the code exists in lang/en_US.json (run tools/extract_lang.py to add new ones)
 - placeholders (:name) of each translation match the English key
 - reports how complete it/de/pt are (a missing key falls back to English, which is allowed in phase 1)
Exit code 1 when something is wrong.
"""
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
LOCS = ['en_US', 'en_GB', 'it', 'de', 'pt']
PH = re.compile(r':[A-Za-z_]+')
bad = 0

data = {}
for code in LOCS:
    p = os.path.join(ROOT, 'lang', code + '.json')
    try:
        data[code] = json.load(open(p, encoding='utf-8'))
    except Exception as e:
        print(f'FAIL {code}.json: {e}')
        sys.exit(1)

base = data['en_US']
for code in LOCS:
    miss = [k for k in base if k not in data[code]] if code in ('en_US', 'en_GB') else []
    extra = [k for k in data[code] if k not in base]
    if miss or extra:
        bad += 1
        print(f'FAIL {code}: {len(miss)} keys missing, {len(extra)} unknown keys (run tools/extract_lang.py)')
    wrong = [k for k, v in data[code].items() if v and sorted(PH.findall(v)) != sorted(PH.findall(k))]
    for k in wrong[:10]:
        bad += 1
        print(f'FAIL {code}: placeholder mismatch for "{k}" -> "{data[code][k]}"')
    filled = sum(1 for v in data[code].values() if v)
    print(f'{code}: {filled}/{len(base)} translated')

r = subprocess.run([sys.executable, os.path.join(ROOT, 'tools', 'extract_lang.py'), '--check'], capture_output=True, text=True)
print(r.stdout.strip())
if r.returncode:
    bad += 1
sys.exit(1 if bad else 0)
