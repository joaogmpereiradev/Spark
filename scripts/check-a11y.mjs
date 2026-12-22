#!/usr/bin/env node
// Auditoria de acessibilidade estática do Spark (sem dependências externas).
// Verifica marcação HTML/PHP servida ao navegador:
// - <html lang="..."> e <title> em documentos HTML
// - <img alt="..."> (inclusive alt vazio para imagens decorativas)
// - controles de formulário (input/select/textarea) com label com texto ou aria-label
// - botões com texto acessível, aria-label ou title
// - carregamento da folha de estilo única (assets/css/style.css) e foco visível no CSS
// - existência de apenas um arquivo CSS ativo no projeto
//
// Uso: npm run check:a11y
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const IGNORE_DIRS = new Set(['.git', '_arquivo', 'node_modules', 'storage', 'uploads', 'database', 'tests', 'scripts', 'docs', 'includes']);
const IGNORE_FILES = new Set(['config.local.php', 'config.local.example.php']);

function walk(dir, out = []) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (IGNORE_DIRS.has(entry.name)) continue;
      walk(path.join(dir, entry.name), out);
    } else if (entry.isFile() && /\.(?:html|php)$/i.test(entry.name) && !IGNORE_FILES.has(entry.name)) {
      out.push(path.join(dir, entry.name));
    }
  }
  return out;
}

function rel(file) {
  return path.relative(ROOT, file).replace(/\\/g, '/');
}

function textOnly(html) {
  return html
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/&times;/gi, 'x')
    .replace(/\s+/g, ' ')
    .trim();
}

function escapeRe(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

const failures = [];
let views = 0;
let controls = 0;
let images = 0;
let buttons = 0;
let docs = 0;

for (const file of walk(ROOT).sort()) {
  const original = fs.readFileSync(file, 'utf8');
  // Remove blocos PHP para que tags com atributos dinâmicos sejam lidas por inteiro,
  // mas mantenha o HTML gerado dentro de strings PHP (echo) para as regras de documento.
  const text = original
    .replace(/<\?php[\s\S]*?\?>/gi, 'PHP')
    .replace(/<\?=[\s\S]*?\?>/g, 'PHP');
  const fileRel = rel(file);
  if (!/<html\b|<head\b|<body\b|<form\b|<button\b|<img\b/i.test(original)) continue;
  views++;

  // Documentos HTML completos (considera também HTML emitido via echo em strings PHP)
  const docSource = /<html\b/i.test(text) ? text : original;
  const htmlTags = [...docSource.matchAll(/<html\b[^>]*>/gi)];
  if (htmlTags.length || /<html\b/i.test(original)) {
    docs++;
    for (const tag of htmlTags) {
      if (!/\blang\s*=\s*["'][^"']+["']/i.test(tag[0])) {
        failures.push(`${fileRel}: <html> sem atributo lang`);
        break;
      }
    }
    if (!/<title\b[^>]*>[\s\S]*?<\/title>/i.test(original)) {
      failures.push(`${fileRel}: documento sem <title>`);
    }
  }

  // Folha de estilo única e foco visível nas telas com CSS
  const hasStylesheet = /rel\s*=\s*["']?stylesheet/i.test(text);
  if (hasStylesheet && !original.includes('assets/css/style.css')) {
    failures.push(`${fileRel}: não carrega assets/css/style.css`);
  }

  // Imagens precisam de alt (alt vazio é válido para decorativas)
  for (const m of text.matchAll(/<img\b[^>]*>/gis)) {
    images++;
    if (!/\balt\s*=\s*["'][^"']*["']/i.test(m[0])) {
      const line = text.slice(0, m.index).split(/\r?\n/).length;
      failures.push(`${fileRel}:${line}: <img> sem atributo alt (${m[0].slice(0, 70)})`);
    }
  }

  // Controles de formulário
  const labelsFor = new Map();
  for (const m of text.matchAll(/<label\b[^>]*\bfor\s*=\s*["']([^"']+)["'][^>]*>([\s\S]*?)<\/label>/gi)) {
    labelsFor.set(m[1], textOnly(m[2]));
  }
  for (const m of text.matchAll(/<(input|select|textarea)\b[^>]*>/gis)) {
    const tag = m[0];
    const typeMatch = tag.match(/\btype\s*=\s*["']?([a-z0-9_-]+)/i);
    const type = (typeMatch ? typeMatch[1] : 'text').toLowerCase();
    if (['hidden', 'submit', 'button', 'reset', 'image'].includes(type)) continue;
    controls++;
    const idMatch = tag.match(/\bid\s*=\s*["']([^"']+)["']/i);
    const id = idMatch ? idMatch[1] : '';
    const hasAria = /\baria-label(?:ledby)?\s*=\s*["'][^"']+["']/i.test(tag);
    const hasLabel = id && labelsFor.get(id) && labelsFor.get(id).length > 0;
    const wrappedLabel = new RegExp(
      `<label\\b[^>]*>(?:(?!<\\/label>)[\\s\\S]){0,400}${escapeRe(tag)}(?:(?!<\\/label>)[\\s\\S]){0,200}<\\/label>`,
      'i',
    ).test(text);
    if (!hasAria && !hasLabel && !wrappedLabel) {
      const line = text.slice(0, m.index).split(/\r?\n/).length;
      failures.push(`${fileRel}:${line}: controle <${m[1].toLowerCase()}> sem label com texto/aria-label (id="${id}")`);
    }
  }

  // Botões precisam de nome acessível
  for (const m of text.matchAll(/<button\b[^>]*>([\s\S]*?)<\/button>/gi)) {
    buttons++;
    const openTag = m[0].slice(0, m[0].indexOf('>') + 1);
    if (/\baria-label(?:ledby)?\s*=\s*["'][^"']+["']/i.test(openTag) || /\btitle\s*=\s*["'][^"']+["']/i.test(openTag)) continue;
    if (!textOnly(m[1])) {
      const line = text.slice(0, m.index).split(/\r?\n/).length;
      failures.push(`${fileRel}:${line}: <button> só com ícone sem aria-label (${openTag.slice(0, 80)})`);
    }
  }
}

// Foco visível e folha de estilo única do projeto
const stylesheetPath = path.join(ROOT, 'assets', 'css', 'style.css');
if (!fs.existsSync(stylesheetPath) || !/:focus-visible/.test(fs.readFileSync(stylesheetPath, 'utf8'))) {
  failures.push('assets/css/style.css ausente ou sem regra :focus-visible');
}

const activeCss = [];
function walkCss(dir) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (IGNORE_DIRS.has(entry.name)) continue;
      walkCss(path.join(dir, entry.name));
    } else if (entry.isFile() && /\.css$/i.test(entry.name)) {
      activeCss.push(rel(path.join(dir, entry.name)));
    }
  }
}
walkCss(ROOT);
for (const cssFile of activeCss) {
  if (cssFile !== 'assets/css/style.css') {
    failures.push(`${cssFile}: CSS ativo fora da folha única assets/css/style.css`);
  }
}
if (!activeCss.includes('assets/css/style.css')) {
  failures.push('assets/css/style.css não encontrado entre os CSS ativos');
}

console.log(`A11y: ${views} arquivos de tela auditados`);
console.log(`A11y: ${docs} documentos HTML, ${images} imagens, ${controls} controles, ${buttons} botões verificados`);

if (failures.length) {
  console.error(`\n${failures.length} problema(s) de acessibilidade:`);
  for (const f of failures) console.error(`- ${f}`);
  process.exitCode = 1;
} else {
  console.log('Acessibilidade estática: OK');
}
