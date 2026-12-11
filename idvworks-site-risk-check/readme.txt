=== IDV-Works Site Risk Check ===
Contributors: idvworks
Tags: security, security audit, file integrity, checksums, site health
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 0.3.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Looks at your WordPress from the inside and shows what is worth fixing: changed files, old PHP, risky settings. Only reads.

== Description ==

IDV-Works Site Risk Check looks at your website when you press the button and shows the problems it found, the most urgent first. Every problem comes with one line on what to do. No account is needed.

= What it checks =

* files of WordPress itself that were changed;
* extra PHP files among the files of WordPress;
* files of WordPress that do not match its version;
* PHP files in the uploads folder;
* open registration that gives new users too many rights;
* WordPress set to show its errors to visitors;
* debug mode left on;
* the file editor in the dashboard;
* automatic updates switched off;
* an administrator called "admin";
* switched off plugins that still lie on the website;
* a PHP version that no longer gets security fixes;
* a database version that no longer gets security fixes.

What could not be checked is called "not checked", never "all right".

= What it does not do =

* It does not change, delete or write anything: no settings, no tables, no files, no scheduled tasks.
* It does not read passwords, keys or the wp-config.php file.
* It does not read posts, orders, messages or customers' data.
* It does not run on the pages your visitors see.
* It does not start by itself and opens no public address. Only an administrator can use it; on a network of websites, only a network administrator.
* It shows no notices and no advertising in the rest of the dashboard.

This is only a look from the inside. "No problems found" does not mean that the website is safe.

= A FindRisk report, if you want one =

The plugin does not know the published vulnerabilities of plugins and themes and does not see your website from outside. FindRisk, a separate service, does that: the first check of every website is free, the report with all the details is paid. If you have a report there, free or paid, you can send it the collected data with a code from your account. Everything listed above works without the service.

The data is plain JSON. You can save it as a file and read it yourself.

== External services ==

The PHP of the plugin makes no network requests. The browser of the administrator contacts two services, each only after a button is pressed.

= WordPress.org =

To compare the files of WordPress with the official ones, the browser asks WordPress.org for their checksums.

* Address: https://api.wordpress.org/core/checksums/1.0/
* When: each time you press "Check".
* What is sent: the version and the language of your WordPress, without cookies. Like any request a browser makes to another website, it also shows WordPress.org the address of your website (the Origin header) and the IP address you visit from.
* Privacy policy: https://wordpress.org/about/privacy/

= FindRisk =

FindRisk (findrisk.com.ua) adds the data to the report you ordered there.

* Address: https://findrisk.com.ua/api/inside
* When: only if you enter a code from your FindRisk account and press "Send". Without a code nothing is sent.
* What is sent: the code and exactly the data shown on the page under "Show all the data". That is the address of your website, the versions of WordPress, PHP and the database, the list of plugins (must-use ones too) and themes with versions, names and checksums of the PHP files in the root of the website (except wp-config.php) and of all the files in wp-admin and wp-includes, names of PHP files in the uploads folder, a few settings, how many administrators there are, when they were created and their logins in a hidden form ("dmytro" becomes "d***o"). FindRisk also records the time of sending and the IP address you visit from.
* How long it is kept: the data is deleted after 30 days. The conclusions stay in your report. The record of sending is kept for at least three years.
* Service: https://findrisk.com.ua/en
* Terms of service: https://findrisk.com.ua/en/terms
* Privacy policy: https://findrisk.com.ua/en/privacy

== Installation ==

1. Install the plugin and activate it.
2. Open Tools, Site Risk Check.
3. Press "Check" and keep the page open until it is done.

== Frequently Asked Questions ==

= Do I need an account? =

No. An account at FindRisk is needed only to send the data for a report.

= Will it slow my website down? =

It works only while you are checking, and reads files in portions of a few seconds.

= It says that a WordPress file was changed. Was the website hacked? =

Not always: developers and some hostings change these files too. Ask your developer who changed the file and why. If nobody knows, reinstall the same version of WordPress.

= It says "not checked" about the WordPress files. Why? =

WordPress.org did not answer your browser, or some files could not be read. Try again later.

= Can I delete the plugin afterwards? =

Yes. Nothing stays on the website.

== Screenshots ==

1. The page of the plugin under Tools: what was found, the most urgent first, each with one line on what to do.
2. What was collected: exactly the data that would be sent, shown in full before anything leaves the website.
3. Sending the data to a FindRisk report with a one-time code. Without a code nothing is sent.

== Changelog ==

= 0.3.1 =
* Automatic updates are judged the way WordPress itself decides them: file changes not allowed, a filter of another plugin, or minor releases switched off are all noticed.
* A copy of wp-config.php with any PHP extension (.phps, .phtml and others) is named, never read.

= 0.3.0 =
* New name: IDV-Works Site Risk Check.

= 0.2.7 =
* The WordPress version is read from the text of wp-includes/version.php, the file is no longer included.

= 0.2.6 =
* A folder that cannot be opened, anywhere in the walk, is shown as not checked, never as all right.
* The firewall files of All In One WP Security and MalCare in the root are passed over while their plugin is installed.
* Automatic updates switched off with WP_AUTO_UPDATE_CORE or a filter are noticed.
* A copy of wp-config.php in the root is named, never read.
* On a network of websites, registration, switched off plugins and the "admin" login are shown as not checked.

= 0.2.5 =
* An uploads, wp-admin or wp-includes folder that is a link (a deploy tool's shared folder) is checked; one that cannot be read is shown as not checked, never as all right.
* Wordfence's firewall file is passed over only while Wordfence is installed.
* The page works on a website in an old encoding too.

= 0.2.4 =
* A big media library is read much faster: every portion goes on from where the previous one stopped.
* A PHP file with code in the uploads folder is never hidden behind many empty ones.
* Wordfence's firewall file is not listed as a file WordPress does not have.
* A code with Cyrillic letters that look like Latin ones is understood.

= 0.2.3 =
* The item in the Tools menu has the name of the plugin.

= 0.2.2 =
* The data can be sent for a free FindRisk report too.

= 0.2.1 =
* Links to FindRisk at the top of the page and next to the code.

= 0.2.0 =
* Shows by itself what is worth fixing.
* Compares the files of WordPress with the official ones in the browser.
* Can be translated. Ukrainian comes with the plugin.

= 0.1.0 =
* Collects the data and sends it with a code.
