const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const os = require('os');
const path = require('path');

const ARTIFACT_DIR = 'C:\\Users\\1273146867\\.gemini\\antigravity\\brain\\5d3d43a5-b2da-40cb-ac1b-77204134a39c';

async function launch(port) {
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
    function send(m, p = {}) {
        return new Promise(res => {
            const reqId = id++;
            const h = (evt) => {
                const msg = JSON.parse(evt.data);
                if (msg.id === reqId) { ws.removeEventListener('message', h); res(msg.result); }
            };
            ws.addEventListener('message', h);
            ws.send(JSON.stringify({ id: reqId, method: m, params: p }));
        });
    }
    await new Promise(r => ws.onopen = r);

    const { targetId } = await send('Target.createTarget', { url: 'http://ese-new-theme.test/' });
    const list = await new Promise((resolve, reject) => {
        http.get(`http://127.0.0.1:${port}/json/list`, res => {
            let d = ''; res.on('data', c => d += c);
            res.on('end', () => resolve(JSON.parse(d)));
        }).on('error', reject);
    });

    const pageWs = new WebSocket(list.find(t => t.id === targetId).webSocketDebuggerUrl);
    await new Promise(r => pageWs.onopen = r);

    let pid = 100;
    function sendPage(m, p = {}) {
        return new Promise(res => {
            const reqId = pid++;
            const h = (evt) => {
                const msg = JSON.parse(evt.data);
                if (msg.id === reqId) { pageWs.removeEventListener('message', h); res(msg.result); }
            };
            pageWs.addEventListener('message', h);
            pageWs.send(JSON.stringify({ id: reqId, method: m, params: p }));
        });
    }

    await sendPage('Page.enable');
    return { chrome, ws, pageWs, sendPage, tmpDir };
}

async function auditViewport(port, isMobile, width, height, prefix) {
    console.log(`Starting ${prefix} audit (${width}x${height})...`);
    const { chrome, ws, pageWs, sendPage, tmpDir } = await launch(port);

    await sendPage('Emulation.setDeviceMetricsOverride', {
        width,
        height,
        deviceScaleFactor: isMobile ? 2 : 1,
        mobile: isMobile
    });

    await sendPage('Page.navigate', { url: 'http://ese-new-theme.test/' });
    await new Promise(r => setTimeout(r, 3000));

    // Get list of sections with their selector, text heading, and client rect
    const evalSections = await sendPage('Runtime.evaluate', {
        expression: `(() => {
            const list = [];
            // Header
            const header = document.querySelector('header');
            if (header) list.push({ name: 'header', selector: 'header' });

            // Main sections inside #site-wrapper
            const sections = document.querySelectorAll('section, footer');
            sections.forEach((s, idx) => {
                const id = s.id ? '#' + s.id : '';
                const tag = s.tagName.toLowerCase();
                const h = s.querySelector('h1, h2, h3, h4');
                const title = h ? h.textContent.trim().replace(/\\s+/g, ' ').slice(0, 40) : '';
                const selector = s.id ? '#' + s.id : (tag + ':nth-of-type(' + (idx + 1) + ')');
                list.push({
                    name: 'sec-' + idx + '-' + (s.id || 'section') + (title ? '-' + title.replace(/[^a-zA-Z0-9\u0600-\u06FF]/g, '_').slice(0, 20) : ''),
                    selector,
                    id: s.id,
                    title
                });
            });
            return JSON.stringify(list);
        })()`,
        returnByValue: true
    });

    const sections = JSON.parse(evalSections.result.value);
    console.log(`Found ${sections.length} sections for ${prefix}`);

    const captures = [];

    // For each section, scroll it into view, wait 400ms, and capture screenshot of current viewport
    for (let i = 0; i < sections.length; i++) {
        const sec = sections[i];
        const scrollRes = await sendPage('Runtime.evaluate', {
            expression: `(() => {
                const el = document.querySelector(${JSON.stringify(sec.selector)});
                if (!el) return null;
                el.scrollIntoView({ block: 'start', behavior: 'instant' });
                const r = el.getBoundingClientRect();
                return { top: r.top, height: r.height, width: r.width, y: window.scrollY };
            })()`,
            returnByValue: true
        });

        await new Promise(r => setTimeout(r, 600));

        const shot = await sendPage('Page.captureScreenshot', { format: 'png' });
        const filename = `${prefix}-${String(i).padStart(2, '0')}-${sec.id || 'sec'}.png`;
        const filepath = path.join(ARTIFACT_DIR, filename);
        fs.writeFileSync(filepath, Buffer.from(shot.data, 'base64'));
        console.log(`Captured: ${filename} (title: ${sec.title})`);
        captures.push({ file: filename, title: sec.title, id: sec.id });
    }

    pageWs.close();
    ws.close();
    chrome.kill();
    try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch(e) {}
    return captures;
}

async function main() {
    const deskCaptures = await auditViewport(9240, false, 1440, 900, 'desk');
    const mobCaptures = await auditViewport(9241, true, 390, 844, 'mob');

    fs.writeFileSync(path.join(ARTIFACT_DIR, 'captures_index.json'), JSON.stringify({ desk: deskCaptures, mob: mobCaptures }, null, 2));
    console.log('ALL SECTION AUDIT SCREENSHOTS CAPTURED SUCCESSFULLY!');
}

main().catch(console.error);
