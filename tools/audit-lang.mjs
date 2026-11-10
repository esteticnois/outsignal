#!/usr/bin/env node
// Находит статьи, у которых по украинскому адресу (без /ru/) лежит русский текст,
// и проверяет, есть ли у них русская пара (<link rel="alternate" hreflang="ru">).
//
//   node tools/audit-lang.mjs [sitemap-url] [--section=bank] [--json]
//
// Вывод: TSV (section, verdict, hasRu, ru, uk, url) или JSON с флагом --json.
// verdict: ru — текст русский; uk — украинский; mixed — непонятно (мало текста);
// error — страница не загрузилась (404 значит, что адрес из sitemap битый).

const args = process.argv.slice(2);
const sitemap = args.find((a) => !a.startsWith('--')) || 'https://outsignal.com/sitemap.xml';
const onlySection = (args.find((a) => a.startsWith('--section=')) || '').split('=')[1];
const asJson = args.includes('--json');
const CONCURRENCY = 4;

const decode = (s) =>
  s.replace(/&nbsp;/g, ' ').replace(/&#(\d+);/g, (_, n) => String.fromCodePoint(+n)).replace(/&[a-z]+;/g, ' ');

function articleText(html) {
  const m = html.match(/<article[\s\S]*?<\/article>/i);
  const body = m ? m[0] : html;
  return decode(body.replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ').replace(/<[^>]+>/g, ' '));
}

export function classify(text) {
  const t = text.toLowerCase();
  const ru = (t.match(/[ыэъё]/g) || []).length;
  const uk = (t.match(/[іїєґ]/g) || []).length;
  let verdict = 'mixed';
  if (ru >= 5 && ru > uk * 3) verdict = 'ru';
  else if (uk >= 5 && uk > ru * 3) verdict = 'uk';
  return { ru, uk, verdict };
}

async function get(url, tries = 4) {
  for (let n = 1; ; n++) {
    try {
      const r = await fetch(url, { headers: { 'user-agent': 'outsignal-audit' } });
      if (r.status === 404) throw Object.assign(new Error(`404 ${url}`), { final: true });
      if (!r.ok) throw new Error(`${r.status} ${url}`);
      return await r.text();
    } catch (e) {
      if (e.final || n >= tries) throw e;
      await new Promise((ok) => setTimeout(ok, 1000 * 2 ** n));
    }
  }
}

async function main() {
  const xml = await get(sitemap);
  const urls = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)]
    .map((m) => m[1].trim())
    .filter((u) => !/\/ru\//.test(u))
    .filter((u) => /^https?:\/\/[^/]+\/[^/]+\/[^/]+\/?$/.test(u))
    .filter((u) => !onlySection || new URL(u).pathname.split('/')[1] === onlySection);

  const check = async (url) => {
    const section = new URL(url).pathname.split('/')[1];
    try {
      const html = await get(url);
      const { ru, uk, verdict } = classify(articleText(html));
      const hasRu = /hreflang=["']ru["']/i.test(html);
      return { section, verdict, hasRu, ru, uk, url };
    } catch (e) {
      return { section, verdict: 'error', hasRu: false, ru: 0, uk: 0, url, error: e.message };
    }
  };

  let rows = [];
  let i = 0;
  await Promise.all(
    Array.from({ length: CONCURRENCY }, async () => {
      while (i < urls.length) rows.push(await check(urls[i++]));
    }),
  );
  // Сервер иногда обрывает соединения под нагрузкой: неудачные адреса проверяем ещё раз по одному.
  for (const [k, r] of rows.entries()) if (r.verdict === 'error' && !/^404/.test(r.error)) rows[k] = await check(r.url);
  rows.sort((a, b) => a.section.localeCompare(b.section) || a.url.localeCompare(b.url));

  if (asJson) {
    console.log(JSON.stringify(rows, null, 2));
  } else {
    console.log('section\tverdict\thasRu\tru\tuk\turl');
    for (const r of rows) console.log([r.section, r.verdict, r.hasRu, r.ru, r.uk, r.url].join('\t'));
  }

  const todo = rows.filter((r) => r.verdict === 'ru' && !r.hasRu);
  const bySection = {};
  for (const r of todo) bySection[r.section] = (bySection[r.section] || 0) + 1;
  console.error(`\nСтатей проверено: ${rows.length}. Русский текст без пары /ru/: ${todo.length}`);
  console.error(Object.entries(bySection).sort((a, b) => b[1] - a[1]).map(([s, n]) => `  ${s}: ${n}`).join('\n'));
  const errors = rows.filter((r) => r.verdict === 'error');
  if (errors.length) console.error(`Ошибок загрузки: ${errors.length}`);
}

if (import.meta.url === `file://${process.argv[1]}`) main().catch((e) => { console.error(e); process.exit(1); });
