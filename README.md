# IDV-Works Site Risk Check

A WordPress plugin that looks at a website from the inside and shows what is worth fixing: changed WordPress files,
extra PHP files, PHP files in the uploads folder, risky settings, a PHP or database version without security fixes.
It only reads: no settings, tables, files or scheduled tasks are written.

- Plugin page: https://findrisk.com.ua/en/plugin
- What the plugin checks, what it sends and when: [idvworks-site-risk-check/readme.txt](idvworks-site-risk-check/readme.txt)
- The data it collects, format 1: [FORMAT.md](FORMAT.md)

## What is here

| Path | What it is |
|---|---|
| `idvworks-site-risk-check/` | the plugin itself, exactly what goes into the archive |
| `build.py` | builds `idvworks-site-risk-check.zip` and prints its sha256 |
| `lang.py` | checks the Ukrainian translation against the code and makes its `.mo` file |
| `tests/` | the tests: rules, PHP units on two WordPress versions, the page in a real browser, Plugin Check |
| `docker-compose.test.yml` | two local WordPress stands for the tests (an old and a current one) |
| `wporg-assets/` | the banner, icon and screenshots of the WordPress.org page (`src/` - what they are drawn from) |

## Check the archive you downloaded

The archive is built the same way every time: no file times, no compression, names in order, Unix line endings. The
same code gives the same bytes, so you can rebuild it and compare the checksum with the one on the plugin page:

```
python build.py
```

It writes `dist/idvworks-site-risk-check.zip` and prints its version and sha256.

## Tests

Needs Node.js 22+, Python 3 and Docker (PHP runs inside the stands); `tests/browser.mjs` also needs Google Chrome. The stands listen on 127.0.0.1 only: the old WordPress there is vulnerable on
purpose.

```
node tests/checks.mjs        # the rules that turn the data into problems
node tests/run.mjs           # starts the stands, installs the plugin, runs tests/unit.php on both
node tests/run.mjs --keep    # the same, the stands left running for the next two
node tests/browser.mjs       # the plugin page in a real Chrome
node tests/plugin-check.mjs  # WordPress Plugin Check
docker compose -f docker-compose.test.yml down -v
```

## Licence

GPL-2.0-or-later, see [LICENSE](LICENSE).
