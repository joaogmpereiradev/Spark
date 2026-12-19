// Suite funcional do Spark (HTTP real com cookies, CSRF, banco e uploads).
// Requisitos: PHP + MariaDB/MySQL com database/banco-oficial.sql importado e
// servidor PHP ativo. Use um banco descartavel: a suite grava dados e arquivos.
//
// Uso:
//   node tests/run-tests.mjs
// Variaveis opcionais:
//   SPARK_TEST_BASE_URL (padrao http://127.0.0.1:8000)
//   SPARK_MARIADB       (binario mariadb/mysql; padrao "mariadb" no PATH)
//   SPARK_DB_HOST, SPARK_DB_PORT, SPARK_DB_USER, SPARK_DB_PASS
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';

const BASE = process.env.SPARK_TEST_BASE_URL || 'http://127.0.0.1:8000';
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const MARIA = process.env.SPARK_MARIADB || 'mariadb';
const DB_HOST = process.env.SPARK_DB_HOST || '127.0.0.1';
const DB_PORT = process.env.SPARK_DB_PORT || '3306';
const DB_USER = process.env.SPARK_DB_USER || 'root';
const DB_PASS = process.env.SPARK_DB_PASS || '';
const PNG = fs.readFileSync(path.join(ROOT, 'uploads/categorias/outros.png'));
const STAMP = Date.now().toString(36).slice(-6);
const TEST_USERNAME = ('tst' + STAMP).slice(0, 28);
const TEST_EMAIL = `teste.${STAMP}@example.com`;
const TEST_PASS = 'SenhaInicial#1';
const TEST_PASS2 = 'SenhaRecuperada#2';
const TEST_PASS3 = 'SenhaFinal#3';
const INST_USERNAME = ('ins' + STAMP).slice(0, 28);
const INST_EMAIL = `inst.${STAMP}@example.com`;
const INST_NAME = `Instituto Teste ${STAMP}`;
const CPF = '9' + String(Date.now()).slice(-10);
const CNPJ = '12' + String(Date.now()).slice(-12);
const PLACE_ID = `place_test_${STAMP}`;
const PLACE_ID2 = `place_test2_${STAMP}`;

const results = [];
function check(name, cond, detail = '') {
  const ok = !!cond;
  results.push({ name, ok, detail: String(detail).slice(0, 400) });
  console.log(`${ok ? 'PASS' : 'FAIL'} ${name}${ok ? '' : ' :: ' + String(detail).slice(0, 300)}`);
}

function sql(q) {
  const baseArgs = [
    '--protocol=tcp', '-h', DB_HOST, '-P', DB_PORT, '-u', DB_USER,
    '-N', '-B', '-e', q
  ];
  if (DB_PASS) baseArgs.push('--password=' + DB_PASS);
  const run = (extra) => execFileSync(MARIA, [...baseArgs, ...extra], {
    encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore']
  }).trim();
  try {
    // MariaDB/MySQL local sem TLS (flag aceita pelo cliente MariaDB).
    return run(['--skip-ssl']);
  } catch (e) {
    try {
      // Fallback para clientes MySQL que não aceitam --skip-ssl.
      return run([]);
    } catch (e2) {
      return 'SQLERR:' + String(e2.message).slice(0, 200);
    }
  }
}

const phpErrRe = /(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught|mysqli_sql_exception)[^<\r\n]{0,180}/g;
function findPhpErrors(text) {
  const out = [...text.matchAll(phpErrRe)].map(m => m[0]);
  return [...new Set(out)];
}

class Sess {
  constructor(name) {
    this.name = name;
    this.cookies = new Map();
  }
  cookieHeader() {
    return [...this.cookies.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
  }
  store(res) {
    const sc = typeof res.headers.getSetCookie === 'function'
      ? res.headers.getSetCookie()
      : (res.headers.get('set-cookie') ? [res.headers.get('set-cookie')] : []);
    for (const c of sc) {
      const pair = c.split(';')[0];
      const i = pair.indexOf('=');
      if (i > 0) this.cookies.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
    }
  }
  async req(method, p, opts = {}) {
    const headers = { ...(opts.headers || {}) };
    if (this.cookies.size) headers['Cookie'] = this.cookieHeader();
    let body;
    if (opts.form) {
      headers['Content-Type'] = 'application/x-www-form-urlencoded';
      body = new URLSearchParams(opts.form).toString();
    } else if (opts.multipart) {
      body = opts.multipart;
    } else if (opts.json !== undefined) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(opts.json);
    } else if (opts.raw !== undefined) {
      body = opts.raw;
    }
    if (opts.referer) headers['Referer'] = opts.referer;
    const res = await fetch(BASE + p, { method, headers, body, redirect: 'manual' });
    this.store(res);
    const text = await res.text();
    return {
      status: res.status,
      location: res.headers.get('location') || '',
      type: res.headers.get('content-type') || '',
      text,
      headers: res.headers,
    };
  }
  async token(p = '/csrf-token.php') {
    const r = await this.req('GET', p);
    try { return JSON.parse(r.text).token; } catch { return null; }
  }
  tokenFromHtml(html) {
    const m = html.match(/name="csrf_token" value="([a-f0-9]+)"/);
    return m ? m[1] : null;
  }
}

function pngBlob(name = 'teste.png') {
  return new Blob([PNG], { type: 'image/png' });
}
function parseJson(text) {
  try { return JSON.parse(text); } catch { return { __parseError: text.slice(0, 200) }; }
}

async function login(sess, email, password) {
  const page = await sess.req('GET', '/auth/login/login.php');
  const tok = sess.tokenFromHtml(page.text);
  const oldCookie = sess.cookies.get('PHPSESSID');
  const res = await sess.req('POST', '/auth/login/processa_login.php', {
    form: { csrf_token: tok, email, password },
  });
  return { page, tok, oldCookie, res };
}

// ============================================================================
// 1. Anônimo + login + CSRF
// ============================================================================
console.log('\n=== 1. Anônimo / login / CSRF ===');
const sA = new Sess('A');
let r = await sA.req('GET', '/');
check('index anônimo redireciona para login', r.status === 302 && r.location.includes('auth/login/login.php'), `${r.status} ${r.location}`);
r = await sA.req('GET', '/telas/favoritos/index.php');
check('favoritos anônimo redireciona para login', r.status === 302 && r.location.includes('auth/login/login.php'), `${r.status} ${r.location}`);

r = await sA.req('GET', '/auth/login/login.php');
const tokLogin = sA.tokenFromHtml(r.text);
check('login GET 200 e token CSRF', r.status === 200 && tokLogin && tokLogin.length === 64, `${r.status} tok=${tokLogin}`);
check('login GET sem erros PHP', findPhpErrors(r.text).length === 0, findPhpErrors(r.text).join(' | '));

r = await sA.req('GET', '/auth/login/login.php');
check('login GET 200 com erro?', r.status === 200, r.status);

r = await sA.req('POST', '/auth/login/processa_login.php', {
  form: { email: 'murilobaskas72@gmail.com', password: 'corinthiansbasquete' },
});
check('login POST sem token -> 403', r.status === 403, `${r.status}`);

