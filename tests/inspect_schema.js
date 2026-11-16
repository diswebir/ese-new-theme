const fs = require('fs');
const c = fs.readFileSync('inc/Admin/OptionsSchema.php', 'utf8');
const start = c.indexOf('/* ------------------------------------------------------------- 6. محتوای تک‌تک ۱۵ سکشن صفحه اصلی */');
const end = c.indexOf('/* ------------------------------------------------------------- 7. صفحات تکی و برچسب‌ها (Singles) */');
const sub = c.substring(start, end);
const panels = sub.split(/'title'\s*=>\s*'/).slice(1);
panels.forEach(p => {
    const pTitle = p.split("'")[0];
    const fields = [...p.matchAll(/'([a-zA-Z0-9_]+)'\s*=>\s*\[\s*'type'/g)].map(m => m[1]);
    console.log('=== ' + pTitle + ' ===');
    console.log(fields.join(', '));
});
