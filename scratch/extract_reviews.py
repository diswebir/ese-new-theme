with open('static-mirror/product/artam-light-tree.html', 'r', encoding='utf-8') as f:
    html = f.read()

import re
match = re.search(r'data-prod-tab-panel=["\']reviews["\'][\s\S]*?(?=<section id=|<section class="mx-auto max-w-6xl px-5 pb-14 lg:px-8">)', html)
if match:
    with open('scratch/full_reviews_tab.html', 'w', encoding='utf-8') as out:
        out.write(match.group(0))
    print("Saved to scratch/full_reviews_tab.html, length:", len(match.group(0)))
else:
    print("Not found")