r = await sA.req('POST', '/auth/login/processa_login.php', {
  form: { csrf_token: '0'.repeat(64), email: 'murilobaskas72@gmail.com', password: 'corinthiansbasquete' },
});
check('login POST token inválido -> 403', r.status === 403, `${r.status}`);

r = await sA.req('POST', '/auth/login/processa_login.php', {
  form: { csrf_token: tokLogin, email: 'murilobaskas72@gmail.com', password: 'senha-errada' },
});
check('login senha errada -> login.php?error=1', r.status === 302 && r.location.includes('login.php?error=1'), `${r.status} ${r.location}`);

const preLoginCookie = sA.cookies.get('PHPSESSID');
r = await sA.req('POST', '/auth/login/processa_login.php', {
  form: { csrf_token: tokLogin, email: 'murilobaskas72@gmail.com', password: 'corinthiansbasquete' },
});
const postLoginCookie = sA.cookies.get('PHPSESSID');
check('login demo sucesso -> telaprincipal', r.status === 302 && r.location === '/telas/principal/telaprincipal.php', `${r.status} ${r.location}`);
check('login regenera PHPSESSID', postLoginCookie && postLoginCookie !== preLoginCookie, `${preLoginCookie} -> ${postLoginCookie}`);

const tokA = await sA.token();
check('csrf-token.php retorna token novo (64 hex)', tokA && tokA.length === 64 && tokA !== tokLogin, `len=${tokA && tokA.length} mudou=${tokA !== tokLogin}`);

r = await sA.req('GET', '/');
check('index logado redireciona para principal', r.status === 302 && r.location.includes('telas/principal/telaprincipal.php'), `${r.status} ${r.location}`);

// ============================================================================
// 2. Páginas autenticadas + endpoints JSON/GET
// ============================================================================
console.log('\n=== 2. Páginas autenticadas / GETs ===');
const pages = [
  '/telas/principal/telaprincipal.php',
  '/telas/atividades/atividades.php',
  '/telas/evento/tela-evento.php?id=1',
  '/telas/perfil/perfil.php',
  '/telas/perfil/adicionar_amigo.php',
  '/telas/usuario/teladeusuario.php',
  '/telas/usuario/editar_perfil.php',
  '/telas/usuario/alterar_senha.php',
  '/telas/usuario/contato.php',
  '/telas/usuario/minhas_avaliacoes.php',
  '/telas/usuario/usuario.php?id=2',
  '/telas/favoritos/index.php',
  '/telas/mapa/index.php',
  '/telas/criar-evento/criar_evento.html',
  '/auth/cadastro-usuario/cadastro-usuario.html',
  '/auth/cadastro-instituicao/cadastro-instituicao.html',
  '/auth/recuperar-senha/esqueciSenha.html',
  '/404.html',
];
for (const pg of pages) {
  const res = await sA.req('GET', pg);
  const errs = findPhpErrors(res.text);
  const looksHtml = /text\/html|application\/xhtml/.test(res.type) || res.text.trim().startsWith('<');
  check(`GET ${pg} -> 200 sem erro PHP`, res.status === 200 && errs.length === 0 && looksHtml, `${res.status} type=${res.type} errs=${errs.join(' | ')}`);
}

