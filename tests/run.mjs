// The promises of the plugin, held on two living WordPress (docker-compose.test.yml).
//   node tests/run.mjs            start the stands, test, stop and wipe them
//   node tests/run.mjs --reuse    test the stands --keep left running
//   node tests/run.mjs --keep     leave the stands running (admin / admin-pass, http://127.0.0.1:8091 and :8092)
// Needs Docker and the internet (the stands ask WordPress.org for the official checksums once).
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(dirname(fileURLToPath(import.meta.url)));
const REUSE = process.argv.includes('--reuse');
const KEEP = REUSE || process.argv.includes('--keep');
const STANDS = [
	{ name: 'old', url: 'http://127.0.0.1:8091', db: 'wp_old', version: '5.0.3' },
	{ name: 'new', url: 'http://127.0.0.1:8092', db: 'wp_new', version: null },
];

let failed = 0;
const check = (ok, name, detail = '') => {
	if (!ok) {
		failed++;
		console.log(`  FAILED ${name} ${detail}`);
	}
};
const docker = (...args) => execFileSync('docker', ['compose', '-f', 'docker-compose.test.yml', ...args], {
	cwd: ROOT, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'], env: { ...process.env, MSYS_NO_PATHCONV: '1' }, maxBuffer: 1 << 28,
});
const sh = (service, command, user = 'root') => docker('exec', '-T', '-u', user, service, 'sh', '-c', command);
const sql = (query) => docker('exec', '-T', 'db', 'mysql', '-uroot', '-proot', '-N', '-e', query);
const sleep = (ms) => new Promise((done) => setTimeout(done, ms));

async function until(what, test) {
	for (let i = 0; i < 60; i++) {
		try {
			if (await test()) return;
		} catch { /* not yet */ }
		await sleep(2000);
	}
	throw new Error(`gave up waiting: ${what}`);
}

/** A browser without a browser: keeps the cookies. */
class Visitor {
	constructor(base) { this.base = base; this.cookies = new Map(); }

	async go(path, options = {}) {
		const answer = await fetch(this.base + path, {
			redirect: 'manual', ...options,
			headers: { Cookie: [...this.cookies].map(([k, v]) => `${k}=${v}`).join('; '), ...(options.headers ?? {}) },
		});
		for (const line of answer.headers.getSetCookie()) {
			const [pair] = line.split(';');
			this.cookies.set(pair.slice(0, pair.indexOf('=')), pair.slice(pair.indexOf('=') + 1));
		}
		return { status: answer.status, text: await answer.text() };
	}

	async signIn(login, password) {
		await this.go('/wp-login.php');
		const answer = await this.go('/wp-login.php', { method: 'POST', body: new URLSearchParams({ log: login, pwd: password, 'wp-submit': 'x', testcookie: '1' }) });
		if (answer.status !== 302) throw new Error(`could not sign in as ${login}: ${answer.status}`);
		return this;
	}

	// seen + after: where the previous portion stopped (Idvworks_Site_Risk_Check_Files: by the name, not a count).
	part(nonce, part, seen = 0, query = '', after = '', found = 0) {
		return this.go('/wp-admin/admin-ajax.php' + query, { method: 'POST', body: new URLSearchParams({
			action: 'idvworks_site_risk_check', nonce, part, seen: String(seen), after, found: String(found) }) });
	}
}

