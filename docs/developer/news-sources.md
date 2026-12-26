# News sources

News from outside waits in an inbox until somebody writes about it or dismisses it. Visitors never see the inbox. The reasons are in [ADR 0010](adr/0010-news-from-outside.md).

## Setting up the scheduled task

Feeds and APIs need a scheduled task that runs every ten minutes. In cPanel, open **Cron Jobs**, choose "Once Per Ten Minutes" and enter, with your own paths:

```
/opt/cpanel/ea-php84/root/usr/bin/php ~/WEBROOT/bin/campanella news:fetch >/dev/null
```

It fetches only the sources whose time has come. The overview in the admin area says when it does not run. To fetch one source at once and see the result:

```
bin/campanella news:fetch bell
```

## Feeds

```
source create bell type=feed address=https://example.com/rss title="Evening Bell"
```

RSS and Atom work. `title` is the name that readers see below an article. `minutes=60` changes how often it is fetched; 30 is the default.

## APIs

```
source create api type=json address="https://api.example.com/v1/news?lang=en&key={key}"
source create api2 type=json address=https://api.example.com/v2/news header="X-Api-Key: {key}"
```

`{key}` stands for the key. Set it on the server, where it is neither shown nor logged:

```
bin/campanella source:key api
```

After the host of the address changes, the key has to be set again.

Usual names in the JSON are found by themselves. For others say where they are:

```
source set api fields="items=data.list title=headline link=web.url text=summary time=date id=code"
```

## Webhooks

```
source create partner type=webhook
bin/campanella source:key partner
```

The second line runs on the server and shows the key once. The other system sends its news like this:

```
curl https://example.com/hooks/partner -H 'Authorization: Bearer THE_KEY' -H 'Content-Type: application/json' \
  -d '{"title": "First snow", "url": "https://partner.example/1", "text": "Five centimetres.", "date": "2026-12-26T08:00:00Z"}'
```

A list of such items works, too, and so does `fields`. The answer is `202` with the number of new items.

## Mail

```
source create agency type=mail address=news@agency.example
```

Only letters from this sender are taken; `@agency.example` accepts everybody there. A sender can be forged, so receive the letters at an address that is hard to guess.

cPanel can only start a program without parameters, so make a small one in your home folder, outside the web root:

```
cat > ~/receive-agency.sh <<'END'
#!/bin/sh
exec /opt/cpanel/ea-php84/root/usr/bin/php "$HOME/WEBROOT/bin/campanella" news:receive agency >/dev/null 2>&1
END
chmod 700 ~/receive-agency.sh
```

Then open **Forwarders** in cPanel, add one for the new address, and under the advanced options choose **Pipe to a Program** with `receive-agency.sh`.

If the site cannot take a letter because the database is not available, the mail server is told to try again later.

## Working with the news

```
news list
news show "12 13"
article create title="…" lead="…" body="…" sources="12 13"
news dismiss "14 15"
```

- `sources` takes numbers from the news list and web addresses. Readers see them below the article, and the news counts as used.
- News that several sources tell appears once; `news show` lists the others. `news separate 13` and `news merge 13 12` correct mistakes.
- News is removed when it has not been in its source for `news.keep-days` days (60 by default). Articles keep their sources.

With an [AI user](ai-user.md) you can simply ask: "Look through the new news and write articles about the most important ones." Its articles carry a label for visitors.