r = await sA.req('GET', '/telas/principal/carregar_eventos.php?pagina=1');
check('carregar_eventos.php JSON array', r.status === 200 && Array.isArray(parseJson(r.text)), `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sA.req('GET', '/telas/principal/busca_rapida.php?termo=a');
check('busca_rapida.php JSON array', r.status === 200 && Array.isArray(parseJson(r.text)), `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sA.req('GET', '/telas/perfil/buscar_usuarios.php?q=a');
check('buscar_usuarios.php JSON array', r.status === 200 && Array.isArray(parseJson(r.text)), `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sA.req('GET', '/telas/perfil/buscar_usuarios.php?q=');
check('buscar_usuarios.php termo vazio -> []', r.status === 200 && JSON.stringify(parseJson(r.text)) === '[]', `status=${r.status} body=${r.text.slice(0, 120)}`);

r = await sA.req('GET', '/auth/cadastro-usuario/verificar_username.php?username=murilojackson');
check('verificar_username existente -> indisponível', r.status === 200 && parseJson(r.text).disponivel === false, r.text.slice(0, 150));
r = await sA.req('GET', `/auth/cadastro-usuario/verificar_username.php?username=${TEST_USERNAME}_livre`);
check('verificar_username livre -> disponível', r.status === 200 && parseJson(r.text).disponivel === true, r.text.slice(0, 150));
r = await sA.req('GET', '/auth/cadastro-usuario/verificar_email.php?email=murilobaskas72@gmail.com');
check('verificar_email existente -> indisponível', r.status === 200 && parseJson(r.text).disponivel === false, r.text.slice(0, 150));
r = await sA.req('GET', '/auth/cadastro-usuario/verificar_cpf.php?cpf=224.423.008-26');
check('verificar_cpf existente -> indisponível', r.status === 200 && parseJson(r.text).disponivel === false, r.text.slice(0, 150));
r = await sA.req('GET', `/auth/cadastro-usuario/verificar_cpf.php?cpf=${CPF}`);
check('verificar_cpf livre -> disponível', r.status === 200 && parseJson(r.text).disponivel === true, r.text.slice(0, 150));
r = await sA.req('GET', '/auth/cadastro-instituicao/src/verificar_cnpj.php?cnpj=63.658.239/0001-73');
check('verificar_cnpj existente -> indisponível', r.status === 200 && parseJson(r.text).disponivel === false, r.text.slice(0, 150));
r = await sA.req('GET', `/auth/cadastro-instituicao/src/verificar_cnpj.php?cnpj=${CNPJ}`);
check('verificar_cnpj livre -> disponível', r.status === 200 && parseJson(r.text).disponivel === true, r.text.slice(0, 150));

// ============================================================================
// 3. Cadastro de usuário e instituição
// ============================================================================
console.log('\n=== 3. Cadastro usuário / instituição ===');
const sB = new Sess('B');
let tokB = await sB.token();
r = await sB.req('POST', '/auth/cadastro-usuario/cadastro.php', {
  form: {
    name: 'Usuário Teste Funcional', username: TEST_USERNAME, birthdate: '2000-01-01',
    email: TEST_EMAIL, password: TEST_PASS, confirm_password: TEST_PASS,
    gender: 'Outro', cpf: CPF,
  },
});
check('cadastro usuário sem CSRF -> 403', r.status === 403, `${r.status}`);

r = await sB.req('POST', '/auth/cadastro-usuario/cadastro.php', {
  form: {
    csrf_token: tokB, name: 'Usuário Teste Funcional', username: TEST_USERNAME, birthdate: '2000-01-01',
    email: TEST_EMAIL, password: TEST_PASS, confirm_password: TEST_PASS,
    gender: 'Outro', cpf: CPF,
  },
});
check('cadastro usuário sucesso -> 302 login?cadastro=sucesso', r.status === 302 && r.location.includes('login.php?cadastro=sucesso'), `${r.status} ${r.location} body=${r.text.slice(0, 160)}`);
const userIdDb = sql(`SELECT idUsuario FROM Spark.Usuario WHERE email='${TEST_EMAIL}'`);
const userTipoSenha = sql(`SELECT tipo, senha FROM Spark.Usuario WHERE email='${TEST_EMAIL}'`);
const userTipo = userTipoSenha.split('\t')[0];
const userHash = userTipoSenha.split('\t')[1] || '';
check('usuário criado no banco (tipo comum, bcrypt)', userIdDb && /^\d+$/.test(userIdDb) && userTipo === 'comum' && userHash.startsWith('$2y$'), `id=${userIdDb} tipo=${userTipo} hash=${userHash.slice(0, 7)}`);
const TEST_USER_ID = Number(userIdDb);

r = await sB.req('POST', '/auth/cadastro-usuario/cadastro.php', {
  form: {
    csrf_token: tokB, name: 'Dup User', username: TEST_USERNAME, birthdate: '2000-01-01',
    email: `dup.${STAMP}@example.com`, password: TEST_PASS, confirm_password: TEST_PASS,
    gender: 'Outro', cpf: '8' + String(Date.now()).slice(-10),
  },
});
check('cadastro username duplicado bloqueado', r.status === 200 && /nome de usu.rio j. est. em uso/i.test(r.text), `${r.status} ${r.text.slice(0, 120)}`);
r = await sB.req('POST', '/auth/cadastro-usuario/cadastro.php', {
  form: {
    csrf_token: tokB, name: 'Dup Email', username: TEST_USERNAME + 'x', birthdate: '2000-01-01',
    email: TEST_EMAIL, password: TEST_PASS, confirm_password: TEST_PASS,
    gender: 'Outro', cpf: '7' + String(Date.now()).slice(-10),
  },
});
check('cadastro email duplicado bloqueado', r.status === 200 && /e-mail j. est. cadastrado/i.test(r.text), `${r.status} ${r.text.slice(0, 120)}`);

const sCi = new Sess('CI');
const tokCi = await sCi.token();
r = await sCi.req('POST', '/auth/cadastro-instituicao/cadastro-instituicao.php', {
  form: {
    csrf_token: tokCi, nome_instituicao: INST_NAME, username: INST_USERNAME, email: INST_EMAIL,
    password: TEST_PASS, confirm_password: TEST_PASS, cnpj: CNPJ,
  },
});
const instTipoSenha = sql(`SELECT JSON_ARRAY(u.idUsuario, u.tipo, (SELECT COUNT(*) FROM Spark.Instituicao i WHERE i.idUsuario=u.idUsuario AND i.nome='${INST_NAME}')) FROM Spark.Usuario u WHERE u.email='${INST_EMAIL}'`);
check('cadastro instituição sucesso -> 302 login.php', r.status === 302 && r.location.includes('login.php'), `${r.status} ${r.location} body=${r.text.slice(0, 200)}`);
check('instituição criada em Usuario+Instituicao', /"instituicao",\s*1\]$/.test(instTipoSenha), instTipoSenha);
const sInstLogin = new Sess('InstLogin');
const li = await login(sInstLogin, INST_EMAIL, TEST_PASS);
check('login instituição recém-criada funciona', li.res.status === 302 && li.res.location.includes('telas/principal/telaprincipal.php'), `${li.res.status} ${li.res.location}`);

// Instituição sem CNPJ (campo opcional no formulário)
const INST2_USERNAME = ('is2' + STAMP).slice(0, 28);
const INST2_EMAIL = `inst2.${STAMP}@example.com`;
const INST2_NAME = `Instituto Sem CNPJ ${STAMP}`;
const sCi2 = new Sess('CI2');
const tokCi2 = await sCi2.token();
r = await sCi2.req('POST', '/auth/cadastro-instituicao/cadastro-instituicao.php', {
  form: {
    csrf_token: tokCi2, nome_instituicao: INST2_NAME, username: INST2_USERNAME, email: INST2_EMAIL,
    password: TEST_PASS, confirm_password: TEST_PASS, cnpj: '',
  },
});
const inst2Row = sql(`SELECT u.tipo, IFNULL(i.cnpj, 'NULL') FROM Spark.Usuario u JOIN Spark.Instituicao i ON i.idUsuario=u.idUsuario WHERE u.email='${INST2_EMAIL}'`);
check('cadastro instituição sem CNPJ (opcional) funciona', r.status === 302 && r.location.includes('login.php') && inst2Row === 'instituicao\tNULL', `${r.status} ${r.location} row=${inst2Row} body=${r.text.slice(0, 160)}`);

// ============================================================================
// 4. Recuperação de senha
// ============================================================================
console.log('\n=== 4. Recuperação de senha ===');
const sRec = new Sess('Rec');
r = await sRec.req('GET', '/auth/recuperar-senha/redefinir-senha.php');
check('redefinir-senha sem recuperação -> redireciona esqueciSenha', r.status === 302 && r.location.includes('esqueciSenha.html'), `${r.status} ${r.location}`);
r = await sRec.req('GET', '/auth/recuperar-senha/esqueciSenha.html');
const tokRec = await sRec.token();
r = await sRec.req('POST', '/auth/recuperar-senha/confirmaEmail.php', {
  form: { csrf_token: tokRec, email: TEST_EMAIL, confirm_email: TEST_EMAIL + 'x' },
});
check('confirmaEmail emails diferentes -> erro', r.status === 302 && r.location.includes('esqueciSenha.html?erro=email'), `${r.status} ${r.location}`);
r = await sRec.req('POST', '/auth/recuperar-senha/confirmaEmail.php', {
  form: { csrf_token: tokRec, email: TEST_EMAIL, confirm_email: TEST_EMAIL },
});
check('confirmaEmail válido -> redefinir-senha.php', r.status === 302 && r.location.includes('redefinir-senha.php'), `${r.status} ${r.location}`);
r = await sRec.req('GET', '/auth/recuperar-senha/redefinir-senha.php');
const tokRedef = sRec.tokenFromHtml(r.text);
check('redefinir-senha GET 200 e token', r.status === 200 && tokRedef && tokRedef.length === 64, `${r.status}`);
r = await sRec.req('POST', '/auth/recuperar-senha/redefinir-senha.php', {
  form: { csrf_token: tokRedef, senha: TEST_PASS2, confirmar_senha: TEST_PASS2 + 'x' },
});
check('redefinir-senha senhas diferentes -> erro na página', r.status === 200 && r.text.includes('não coincidem'), `${r.status}`);
r = await sRec.req('POST', '/auth/recuperar-senha/redefinir-senha.php', {
  form: { csrf_token: tokRedef, senha: TEST_PASS2, confirmar_senha: TEST_PASS2 },
});
check('redefinir-senha sucesso -> login?senha=alterada', r.status === 302 && r.location.includes('login.php?senha=alterada'), `${r.status} ${r.location}`);
const sOldPw = new Sess('OldPw');
const oldTry = await login(sOldPw, TEST_EMAIL, TEST_PASS);
check('senha antiga não loga mais', oldTry.res.status === 302 && oldTry.res.location.includes('login.php?error=1'), `${oldTry.res.status} ${oldTry.res.location}`);

// ============================================================================
// 5. Login do usuário de teste, edição de perfil, avatar e senha
// ============================================================================
console.log('\n=== 5. Perfil / avatar / alterar senha ===');
const sU = new Sess('TestUser');
const loginU = await login(sU, TEST_EMAIL, TEST_PASS2);
check('login com senha recuperada funciona', loginU.res.status === 302 && loginU.res.location === '/telas/principal/telaprincipal.php', `${loginU.res.status} ${loginU.res.location}`);
const tokU = await sU.token();

r = await sU.req('GET', '/telas/usuario/editar_perfil.php');
const tokEdit = sU.tokenFromHtml(r.text);
check('editar_perfil GET 200 e token', r.status === 200 && tokEdit, `${r.status}`);
check('editar_perfil sem erros PHP', findPhpErrors(r.text).length === 0, findPhpErrors(r.text).join(' | '));

let fd = new FormData();
fd.append('nome', 'Usuário Editado');
fd.append('username', TEST_USERNAME + 'e');
fd.append('email', TEST_EMAIL);
fd.append('avatar', new Blob([PNG], { type: 'image/png' }), 'avatar_teste.png');
r = await sU.req('POST', '/telas/usuario/processar_edicao_perfil.php', { multipart: fd });
check('editar perfil sem CSRF -> 403', r.status === 403, `${r.status}`);

fd = new FormData();
fd.append('csrf_token', tokEdit);
fd.append('nome', 'Usuário Editado');
fd.append('username', TEST_USERNAME + 'e');
fd.append('email', TEST_EMAIL);
fd.append('avatar', new Blob([PNG], { type: 'image/png' }), 'avatar_teste.png');
r = await sU.req('POST', '/telas/usuario/processar_edicao_perfil.php', { multipart: fd });
const perfilErr = findPhpErrors(r.text);
check('editar perfil + upload avatar -> 302 teladeusuario', r.status === 302 && r.location.includes('telas/usuario/teladeusuario.php'), `${r.status} ${r.location} errs=${perfilErr.join(' | ')} body=${r.text.slice(0, 120)}`);
check('editar perfil sem warnings/erros PHP', perfilErr.length === 0, perfilErr.join(' | '));
const avatarPathDb = sql(`SELECT avatar_path FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`);
const newNameDb = sql(`SELECT nome, username FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`);
check('perfil atualizado no banco', newNameDb.includes('Usuário Editado') && newNameDb.includes(TEST_USERNAME + 'e'), newNameDb);
check('avatar salvo no banco e em disco', avatarPathDb.startsWith('uploads/avatars/avatar_') && avatarPathDb.endsWith('.png') && fs.existsSync(path.join(ROOT, avatarPathDb)), avatarPathDb);
r = await sU.req('GET', '/' + avatarPathDb);
check('avatar acessível via HTTP', r.status === 200 && r.type.includes('image/png') && r.text.length > 0, `${r.status} ${r.type} bytes=${r.text.length}`);

// Upload inválido 1: extensão .php com bytes PNG
fd = new FormData();
fd.append('csrf_token', tokEdit);
fd.append('nome', 'Usuário Editado');
fd.append('username', TEST_USERNAME + 'e');
fd.append('email', TEST_EMAIL);
fd.append('avatar', new Blob([PNG], { type: 'application/x-php' }), 'malicioso.php');
r = await sU.req('POST', '/telas/usuario/processar_edicao_perfil.php', { multipart: fd, referer: BASE + '/telas/usuario/editar_perfil.php' });
const avatarsNow = fs.readdirSync(path.join(ROOT, 'uploads/avatars'));
check('upload avatar .php rejeitado', r.status === 302 && !avatarsNow.some(f => f.endsWith('.php')) && sql(`SELECT avatar_path FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`) === avatarPathDb, `${r.status} ${r.location} files=${avatarsNow.join(',')}`);

// Upload inválido 2: .png com conteúdo que não é imagem
fd = new FormData();
fd.append('csrf_token', tokEdit);
fd.append('nome', 'Usuário Editado');
fd.append('username', TEST_USERNAME + 'e');
fd.append('email', TEST_EMAIL);
fd.append('avatar', new Blob(['isto nao e uma imagem'], { type: 'image/png' }), 'falsa.png');
r = await sU.req('POST', '/telas/usuario/processar_edicao_perfil.php', { multipart: fd, referer: BASE + '/telas/usuario/editar_perfil.php' });
check('upload avatar falso (.png inválido) rejeitado', r.status === 302 && sql(`SELECT avatar_path FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`) === avatarPathDb, `${r.status} ${r.location}`);

// Alterar senha
r = await sU.req('GET', '/telas/usuario/alterar_senha.php');
const tokPw = sU.tokenFromHtml(r.text);
check('alterar_senha GET 200 e token', r.status === 200 && tokPw, `${r.status}`);
const hashBeforePw = sql(`SELECT senha FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`);
r = await sU.req('POST', '/telas/usuario/processar_alteracao_senha.php', {
  form: { senha_atual: 'errada123', nova_senha: TEST_PASS3, confirmar_senha: TEST_PASS3 },
});
check('alterar senha sem CSRF -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/usuario/processar_alteracao_senha.php', {
  form: { csrf_token: tokPw, senha_atual: 'errada123', nova_senha: TEST_PASS3, confirmar_senha: TEST_PASS3 },
});
check('alterar senha atual errada -> volta alterar_senha', r.status === 302 && r.location.includes('alterar_senha.php') && sql(`SELECT senha FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`) === hashBeforePw, `${r.status} ${r.location}`);
r = await sU.req('POST', '/telas/usuario/processar_alteracao_senha.php', {
  form: { csrf_token: tokPw, senha_atual: TEST_PASS2, nova_senha: TEST_PASS3, confirmar_senha: TEST_PASS3 },
});
check('alterar senha sucesso -> 302 teladeusuario', r.status === 302 && r.location.includes('teladeusuario.php'), `${r.status} ${r.location}`);
const hashAfterPw = sql(`SELECT senha FROM Spark.Usuario WHERE idUsuario=${TEST_USER_ID}`);
check('hash da senha mudou no banco', hashBeforePw !== hashAfterPw && hashAfterPw.startsWith('$2y$'), `${hashBeforePw.slice(0, 12)} -> ${hashAfterPw.slice(0, 12)}`);
const sNewPw = new Sess('NewPw');
const newPwLogin = await login(sNewPw, TEST_EMAIL, TEST_PASS3);
check('login com senha alterada funciona', newPwLogin.res.status === 302 && newPwLogin.res.location === '/telas/principal/telaprincipal.php', `${newPwLogin.res.status} ${newPwLogin.res.location}`);

// ============================================================================
// 6. Eventos: cadastro com upload, listagem, iniciar, presença, avaliação, exclusão
// ============================================================================
console.log('\n=== 6. Eventos / upload / participação / avaliação / exclusão ===');
const EVENT_NAME = `Evento Teste ${STAMP}`;
const PARK_NAME = `Parque Teste ${STAMP}`;
const PARK_ADDR = `Rua Teste ${STAMP}, 100`;
r = await sU.req('POST', '/telas/criar-evento/cadastro_evento.php', {
  form: {
    nomeParque: PARK_NAME, enderecoParque: PARK_ADDR, cepParque: '12345-678',
    nomeEvento: EVENT_NAME, dataEvento: '2027-12-31', horaInicio: '10:00', horaTermino: '12:00',
    descricaoEvento: 'Evento de teste funcional automatizado',
  },
});
check('cadastro evento sem CSRF -> 403', r.status === 403, `${r.status}`);

fd = new FormData();
fd.append('csrf_token', tokU);
fd.append('nomeParque', PARK_NAME);
fd.append('enderecoParque', PARK_ADDR);
fd.append('cepParque', '12345-678');
fd.append('nomeEvento', EVENT_NAME);
fd.append('dataEvento', '2027-12-31');
fd.append('horaInicio', '10:00');
fd.append('horaTermino', '12:00');
fd.append('descricaoEvento', 'Evento de teste funcional automatizado');
fd.append('imagemEvento', new Blob([PNG], { type: 'image/png' }), 'evento_teste.png');
r = await sU.req('POST', '/telas/criar-evento/cadastro_evento.php', { multipart: fd });
check('cadastro evento com upload -> sucesso', r.status === 200 && r.text.includes('Evento cadastrado com sucesso'), `${r.status} body=${r.text.slice(0, 200)}`);
const evRow = sql(`SELECT idEvento, idUsuario, idParque FROM Spark.Evento WHERE nome='${EVENT_NAME}'`);
const evParts = evRow.split('\t');
const EVENT_ID = Number(evParts[0]);
const EVENT_IMGPATH = sql(`SELECT imagem_path FROM Spark.Evento WHERE idEvento=${EVENT_ID}`);
check('evento criado no banco com imagem', EVENT_ID > 0 && evParts[1] === String(TEST_USER_ID) && EVENT_IMGPATH.startsWith('uploads/evento_') && EVENT_IMGPATH.endsWith('.png'), `row=${evRow} img=${EVENT_IMGPATH}`);
check('arquivo da imagem do evento existe', fs.existsSync(path.join(ROOT, EVENT_IMGPATH)), EVENT_IMGPATH);
if (EVENT_IMGPATH) {
  r = await sU.req('GET', '/' + EVENT_IMGPATH);
  check('imagem do evento acessível via HTTP', r.status === 200 && r.type.includes('image/png'), `${r.status} ${r.type}`);
}
const creatorPart = sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idUsuario=${TEST_USER_ID} AND idEvento=${EVENT_ID}`);
check('criador inscrito automaticamente no evento', creatorPart === '1', creatorPart);

// upload inválido no cadastro de evento
fd = new FormData();
fd.append('csrf_token', tokU);
fd.append('nomeParque', PARK_NAME + ' X');
fd.append('enderecoParque', PARK_ADDR + ' X');
fd.append('cepParque', '12345-678');
fd.append('nomeEvento', EVENT_NAME + ' Invalido');
fd.append('dataEvento', '2027-12-31');
fd.append('horaInicio', '10:00');
fd.append('horaTermino', '12:00');
fd.append('descricaoEvento', 'Evento que nao deve ser criado');
fd.append('imagemEvento', new Blob([PNG], { type: 'application/x-php' }), 'evento_malicioso.php');
r = await sU.req('POST', '/telas/criar-evento/cadastro_evento.php', { multipart: fd });
check('cadastro evento com upload .php rejeitado', r.status === 200 && r.text.includes('Formato de imagem não permitido') && sql(`SELECT COUNT(*) FROM Spark.Evento WHERE nome='${EVENT_NAME} Invalido'`) === '0', `${r.status} ${r.text.slice(0, 160)}`);

// Listagens refletem o novo evento
r = await sU.req('GET', '/telas/principal/carregar_eventos.php?pagina=1');
let evList = parseJson(r.text);
check('carregar_eventos inclui evento futuro criado', Array.isArray(evList) && evList.some(e => Number(e.id) === EVENT_ID), `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('GET', `/telas/principal/busca_rapida.php?termo=${encodeURIComponent('Evento Teste ' + STAMP)}`);
let buscaList = parseJson(r.text);
check('busca_rapida encontra evento criado', Array.isArray(buscaList) && buscaList.some(e => Number(e.idEvento) === EVENT_ID), `body=${r.text.slice(0, 200)}`);
r = await sU.req('GET', '/telas/principal/telaprincipal.php');
check('telaprincipal renderiza sem erro PHP', r.status === 200 && findPhpErrors(r.text).length === 0, findPhpErrors(r.text).join(' | '));
r = await sU.req('GET', `/telas/evento/tela-evento.php?id=${EVENT_ID}`);
check('tela-evento do novo evento 200 sem erro', r.status === 200 && r.text.includes(EVENT_NAME) && findPhpErrors(r.text).length === 0, `${r.status} errs=${findPhpErrors(r.text).join(' | ')}`);

// iniciar evento
r = await sU.req('POST', '/telas/evento/iniciar_evento.php', { form: { idEvento: EVENT_ID } });
check('iniciar_evento sem token -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/evento/iniciar_evento.php', {
  form: { idEvento: EVENT_ID }, headers: { 'X-CSRF-Token': tokU },
});
let j = parseJson(r.text);
check('iniciar_evento com token -> sucesso', r.status === 200 && j.success === true, `status=${r.status} body=${r.text.slice(0, 200)}`);
check('status do criador virou ativo', sql(`SELECT status FROM Spark.Participantes WHERE idUsuario=${TEST_USER_ID} AND idEvento=${EVENT_ID}`) === 'ativo', sql(`SELECT status FROM Spark.Participantes WHERE idUsuario=${TEST_USER_ID} AND idEvento=${EVENT_ID}`));

// confirmar presença com usuário 2
const s2 = new Sess('User2');
const login2 = await login(s2, 'rezendog.adr@gmail.com', 'aliancaDoResende');
check('login demo usuário 2 funciona', login2.res.status === 302 && login2.res.location === '/telas/principal/telaprincipal.php', `${login2.res.status} ${login2.res.location} tok=${login2.tok}`);
const tok2 = await s2.token();
r = await s2.req('POST', '/telas/evento/confirmar_presenca.php', { form: { csrf_token: tok2, idEvento: EVENT_ID } });
check('confirmar presença -> status=confirmado', r.status === 302 && r.location.includes(`tela-evento.php?id=${EVENT_ID}&status=confirmado`), `${r.status} ${r.location}`);
check('usuário 2 inscrito no evento no banco', sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idUsuario=2 AND idEvento=${EVENT_ID}`) === '1', sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idUsuario=2 AND idEvento=${EVENT_ID}`));
r = await s2.req('POST', '/telas/evento/confirmar_presenca.php', { form: { csrf_token: tok2, idEvento: EVENT_ID } });
check('confirmar presença duplicada -> ja_inscrito', r.status === 302 && r.location.includes('status=ja_inscrito') && sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idUsuario=2 AND idEvento=${EVENT_ID}`) === '1', `${r.status} ${r.location}`);

