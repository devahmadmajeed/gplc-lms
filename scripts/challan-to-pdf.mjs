/**
 * Render a local HTML file to A4 landscape PDF with the system Chrome/Edge.
 * Usage: node scripts/challan-to-pdf.mjs <htmlPath> <pdfPath> <browserPath>
 */
import fs from 'node:fs';
import path from 'node:path';
import puppeteer from 'puppeteer-core';

const [htmlPath, pdfPath, browserPath] = process.argv.slice(2);

if (! htmlPath || ! pdfPath || ! browserPath) {
    console.error('Usage: node scripts/challan-to-pdf.mjs <htmlPath> <pdfPath> <browserPath>');
    process.exit(1);
}

if (! fs.existsSync(htmlPath)) {
    console.error(`HTML not found: ${htmlPath}`);
    process.exit(1);
}

if (! fs.existsSync(browserPath)) {
    console.error(`Browser not found: ${browserPath}`);
    process.exit(1);
}

const fileUrl = pathToFileURL(path.resolve(htmlPath));

const browser = await puppeteer.launch({
    executablePath: browserPath,
    headless: true,
    args: ['--allow-file-access-from-files', '--disable-gpu', '--no-sandbox'],
});

try {
    const page = await browser.newPage();
    await page.goto(fileUrl, { waitUntil: 'networkidle0', timeout: 60000 });
    await page.emulateMediaType('print');
    await page.pdf({
        path: pdfPath,
        format: 'A4',
        landscape: true,
        printBackground: true,
        preferCSSPageSize: false,
        margin: {
            top: '8mm',
            right: '8mm',
            bottom: '8mm',
            left: '8mm',
        },
    });
} finally {
    await browser.close();
}

function pathToFileURL(filePath) {
    let resolved = path.resolve(filePath).replace(/\\/g, '/');
    if (! resolved.startsWith('/')) {
        // Windows drive letter
        resolved = `/${resolved}`;
    }
    return `file://${resolved}`;
}