function setUp({ name, url }) {
	const cli = `${name}-cli`;
	const wp = (command) => sh(cli, `cd /var/www/html && wp ${command}`, '33:33');
	for (const flag of ['AUTOMATIC_UPDATER_DISABLED', 'DISABLE_WP_CRON']) wp(`config set ${flag} true --raw --type=constant`);
	wp(`core install --url=${url} --title=Stand --admin_user=admin --admin_password=admin-pass --admin_email=admin@example.test --skip-email`);
	for (const [login, role] of [['dmytro', 'administrator'], ['olenka', 'editor'], ['reader', 'subscriber']]) {
		wp(`user create ${login} ${login}@example.test --role=${role} --user_pass=${login}-pass`);
	}
	wp('plugin activate idvworks-site-risk-check');
	// What a portion must find, and what it must not touch.
	sh(name, `cd /var/www/html
		echo '<?php echo 1;' > wp-includes/extra.php
		echo '// changed' >> wp-admin/about.php
		echo '<?php echo 2;' > root-extra.php
		mkdir -p wp-content/uploads/2026/01 wp-content/mu-plugins /outside
		echo '<?php echo 3;' > wp-content/uploads/2026/01/x.php
		echo '<?php // Silence is golden.' > wp-content/uploads/index.php
		echo '<?php echo 4;' > /outside/secret.php
		ln -s /outside wp-includes/linked
		printf '<?php\\n/* Plugin Name: Always on\\nVersion: 3.2 */\\n$GLOBALS["wp_version"] = "9.9.9";
add_action("wp_ajax_stand_nonce", function () { die(wp_create_nonce("idvworks-site-risk-check")); });' > wp-content/mu-plugins/hide.php
		chown -R 33:33 wp-content/uploads wp-content/mu-plugins`);
}

async function everything(admin, nonce) {
	const parts = { site: JSON.parse((await admin.part(nonce, 'site')).text).data, core: {}, uploads: [] };
	for (const part of ['core', 'uploads']) {
		for (let seen = 0, after = ''; after !== null;) {
			const found = parts.uploads.filter((file) => !file.empty).length;
			const { data } = JSON.parse((await admin.part(nonce, part, seen, '', after, found)).text);
			if (part === 'core') Object.assign(parts.core, data.files);
			else parts.uploads.push(...data.found);
			[seen, after] = [data.seen, data.next];
		}
	}
	return parts;
}

const tree = (name) => createHash('md5').update(sh(name,
	'cd /var/www/html && find . -type f -printf "%p %s %T@\\n" | sort && find . -type d | sort')).digest('hex');