// avaliar evento com upload
const COMMENT = `Avaliação automatizada do evento ${STAMP}`;
fd = new FormData();
fd.append('csrf_token', tokU);
fd.append('idEvento', String(EVENT_ID));
fd.append('nota', '5');
fd.append('comentario', COMMENT);
fd.append('imagemAvaliacao', new Blob([PNG], { type: 'image/png' }), 'avaliacao_teste.png');
r = await sU.req('POST', '/telas/evento/avaliar_evento.php', { multipart: fd });
const evAvRow = sql(`SELECT idAvaliacao, imagem_path FROM Spark.Avaliacao_evento WHERE idEvento=${EVENT_ID} AND idUsuario=${TEST_USER_ID} ORDER BY idAvaliacao DESC LIMIT 1`);
const avParts = evAvRow.split('\t');
const AVALIACAO_ID = Number(avParts[0]);
const AV_IMG = avParts[1] || '';
check('avaliar evento com upload -> 302 status=avaliado', r.status === 302 && r.location.includes(`status=avaliado`), `${r.status} ${r.location} body=${r.text.slice(0, 160)}`);
check('avaliação criada no banco com imagem', AVALIACAO_ID > 0 && AV_IMG.startsWith('uploads/avaliacoes/avaliacao_') && AV_IMG.endsWith('.png'), `row=${evAvRow}`);
check('arquivo da imagem da avaliação existe', fs.existsSync(path.join(ROOT, AV_IMG)), AV_IMG);
if (AV_IMG) {
  r = await sU.req('GET', '/' + AV_IMG);
  check('imagem da avaliação acessível via HTTP', r.status === 200 && r.type.includes('image/png'), `${r.status} ${r.type}`);
}
check('participante marcado como participou', sql(`SELECT status FROM Spark.Participantes WHERE idUsuario=${TEST_USER_ID} AND idEvento=${EVENT_ID}`) === 'participou', sql(`SELECT status FROM Spark.Participantes WHERE idUsuario=${TEST_USER_ID} AND idEvento=${EVENT_ID}`));

