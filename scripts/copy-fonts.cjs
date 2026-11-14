'use strict';

const fs = require('node:fs');
const path = require('node:path');

const projectRoot = path.resolve(__dirname, '..');
const sourceDirectory = path.join(projectRoot, 'node_modules', '@fontsource', 'vazirmatn');
const sourceFiles = [
  'vazirmatn-arabic-400-normal.woff2',
  'vazirmatn-arabic-600-normal.woff2',
  'vazirmatn-arabic-700-normal.woff2',
  'vazirmatn-latin-400-normal.woff2',
  'vazirmatn-latin-600-normal.woff2',
  'vazirmatn-latin-700-normal.woff2',
];
const destinationDirectory = path.join(projectRoot, 'assets', 'fonts');

if (!fs.existsSync(sourceDirectory)) {
  console.error('Vazirmatn is missing. Run npm ci before copying local fonts.');
  process.exit(1);
}

fs.mkdirSync(destinationDirectory, { recursive: true });

for (const fileName of sourceFiles) {
  const source = path.join(sourceDirectory, 'files', fileName);
  if (!fs.existsSync(source)) {
    console.error(`Required Vazirmatn font file is missing: ${fileName}`);
    process.exit(1);
  }
  fs.copyFileSync(source, path.join(destinationDirectory, fileName));
}

fs.copyFileSync(path.join(sourceDirectory, 'LICENSE'), path.join(destinationDirectory, 'LICENSE'));
console.log('Copied local Vazirmatn font subsets and license into assets/fonts/.');
