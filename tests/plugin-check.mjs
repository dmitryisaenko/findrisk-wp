// What WordPress.org checks by machine before it accepts a plugin, on the newest stand left by: node tests/run.mjs --keep
//   node tests/plugin-check.mjs
// Installs the plugin "Plugin Check" on the stand, and removes it after. Any message is a failure.
import { execFileSync } from 'node:child_process';
import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const wp = (command) => execFileSync('docker', ['compose', '-f', 'docker-compose.test.yml', 'exec', '-T', '-u', '33:33', 'new-cli', 'sh', '-c', `cd /var/www/html && ${command}`], {
	cwd: dirname(dirname(fileURLToPath(import.meta.url))), encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'],
	env: { ...process.env, MSYS_NO_PATHCONV: '1' }, maxBuffer: 1 << 26,
});

let failed = true;
try {
	console.log(wp('wp plugin install plugin-check --activate').trim().split('\n').pop());
	console.log('Plugin Check', wp('wp plugin get plugin-check --field=version').trim());
	const found = wp('wp plugin check idvworks-site-risk-check --format=csv --fields=file,line,type,code,message || true').trim();
	// An answer that is neither a list nor the words of success means that nothing was checked.
	const clean = /no errors found/i.test(found);
	failed = !clean;
	console.log(clean ? 'nothing found' : found);
} catch (error) {
	console.log('FAILED', error.message, error.stdout ?? '', error.stderr ?? '');
} finally {
	wp('wp plugin deactivate plugin-check || true; wp plugin delete plugin-check || true');
}
process.exit(failed ? 1 : 0);
