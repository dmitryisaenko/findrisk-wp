// The rules of assets/checks.js: cases of our own, and the same verdicts as the server's scanner/inside.py.
//   node tests/checks.mjs
// The comparison needs the scanner's code beside this folder (not public) and Python; without it, it is skipped and said so.
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const ROOT = dirname(dirname(fileURLToPath(import.meta.url)));
const sandbox = { window: {} };
vm.runInNewContext(readFileSync(join(ROOT, 'idvworks-site-risk-check/assets/checks.js'), 'utf8'), sandbox);
const { judge, tables } = sandbox.window.idvworksSiteRiskChecks;

let failed = 0;
const same = (got, expected, name) => {
	if (JSON.stringify(got) !== JSON.stringify(expected)) {
		failed++;
		console.log(`  FAILED ${name}\n    expected ${JSON.stringify(expected)}\n    got      ${JSON.stringify(got)}`);
	}
};

const TODAY = '2026-12-02';
const SUMS = Object.fromEntries([...Array(20)].map((_, i) => [`wp-includes/f${i}.php`, i.toString(16).padStart(32, '0')]));
Object.assign(SUMS, { 'index.php': 'a'.repeat(32), 'wp-includes/version.php': 'b'.repeat(32), 'wp-config-sample.php': 'c'.repeat(32), 'readme.html': 'd'.repeat(32) });
const clone = (value) => JSON.parse(JSON.stringify(value));
const CLEAN = {
	format: 1, address: 'https://wp.example/', collected: '2026-12-02T11:00:00Z',
	wordpress: { version: '6.8.1', locale: 'en_US', multisite: false },
	server: { php: '8.4.1', database: '11.4.14', mariadb: true },
	plugins: [{ slug: 'akismet', name: 'Akismet', version: '5.3', kind: 'plugin', active: true }],
	themes: [],
	settings: { debug: false, debug_display: true, debug_log: false, file_editor_off: true, updates_off: false, anyone_can_register: false, new_user_role: 'subscriber' },
	admins: { count: 1, named_admin: false, list: [] },
	core_files: { truncated: false, files: SUMS },
	uploads_php: { truncated: false, files: [{ name: 'index.php', empty: true }] },
};
const make = (change) => { const data = clone(CLEAN); change(data); return data; };
const OFFICIAL = { locale: 'en_US', sums: SUMS };
const row = (check, change = () => {}, official = OFFICIAL, today = TODAY) => judge(make(change), official, today).find((r) => r.check === check);
const verdict = (...args) => { const r = row(...args); return [r.state, ...r.findings.map((f) => `${f.id}:${f.severity}`)]; };

same(judge(CLEAN, OFFICIAL, TODAY).map((r) => r.state), Array(10).fill('ok'), 'a clean website');

// --- what could not be checked is never "all is well" ---
same(verdict('files', undefined, null), ['unknown'], 'WordPress.org did not answer');
same(verdict('files', (d) => { d.core_files.files = {}; }), ['unknown'], 'no files were read');
same(verdict('files', (d) => { d.core_files.files = []; }), ['unknown'], 'no files were read, as PHP writes it');
same(verdict('files', (d) => { d.core_files.files = { 'my.txt': null }; }), ['unknown'], 'nothing to compare');
same(verdict('files', (d) => { d.core_files.files['index.php'] = null; }), ['unknown'], 'a file that could not be read');
same(verdict('files', (d) => { d.core_files.truncated = true; }), ['unknown'], 'the walk was cut short');
same(verdict('uploads', (d) => { d.uploads_php.truncated = true; }), ['unknown'], 'the walk through the uploads was cut short');
same(verdict('php', (d) => { d.server.php = '9.0.1'; }), ['unknown'], 'a PHP newer than the table');
same(verdict('database', (d) => { d.server.database = null; }), ['unknown'], 'the database did not tell its version');
// A network of websites - registration is the network's, a plugin off here may be on at another site of
// it, the administrators read are this site's. Not checked; a found "admin" is still a problem.
const NETWORK = (d) => { d.wordpress.multisite = true; d.settings.anyone_can_register = true; d.settings.new_user_role = 'editor'; d.plugins.push({ slug: 'old', version: '1', kind: 'plugin', active: false }); };
same(verdict('registration', NETWORK), ['unknown'], 'registration in a network');
same(verdict('unused', NETWORK), ['unknown'], 'switched off plugins in a network');
same(verdict('admin', NETWORK), ['unknown'], 'no admin login among the administrators of one site of a network');
same(verdict('admin', (d) => { NETWORK(d); d.admins.named_admin = true; }), ['problem', 'admin-login:low'], 'an admin login in a network');

