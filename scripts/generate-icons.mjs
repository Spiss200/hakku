import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import sharp from 'sharp';

const svgPath = resolve('public/favicon.svg');
const svgBuffer = readFileSync(svgPath);

const targets = [
    { file: 'public/favicon-32.png', size: 32 },
    { file: 'public/apple-touch-icon.png', size: 180 },
    { file: 'public/icon-192.png', size: 192 },
    { file: 'public/icon-512.png', size: 512 },
];

for (const { file, size } of targets) {
    await sharp(svgBuffer)
        .resize(size, size)
        .png({ compressionLevel: 9 })
        .toFile(resolve(file));
    console.log(`Generated ${file} (${size}x${size})`);
}