async function test(stand) {
	const { name, url, db } = stand;
	console.log(`${name}: ${sh(name, 'php -r "echo PHP_VERSION;"')}`);
	// As the web server's user, as the plugin runs: root opens a folder whatever its rights (a folder
	// that cannot be opened must cut the walk, and as root the test could not make one).
	console.log('  ' + sh(name, 'php /tests/unit.php /var/www/html/wp-content/plugins/idvworks-site-risk-check', 'www-data').trim());

	const admin = await new Visitor(url).signIn('admin', 'admin-pass');
	const page = await admin.go('/wp-admin/tools.php?page=idvworks-site-risk-check');
	const nonce = page.text.match(/idvworksSiteRiskCheck = {.*?"nonce":"([0-9a-f]+)"/)?.[1];     // WordPress has nonces of its own on the page
	check(page.status === 200 && nonce, 'the page opens for an administrator', String(page.status));
	check(!/(Warning|Notice|Deprecated|Fatal error)<\/b>/.test(page.text), 'no PHP complaints on the page');

	// --- who may ask ---
	const visitor = new Visitor(url);
	check((await visitor.part(nonce, 'site')).text === '0', 'a visitor gets nothing');
	for (const login of ['olenka', 'reader']) {
		const other = await new Visitor(url).signIn(login, `${login}-pass`);
		// A nonce of their own, valid: it must be the rights that stop them, not a stranger's nonce.
		const own = (await other.go('/wp-admin/admin-ajax.php?action=stand_nonce')).text;
		check(/^[0-9a-f]{10}$/.test(own), `${login} has a nonce`, own);
		const answer = await other.part(own, 'site');
		check(answer.status === 403 && !answer.text.includes('plugins'), `${login} is refused`, `${answer.status}`);
		const tools = await other.go('/wp-admin/tools.php?page=idvworks-site-risk-check');
		check(tools.status === 403 && !tools.text.includes('data-idvworks-site-risk-check'), `${login} does not see the page`, `${tools.status}`);
	}
	for (const bad of ['', '0123456789', nonce + '0']) {
		check((await admin.part(bad, 'site')).status === 403, `a wrong nonce "${bad}" is refused`);
	}
	check((await admin.part(nonce, 'options')).status === 400, 'an unknown part is refused');
	check((await admin.part(nonce, '../../wp-config')).status === 400, 'a path as a part is refused');
	const home = await visitor.go('/');
	check(home.status === 200 && !/findrisk|idvworks/i.test(home.text), 'nothing of ours on the page of a visitor');
	for (const file of ['idvworks-site-risk-check.php', 'includes/class-idvworks-site-risk-check-page.php', 'includes/class-idvworks-site-risk-check-collector.php',
		'includes/class-idvworks-site-risk-check-files.php', 'includes/class-idvworks-site-risk-check-texts.php', 'includes/class-idvworks-site-risk-check-mask.php']) {
		const direct = await visitor.go(`/wp-content/plugins/idvworks-site-risk-check/${file}`);
		check(direct.text === '' && direct.status === 200, `${file} opened directly says nothing`, `${direct.status} ${direct.text.slice(0, 80)}`);
	}

	// --- it writes nothing ---
	const before = tree(name);
	sql('SET GLOBAL general_log = 0; TRUNCATE mysql.general_log; SET GLOBAL general_log = 1;');
	const got = await everything(admin, nonce);
	sql('SET GLOBAL general_log = 0;');
	const queries = sql(`SELECT REPLACE(CONVERT(argument USING utf8), '\\n', ' ') FROM mysql.general_log WHERE command_type = 'Query'`).split('\n');
	check(queries.length > 10, 'the log of the database was on', String(queries.length));
	const writes = queries.filter((q) => /^\s*(insert|update|delete|replace|create|alter|drop|truncate)\b/i.test(q));
	check(writes.length === 0, 'nothing is written to the database', JSON.stringify(writes.slice(0, 5)));
	check(tree(name) === before, 'not one file or folder is created or changed');
	// The same measure must be able to see a write, or the two checks above prove nothing.
	sql(`TRUNCATE mysql.general_log; SET GLOBAL general_log = 1; UPDATE ${db}.wp_options SET option_value = option_value WHERE option_name = 'blogname'; SET GLOBAL general_log = 0;`);
	check(sql(`SELECT CONVERT(argument USING utf8) FROM mysql.general_log`).includes(`UPDATE ${db}`), 'control: the log sees a write');
	sh(name, 'touch /var/www/html/wp-content/uploads/control && rm /var/www/html/wp-content/uploads/control; touch /var/www/html/index.php');
	check(tree(name) !== before, 'control: a touched file is seen');

	// --- what it reads ---
	const { site, core, uploads } = got;
	const real = sh(name, 'grep "^\\$wp_version" /var/www/html/wp-includes/version.php').match(/'([^']+)'/)[1];
	check(site.wordpress.version === real && (stand.version ?? real) === real, 'the real version, not the one a plugin pretends', site.wordpress.version);
	check(site.server.php === sh(name, 'php -r "echo PHP_VERSION;"').trim() && site.server.mariadb === true && /^10\.6\./.test(site.server.database), 'server', JSON.stringify(site.server));
	check(site.address.startsWith(url), 'address', site.address);
	const plugins = Object.fromEntries(site.plugins.map((p) => [p.slug, p]));
	check(plugins.akismet?.active === false && /^\d/.test(plugins.akismet.version), 'a switched off plugin is listed', JSON.stringify(plugins.akismet));
	check(plugins['idvworks-site-risk-check']?.active === true, 'an active plugin is listed');
	check(plugins.hide?.kind === 'mu' && plugins.hide.version === '3.2', 'a must-use plugin is listed', JSON.stringify(plugins.hide));
	const listed = sh(`${name}-cli`, 'cd /var/www/html && wp theme list --field=name', '33:33').trim().split(/\s+/).sort();
	check(JSON.stringify(site.themes.map((t) => t.slug).sort()) === JSON.stringify(listed), 'all the themes', JSON.stringify(site.themes.map((t) => t.slug)));
	check(site.themes.filter((t) => t.active).length === 1 && site.themes.every((t) => /^\d/.test(t.version)), 'one theme is active, all have versions');
	check(site.admins.count === 2 && site.admins.named_admin === true, 'administrators', JSON.stringify(site.admins));
	check(JSON.stringify(site.admins.list.map((a) => a.login).sort()) === '["a***n","d***o"]', 'masked logins', JSON.stringify(site.admins.list));
	check(site.admins.list.every((a) => /^\d{4}-\d\d-\d\d$/.test(a.created)), 'creation days');
	check(site.settings.debug === false && site.settings.updates_off === true && site.settings.file_editor_off === false
		&& site.settings.anyone_can_register === false && site.settings.new_user_role === 'subscriber', 'settings', JSON.stringify(site.settings));

	// Updates off, asked in WordPress' own order: another plugin's "on" does not hide what still stops them.
	const updates = [
		['automatic_updater_disabled', '__return_false', [], false],
		['automatic_updater_disabled', '__return_false', ['allow_minor_auto_core_updates'], true],
		['automatic_updater_disabled', '__return_false', ['file_mod_allowed'], true],
	];
	for (const [on, value, offs, expected] of updates) {
		const lines = [`add_filter("${on}", "${value}", 99);`, ...offs.map((f) => `add_filter("${f}", "__return_false", 99);`)];
		sh(name, `printf '<?php\\n${lines.join('\\n')}\\n' > /var/www/html/wp-content/mu-plugins/updates.php && chown 33:33 /var/www/html/wp-content/mu-plugins/updates.php`);
		const said = JSON.parse((await admin.part(nonce, 'site')).text).data.settings.updates_off;
		check(said === expected, `updates off with ${[on, ...offs].join(' + ')}`, String(said));
	}
	sh(name, 'rm -f /var/www/html/wp-content/mu-plugins/updates.php');

	// --- FORMAT.md describes it ---
	const described = JSON.parse(readFileSync(join(ROOT, 'FORMAT.md'), 'utf8').match(/```json\n([\s\S]+?)```/)[1]);
	const names = (value) => (Array.isArray(value) ? names(value[0]) : value && typeof value === 'object' ? Object.fromEntries(Object.keys(value).sort().map((k) => [k, names(value[k])])) : 0);
	const { core_files: coreFiles, uploads_php: uploadsPhp, ...rest } = described;
	check(JSON.stringify(names(rest)) === JSON.stringify(names(site)), 'FORMAT.md has the same fields', `${JSON.stringify(names(rest))} | ${JSON.stringify(names(site))}`);
	check(JSON.stringify(names(uploadsPhp.files)) === JSON.stringify(names(uploads)) && typeof Object.values(coreFiles.files)[0] === 'string', 'and the same files');

	// --- what must never leave the website ---
	const secrets = ['admin-pass', 'dmytro', 'olenka', 'reader', '@example.test', 'DB_PASSWORD',
		...sh(name, 'grep -E "define\\(.*_(KEY|SALT)" /var/www/html/wp-config.php').match(/'[^']{40,}'/g)?.map((s) => s.slice(1, -1)) ?? []];
	const all = JSON.stringify({ ...got, core: {} });
	for (const secret of secrets) check(!all.includes(secret), `"${secret.slice(0, 20)}" is not in the data`);
	check(!('wp-config.php' in core) && !Object.keys(core).some((f) => f.includes('linked') || f.startsWith('wp-content')), 'no wp-config.php, no links, no content');

	// --- the files against WordPress.org ---
	const { checksums } = await (await fetch(`https://api.wordpress.org/core/checksums/1.0/?version=${real}&locale=en_US`)).json();
	// The Docker image itself edits the first of these and adds the second.
	delete core['wp-config-sample.php'];
	delete core['wp-config-docker.php'];
	const own = Object.keys(checksums).filter((f) => f !== 'wp-config-sample.php').filter((f) => !f.startsWith('wp-content/') && (f.includes('/') || f.endsWith('.php')));
	const changed = own.filter((f) => f in core && core[f] !== checksums[f]);
	const extra = Object.keys(core).filter((f) => !(f in checksums));
	const missing = own.filter((f) => !(f in core));
	check(own.length > 1400, 'WordPress.org gave its checksums', String(own.length));
	check(JSON.stringify(changed) === '["wp-admin/about.php"]', 'the changed file is found, and only it', JSON.stringify(changed.slice(0, 5)));
	check(JSON.stringify(extra.sort()) === '["root-extra.php","wp-includes/extra.php"]', 'the extra files are found, and only they', JSON.stringify(extra.slice(0, 9)));
	check(missing.length === 0, 'no file of WordPress is missed', JSON.stringify(missing.slice(0, 5)));
	check(JSON.stringify(uploads.sort((a, b) => a.name < b.name ? -1 : 1)) === JSON.stringify([
		{ name: '2026/01/x.php', empty: false }, { name: 'index.php', empty: true }]), 'PHP files among the uploads', JSON.stringify(uploads));
	console.log(`  ${Object.keys(core).length} files, ${Math.round(JSON.stringify(got).length / 1024)} KB, WordPress ${real}`);

	// --- it leaves nothing ---
	const options = () => sql(`SELECT option_name FROM ${db}.wp_options WHERE option_name LIKE '%findrisk%' OR option_name LIKE '%idvworks%'; SELECT meta_key FROM ${db}.wp_usermeta WHERE meta_key LIKE '%findrisk%' OR meta_key LIKE '%idvworks%'; SHOW TABLES FROM ${db} LIKE '%findrisk%'; SHOW TABLES FROM ${db} LIKE '%idvworks%';`).trim();
	check(options() === '', 'no option, user setting or table of ours', options());
	check(!/findrisk|idvworks/.test(sql(`SELECT option_value FROM ${db}.wp_options WHERE option_name = 'cron'`)), 'no scheduled task of ours');
}

/** What the source itself must not contain, whatever the stands say. */
function source() {
	const files = [];
	const walk = (dir) => readdirSync(dir).forEach((name) => (statSync(join(dir, name)).isDirectory() ? walk(join(dir, name)) : files.push(join(dir, name))));
	walk(join(ROOT, 'idvworks-site-risk-check'));
	const forbidden = /\b(wp_remote_\w+|wp_safe_remote_\w+|curl_\w+|fsockopen|stream_socket_client|fopen|file_put_contents|fwrite|unlink|rename|copy|mkdir|chmod|touch|exec|shell_exec|system|passthru|proc_open|eval|unserialize|base64_decode|update_option|add_option|delete_option|update_site_option|set_transient|set_site_transient|update_user_meta|wp_schedule_event|wp_schedule_single_event|wp_insert_\w+|wp_update_\w+|wp_delete_\w+|wp_get_themes|wp_upload_dir|register_rest_route|wp_ajax_nopriv_\w+|register_activation_hook)\s*[(']/;
	for (const file of files.filter((f) => !f.endsWith('.mo'))) {
		const text = readFileSync(file, 'utf8');
		check(!text.includes('\r'), `${file}: Unix line ends`);
		check(!text.includes('—'), `${file}: no long dash`);
		if (file.endsWith('.php')) {
			const code = text.replace(/\/\*[\s\S]*?\*\//g, '').replace(/^\s*\/\/.*$/gm, '');       // the comments name what is avoided
			check(!forbidden.test(code), `${file}: nothing forbidden`, code.match(forbidden)?.[0] ?? '');
		}
		if (file.endsWith('.js')) check(!/https?:\/\//.test(text.replace(/\/\*[\s\S]*?\*\//g, '')), `${file}: no address of its own`);
		if (file.endsWith('.js')) check(!/innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(|localStorage|sessionStorage|document\.cookie/.test(text), `${file}: text only`);
		// WordPress serves scripts and styles without a charset: on a website in an old encoding the browser reads them
		// in it, and a Cyrillic letter in a regular expression stopped the whole page (a past bug). Escapes only.
		if (file.endsWith('.js') || file.endsWith('.css')) check(/^[\x00-\x7f]*$/.test(text), `${file}: ASCII only`);
	}
	// The addresses the plugin knows: all in PHP, none called by it.
	const addresses = [...new Set(files.filter((f) => f.endsWith('.php')).flatMap((f) => readFileSync(f, 'utf8').replace(/\/\*[\s\S]*?\*\//g, '').match(/https?:\/\/[^'" )]+/g) ?? []))].sort();
	check(JSON.stringify(addresses) === JSON.stringify(['https://api.wordpress.org/core/checksums/1.0/', 'https://findrisk.com.ua/', 'https://findrisk.com.ua/api/inside', 'https://findrisk.com.ua/cabinet']), 'no other address', addresses.join(' '));
	try {
		execFileSync('python', ['lang.py', '--check'], { cwd: ROOT, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] });
	} catch (error) {
		check(false, 'the translations', error.stdout + error.stderr);
	}
	// What WordPress.org asks of the readme.
	const readme = readFileSync(join(ROOT, 'idvworks-site-risk-check/readme.txt'), 'utf8');
	const head = readme.slice(0, readme.indexOf('== Description'));
	const short = head.trim().split('\n').pop();
	check(short.length > 40 && short.length <= 150, 'the short description is at most 150 characters', String(short.length));
	check(head.match(/^Tags: (.+)$/m)[1].split(',').length <= 5, 'at most five tags');
	for (const field of ['Contributors', 'Requires at least', 'Tested up to', 'Requires PHP', 'Stable tag', 'License']) {
		check(new RegExp(`^${field}: \\S`, 'm').test(head), `the readme names: ${field}`);
	}
	const header = readFileSync(join(ROOT, 'idvworks-site-risk-check/idvworks-site-risk-check.php'), 'utf8');
	for (const field of ['Requires at least', 'Requires PHP', 'License', 'License URI']) {
		const [a, b] = [head.match(new RegExp(`^${field}: (.+)$`, 'm'))[1], header.match(new RegExp(`^ \\* ${field}: +(.+)$`, 'm'))[1]];
		check(a === b, `"${field}" is the same in the readme and in the plugin`, `${a} | ${b}`);
	}
	check(/^ \* Text Domain: +idvworks-site-risk-check$/m.test(header) && /^ \* Domain Path: +\/languages$/m.test(header), 'where the translations are');
	// Every host the plugin knows is told about.
	const services = readme.slice(readme.indexOf('== External services'), readme.indexOf('== Installation'));
	for (const address of addresses) check(services.includes(new URL(address).host), `the readme tells about ${address}`);
	for (const link of ['https://wordpress.org/about/privacy/', 'https://findrisk.com.ua/en/terms']) check(services.includes(link), `the readme links to ${link}`);
	const versions = [
		readFileSync(join(ROOT, 'idvworks-site-risk-check/idvworks-site-risk-check.php'), 'utf8').match(/Version:\s+(\S+)/)[1],
		readFileSync(join(ROOT, 'idvworks-site-risk-check/idvworks-site-risk-check.php'), 'utf8').match(/IDVWORKS_SITE_RISK_CHECK_VERSION', '([^']+)'/)[1],
		readFileSync(join(ROOT, 'idvworks-site-risk-check/readme.txt'), 'utf8').match(/Stable tag:\s+(\S+)/)[1],
	];
	check(new Set(versions).size === 1, 'one version everywhere', versions.join(' '));
}

try {
	source();
	if (!REUSE) {
		console.log('starting the stands...');
		docker('up', '-d');
	}
	for (const stand of REUSE ? [] : STANDS) {
		await until(`${stand.name} files and database`, () => {
			sh(`${stand.name}-cli`, 'cd /var/www/html && test -f wp-config.php && wp db query "SELECT 1"', '33:33');
			return true;
		});
		setUp(stand);
	}
	for (const stand of STANDS) await test(stand);
} catch (error) {
	failed++;
	console.log('FAILED', error.message, error.stderr?.toString().slice(0, 1500) ?? '');
} finally {
	if (!KEEP) docker('down', '-v');
}
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
