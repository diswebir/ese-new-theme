'use strict';

const fs = require('node:fs');
const path = require('node:path');

const projectRoot = path.resolve(__dirname, '..');
const sourceDirectory = path.join(projectRoot, 'node_modules', 'swiper');
const destinationDirectory = path.join(projectRoot, 'assets', 'vendor', 'swiper');
const files = [
  ['swiper-bundle.min.css', 'swiper-bundle.min.css'],
  ['swiper-bundle.min.js', 'swiper-bundle.min.js'],
  ['LICENSE', 'LICENSE'],
];

if (!fs.existsSync(sourceDirectory)) {
  console.error('Swiper is missing. Run npm ci before copying vendor assets.');
  process.exit(1);
}

fs.mkdirSync(destinationDirectory, { recursive: true });

for (const [sourceName, destinationName] of files) {
  const source = path.join(sourceDirectory, sourceName);
  const destination = path.join(destinationDirectory, destinationName);
  if (!fs.existsSync(source)) {
    console.error(`Required Swiper distribution file is missing: ${sourceName}`);
    process.exit(1);
  }
  fs.copyFileSync(source, destination);
}

console.log('Copied local Swiper bundle and license into assets/vendor/swiper/.');