// --- files ---
same(row('files', (d) => { d.core_files.files['index.php'] = 'e'.repeat(32); }), { check: 'files', state: 'problem', findings: [{ id: 'core-changed', severity: 'high', items: ['index.php'] }] }, 'a changed file');
same(row('files', (d) => { d.core_files.files['wp-admin/x.PHTML'] = null; d.core_files.files['wp-admin/x.txt'] = 'x'; }).findings, [{ id: 'core-extra', severity: 'medium', items: ['wp-admin/x.PHTML'] }], 'an extra PHP file, and not an extra text');
// Wordfence's firewall file in the root: "remove what you do not need" would take the site down.
const WORDFENCE = { slug: 'wordfence', name: 'Wordfence Security', version: '8.0', kind: 'plugin', active: false };
same(verdict('files', (d) => { d.core_files.files['wordfence-waf.php'] = 'f'.repeat(32); d.plugins.push(WORDFENCE); }), ['ok'], 'a known plugin\'s own file in the root, the plugin switched off');
// All In One WP Security and MalCare put a firewall file in the root the same way.
for (const [file, slug] of [['aios-bootstrap.php', 'all-in-one-wp-security-and-firewall'], ['malcare-waf.php', 'malcare-security']]) {
	same(verdict('files', (d) => { d.core_files.files[file] = 'f'.repeat(32); d.plugins.push({ ...WORDFENCE, slug }); }), ['ok'], `${file} with its plugin`);
	same(verdict('files', (d) => { d.core_files.files[file] = 'f'.repeat(32); d.plugins.push(WORDFENCE); }), ['problem', 'core-extra:medium'], `${file} with another plugin only`);
}
// Without the plugin the same name is a file planted under it.
same(verdict('files', (d) => { d.core_files.files['wordfence-waf.php'] = 'f'.repeat(32); }), ['problem', 'core-extra:medium'], 'the firewall file\'s name without Wordfence');
same(verdict('files', (d) => { d.core_files.files['wordfence-waf.php'] = 'f'.repeat(32); d.plugins.push({ ...WORDFENCE, kind: 'mu' }); }), ['problem', 'core-extra:medium'], 'a must-use plugin named so does not spare it');
same(verdict('files', (d) => { d.core_files.files['wp-admin/wordfence-waf.php'] = 'f'.repeat(32); d.plugins.push(WORDFENCE); }), ['problem', 'core-extra:medium'], 'the name elsewhere than the root');
same(row('files', (d) => { for (let i = 0; i < 5; i++) d.core_files.files[`wp-includes/f${i}.php`] = 'e'.repeat(32); }).findings, [{ id: 'core-mismatch', severity: 'medium', items: ['5 / 22'] }], 'the wrong files as a whole');
same(verdict('files', (d) => { for (let i = 0; i < 4; i++) d.core_files.files[`wp-includes/f${i}.php`] = 'e'.repeat(32); }), ['problem', 'core-changed:high'], 'a fifth is not yet that');
same(verdict('files', (d) => { d.core_files.files['readme.html'] = 'x'; d.core_files.files['wp-config-sample.php'] = 'x'; }), ['ok'], 'files people delete and edit');
same(verdict('files', (d) => { d.core_files.files['wp-includes/version.php'] = 'x'; }), ['problem', 'core-changed:high'], 'the version file of an English package');
same(verdict('files', (d) => { d.wordpress.locale = 'uk'; d.core_files.files['wp-includes/version.php'] = 'x'; }), ['ok'], 'the version file of a translated package');
same(verdict('files', (d) => { d.wordpress.locale = 'uk'; d.core_files.files['wp-includes/version.php'] = 'x'; }, { locale: 'uk', sums: SUMS }), ['problem', 'core-changed:high'], 'a translated package compared with its own checksums');
same(verdict('files', (d) => { d.core_files.files['constructor'] = 'x'; d.core_files.files['toString.php'] = 'x'; }), ['problem', 'core-extra:medium'], 'names that every object has');

