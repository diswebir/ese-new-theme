import glob, re

for f in glob.glob('template-parts/**/*.php', recursive=True):
    with open(f, 'r', encoding='utf-8', errors='ignore') as fp:
        c = fp.read()
    matches = re.findall(r'<svg[^>]*>.*?(?:17\.673|16\.118|19\.882|14\.327).*?</svg>', c, re.DOTALL)
    if matches:
        print(f'{f}: {len(matches)} fillet SVGs found')
        lines = c.split('\n')
        for i, line in enumerate(lines):
            if any(k in line for k in ['17.673', '16.118', '19.882', '14.327']):
                print(f'   Line {i+1}: {line[:130]}...')

for f in glob.glob('*.php'):
    with open(f, 'r', encoding='utf-8', errors='ignore') as fp:
        c = fp.read()
    matches = re.findall(r'<svg[^>]*>.*?(?:17\.673|16\.118|19\.882|14\.327).*?</svg>', c, re.DOTALL)
    if matches:
        print(f'{f}: {len(matches)} fillet SVGs found')