// upload inválido na avaliação
fd = new FormData();
fd.append('csrf_token', tokU);
fd.append('idEvento', String(EVENT_ID));
fd.append('nota', '4');
fd.append('comentario', 'Comentario invalido ' + COMMENT);
fd.append('imagemAvaliacao', new Blob([PNG], { type: 'application/x-php' }), 'avaliacao_maliciosa.php');
const countAvBefore = sql(`SELECT COUNT(*) FROM Spark.Avaliacao_evento WHERE idEvento=${EVENT_ID}`);
r = await sU.req('POST', '/telas/evento/avaliar_evento.php', { multipart: fd });
check('avaliar evento com upload .php -> erro_upload', r.status === 302 && r.location.includes('status=erro_upload') && sql(`SELECT COUNT(*) FROM Spark.Avaliacao_evento WHERE idEvento=${EVENT_ID}`) === countAvBefore, `${r.status} ${r.location}`);

// excluir avaliação
r = await sU.req('POST', '/telas/evento/excluir_avaliacao.php', { form: { id_avaliacao: AVALIACAO_ID } });
check('excluir_avaliacao sem token -> 403', r.status === 403, `${r.status}`);
r = await s2.req('POST', '/telas/evento/excluir_avaliacao.php', {
  form: { id_avaliacao: AVALIACAO_ID }, headers: { 'X-CSRF-Token': tok2 },
});
j = parseJson(r.text);
check('excluir_avaliacao de outro usuário -> negado', r.status === 200 && j.success === false && sql(`SELECT COUNT(*) FROM Spark.Avaliacao_evento WHERE idAvaliacao=${AVALIACAO_ID}`) === '1', `status=${r.status} body=${r.text.slice(0, 160)}`);
r = await sU.req('POST', '/telas/evento/excluir_avaliacao.php', {
  form: { id_avaliacao: AVALIACAO_ID }, headers: { 'X-CSRF-Token': tokU },
});
j = parseJson(r.text);
check('excluir_avaliacao pelo dono -> sucesso', r.status === 200 && j.success === true && sql(`SELECT COUNT(*) FROM Spark.Avaliacao_evento WHERE idAvaliacao=${AVALIACAO_ID}`) === '0', `status=${r.status} body=${r.text.slice(0, 160)}`);

