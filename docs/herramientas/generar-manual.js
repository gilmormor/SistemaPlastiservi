/**
 * Genera el PDF de un manual de usuario a partir de sus archivos HTML.
 *
 *   node docs/herramientas/generar-manual.js produccion
 *   node docs/herramientas/generar-manual.js despacho
 *
 * Arma manual.html concatenando las partes en orden y lo imprime a PDF con
 * Chrome en segundo plano. Requiere puppeteer-core (ver LEEME.md de esta carpeta).
 *
 * Este script vivia en una carpeta temporal y se perdio al limpiarse: por eso
 * ahora esta aqui. No borrarlo.
 */
const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

// Chrome instalado en Windows. Cambiar si esta en otra ruta.
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

// Un manual = su carpeta, sus partes en orden, el nombre del PDF y el
// encabezado que va arriba de cada pagina.
const MANUALES = {
  produccion: {
    carpeta: 'docs/manual-produccion',
    partes: ['00-cabecera.html', '01-proceso.html', '02-parte1.html',
             '03-parte2.html', '04-parte3.html', '05-parte4.html'],
    pdf: 'Manual-Produccion-y-Control-de-Calidad.pdf',
    encabezado: 'Manual de Usuario — Producción y Control de Calidad',
  },
  despacho: {
    carpeta: 'docs/manual-despacho',
    partes: ['00-cabecera.html', '01-solicitud.html', '02-guia.html'],
    pdf: 'Manual-Despacho-y-Guias.pdf',
    encabezado: 'Manual de Usuario — Despacho y Guías',
  },
};

const cual = process.argv[2];
const m = MANUALES[cual];
if (!m) {
  console.error('Uso: node docs/herramientas/generar-manual.js ' +
                Object.keys(MANUALES).join('|'));
  process.exit(1);
}

// La raiz del proyecto esta dos niveles arriba de este archivo.
const raiz = path.resolve(__dirname, '..', '..');
const dir = path.join(raiz, m.carpeta);

(async () => {
  // 1. Armar manual.html con las partes en orden.
  const html = m.partes.map(function (p) {
    return fs.readFileSync(path.join(dir, p), 'utf8');
  }).join('\n');
  fs.writeFileSync(path.join(dir, 'manual.html'), html, 'utf8');
  console.log('manual.html armado con ' + m.partes.length + ' partes.');

  // 2. Imprimirlo a PDF.
  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: 'new',
    args: ['--no-sandbox', '--allow-file-access-from-files'],
  });
  const page = await browser.newPage();
  await page.goto('file:///' + path.join(dir, 'manual.html').replace(/\\/g, '/'),
                  { waitUntil: 'networkidle0', timeout: 120000 });

  const estilo = 'font-size:8px;color:#888;width:100%;padding:0 14mm;font-family:Arial';
  await page.pdf({
    path: path.join(dir, m.pdf),
    format: 'Letter',
    printBackground: true,
    margin: { top: '18mm', bottom: '16mm', left: '14mm', right: '14mm' },
    displayHeaderFooter: true,
    headerTemplate: '<div style="' + estilo + '">' + m.encabezado + '</div>',
    footerTemplate: '<div style="' + estilo + ';text-align:right">Página ' +
                    '<span class="pageNumber"></span> de <span class="totalPages"></span></div>',
  });
  await browser.close();
  console.log('PDF generado: ' + path.join(m.carpeta, m.pdf));
})();
