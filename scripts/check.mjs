#!/usr/bin/env node
// Verificações estáticas portáveis do Spark:
// - sintaxe de todos os arquivos PHP (php -l)
// - sintaxe de todos os JavaScript/MJS (node --check)
// - links relativos da documentação Markdown
// - varredura simples de chave do Google Maps esquecida no código versionado
//
// Uso: npm run check
// Variável opcional: SPARK_PHP (caminho do binário PHP; padrão "php" no PATH).
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawnSync } from 'node:child_process';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const IGNORE_DIRS = new Set(['.git', '_arquivo', 'node_modules']);
const IGNORE_FILES = new Set(['config.local.php']);
const PHP_BIN = process.env.SPARK_PHP || 'php';

function walk(dir) {
  const out = [];
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (IGNORE_DIRS.has(entry.name)) continue;
      out.push(...walk(path.join(dir, entry.name)));
    } else if (entry.isFile() && !IGNORE_FILES.has(entry.name)) {
      out.push(path.join(dir, entry.name));
    }
  }
  return out;
}

function rel(file) {
  return path.relative(ROOT, file).replace(/\\/g, '/');
}

const files = walk(ROOT);
const failures = [];
let checks = 0;

// 1. PHP lint
const phpFiles = files.filter((f) => f.endsWith('.php')).sort();
let phpErrors = 0;
const phpProbe = spawnSync(PHP_BIN, ['-v'], { encoding: 'utf8', windowsHide: true });
if (phpProbe.error || phpProbe.status !== 0) {
  failures.push(`PHP não encontrado (${PHP_BIN}). Defina SPARK_PHP ou coloque o PHP no PATH.`);
  phpErrors = phpFiles.length;
} else {
  for (const file of phpFiles) {
    const res = spawnSync(PHP_BIN, ['-l', file], { encoding: 'utf8', windowsHide: true });
    if (res.status !== 0) {
      phpErrors++;
      const detail = `${res.stdout || ''}${res.stderr || ''}`.trim().split(/\r?\n/)[0] || 'erro de sintaxe';
      failures.push(`PHP ${rel(file)}: ${detail}`);
    }
  }
}
checks += phpFiles.length;
console.log(`PHP lint: ${phpFiles.length - phpErrors}/${phpFiles.length} OK`);

// 2. JavaScript syntax
const jsFiles = files.filter((f) => f.endsWith('.js') || f.endsWith('.mjs')).sort();
let jsErrors = 0;
for (const file of jsFiles) {
  const res = spawnSync(process.execPath, ['--check', file], { encoding: 'utf8', windowsHide: true });
  if (res.status !== 0) {
    jsErrors++;
    const detail = `${res.stdout || ''}${res.stderr || ''}`.trim().split(/\r?\n/)[0] || 'erro de sintaxe';
    failures.push(`JS ${rel(file)}: ${detail}`);
  }
}
checks += jsFiles.length;
console.log(`JS syntax: ${jsFiles.length - jsErrors}/${jsFiles.length} OK`);

// 3. Links relativos da documentação
const mdFiles = files.filter((f) => f.endsWith('.md')).sort();
const linkRe = /\]\(([^)\s]+)(?:\s+"[^"]*")?\)/g;
let brokenLinks = 0;
for (const file of mdFiles) {
  const text = fs.readFileSync(file, 'utf8').replace(/```[\s\S]*?```/g, '');
  const baseDir = path.dirname(file);
  for (const match of text.matchAll(linkRe)) {
    const target = match[1];
    if (!target || target.startsWith('#') || /^(?:https?:|mailto:|tel:|\/)/i.test(target)) continue;
    const clean = decodeURIComponent(target.split('#')[0].split('?')[0]);
    if (!clean) continue;
    if (!fs.existsSync(path.join(baseDir, clean))) {
      brokenLinks++;
      failures.push(`Link quebrado em ${rel(file)}: ${target}`);
    }
  }
}
checks += mdFiles.length;
console.log(`Markdown links: ${mdFiles.length - brokenLinks}/${mdFiles.length} docs OK`);

// 4. Guarda contra chave do Google Maps versionada por engano
const secretRe = /AIza[0-9A-Za-z_-]{35}/g;
let secrets = 0;
for (const file of files) {
  if (!/\.(?:php|js|mjs|html|md|json|yml|yaml|example)$/i.test(file) && !file.endsWith('.htaccess')) continue;
  if (file.endsWith('scripts/check.mjs')) continue; // regex de exemplo dentro do próprio verificador
  const text = fs.readFileSync(file, 'utf8');
  if (secretRe.test(text)) {
    secrets++;
    failures.push(`Possível chave do Google Maps em ${rel(file)}`);
  }
  secretRe.lastIndex = 0;
}
checks++;
console.log(`Chaves do Maps no código: ${secrets === 0 ? 'OK' : 'FALHA'}`);

if (failures.length) {
  console.error(`\n${failures.length} falha(s):`);
  for (const f of failures) console.error(`- ${f}`);
  process.exitCode = 1;
} else {
  console.log(`\nVerificações estáticas: ${checks} itens OK`);
}
