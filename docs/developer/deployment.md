# Deployment to shared hosting

For hosting with SSH access, Apache 2.4 and a web root that cannot be changed. Never put passwords or keys into the repository.

In the commands below, replace `~/WEBROOT` with the web root of the (sub)domain and `https://example.com` with its address.

## 1. See what the hosting offers

These commands only read:

```
php -v
php -m | grep -iE '^(ctype|dom|iconv|json|mbstring|pdo_mysql|tokenizer|xml)$'
composer --version
git --version
ls -d /usr/bin/php* /usr/local/bin/php* /opt/*/bin/php* 2>/dev/null
```

- The PHP version on the command line can differ from the one that serves the site. Both must be 8.4. If `php` is older, use the full path of the 8.4 one in every command, such as `/usr/bin/php8.4 bin/campanella …`. The same goes for Composer. On cPanel: `/opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/composer …`.
- `pdo_mysql`, `dom` and `iconv` must be in the list.
- If Composer is missing, install it in your home folder, outside the web root, as described at <https://getcomposer.org/download/>.

## 2. Prepare the site

In the control panel of the hosting:

1. Create the subdomain, with PHP 8.4 and a web root of its own, not inside the folder of another site.
2. Turn on HTTPS for it.
3. Create an empty MariaDB database and a user that can only reach that database.

## 3. Install

Look into the web root first:

```
ls -la ~/WEBROOT
```

If it is empty:

```
git clone https://github.com/szhajagos/campanella-command-line.git ~/WEBROOT
cd ~/WEBROOT
```

On cPanel it already holds folders such as `.well-known` and a generated `.htaccess` with the PHP settings, which must be kept below our rules:

```
cd ~/WEBROOT
git init -b main
git remote add origin https://github.com/szhajagos/campanella-command-line.git
git fetch origin main
mv .htaccess ~/htaccess-cpanel.txt
git checkout main
cat ~/htaccess-cpanel.txt >> .htaccess
git diff --stat
```

The last command must show only added lines in `.htaccess`. Stop if the folder holds anything else that you do not know.

Then, in both cases:

```
composer install --no-dev --optimize-autoloader
cp .env.example .env
chmod 600 .env
nano .env
```

Fill in the `DB_…` lines in the editor and leave `APP_ENV=prod` and `APP_DEBUG=0` as they are. Put the password in single quotes if it contains special characters. Then:

```
php bin/campanella database:migrate
php bin/campanella system:status
```

Create your own account. The first user may do everything:

```
php bin/campanella exec user create YOUR_NAME
php bin/campanella user:password YOUR_NAME
```

The name consists of lowercase letters, digits and hyphens. The password is not shown while you type it. Then sign in at `https://example.com/admin`. The admin area refuses to work without HTTPS.

If the command line works but the site reports that it is unavailable, PHP may run as another user on the web and may not be able to read `.env`. Ask the provider which permissions it needs.

## 4. Check the protection from outside

On your own computer, in the project folder with the development environment running:

```
docker compose exec -e HOSTING_URL=https://example.com web vendor/bin/phpunit --testsuite hosting
```

This sends harmless requests to the live site and checks that `.env`, `.git`, the source code and other internal files are not served, and that the `Authorization` header reaches PHP. **If any test fails, take the site offline until it is solved**, for example by turning off the subdomain; if `.env` was reachable, change the database password, too.

An "Internal Server Error" on every page usually means that the hosting does not allow a line in `.htaccess`. The error log of the hosting names the line.

## 5. Connect Claude

Check first that the server can make outgoing HTTPS connections, because the site reads from there who Claude is. This must print a `200`:

```
curl -s -o /dev/null -w '%{http_code}\n' https://claude.ai/oauth/mcp-oauth-client-metadata
```

Then follow [Connecting Claude](ai-user.md#connecting-claude). If Claude cannot connect:

- `https://example.com/.well-known/oauth-protected-resource/mcp` must show a short JSON text with the exact address of your site.
- A firewall or bot protection of the hosting may block requests from Anthropic; ask the provider about it.
- The error log of the hosting holds the details of internal errors.

To stop the AI user at once: `php bin/campanella exec user block claude`.

## 6. Fetch the news

For feeds, APIs and web pages set up a scheduled task as described in [News sources](news-sources.md#setting-up-the-scheduled-task).

## Updating

Save the database first, to a folder outside the web root. The command asks for the password:

```
mkdir -p -m 700 ~/backups
mysqldump --single-transaction -h DB_HOST -u DB_USER -p DB_NAME > ~/backups/campanella-$(date +%F-%H%M).sql
cd ~/WEBROOT
git pull --ff-only --autostash
composer install --no-dev --optimize-autoloader
php bin/campanella database:migrate --dry-run
php bin/campanella database:migrate
php bin/campanella system:status
```

`--autostash` keeps the lines that cPanel added to `.htaccess`. If git reports a conflict in that file, the site shows an error on every page until the marked lines are put right. Repeat the check from step 4 after every update that changes `.htaccess`.
