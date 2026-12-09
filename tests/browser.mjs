// The page of the plugin in a real Chrome, on the stands left running by: node tests/run.mjs --keep
//   node tests/browser.mjs <folder for screenshots>
// findrisk.com.ua is never called: fetch() to it is replaced in the page. WordPress.org is asked for real.
import { execFileSync, spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const CHROME = process.env.CHROME ?? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const SHOTS = process.argv[2] ?? tmpdir();
const PORT = 9347;
const sleep = (ms) => new Promise((done) => setTimeout(done, ms));
let failed = 0;
const check = (ok, name, detail = '') => { if (!ok) { failed++; console.log(`  FAILED ${name} ${detail}`); } };

const chrome = spawn(CHROME, ['--headless=new', '--disable-gpu', '--no-first-run', `--remote-debugging-port=${PORT}`,
	`--user-data-dir=${mkdtempSync(join(tmpdir(), 'findrisk-wp-'))}`, 'about:blank'], { stdio: 'ignore' });

async function connect() {
	for (let i = 0; i < 40; i++) {
		try {
			const pages = await (await fetch(`http://127.0.0.1:${PORT}/json`)).json();
			const page = pages.find((p) => p.type === 'page');
			if (page) return new WebSocket(page.webSocketDebuggerUrl);
		} catch { /* not yet */ }
		await sleep(250);
	}
	throw new Error('Chrome did not start');
}

const socket = await connect();
await new Promise((done) => socket.addEventListener('open', done));
let id = 0;
const waiting = new Map();
const complaints = [];
socket.addEventListener('message', (event) => {
	const message = JSON.parse(event.data);
	if (message.id) {
		waiting.get(message.id)?.(message);
		waiting.delete(message.id);
	} else if (message.method === 'Runtime.exceptionThrown') {
		complaints.push(message.params.exceptionDetails.exception?.description ?? message.params.exceptionDetails.text);
	}
});
const send = (method, params = {}) => new Promise((done) => {
	waiting.set(++id, (m) => done(m.result ?? m));
	socket.send(JSON.stringify({ id, method, params }));
});
const js = async (expression) => {
	const { result, exceptionDetails } = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
	if (exceptionDetails) throw new Error(exceptionDetails.exception?.description ?? exceptionDetails.text);
	return result.value;
};
const until = async (what, expression) => {
	for (let i = 0; i < 120; i++) {
		try {
			if (await js(expression)) return;
		} catch { /* the page is loading */ }
		await sleep(250);
	}
	throw new Error(`gave up waiting: ${what}`);
};
const go = async (url) => {
	await send('Page.navigate', { url });
	await sleep(400);
	await until(url, 'document.readyState === "complete"');
};
const shot = async (name, width) => {
	await send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: width < 600 });
	await sleep(300);
	const { data } = await send('Page.captureScreenshot', { captureBeyondViewport: true });
	writeFileSync(join(SHOTS, `${name}-${width}.png`), Buffer.from(data, 'base64'));
	check(await js('document.documentElement.scrollWidth <= ' + width), `${name} ${width}: no sideways scroll`,
		await js('document.documentElement.scrollWidth + " > ' + width + '"'));
};

