const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const os = require('os');
const path = require('path');

const ARTIFACT_DIR = 'C:\\Users\\1273146867\\.gemini\\antigravity\\brain\\5d3d43a5-b2da-40cb-ac1b-77204134a39c';

async function launchChrome(port) {
    const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'chrome-audit-' + port + '-'));
    const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
        '--headless=new',
        '--disable-gpu',
        '--remote-debugging-port=' + port,
        '--user-data-dir=' + tmpDir
    ]);

    let json = null;
    for (let i = 0; i < 20; i++) {
        try {
            json = await new Promise((resolve, reject) => {
                const req = http.get(`http://127.0.0.1:${port}/json/version`, res => {
                    let d = ''; res.on('data', c => d += c);
                    res.on('end', () => resolve(JSON.parse(d)));
                });
                req.on('error', reject);
                req.setTimeout(1000, () => { req.destroy(); reject(new Error('timeout')); });
            });
            if (json && json.webSocketDebuggerUrl) break;
        } catch (e) {
            await new Promise(r => setTimeout(r, 400));
        }
    }

    const ws = new WebSocket(json.webSocketDebuggerUrl);
    let id = 1;
    function send(method, params = {}) {
        return new Promise(resolve => {
            const reqId = id++;
            const handler = (evt) => {
                const msg = JSON.parse(evt.data);
                if (msg.id === reqId) {
                    ws.removeEventListener('message', handler);
                    resolve(msg.result);
                }
            };
            ws.addEventListener('message', handler);
            ws.send(JSON.stringify({ id: reqId, method, params }));
        });
    }
    await new Promise(r => ws.onopen = r);

    return { chrome, ws, send, tmpDir };
}