// --- the rest ---
same(row('uploads', (d) => { d.uploads_php.files.push({ name: '2026/x.php', empty: false }); }).findings, [{ id: 'uploads-php', severity: 'medium', items: ['2026/x.php'] }], 'PHP among the uploads');
for (const [role, expected] of [['administrator', 'critical'], ['editor', 'high'], ['shop_manager', 'high'], ['author', 'high'], ['contributor', 'medium'], ['my_role', 'medium']]) {
	same(verdict('registration', (d) => { d.settings.anyone_can_register = true; d.settings.new_user_role = role; }), ['problem', `open-registration:${expected}`], `registration as ${role}`);
}
for (const role of ['subscriber', 'customer', null]) same(verdict('registration', (d) => { d.settings.anyone_can_register = true; d.settings.new_user_role = role; }), ['ok'], `registration as ${role}`);
same(verdict('registration', (d) => { d.settings.new_user_role = 'administrator'; }), ['ok'], 'nobody can register');
same(verdict('debug', (d) => { d.settings.debug = true; }), ['problem', 'debug-display:medium'], 'errors are shown');
same(verdict('debug', (d) => { d.settings.debug = true; d.settings.debug_display = false; }), ['problem', 'debug-on:low'], 'debug without showing');
same(verdict('editor', (d) => { d.settings.file_editor_off = false; }), ['problem', 'file-editor:low'], 'file editor');
same(verdict('updates', (d) => { d.settings.updates_off = true; }), ['problem', 'updates-off:low'], 'updates off');
same(verdict('admin', (d) => { d.admins.named_admin = true; }), ['problem', 'admin-login:low'], 'admin');
same(row('unused', (d) => { d.plugins.push({ slug: 'old', version: null, kind: 'plugin', active: false }, { slug: 'x', version: '1', kind: 'dropin', active: false }); }).findings, [{ id: 'unused-plugins', severity: 'low', items: ['old'] }], 'only plugins can be unused');
const php = (version, today) => row('php', (d) => { d.server.php = version; }, OFFICIAL, today).findings.map((f) => [f.severity, f.items[0], f.ended]);
same(php('8.1.2'), [['medium', 'PHP 8.1.2', '2025-12-31']], 'PHP whose support ended');
same(php('7.2.15'), [['medium', 'PHP 7.2.15', null]], 'PHP older than the table');
same([php('8.2.1', '2026-12-31'), php('8.2.1', '2027-01-01').length], [[], 1], 'the last day of support is still support');
const base = (version, mariadb) => row('database', (d) => { d.server.database = version; d.server.mariadb = mariadb; }).findings.map((f) => [f.severity, f.items[0], f.ended]);
same(base('5.7.44', false), [['low', 'MySQL 5.7.44', '2023-10-31']], 'MySQL');
same(base('10.10.7', true), [['low', 'MariaDB 10.10.7', null]], 'a short lived MariaDB');
same([base('11.1.6', true).length, base('10.11.6', true).length], [1, 0], '11.1 is not 10.11');
same([base('8.4.1', false), base('10.11.2', true)], [[], []], 'supported databases');