// excluir evento
r = await s2.req('POST', '/telas/atividades/excluir-evento.php', {
  form: { csrf_token: tok2, id: EVENT_ID },
});
check('excluir evento por não-dono -> bloqueado', r.status === 302 && sql(`SELECT COUNT(*) FROM Spark.Evento WHERE idEvento=${EVENT_ID}`) === '1', `${r.status} ${r.location}`);
r = await sU.req('GET', `/telas/atividades/excluir-evento.php?id=${EVENT_ID}`);
check('excluir evento via GET sem token -> 403', r.status === 403 && sql(`SELECT COUNT(*) FROM Spark.Evento WHERE idEvento=${EVENT_ID}`) === '1', `${r.status}`);
r = await sU.req('POST', '/telas/atividades/excluir-evento.php', {
  form: { csrf_token: tokU, id: EVENT_ID },
});
check('excluir evento pelo dono -> 302 meus-eventos', r.status === 302 && r.location.includes('atividades.php?aba=meus-eventos') && sql(`SELECT COUNT(*) FROM Spark.Evento WHERE idEvento=${EVENT_ID}`) === '0', `${r.status} ${r.location}`);
check('excluir evento remove participantes dependentes', sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idEvento=${EVENT_ID}`) === '0', sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idEvento=${EVENT_ID}`));

// ============================================================================
// 7. Social: seguir e solicitações de amizade
// ============================================================================
console.log('\n=== 7. Seguir / amizades ===');
r = await sU.req('POST', '/telas/perfil/seguir.php', { form: { id: 2 } });
check('seguir sem token -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/perfil/seguir.php', {
  form: { id: 2 }, headers: { 'X-CSRF-Token': tokU },
});
j = parseJson(r.text);
check('seguir usuário 2 -> sucesso', r.status === 200 && j.success === true && sql(`SELECT COUNT(*) FROM Spark.Seguidores WHERE idSeguidor=${TEST_USER_ID} AND idSeguido=2`) === '1', `status=${r.status} body=${r.text.slice(0, 160)}`);
r = await sU.req('POST', '/telas/perfil/seguir.php', {
  form: { id: 2 }, headers: { 'X-CSRF-Token': tokU },
});
j = parseJson(r.text);
check('deixar de seguir usuário 2 -> sucesso', r.status === 200 && j.success === true && sql(`SELECT COUNT(*) FROM Spark.Seguidores WHERE idSeguidor=${TEST_USER_ID} AND idSeguido=2`) === '0', `status=${r.status} body=${r.text.slice(0, 160)}`);

r = await sU.req('POST', '/telas/perfil/enviar_solicitacao.php', {
  json: { idAmigo: 2 }, headers: { 'X-CSRF-Token': tokU },
});
j = parseJson(r.text);
check('enviar solicitação de amizade -> sucesso', r.status === 200 && j.success === true && sql(`SELECT COUNT(*) FROM Spark.Amizades WHERE idUsuarioSolicitante=${TEST_USER_ID} AND idUsuarioRecebedor=2 AND status='pendente'`) === '1', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await s2.req('POST', '/telas/perfil/responder_solicitacao.php', {
  json: { idSolicitante: TEST_USER_ID, acao: 'aceitar' }, headers: { 'X-CSRF-Token': tok2 },
});
j = parseJson(r.text);
check('aceitar solicitação de amizade -> sucesso', r.status === 200 && j.success === true && sql(`SELECT status FROM Spark.Amizades WHERE idUsuarioSolicitante=${TEST_USER_ID} AND idUsuarioRecebedor=2`) === 'aceita', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/perfil/enviar_solicitacao.php', {
  json: { idAmigo: 2 }, headers: { 'X-CSRF-Token': tokU },
});
r = await s2.req('POST', '/telas/perfil/responder_solicitacao.php', {
  json: { idSolicitante: TEST_USER_ID, acao: 'recusar' }, headers: { 'X-CSRF-Token': tok2 },
});
check('recusar solicitação remove registro', r.status === 200 && parseJson(r.text).success === true && sql(`SELECT COUNT(*) FROM Spark.Amizades WHERE idUsuarioSolicitante=${TEST_USER_ID} AND idUsuarioRecebedor=2`) === '0', `status=${r.status} body=${r.text.slice(0, 160)}`);