try {
	await send('Page.enable');
	await send('Runtime.enable');
	for (const [name, base] of [['old', 'http://127.0.0.1:8091'], ['new', 'http://127.0.0.1:8092']]) {
		console.log(name);
		await go(`${base}/wp-login.php`);
		await js(`document.querySelector('#user_login').value = 'admin'; document.querySelector('#user_pass').value = 'admin-pass'; document.querySelector('#loginform').submit()`);
		await sleep(1500);
		await go(`${base}/wp-admin/plugins.php`);
		check(await js(`!!document.querySelector('a[href*="tools.php?page=idvworks-site-risk-check"]')`), 'a link in the list of plugins');
		for (const locale of ['uk', 'en_US']) {
			execFileSync('docker', ['compose', '-f', 'docker-compose.test.yml', 'exec', '-T', '-u', '33:33', `${name}-cli`, 'sh', '-c',
				`cd /var/www/html && wp user meta update admin locale ${locale}`],
				{ cwd: dirname(dirname(fileURLToPath(import.meta.url))), env: { ...process.env, MSYS_NO_PATHCONV: '1' }, stdio: 'ignore' });
			await go(`${base}/wp-admin/tools.php?page=idvworks-site-risk-check`);
			complaints.length = 0;
			const text = (selector) => js(`document.querySelector(${JSON.stringify(selector)}).textContent`);
			const button = await text('[data-collect]');
			check(button === (locale === 'uk' ? 'Перевірити' : 'Check'), `the words are in ${locale}`, button);
			check(await js(`[...document.querySelectorAll('[data-result], [data-done]')].every((e) => e.offsetParent === null)`), 'nothing to send before collecting');

			await js(`window.sent = []; window.asked = []; window.answer = 200; window.realFetch = window.fetch; window.sums = null;
				window.fetch = (url, options) => {
					if (String(url).startsWith('https://findrisk.com.ua')) {
						window.sent.push({ url, options });
						return window.answer ? Promise.resolve(new Response('', { status: window.answer })) : Promise.reject(new TypeError('no'));
					}
					if (!String(url).startsWith(location.origin)) {
						window.asked.push({ url, options });
						if (window.sums) return window.sums();
					}
					return window.realFetch(url, options);
				}; 0`);
			const collect = async () => {
				await js(`document.querySelector('[data-collect-message]').className = ''; document.querySelector('[data-collect]').click()`);
				await until('the data', `!document.querySelector('[data-collect]').disabled && document.querySelector('[data-collect-message]').className.includes('is-')`);
			};
			check(await js(`window.asked.length`) === 0, 'nobody is asked before the button');
			check(await js(`[...document.querySelectorAll('[data-idvworks-site-risk-check] a[href^="https://findrisk.com.ua"]')].some((l) => l.offsetParent !== null)`), 'a link to us is in sight before the check');
			await collect();
			check((await js(`document.querySelector('[data-collect-message]').className`)).includes('is-ok'), 'collected', await text('[data-collect-message]'));
			check(await js(`window.sent.length`) === 0, 'nothing is sent by collecting');
			const raw = await text('[data-raw]');

			// --- what was found ---
			const site = JSON.parse(raw);
			const asked = await js(`window.asked.map(({ url, options }) => ({ url, credentials: options.credentials, referrerPolicy: options.referrerPolicy, body: options.body ?? null, method: options.method ?? 'GET' }))`);
			check(asked.length >= 1 && asked.every((a) => /^https:\/\/api\.wordpress\.org\/core\/checksums\/1\.0\/\?version=[0-9.]+&locale=[A-Za-z_]+$/.test(a.url) && a.credentials === 'omit'
				&& a.referrerPolicy === 'no-referrer' && a.body === null && a.method === 'GET'), 'WordPress.org is told the version and the language, nothing else', JSON.stringify(asked));
			const problems = () => js(`[...document.querySelectorAll('[data-problems] > li')].map((li) => [li.dataset.problem, li.querySelector('.idvworks-badge').className.split('is-')[1], [...li.querySelectorAll('ul li')].map((e) => e.textContent)])`);
			const found = await problems();
			const byId = Object.fromEntries(found.map(([id, level, items]) => [id, { level, items }]));
			check(JSON.stringify(byId['core-changed']) === '{"level":"high","items":["wp-admin/about.php"]}', 'the changed file', JSON.stringify(byId['core-changed']));
			check(['root-extra.php', 'wp-includes/extra.php'].every((f) => byId['core-extra']?.items.includes(f)), 'the extra files', JSON.stringify(byId['core-extra']));
			check(JSON.stringify(byId['uploads-php']?.items) === '["2026/01/x.php"]', 'PHP among the uploads', JSON.stringify(byId['uploads-php']));
			check(byId['admin-login'] && byId['file-editor'] && byId['updates-off'] && byId['unused-plugins']?.items.some((i) => i.startsWith('akismet')), 'the settings', Object.keys(byId).join(' '));
			check(byId['database-ended']?.items[0] === `MariaDB ${site.server.database}, ${locale === 'uk' ? 'підтримка закінчилася' : 'support ended on'} 06.07.2026`, 'the database with the day in words', JSON.stringify(byId['database-ended']));
			check((name === 'old') === !!byId['php-ended'], 'PHP', JSON.stringify(byId['php-ended']));
			const levels = found.map(([, level]) => ['high', 'medium', 'low'].indexOf(level));
			check(levels.every((l, i) => i === 0 || l >= levels[i - 1]) && !levels.includes(-1), 'the urgent first', JSON.stringify(levels));
			check((await text('[data-found]')).includes(String(found.length)), 'how many', await text('[data-found]'));
			check(await text('[data-unknown]') === '', 'everything was checked', await text('[data-unknown]'));
			check((await text('[data-fine]')).includes(locale === 'uk' ? 'реєстрація' : 'registration'), 'what is all right', await text('[data-fine]'));
			check(!(await js(`document.querySelector('[data-idvworks-site-risk-check]').innerText`)).includes('undefined'), 'no word is missing');
			check(!raw.includes('"problems"') && !raw.includes('core-changed'), 'what was found is not in what is sent');
			const links = await js(`[...document.querySelectorAll('[data-idvworks-site-risk-check] a[target]')].map((a) => a.href + ' ' + a.rel)`);
			check(JSON.stringify(links) === JSON.stringify(locale === 'uk'
				? ['https://findrisk.com.ua/ noopener noreferrer', 'https://findrisk.com.ua/cabinet noopener noreferrer', 'https://findrisk.com.ua/ noopener noreferrer', 'https://findrisk.com.ua/terms noopener noreferrer']
				: ['https://findrisk.com.ua/en noopener noreferrer', 'https://findrisk.com.ua/cabinet noopener noreferrer', 'https://findrisk.com.ua/en noopener noreferrer', 'https://findrisk.com.ua/en/terms noopener noreferrer']), 'the links', JSON.stringify(links));
			check(Object.keys(site.core_files.files).length > 1400, 'all the files are in');
			check(await js(`document.querySelectorAll('[data-summary] tr').length`) === 8, 'eight rows of the summary');
			await js(`document.querySelector('details').open = true`);
			await shot(`${name}-${locale}`, 1280);
			await shot(`${name}-${locale}`, 390);

			// --- WordPress.org did not answer, answered nonsense, has no checksums ---
			for (const [what, sums] of [['no connection', `Promise.reject(new TypeError('no'))`], ['a failure', `Promise.resolve(new Response('{"checksums":{"index.php":"x"}}', { status: 500 }))`],
				['not JSON', `Promise.resolve(new Response('<html>'))`], ['none', `Promise.resolve(new Response('{"checksums":false}'))`], ['an empty list', `Promise.resolve(new Response('{"checksums":[]}'))`]]) {
				await js(`window.sums = () => ${sums}; 0`);
				await collect();
				const ids = (await problems()).map(([id]) => id);
				const files = locale === 'uk' ? 'файли WordPress' : 'WordPress files';
				check((await text('[data-unknown]')).includes(files), `${what}: the files are said to be unchecked`, await text('[data-unknown]'));
				check(!ids.some((id) => id.startsWith('core-')) && ids.includes('uploads-php'), `${what}: the rest is checked`, ids.join(' '));
				check(!(await text('[data-fine]')).includes(files), `${what}: not "all right"`);
			}
			// A translation may put the numbers in another order.
			const off = site.plugins.filter((p) => !p.active).length;
			await js(`window.sums = null; window.words = window.idvworksSiteRiskCheck.texts.switched_off; window.idvworksSiteRiskCheck.texts.switched_off = '[%2$s of %1$s]'; 0`);
			await collect();
			check(off > 0 && off < site.plugins.length && (await text('[data-summary]')).includes(`[${off} of ${site.plugins.length}]`), 'numbers in another order', await text('[data-summary]'));
			await js(`window.idvworksSiteRiskCheck.texts.switched_off = window.words; 0`);
			await collect();
			const again = await text('[data-raw]');

			const press = async (answer) => {
				await js(`window.answer = ${answer}; document.querySelector('#idvworks-code').value = '  CODE-1  '; document.querySelector('[data-send] [type=submit]').click()`);
				await until('an answer', `!document.querySelector('[data-send] [type=submit]').disabled && document.querySelector('[data-send-message]').className.includes('is-')`);
				return text('[data-send-message]');
			};
			const words = {};
			for (const answer of [404, 410, 403, 429, 500, 422, 0]) {
				words[answer] = await press(answer);
				check((await js(`document.querySelector('[data-send-message]').className`)).includes('is-error'), `${answer} is shown as a failure`);
				check(await js(`document.querySelector('[data-done]').offsetParent === null`), `${answer}: no word about deleting`);
			}
			check(words[404] === words[410] && words[404] === words[403] && new Set([words[404], words[429], words[500], words[0]]).size === 4, 'every failure has its own words', JSON.stringify(words));
			await press(200);
			check((await js(`document.querySelector('[data-send-message]').className`)).includes('is-ok'), 'sent');
			check(await js(`document.querySelector('[data-done]').offsetParent !== null`), 'then it says it may be deleted');
			check(await js(`document.querySelector('#idvworks-code').value`) === '', 'the code does not stay on the page');
			const last = await js(`(({ url, options }) => ({ url, headers: options.headers, body: options.body, credentials: options.credentials, referrerPolicy: options.referrerPolicy }))(window.sent.at(-1))`);
			check(last.body === again, 'exactly what was shown is sent');
			check(last.url === 'https://findrisk.com.ua/api/inside' && last.headers['X-FindRisk-Code'] === 'CODE-1', 'the address and the code', JSON.stringify(last.headers));
			check(last.credentials === 'omit' && last.referrerPolicy === 'no-referrer', 'no cookies, no address of the dashboard');
			check(await js(`new Promise((done) => { const make = URL.createObjectURL; URL.createObjectURL = (blob) => { URL.createObjectURL = make; blob.text().then(done); return make.call(URL, blob); }; document.querySelector('[data-save]').click(); })`) === again, 'the file is the same data');
			check(complaints.length === 0, 'no errors in the console', complaints.join(' | '));
		}
	}
} catch (error) {
	failed++;
	console.log('FAILED', error.message);
} finally {
	chrome.kill();
}
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
