import re

css = open('assets/css/tailwind.css', encoding='utf-8').read()
names = [
    r'bg-night-900\/85', r'bg-night-950\/70', r'bg-night-800\/50',
    r'bg-night-900\/60', r'bg-night-900\/\[0\.04\]', r'min-h-72',
    r'lg\:order-2', r'lg\:order-1', r'lg\:gap-14', r'hover\:brightness-110',
    r'aspect-\[4\/3\]', r'lg\:grid-cols-2', r'sm\:grid-cols-2',
    r'backdrop-blur', r'grid-cols-2', r'lg\:grid-cols-4', r'sm\:grid-cols-3',
    r'space-y-14', r'text-solar-deep', r'bg-solar\/15',
]
for n in names:
    m = re.search(r'\.' + n + r'\{[^}]*\}', css)
    print(n.ljust(28), '=>', (m.group(0)[:120] if m else 'MISSING'))