// ============================================================================
// 8. Mapas: salvar evento, amenidades, avaliações de parque
// ============================================================================
console.log('\n=== 8. Mapas ===');
const MAP_EVENT_TITLE = `Evento Mapa ${STAMP}`;
r = await sU.req('POST', '/telas/mapa/src/javascript/salvar_evento_mapa.php', {
  form: {
    event_title: MAP_EVENT_TITLE, event_description: 'Evento criado pelo mapa', event_date: '2027-11-20T15:00',
    event_location: `Rua do Mapa ${STAMP}`, park_name: `Parque Mapa ${STAMP}`, park_cep: '54321-000', park_place_id: PLACE_ID,
  },
});
check('salvar_evento_mapa sem token -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/salvar_evento_mapa.php', {
  form: {
    csrf_token: tokU, event_title: MAP_EVENT_TITLE, event_description: 'Evento criado pelo mapa',
    event_date: '2027-11-20T15:00', event_location: `Rua do Mapa ${STAMP}`,
    park_name: `Parque Mapa ${STAMP}`, park_cep: '54321-000', park_place_id: PLACE_ID,
  },
});
j = parseJson(r.text);
const mapEventId = Number(j.idEvento || 0);
check('salvar_evento_mapa -> sucesso com idEvento', r.status === 200 && j.success === true && mapEventId > 0, `status=${r.status} body=${r.text.slice(0, 260)}`);
if (mapEventId > 0) {
  check('evento do mapa criado no banco com parque/participante', sql(`SELECT COUNT(*) FROM Spark.Evento WHERE idEvento=${mapEventId} AND idUsuario=${TEST_USER_ID}`) === '1' && sql(`SELECT COUNT(*) FROM Spark.Participantes WHERE idEvento=${mapEventId} AND idUsuario=${TEST_USER_ID}`) === '1', sql(`SELECT idEvento,idParque,nome FROM Spark.Evento WHERE idEvento=${mapEventId}`));
  check('parque do mapa salvo com place_id', sql(`SELECT COUNT(*) FROM Spark.Parque WHERE place_id='${PLACE_ID}'`) === '1', sql(`SELECT idParque,nome,place_id FROM Spark.Parque WHERE place_id='${PLACE_ID}'`));
}

