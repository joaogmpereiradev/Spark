// Teste de fumaça de performance do Spark (somente leitura após login).
// Mede latência (média, p50, p95, máx), taxa de erros e throughput dos
// endpoints principais contra o servidor PHP + MariaDB em execução.
//
// Uso:
//   node tests/perf-smoke.mjs            (ou npm run test:perf)
// Variáveis opcionais:
//   SPARK_TEST_BASE_URL        (padrão http://127.0.0.1:8000)
//   SPARK_PERF_ITERATIONS      (padrão 25 medições por endpoint, após 3 de aquecimento)
//   SPARK_PERF_MAX_P95_MS      (padrão 1500 ms)
//   SPARK_PERF_MAX_MS          (padrão 5000 ms)
//   SPARK_PERF_MIN_RPS         (padrão 5 requisições/s no total)
//   SPARK_PERF_LOGIN_EMAIL     (padrão usuario1@example.com - conta da fixture de testes)
//   SPARK_PERF_LOGIN_PASS      (padrão TesteSpark#1 - conta da fixture de testes)
//
// Requer a fixture de testes importada (tests/fixtures/seed-testes.sql).
// O script não cria/remove eventos, avaliações, favoritos ou denúncias; o
// único efeito no banco é o login da conta da fixture (atualiza `ultimo_login`).
import { performance } from 'node:perf_hooks';

const BASE = (process.env.SPARK_TEST_BASE_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');
const ITER = Math.max(1, Number.parseInt(process.env.SPARK_PERF_ITERATIONS || '25', 10) || 25);
const WARMUP = Math.max(0, Number.parseInt(process.env.SPARK_PERF_WARMUP || '3', 10) || 3);
const MAX_P95 = Number(process.env.SPARK_PERF_MAX_P95_MS || 1500);
const MAX_MS = Number(process.env.SPARK_PERF_MAX_MS || 5000);
const MIN_RPS = Number(process.env.SPARK_PERF_MIN_RPS || 5);
const LOGIN_EMAIL = process.env.SPARK_PERF_LOGIN_EMAIL || 'usuario1@example.com';
const LOGIN_PASS = process.env.SPARK_PERF_LOGIN_PASS || 'TesteSpark#1';

const PHP_ERR_RE = /(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught|mysqli_sql_exception)[^<\r\n]{0,160}/g;

class Sess {
  constructor() {
    this.cookies = new Map();
  }
  cookieHeader() {
    return [...this.cookies.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
  }
  store(res) {
    const list = typeof res.headers.getSetCookie === 'function'
      ? res.headers.getSetCookie()
      : (res.headers.get('set-cookie') ? [res.headers.get('set-cookie')] : []);
    for (const c of list) {
      const pair = c.split(';')[0];
      const i = pair.indexOf('=');
      if (i > 0) this.cookies.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
    }
  }
  async req(method, urlPath, opts = {}) {
    const headers = { ...(opts.headers || {}) };
    if (this.cookies.size) headers.Cookie = this.cookieHeader();
    let body;
    if (opts.form) {
      headers['Content-Type'] = 'application/x-www-form-urlencoded';
      body = new URLSearchParams(opts.form).toString();
    }
    const t0 = performance.now();
    const res = await fetch(BASE + urlPath, { method, headers, body, redirect: 'manual' });
    const text = await res.text();
    const elapsed = performance.now() - t0;
    this.store(res);
    return {
      status: res.status,
      location: res.headers.get('location') || '',
      text,
      elapsed,
    };
  }
}

function percentile(sorted, p) {
  if (!sorted.length) return 0;
  const idx = Math.min(sorted.length - 1, Math.max(0, Math.ceil((p / 100) * sorted.length) - 1));
  return sorted[idx];
}

const failures = [];
function fail(msg) {
  failures.push(msg);
  console.error(`FAIL ${msg}`);
}

function checkHtmlNoPhp(result, label) {
  const errs = [...result.text.matchAll(PHP_ERR_RE)].map((m) => m[0]);
  if (errs.length) fail(`${label}: resposta contém erro PHP: ${[...new Set(errs)].slice(0, 2).join(' | ')}`);
}

async function main() {
  const sess = new Sess();

  // Preparação: login real via formulário com CSRF (também aquece o servidor).
  const loginPage = await sess.req('GET', '/auth/login/login.php');
  if (loginPage.status !== 200) {
    fail(`login GET retornou ${loginPage.status}`);
    return finish([]);
  }
  checkHtmlNoPhp(loginPage, 'login GET');
  const tokenMatch = loginPage.text.match(/name="csrf_token" value="([a-f0-9]+)"/);
  if (!tokenMatch) {
    fail('token CSRF não encontrado no formulário de login');
    return finish([]);
  }
  const loginRes = await sess.req('POST', '/auth/login/processa_login.php', {
    form: { csrf_token: tokenMatch[1], email: LOGIN_EMAIL, password: LOGIN_PASS },
  });
  if (loginRes.status !== 302 || !loginRes.location.includes('/telas/principal/telaprincipal.php')) {
    fail(`login POST falhou (status=${loginRes.status} location=${loginRes.location})`);
    return finish([]);
  }

  const endpoints = [
    {
      name: 'login.php',
      method: 'GET',
      path: '/auth/login/login.php',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        if (!r.text.includes('csrf_token')) return 'sem csrf_token';
        checkHtmlNoPhp(r, 'login.php');
        return null;
      },
    },
    {
      name: 'csrf-token.php',
      method: 'GET',
      path: '/csrf-token.php',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        try {
          const j = JSON.parse(r.text);
          if (typeof j.token !== 'string' || !/^[a-f0-9]{64}$/.test(j.token)) return 'token inválido';
        } catch {
          return 'JSON inválido';
        }
        return null;
      },
    },
    {
      name: 'telaprincipal.php',
      method: 'GET',
      path: '/telas/principal/telaprincipal.php',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        checkHtmlNoPhp(r, 'telaprincipal.php');
        return r.text.includes('Spark') ? null : 'HTML inesperado';
      },
    },
    {
      name: 'carregar_eventos.php',
      method: 'GET',
      path: '/telas/principal/carregar_eventos.php?pagina=1',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        try {
          return Array.isArray(JSON.parse(r.text)) ? null : 'JSON não é array';
        } catch {
          return 'JSON inválido';
        }
      },
    },
    {
      name: 'busca_rapida.php',
      method: 'GET',
      path: '/telas/principal/busca_rapida.php?termo=parque',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        try {
          return Array.isArray(JSON.parse(r.text)) ? null : 'JSON não é array';
        } catch {
          return 'JSON inválido';
        }
      },
    },
    {
      name: 'park_amenities.php',
      method: 'GET',
      path: '/telas/mapa/src/javascript/park_amenities.php?place_id=perf_smoke_place',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        try {
          const j = JSON.parse(r.text);
          return j && j.success === true ? null : (j && j.message) || 'resposta inesperada';
        } catch {
          return 'JSON inválido';
        }
      },
    },
    {
      name: 'park_reviews.php',
      method: 'GET',
      path: '/telas/mapa/src/javascript/park_reviews.php?place_id=perf_smoke_place',
      validate: (r) => {
        if (r.status !== 200) return `status ${r.status}`;
        try {
          const j = JSON.parse(r.text);
          return j && j.success === true && Array.isArray(j.reviews) ? null : (j && j.message) || 'resposta inesperada';
        } catch {
          return 'JSON inválido';
        }
      },
    },
  ];

  for (const ep of endpoints) {
    for (let i = 0; i < WARMUP; i++) {
      const r = await sess.req(ep.method, ep.path);
      const problem = ep.validate(r);
      if (problem) fail(`${ep.name} (aquecimento): ${problem}`);
    }
  }

  const summaries = [];
  const totalStart = performance.now();
  for (const ep of endpoints) {
    const times = [];
    let errors = 0;
    let lastProblem = '';
    for (let i = 0; i < ITER; i++) {
      let r;
      try {
        r = await sess.req(ep.method, ep.path);
      } catch (e) {
        errors++;
        lastProblem = e.message;
        continue;
      }
      times.push(r.elapsed);
      const problem = ep.validate(r);
      if (problem) {
        errors++;
        lastProblem = problem;
      }
    }
    const totalElapsed = performance.now() - totalStart;
    const sorted = [...times].sort((a, b) => a - b);
    const sum = times.reduce((a, b) => a + b, 0);
    const summary = {
      name: ep.name,
      n: ITER,
      errors,
      avg: times.length ? sum / times.length : 0,
      p50: percentile(sorted, 50),
      p95: percentile(sorted, 95),
      max: sorted.length ? sorted[sorted.length - 1] : 0,
      rps: times.length ? 1000 / (sum / times.length) : 0,
      totalElapsed,
    };
    summaries.push(summary);
    if (errors > 0) fail(`${ep.name}: ${errors}/${ITER} falhas (${lastProblem})`);
    if (summary.p95 > MAX_P95) fail(`${ep.name}: p95 ${summary.p95.toFixed(1)}ms > ${MAX_P95}ms`);
    if (summary.max > MAX_MS) fail(`${ep.name}: máx ${summary.max.toFixed(1)}ms > ${MAX_MS}ms`);
  }

  const totalRequests = summaries.reduce((a, s) => a + s.n, 0);
  const totalTimeMs = performance.now() - totalStart;
  const overallRps = totalRequests / (totalTimeMs / 1000);
  if (overallRps < MIN_RPS) fail(`throughput total ${overallRps.toFixed(2)} req/s < ${MIN_RPS} req/s`);

  return finish(summaries, { totalRequests, totalTimeMs, overallRps });
}