// --- the same as the server ---
const VPS = join(dirname(ROOT), 'findrisk-vps');
if (!existsSync(join(VPS, 'scanner/inside.py'))) {
	console.log('  SKIPPED the comparison with the server: there is no ../findrisk-vps');
} else {
	let seed = 7;
	const random = () => { seed = (seed * 1103515245 + 12345) % 2147483648; return seed / 2147483648; };
	const pick = (...values) => values[Math.floor(random() * values.length)];
	const chance = (part) => random() < part;
	const cases = [];
	for (let i = 0; i < 400; i++) {
		const data = make((d) => {
			d.wordpress.locale = pick('en_US', 'uk');
			d.wordpress.multisite = chance(0.2);        // no verdict on registration and unused plugins
			d.server = { php: `${pick(5, 7, 8)}.${pick(0, 1, 2, 3, 4, 5)}.${pick(0, 9)}`, mariadb: chance(0.5),
				database: pick(null, '5.5.1', '5.6.2', '5.7.44', '8.0.46', '8.1.0', '8.3.0', '8.4.2', '9.1.0', '9.6.0', '9.7.4', '10.0.1', '10.4.1', '10.6.28', '10.9.1', '10.11.2', '11.2.1', '11.4.1', '11.8.1', '12.1.1', '12.3.1') };
			Object.assign(d.settings, { debug: chance(0.5), debug_display: chance(0.5), file_editor_off: chance(0.5), updates_off: chance(0.5),
				anyone_can_register: chance(0.5), new_user_role: pick('subscriber', 'customer', 'editor', 'author', 'contributor', 'administrator', 'shop_manager', null) });
			d.admins.named_admin = chance(0.5);
			d.plugins.push({ slug: 'one', name: 'One', version: pick('1.0', null), kind: pick('plugin', 'mu', 'dropin'), active: chance(0.5) });
			for (const name of Object.keys(d.core_files.files)) {
				if (chance(pick(0, 0, 0.1, 0.4))) d.core_files.files[name] = pick(null, 'f'.repeat(32));
			}
			for (const name of ['wp-admin/extra.php', 'shell.PHTML', 'wp-includes/note.txt', 'x.phps', 'wordfence-waf.php', 'aios-bootstrap.php', 'malcare-waf.php']) if (chance(0.2)) d.core_files.files[name] = 'f'.repeat(32);
			if (chance(0.5)) d.plugins.push({ slug: 'wordfence', name: 'Wordfence', version: '8.0', kind: pick('plugin', 'mu'), active: chance(0.5) });
			if (chance(0.3)) d.plugins.push({ slug: pick('all-in-one-wp-security-and-firewall', 'malcare-security'), name: 'Firewall', version: '5.0', kind: pick('plugin', 'mu'), active: chance(0.5) });
			for (const name of ['2026/a.php', 'b.phar']) if (chance(0.3)) d.uploads_php.files.push({ name, empty: chance(0.3) });
		});
		cases.push({ data, official: pick({ locale: 'en_US', sums: SUMS }, { locale: data.wordpress.locale, sums: SUMS }, null), today: pick('2026-12-02', '2025-12-31', '2026-01-01', '2028-03-01', '2033-01-01') });
	}
	const python = `
import json, sys
from datetime import date
from scanner import inside as m
out = []
for c in json.load(sys.stdin):
    data = m.read("wp.example", c["data"])
    official = c["official"]
    real = m.checksums
    m.checksums = lambda version, locale, ask: (official["locale"], official["sums"]) if official else None
    files = m.core_files(data, None)
    m.checksums = real
    out.append([[f.check_id, f.severity, f.evidence] for f in m.findings(data, files, "https://wp.example", date.fromisoformat(c["today"]))])
days = lambda t: {k: v.isoformat() for k, v in t.items()}
json.dump({"cases": out, "tables": {k: days(getattr(m, k)) for k in ("PHP_END", "MYSQL_END", "MARIADB_END")}}, sys.stdout)
`;
	const ran = spawnSync('python', ['-c', python], { cwd: VPS, input: JSON.stringify(cases), encoding: 'utf8', maxBuffer: 1 << 28, env: { ...process.env, PYTHONIOENCODING: 'utf-8' } });
	if (ran.status !== 0) {
		failed++;
		console.log('  FAILED the server\'s rules did not run\n' + ran.stderr.slice(-1500));
	} else {
		const server = JSON.parse(ran.stdout);
		same(tables, server.tables, 'the days support ends are the same as on the server');
		const sorted = (list) => list.map((one) => JSON.stringify(one)).sort();
		const seen = new Set();
		cases.forEach(({ data, official, today }, i) => {
			const ours = judge(data, official, today).flatMap((r) => r.findings).map((f) => {
				seen.add(f.id);
				const items = f.id === 'core-mismatch' ? [`${f.items[0].replace(' / ', ' of ')} files differ`]
					: f.id === 'open-registration' ? [`role: ${f.items[0]}`]
					: f.items.map((item) => item + (f.ended ? `, support ended ${f.ended}` : ''));
				return [`inside-${f.id}`, f.severity, items];
			});
			same(sorted(ours), sorted(server.cases[i]), `case ${i}: the same verdict as the server (${today})`);
		});
		same(seen.size, 13, 'all thirteen problems were met');
		console.log(`  ${cases.length} cases, the same as the server`);
	}
}

console.log(failed ? `checks: ${failed} failed` : 'checks: ok');
process.exit(failed ? 1 : 0);