r = await sU.req('GET', '/telas/mapa/src/javascript/park_amenities.php?place_id=' + PLACE_ID);
j = parseJson(r.text);
check('park_amenities GET -> sucesso', r.status === 200 && j.success === true && typeof j.counts === 'object', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_amenities.php', {
  form: { park_place_id: PLACE_ID, amenity_name: 'Bebedouro', action: 'upvote' },
});
check('park_amenities POST sem token -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_amenities.php', {
  form: { csrf_token: tokU, park_place_id: PLACE_ID, amenity_name: 'Bebedouro', action: 'upvote' },
});
j = parseJson(r.text);
check('park_amenities voto upvote -> sucesso', r.status === 200 && j.success === true && Number(j.new_count) === 1, `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_amenities.php', {
  form: { csrf_token: tokU, park_place_id: PLACE_ID, amenity_name: 'Bebedouro', action: 'downvote' },
});
j = parseJson(r.text);
check('park_amenities voto downvote -> decrementa', r.status === 200 && j.success === true && Number(j.new_count) === 0, `status=${r.status} body=${r.text.slice(0, 200)}`);
const sAnonMap = new Sess('AnonMap');
r = await sAnonMap.req('GET', '/telas/mapa/src/javascript/park_amenities.php?place_id=' + PLACE_ID);
check('park_amenities GET anônimo funciona', r.status === 200 && parseJson(r.text).success === true, `status=${r.status} body=${r.text.slice(0, 160)}`);

const PLACE_ID_REVIEW = `place_review_${STAMP}`;
r = await sU.req('GET', '/telas/mapa/src/javascript/park_reviews.php?place_id=' + PLACE_ID_REVIEW);
j = parseJson(r.text);
check('park_reviews GET parque sem avaliações -> sucesso vazio', r.status === 200 && j.success === true && Number(j.count) === 0, `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_reviews.php', {
  form: {
    place_id: PLACE_ID_REVIEW, rating: 5, review_text: 'Avaliação de parque automatizada completa.',
    park_name: `Parque Review ${STAMP}`, park_address: `Av. Review ${STAMP}`, park_cep: `6${STAMP}`.slice(0, 9),
  },
});
check('park_reviews POST sem token -> 403', r.status === 403, `${r.status}`);
const REVIEW_CEP = '6100' + String(Date.now()).slice(-5);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_reviews.php', {
  form: {
    csrf_token: tokU, place_id: PLACE_ID_REVIEW, rating: 5,
    review_text: 'Avaliação de parque automatizada completa.',
    park_name: `Parque Review ${STAMP}`, park_address: `Av. Review ${STAMP}`, park_cep: REVIEW_CEP,
  },
});
j = parseJson(r.text);
check('park_reviews POST nova avaliação -> sucesso', r.status === 200 && j.success === true && Number(j.id_parque) > 0 && sql(`SELECT COUNT(*) FROM Spark.Avaliacao_parque WHERE idUsuario=${TEST_USER_ID} AND idParque=${Number(j.id_parque)}`) === '1' && sql(`SELECT place_id FROM Spark.Parque WHERE idParque=${Number(j.id_parque)}`) === PLACE_ID_REVIEW, `status=${r.status} body=${r.text.slice(0, 240)}`);
r = await sU.req('POST', '/telas/mapa/src/javascript/park_reviews.php', {
  form: {
    csrf_token: tokU, place_id: PLACE_ID_REVIEW, rating: 4,
    review_text: 'Avaliação atualizada pelo teste automatizado.', park_name: `Parque Review ${STAMP}`,
    park_address: `Av. Review ${STAMP}`, park_cep: REVIEW_CEP,
  },
});
j = parseJson(r.text);
const parkReviewId = Number(j.id_parque || 0);
check('park_reviews POST atualiza avaliação existente (não duplica)', r.status === 200 && j.success === true && sql(`SELECT COUNT(*) FROM Spark.Avaliacao_parque WHERE idUsuario=${TEST_USER_ID} AND idParque=${parkReviewId}`) === '1' && sql(`SELECT nota FROM Spark.Avaliacao_parque WHERE idUsuario=${TEST_USER_ID} AND idParque=${parkReviewId}`) === '4', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('GET', '/telas/mapa/src/javascript/park_reviews.php?place_id=' + encodeURIComponent(PLACE_ID_REVIEW));
j = parseJson(r.text);
check('park_reviews GET retorna avaliação criada', r.status === 200 && j.success === true && Number(j.count) === 1 && j.reviews && j.reviews[0] && Number(j.reviews[0].rating) === 4, `status=${r.status} body=${r.text.slice(0, 300)}`);

// ============================================================================
// 9. Favoritos de parques
// ============================================================================
console.log('\n=== 9. Favoritos ===');
const FAV_PLACE_ID = `place_fav_${STAMP}`;
const FAV_NOME = `Parque Favorito ${STAMP}`;
const FAV_ENDERECO = `Rua Favorita ${STAMP}`;
const sAnonFav = new Sess('AnonFav');
r = await sAnonFav.req('GET', `/telas/favoritos/api.php?action=status&place_id=${FAV_PLACE_ID}`);
j = parseJson(r.text);
check('favoritos status anônimo -> logged_in false', r.status === 200 && j.success === true && j.logged_in === false && j.is_favorite === false, `status=${r.status} body=${r.text.slice(0, 200)}`);
const tokAnonFav = await sAnonFav.token();
r = await sAnonFav.req('POST', '/telas/favoritos/api.php', {
  form: { csrf_token: tokAnonFav, action: 'add', place_id: FAV_PLACE_ID, nome: FAV_NOME },
});
j = parseJson(r.text);
check('favoritos POST anônimo -> negado', r.status === 200 && j.success === false && sql(`SELECT COUNT(*) FROM Spark.Favoritos WHERE place_id='${FAV_PLACE_ID}'`) === '0', `status=${r.status} body=${r.text.slice(0, 200)}`);

r = await sU.req('POST', '/telas/favoritos/api.php', {
  form: { action: 'toggle', place_id: FAV_PLACE_ID, nome: FAV_NOME, endereco: FAV_ENDERECO },
});
check('favoritos POST sem token -> 403', r.status === 403, `${r.status}`);
r = await sU.req('POST', '/telas/favoritos/api.php', {
  form: { csrf_token: tokU, action: 'toggle', place_id: FAV_PLACE_ID, nome: FAV_NOME, endereco: FAV_ENDERECO },
});
j = parseJson(r.text);
check('favoritos toggle adiciona -> sucesso', r.status === 200 && j.success === true && j.favorito === true && sql(`SELECT COUNT(*) FROM Spark.Favoritos WHERE idUsuario=${TEST_USER_ID} AND place_id='${FAV_PLACE_ID}'`) === '1', `status=${r.status} body=${r.text.slice(0, 220)}`);

r = await sU.req('GET', `/telas/favoritos/api.php?action=status&place_id=${FAV_PLACE_ID}`);
j = parseJson(r.text);
check('favoritos status logado -> is_favorite true', r.status === 200 && j.success === true && j.logged_in === true && j.is_favorite === true, `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await s2.req('GET', `/telas/favoritos/api.php?action=status&place_id=${FAV_PLACE_ID}`);
j = parseJson(r.text);
check('favoritos isolados por usuário -> outro usuário não vê', r.status === 200 && j.success === true && j.is_favorite === false, `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('GET', '/telas/favoritos/api.php?action=list');
j = parseJson(r.text);
check('favoritos lista -> contém parque salvo', r.status === 200 && j.success === true && Number(j.total) >= 1 && Array.isArray(j.favoritos) && j.favoritos.some(f => f.place_id === FAV_PLACE_ID && f.nome === FAV_NOME), `status=${r.status} body=${r.text.slice(0, 280)}`);
r = await sU.req('GET', '/telas/favoritos/index.php');
const favErrs = findPhpErrors(r.text);
check('tela favoritos renderiza parque e deep link do mapa', r.status === 200 && favErrs.length === 0 && r.text.includes(FAV_NOME) && r.text.includes(`telas/mapa/index.php?place_id=${FAV_PLACE_ID}`), `status=${r.status} errs=${favErrs.join(' | ')}`);

r = await sU.req('POST', '/telas/favoritos/api.php', {
  form: { csrf_token: tokU, action: 'remove', place_id: FAV_PLACE_ID },
});
j = parseJson(r.text);
check('favoritos remove explícito -> sucesso', r.status === 200 && j.success === true && j.favorito === false && sql(`SELECT COUNT(*) FROM Spark.Favoritos WHERE idUsuario=${TEST_USER_ID} AND place_id='${FAV_PLACE_ID}'`) === '0', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/favoritos/api.php', {
  form: { csrf_token: tokU, action: 'toggle', place_id: FAV_PLACE_ID, nome: FAV_NOME, endereco: FAV_ENDERECO },
});
j = parseJson(r.text);
check('favoritos toggle adiciona novamente -> sucesso', r.status === 200 && j.success === true && j.favorito === true && sql(`SELECT COUNT(*) FROM Spark.Favoritos WHERE idUsuario=${TEST_USER_ID} AND place_id='${FAV_PLACE_ID}'`) === '1', `status=${r.status} body=${r.text.slice(0, 200)}`);
r = await sU.req('POST', '/telas/favoritos/api.php', {
  form: { csrf_token: tokU, action: 'toggle', place_id: FAV_PLACE_ID, nome: FAV_NOME, endereco: FAV_ENDERECO },
});
j = parseJson(r.text);
check('favoritos toggle remove -> sucesso', r.status === 200 && j.success === true && j.favorito === false && sql(`SELECT COUNT(*) FROM Spark.Favoritos WHERE idUsuario=${TEST_USER_ID} AND place_id='${FAV_PLACE_ID}'`) === '0', `status=${r.status} body=${r.text.slice(0, 200)}`);

// ============================================================================
// 10. Logout e proteção de rotas
// ============================================================================
console.log('\n=== 10. Logout / proteção de rotas ===');
const sOut = new Sess('Logout');
await login(sOut, TEST_EMAIL, TEST_PASS3);
r = await sOut.req('GET', '/auth/login/logout.php');
check('logout redireciona para login', r.status === 302 && (r.location.includes('login.php') || r.location === '/'), `${r.status} ${r.location}`);
r = await sOut.req('GET', '/telas/usuario/teladeusuario.php');
check('após logout página protegida redireciona login', r.status === 302 && r.location.includes('login.php'), `${r.status} ${r.location}`);
r = await sOut.req('POST', '/telas/evento/iniciar_evento.php', { form: { idEvento: 1 } });
j = parseJson(r.text);
check('endpoint protegido após logout -> não autenticado', r.status === 200 && j.success === false, `status=${r.status} body=${r.text.slice(0, 160)}`);

// ============================================================================
// Resumo
// ============================================================================
const failures = results.filter(x => !x.ok);
console.log(`\n=== RESUMO: ${results.length - failures.length}/${results.length} PASS, ${failures.length} FAIL ===`);
if (failures.length) {
  console.log('\nFALHAS:');
  for (const f of failures) console.log(`- ${f.name} :: ${f.detail}`);
}
console.log(`\nContexto: TEST_USER_ID=${TEST_USER_ID} TEST_USERNAME=${TEST_USERNAME} TEST_EMAIL=${TEST_EMAIL} CPF=${CPF} CNPJ=${CNPJ} PLACE_ID=${PLACE_ID}`);
console.log(`Arquivos de teste criados: ${EVENT_IMGPATH || '(evento nao criado)'}, ${AV_IMG || '(avaliacao nao criada)'}, avatar=${avatarPathDb}`);
process.exitCode = failures.length ? 1 : 0;
