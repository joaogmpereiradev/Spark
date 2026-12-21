#!/usr/bin/env node
// Executa os testes unitários PHP usando SPARK_PHP ou "php" no PATH.
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawnSync } from 'node:child_process';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const PHP_BIN = process.env.SPARK_PHP || 'php';
const res = spawnSync(PHP_BIN, [path.join(ROOT, 'tests', 'unit', 'run.php')], {
  stdio: 'inherit',
  windowsHide: true,
});
if (res.error) {
  console.error(`PHP não encontrado (${PHP_BIN}). Defina SPARK_PHP ou coloque o PHP no PATH.`);
  process.exit(1);
}
process.exit(res.status ?? 1);