function finish(summaries, totals = null) {
  console.log('\n=== Performance smoke (sequencial, servidor PHP embutido) ===');
  console.log(`Base: ${BASE} | iterações por endpoint: ${ITER} | aquecimento: ${WARMUP}`);
  if (summaries.length) {
    console.log('\nEndpoint                     N   erros   média     p50     p95     máx    req/s');
    for (const s of summaries) {
      console.log(
        `${s.name.padEnd(28)} ${String(s.n).padStart(3)} ${String(s.errors).padStart(7)} ` +
        `${s.avg.toFixed(1).padStart(7)}ms ${s.p50.toFixed(1).padStart(6)}ms ${s.p95.toFixed(1).padStart(6)}ms ` +
        `${s.max.toFixed(1).padStart(6)}ms ${s.rps.toFixed(1).padStart(8)}`
      );
    }
  }
  if (totals) {
    console.log(
      `\nTotal: ${totals.totalRequests} requisições em ${(totals.totalTimeMs / 1000).toFixed(2)}s ` +
      `(${totals.overallRps.toFixed(2)} req/s) | limites: p95<=${MAX_P95}ms, máx<=${MAX_MS}ms, total>=${MIN_RPS} req/s, erros=0`
    );
  }
  if (failures.length) {
    console.error(`\nPerformance smoke: FALHA (${failures.length} problema(s))`);
    process.exitCode = 1;
  } else {
    console.log('Performance smoke: OK');
  }
}

main().catch((e) => {
  console.error(`Erro inesperado no performance smoke: ${e && e.message ? e.message : e}`);
  process.exitCode = 1;
});
