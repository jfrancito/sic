/**
 * Script de Automatización SUNAT - Extracción de Recibos por Honorarios
 * Induamerica / OSIRIS - Reporte RH Revertidos
 */

const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');
const dotenv = require('dotenv');

// Cargar variables de entorno del proyecto Laravel
const envPath = path.resolve(__dirname, '../../.env');
if (fs.existsSync(envPath)) {
    dotenv.config({ path: envPath });
}

// Prevenir caídas por bloqueo de archivos temporales de Chrome en Windows (EPERM unlink)
process.on('unhandledRejection', (reason) => {
    if (reason && (reason.code === 'EPERM' || (reason.message && reason.message.includes('EPERM')))) {
        return;
    }
});

// Parsea argumentos de línea de comandos (ej: --ruc=20602740278 --desde=01/09/2026)
function parseArgs() {
    const args = {};
    process.argv.slice(2).forEach(arg => {
        if (arg.startsWith('--')) {
            const [key, ...values] = arg.substring(2).split('=');
            args[key] = values.join('=');
        }
    });
    return args;
}

const cliArgs = parseArgs();

// Determinar RUC de la empresa
const ruc = cliArgs.ruc || process.env.SUNAT_RH_RUC || '20602740278';

// Obtener usuario y clave según el RUC o genérico
const usuario = cliArgs.usuario 
    || process.env[`SUNAT_RH_${ruc}_USUARIO`] 
    || process.env.SUNAT_RH_USUARIO 
    || '';

const clave = cliArgs.clave 
    || process.env[`SUNAT_RH_${ruc}_CLAVE`] 
    || process.env.SUNAT_RH_CLAVE 
    || '';

// Fechas por defecto: mes actual hasta hoy
const now = new Date();
const todayStr = `${String(now.getDate()).padStart(2, '0')}/${String(now.getMonth() + 1).padStart(2, '0')}/${now.getFullYear()}`;
const firstDayStr = `01/${String(now.getMonth() + 1).padStart(2, '0')}/${now.getFullYear()}`;

const fechaDesde = cliArgs.desde || firstDayStr;
const fechaHasta = cliArgs.hasta || todayStr;

// Headless mode (por defecto true para que sea 100% invisible en segundo plano)
const headlessEnv = process.env.SUNAT_RH_HEADLESS;
const isHeadless = cliArgs.headless !== undefined 
    ? cliArgs.headless === 'true' 
    : (headlessEnv !== undefined ? headlessEnv === 'true' : true);

// Carpeta de descargas y debug
const downloadDir = cliArgs.output 
    ? path.dirname(path.resolve(cliArgs.output)) 
    : path.resolve(__dirname, '../../storage/sunat_rh');

if (!fs.existsSync(downloadDir)) {
    fs.mkdirSync(downloadDir, { recursive: true });
}

const debugDir = path.resolve(__dirname, 'debug');
if (!fs.existsSync(debugDir)) {
    fs.mkdirSync(debugDir, { recursive: true });
}

// Detectar ejecutable de Chrome
function getChromeExecutable() {
    if (process.env.PUPPETEER_EXECUTABLE_PATH && fs.existsSync(process.env.PUPPETEER_EXECUTABLE_PATH)) {
        return process.env.PUPPETEER_EXECUTABLE_PATH;
    }
    if (process.env.CHROME_PATH && fs.existsSync(process.env.CHROME_PATH)) {
        return process.env.CHROME_PATH;
    }
    const candidatePaths = [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe'
    ];
    for (const p of candidatePaths) {
        if (fs.existsSync(p)) return p;
    }
    throw new Error('No se encontró Google Chrome o Microsoft Edge en las rutas estándar.');
}

async function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

async function safeEvaluate(context, fn, ...args) {
    let lastError = null;
    for (let attempt = 0; attempt < 5; attempt++) {
        try {
            return await context.evaluate(fn, ...args);
        } catch (e) {
            lastError = e;
            if (e.message && (
                e.message.includes('Execution context was destroyed') || 
                e.message.includes('Cannot find context with specified id') ||
                e.message.includes('Node is detached from document')
            )) {
                await sleep(1500);
                continue;
            }
            throw e;
        }
    }
    throw lastError;
}