async function runSession(port, isMobile, width, height) {
    const { chrome, ws, send, tmpDir } = await launchChrome(port);

    const { targetId } = await send('Target.createTarget', { url: 'http://ese-new-theme.test/' });
    const list = await new Promise((resolve, reject) => {
        http.get(`http://127.0.0.1:${port}/json/list`, res => {
            let d = ''; res.on('data', c => d += c);
            res.on('end', () => resolve(JSON.parse(d)));
        }).on('error', reject);
    });

    const pageWs = new WebSocket(list.find(t => t.id === targetId).webSocketDebuggerUrl);
    await new Promise(r => pageWs.onopen = r);

    let id = 100;
    function sendPage(method, params = {}) {
        return new Promise(resolve => {
            const reqId = id++;
            const handler = (evt) => {
                const msg = JSON.parse(evt.data);
                if (msg.id === reqId) {
                    pageWs.removeEventListener('message', handler);
                    resolve(msg.result);
                }
            };
            pageWs.addEventListener('message', handler);
            pageWs.send(JSON.stringify({ id: reqId, method, params }));
        });
    }

    await sendPage('Page.enable');
    await sendPage('DOM.enable');
    await sendPage('CSS.enable');

    await sendPage('Emulation.setDeviceMetricsOverride', {
        width,
        height,
        deviceScaleFactor: 2,
        mobile: isMobile
    });

    await sendPage('Page.navigate', { url: 'http://ese-new-theme.test/' });
    await new Promise(r => setTimeout(r, 3500)); // allow fonts, images, and animations to settle

    // 1. Audit DOM & CSS anomalies
    const auditRes = await sendPage('Runtime.evaluate', {
        expression: `(() => {
            const report = {
                viewport: { width: window.innerWidth, height: window.innerHeight, scrollWidth: document.documentElement.scrollWidth },
                hasHorizontalOverflow: document.documentElement.scrollWidth > window.innerWidth,
                overflowElements: [],
                clippedElements: [],
                emptyOrBrokenImages: [],
                sections: []
            };

            // Detect elements causing horizontal overflow
            const allElements = document.querySelectorAll('*');
            for (const el of allElements) {
                const rect = el.getBoundingClientRect();
                if (rect.right > window.innerWidth + 2 && rect.width > 0 && rect.height > 0) {
                    const tag = el.tagName.toLowerCase();
                    const cls = (el.className && typeof el.className === 'string') ? el.className.slice(0, 80) : '';
                    const id = el.id ? '#' + el.id : '';
                    report.overflowElements.push({
                        selector: tag + id + (cls ? '.' + cls.split(' ').slice(0, 3).join('.') : ''),
                        rect: { left: Math.round(rect.left), right: Math.round(rect.right), width: Math.round(rect.width) }
                    });
                }
            }
            // Limit to top 15 overflow culprits
            report.overflowElements = report.overflowElements.slice(0, 15);

            // Check broken images
            const imgs = document.querySelectorAll('img');
            for (const img of imgs) {
                if (!img.complete || img.naturalWidth === 0) {
                    report.emptyOrBrokenImages.push({
                        src: img.src ? img.src.slice(-60) : 'NO_SRC',
                        alt: img.alt || 'NO_ALT',
                        className: img.className.slice(0, 60)
                    });
                }
            }

            // Inspect all main sections
            const sectionEls = document.querySelectorAll('header, section, footer');
            for (const s of sectionEls) {
                const rect = s.getBoundingClientRect();
                const style = window.getComputedStyle(s);
                const tag = s.tagName.toLowerCase();
                const id = s.id ? '#' + s.id : '';
                const titleEl = s.querySelector('h1, h2, h3');
                report.sections.push({
                    name: tag + id,
                    title: titleEl ? titleEl.textContent.trim().slice(0, 50) : null,
                    rect: {
                        top: Math.round(rect.top + window.scrollY),
                        height: Math.round(rect.height),
                        width: Math.round(rect.width)
                    },
                    paddingTop: style.paddingTop,
                    paddingBottom: style.paddingBottom,
                    overflow: style.overflow
                });
            }

            return JSON.stringify(report, null, 2);
        })()`,
        returnByValue: true
    });

    const auditData = JSON.parse(auditRes.result.value);

    // 2. Full-page screenshot using Page.captureScreenshot with clip
    const layoutMetrics = await sendPage('Page.getLayoutMetrics');
    const contentWidth = Math.ceil(layoutMetrics.contentSize.width);
    const contentHeight = Math.ceil(layoutMetrics.contentSize.height);

    // Set viewport to full height to capture seamless screenshot
    await sendPage('Emulation.setDeviceMetricsOverride', {
        width,
        height: contentHeight,
        deviceScaleFactor: 1.5,
        mobile: isMobile
    });
    await new Promise(r => setTimeout(r, 1000));

    const prefix = isMobile ? 'mobile' : 'desktop';
    const shot = await sendPage('Page.captureScreenshot', {
        format: 'png',
        captureBeyondViewport: true
    });
    const shotPath = path.join(ARTIFACT_DIR, `fullpage-${prefix}.png`);
    fs.writeFileSync(shotPath, Buffer.from(shot.data, 'base64'));

    pageWs.close();
    ws.close();
    chrome.kill();
    try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch(e) {}

    return { auditData, shotPath };
}

async function main() {
    console.log('Running Desktop Audit (1440x900)...');
    const desktop = await runSession(9230, false, 1440, 900);
    fs.writeFileSync(path.join(ARTIFACT_DIR, 'audit-desktop.json'), JSON.stringify(desktop.auditData, null, 2));
    console.log('Desktop audit done, saved fullpage-desktop.png');

    console.log('Running Mobile Audit (390x844)...');
    const mobile = await runSession(9231, true, 390, 844);
    fs.writeFileSync(path.join(ARTIFACT_DIR, 'audit-mobile.json'), JSON.stringify(mobile.auditData, null, 2));
    console.log('Mobile audit done, saved fullpage-mobile.png');

    console.log('=== DESKTOP OVERFLOW ===', desktop.auditData.hasHorizontalOverflow);
    console.log('=== MOBILE OVERFLOW ===', mobile.auditData.hasHorizontalOverflow);
    console.log('=== DESKTOP BROKEN IMGS ===', desktop.auditData.emptyOrBrokenImages.length);
    console.log('=== MOBILE BROKEN IMGS ===', mobile.auditData.emptyOrBrokenImages.length);
}

main().catch(console.error);
