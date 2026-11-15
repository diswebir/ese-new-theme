const fs = require('fs');
const path = require('path');

const content = fs.readFileSync('static-mirror/index.html', 'utf8');

// The mobile menu ends at '</aside></div>'
const headerEnd = content.indexOf('</aside></div>') + 14;
const footerStart = content.indexOf('<footer');

const bodyContent = content.substring(headerEnd, footerStart);

console.log('Homepage main content length:', bodyContent.length);

// Let's find comments or section tags
const sectionRegex = /<section[\s\S]*?<\/section>/g;
let sections = [];
let match;
while ((match = sectionRegex.exec(bodyContent)) !== null) {
    sections.push({
        index: match.index,
        html: match[0]
    });
}

console.log('Found <section> tags:', sections.length);
sections.forEach((sec, i) => {
    const preview = sec.html.substring(0, 150).replace(/\n/g, ' ');
    console.log(`Section ${i + 1}: ${preview}`);
});