async function main() {
    console.log(JSON.stringify({ step: 'init', message: `Iniciando extracción para RUC ${ruc} (${fechaDesde} - ${fechaHasta})` }));

    if (!usuario || !clave) {
        const errorMsg = `No se han configurado credenciales (Usuario / Clave SOL) para el RUC ${ruc}. Revisa tu archivo .env.`;
        console.error(JSON.stringify({ success: false, error: errorMsg }));
        process.exit(1);
    }

    let browser = null;
    let page = null;
    let hasError = false;
    let userDataDir = null;

    try {
        console.log(JSON.stringify({ step: 'launching_browser', message: 'Iniciando conexión con Chrome...' }));
        const chromePath = getChromeExecutable();

        userDataDir = path.resolve(__dirname, 'temp_profile_' + Date.now() + '_' + Math.floor(Math.random() * 1000));
        browser = await puppeteer.launch({
            executablePath: chromePath,
            headless: isHeadless ? true : false,
            timeout: 60000,
            ignoreHTTPSErrors: true,
            defaultViewport: null,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-software-rasterizer',
                '--no-first-run',
                '--no-default-browser-check',
                '--remote-debugging-port=0',
                '--disable-blink-features=AutomationControlled',
                '--disable-infobars',
                '--start-maximized',
                `--user-data-dir=${userDataDir}`,
                '--window-size=1366,768',
                '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ]
        });

        console.log(JSON.stringify({ step: 'browser_connected', message: 'Navegador iniciado. Preparando página...' }));

        const pages = await browser.pages();
        page = pages.length > 0 ? pages[0] : await browser.newPage();

        // Ocultar webdriver
        await page.evaluateOnNewDocument(() => {
            Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
        });

        // Optimización de velocidad: bloquear imágenes, fuentes y trackers externos
        await page.setRequestInterception(true);
        page.on('request', (req) => {
            try {
                const rType = req.resourceType();
                const url = req.url().toLowerCase();
                if (['image', 'media', 'font'].includes(rType) || url.includes('site24x7rum') || url.includes('google-analytics')) {
                    req.abort();
                } else {
                    req.continue();
                }
            } catch (e) {
                try { req.continue(); } catch (err) {}
            }
        });

        // Configurar ruta de descargas mediante CDP si es soportado
        try {
            const client = await page.target().createCDPSession();
            await client.send('Page.setDownloadBehavior', {
                behavior: 'allow',
                downloadPath: downloadDir
            });
        } catch (cdpErr) {
            // Ignorar si CDP download behavior no es crítico en este punto
        }

        // 1. Navegar a Clave SOL
        console.log(JSON.stringify({ step: 'navigation', message: 'Navegando a Clave SOL de SUNAT...' }));
        await page.goto('https://e-menu.sunat.gob.pe/cl-ti-itmenu/MenuInternet.htm', {
            waitUntil: 'domcontentloaded',
            timeout: 60000
        });

        // 2. Login con RUC
        console.log(JSON.stringify({ step: 'login', message: 'Autenticando con credenciales SOL...' }));

        for (let attempt = 0; attempt < 5; attempt++) {
            try {
                await page.waitForSelector('#txtRuc', { timeout: 15000 });
                const btnPorRuc = await page.$('#btnPorRuc, a[href*="btnPorRuc"], #btnRuc');
                if (btnPorRuc) {
                    await btnPorRuc.click().catch(() => {});
                    await sleep(300);
                }

                await page.waitForSelector('#txtRuc', { visible: true, timeout: 10000 });
                await sleep(500);

                await page.evaluate(() => {
                    const elR = document.querySelector('#txtRuc');
                    const elU = document.querySelector('#txtUsuario');
                    const elC = document.querySelector('#txtContrasena');
                    if (elR) elR.value = '';
                    if (elU) elU.value = '';
                    if (elC) elC.value = '';
                });

                await page.type('#txtRuc', ruc, { delay: 15 });
                await page.type('#txtUsuario', usuario, { delay: 15 });
                await page.type('#txtContrasena', clave, { delay: 15 });

                const btnSubmit = await page.$('#btnAceptar');
                if (btnSubmit) {
                    await btnSubmit.click();
                } else {
                    await page.keyboard.press('Enter');
                }
                break;
            } catch (loginErr) {
                if (attempt < 4 && (loginErr.message.includes('Execution context was destroyed') || loginErr.message.includes('detached') || loginErr.message.includes('Target closed'))) {
                    await sleep(1500);
                    continue;
                }
                throw loginErr;
            }
        }

        // 3. Esperar carga del menú
        console.log(JSON.stringify({ step: 'menu_load', message: 'Esperando carga de sesión...' }));
        for (let i = 0; i < 25; i++) {
            await sleep(1000);
            const currentUrl = page.url();
            if (!currentUrl.includes('loginMenuSol')) {
                break;
            }
        }
        await sleep(1500);

        // 3.1 Cerrar popups si existen
        await page.evaluate(() => {
            const candidates = [
                '#btnContinuar',
                '#btnAceptarModal',
                '#btnCerrar',
                'button.close',
                '.ui-dialog-titlebar-close'
            ];
            candidates.forEach(sel => {
                const b = document.querySelector(sel);
                if (b && b.offsetParent !== null) b.click();
            });
        });

        await sleep(500);

        // 4. Invocar directamente la opción "Consulta Receptor" (Código 11.5.1.1.14)
        console.log(JSON.stringify({ step: 'open_rh_option', message: 'Abriendo módulo Consulta Receptor (11.5.1.1.14)...' }));

        let launched = 'not_found';
        for (let attempt = 0; attempt < 20; attempt++) {
            await sleep(800);
            launched = await page.evaluate(() => {
                try {
                    if (typeof clickEnNivel4 === 'function' && typeof $ !== 'undefined' && $('#nivel4_11_5_1_1_14').length) {
                        clickEnNivel4($('#nivel4_11_5_1_1_14'));
                        return 'clickEnNivel4';
                    }
                    if (typeof ejecuta === 'function') {
                        ejecuta('MenuInternet.htm?action=execute&code=11.5.1.1.14', false, 'Consulta Receptor', '#nivel1_11', '11.5.1.1.14');
                        return 'ejecuta';
                    }
                    const btn = document.querySelector('#nivel4_11_5_1_1_14');
                    if (btn) {
                        btn.click();
                        return 'dom_click';
                    }
                    return 'not_found';
                } catch (e) {
                    return 'error: ' + e.message;
                }
            });
            if (launched !== 'not_found' && !launched.startsWith('error')) {
                break;
            }
        }

        console.log(JSON.stringify({ step: 'launch_result', method: launched }));
        if (launched === 'not_found' || launched.startsWith('error')) {
            throw new Error('No se pudo acceder a la opción Consulta Receptor de SUNAT.');
        }
        await sleep(500);

        // 5. Esperar y localizar el iframe de la aplicación
        console.log(JSON.stringify({ step: 'iframe_wait', message: 'Esperando carga de la aplicación en iframe...' }));
        
        await page.waitForSelector('iframe#iframeApplication', { timeout: 30000 });
        const iframeHandle = await page.$('iframe#iframeApplication');
        const frame = await iframeHandle.contentFrame();

        if (!frame) {
            throw new Error('No se pudo acceder al marco interno iframeApplication de SUNAT.');
        }

        // Esperar a que aparezca el formulario en el frame
        await frame.waitForSelector('form[name="lista"], form', { timeout: 20000 });

        // 6. Aplicar fechas y filtros dentro del iframe
        console.log(JSON.stringify({ step: 'apply_filters', message: `Configurando fechas: ${fechaDesde} al ${fechaHasta}...` }));

        await frame.evaluate((dDesde, dHasta) => {
            const form = document.lista || document.querySelector('form');
            if (form) {
                if (form.fec_desde) form.fec_desde.value = dDesde;
                if (form.fec_hasta) form.fec_hasta.value = dHasta;
                if (form.tipoestado) {
                    form.tipoestado.value = "02"; // ANULADO/REVERTIDO
                    form.tipoestado.dispatchEvent(new Event('change', { bubbles: true }));
                }
            } else {
                const inputDesde = document.querySelector('input[name="fec_desde"], input[name*="desde"]');
                const inputHasta = document.querySelector('input[name="fec_hasta"], input[name*="hasta"]');
                const selectEstado = document.querySelector('select[name="tipoestado"], select[name*="estado"]');
                if (inputDesde) inputDesde.value = dDesde;
                if (inputHasta) inputHasta.value = dHasta;
                if (selectEstado) {
                    selectEstado.value = "02";
                    selectEstado.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }, fechaDesde, fechaHasta);

        await sleep(150);

        // 7. Clic en Buscar dentro del frame
        console.log(JSON.stringify({ step: 'clicking_search', message: 'Haciendo clic en Buscar (Filtrado: ANULADO/REVERTIDO)...' }));

        await Promise.all([
            frame.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => {}),
            safeEvaluate(frame, () => {
                if (typeof opcBuscar === 'function') {
                    opcBuscar();
                } else {
                    const btn = document.querySelector('input[name="wacepta"], input[value*="Buscar"], button');
                    if (btn) btn.click();
                }
            }).catch(() => {})
        ]);

        await sleep(800);

        // Re-obtener la referencia actualizada del frame tras la navegación
        const iframeHandleResults = await page.$('iframe#iframeApplication');
        const activeFrame = (iframeHandleResults ? await iframeHandleResults.contentFrame() : null) || frame;

        // 8. Descargar reporte o extraer tabla HTML
        console.log(JSON.stringify({ step: 'download_or_extract', message: 'Descargando o extrayendo resultados...' }));

        const beforeFiles = fs.readdirSync(downloadDir);

        await safeEvaluate(activeFrame, () => {
            const btns = Array.from(document.querySelectorAll('button, input[type="button"], input[type="submit"], a'));
            const btnDescarga = btns.find(b => {
                const txt = (b.textContent || b.value || '').trim().toLowerCase();
                return txt.includes('descargar') || txt.includes('exportar') || txt.includes('archivo');
            });
            if (btnDescarga) btnDescarga.click();
        }).catch(() => {});

        // Esperar si descargó archivo con sondeo rápido cada 350ms
        let downloadedFilePath = null;
        for (let i = 0; i < 35; i++) {
            await sleep(350);
            const currentFiles = fs.readdirSync(downloadDir);
            const newFiles = currentFiles.filter(f => !beforeFiles.includes(f) && !f.endsWith('.crdownload') && !f.endsWith('.tmp'));
            if (newFiles.length > 0) {
                const origPath = path.join(downloadDir, newFiles[0]);
                const uniqueName = `${ruc}_RH_${Date.now()}_${newFiles[0]}`;
                const uniquePath = path.join(downloadDir, uniqueName);
                fs.renameSync(origPath, uniquePath);
                downloadedFilePath = uniquePath;
                break;
            }
        }

        // Extracción directa de la tabla HTML del frame si no hubo descarga
        if (!downloadedFilePath) {
            console.log(JSON.stringify({ step: 'dom_extract', message: 'Extrayendo datos de la tabla HTML...' }));
            const extractedLines = await safeEvaluate(activeFrame, () => {
                const rows = Array.from(document.querySelectorAll('table tr'));
                const lines = ['Fecha de Emision|Tipo|Nro Comprobante|Estado|Tipo Doc|Ruc|Razon Social|Moneda|Importe'];

                rows.forEach(tr => {
                    const tds = Array.from(tr.querySelectorAll('td')).map(td => td.textContent.trim().replace(/\|/g, ' '));
                    if (tds.length >= 7) {
                        // Verificar que la primera celda tenga formato DD/MM/YYYY
                        if (/^\d{2}\/\d{2}\/\d{4}$/.test(tds[0])) {
                            lines.push(tds.join('|'));
                        }
                    }
                });
                return lines;
            });

            console.log(JSON.stringify({ step: 'dom_lines_found', count: extractedLines ? extractedLines.length : 0 }));

            if (extractedLines.length > 1) {
                const outName = `${ruc}_RH_${Date.now()}.txt`;
                downloadedFilePath = path.join(downloadDir, outName);
                fs.writeFileSync(downloadedFilePath, extractedLines.join('\r\n'), 'utf8');
            }
        }

        if (!downloadedFilePath || !fs.existsSync(downloadedFilePath)) {
            const frameHtml = await frame.content();
            fs.writeFileSync(path.join(debugDir, 'error_frame.html'), frameHtml, 'utf8');
            throw new Error('No se pudo descargar ni extraer el reporte de Recibos por Honorarios.');
        }

        console.log(JSON.stringify({
            success: true,
            message: 'Extracción completada exitosamente',
            filePath: downloadedFilePath,
            fileName: path.basename(downloadedFilePath)
        }));

    } catch (err) {
        hasError = true;
        if (page) {
            await page.screenshot({ path: path.join(debugDir, 'error_screenshot.png') }).catch(() => {});
        }

        console.error(JSON.stringify({
            success: false,
            error: err.message
        }));
    } finally {
        if (browser) {
            try {
                await browser.close();
            } catch (e) {}
        }
        if (userDataDir && fs.existsSync(userDataDir)) {
            try { fs.rmSync(userDataDir, { recursive: true, force: true }); } catch (e) {}
        }
        await sleep(300);
        process.exit(hasError ? 1 : 0);
    }
}

main().catch(err => {
    console.error(JSON.stringify({
        success: false,
        error: err.message || String(err)
    }));
    process.exit(1);
});
