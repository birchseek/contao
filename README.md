# BirchSeek for Contao

Receives articles from [BirchSeek](https://birchseek.com) and saves them as Contao news. BirchSeek writes
SEO articles and checks each claim against its source. Article delivery needs a paid BirchSeek plan.

Contao 5.3, 5.7 and 6.0 with the news bundle, PHP 8.2 or later. Your site must use https.

## Install

In the Contao Manager, search for `birchseek/contao-birchseek`. Or use Composer:

```sh
composer require birchseek/contao-birchseek
vendor/bin/contao-console contao:migrate
```

1. In the back end, open **News** and edit the settings of a news archive.
2. Turn on **Receive articles from BirchSeek** and copy the endpoint URL.
3. In BirchSeek, add a **Webhook** connector with that URL. BirchSeek shows a signing secret.
4. In Contao, paste the secret, select an author and save.
5. In BirchSeek, click **Send a test**.

Each news archive has its own endpoint and secret, so one installation can receive articles for more than one
website or language.

## What it saves

| BirchSeek | Contao |
| --- | --- |
| Title | Title |
| Address | News alias. A taken alias gets a number |
| Text | Content elements of the type Text |
| Images in the text | Content elements of the type Image |
| YouTube video | A content element of the type YouTube, with the youtube-nocookie.com player |
| Excerpt | Teaser |
| Featured image and alt text | The image of the news |
| SEO title and description | Meta title and meta description |
| Publish date | Date and time |
| Structured data | JSON-LD in the head of the page, in place of the data that Contao makes for the news |

The text from BirchSeek starts with the title as an h1. The bundle takes this heading out, because the
page already has the title. It keeps a different h1.

Images go to `files/birchseek`, which is a public folder. Contao has no tags for news, so the tags of an
article are not saved.

The page of an article also gets the Open Graph tags that it does not have. The standard template `news_full`
shows the content elements only. To show the featured image above them, change the template.

New articles are not published. Turn on **Publish new articles at once** to change this.

## Updates of an article

BirchSeek sends an article again after a refresh. The bundle then replaces the title, the teaser, the
images, the SEO fields, the structured data and the content elements that it made. It keeps the state, the
author, the alias, the date, each other field, and the content elements that you added. When you delete the
news, the next delivery makes it again.

## Security

- A request needs a valid HMAC-SHA256 signature that is not older than 5 minutes.
- The bundle downloads images from `api.birchseek.com` only: https, no redirects, 10 MB at most, and only
  WebP, PNG, JPEG, GIF or AVIF. It makes no other external request.
- The HTML of an article goes through Contao's filter for allowed tags. Insert tags do not run.
- The database has the secret encrypted with the `APP_SECRET` of the installation. When you change that key,
  type the secret again. The back end does not show the saved secret.

## Problems

**Last delivery** in the news archive shows the result of the last article. The details are in `var/logs`.

- `401`: the secret is not the one of this connector, the switch is off, or the clock of the server is wrong.
- An image still has an `api.birchseek.com` address: the copy failed. The next delivery tries again.

## Development

```sh
composer install
composer test
composer analyse
composer lint
```

To send a signed article to your site, use `tools/deliver.mjs` of
[birchseek/integrations](https://github.com/birchseek/integrations).

For a release, change the version in `src/Webhook/Receiver.php` and push a tag.

Mail security reports to contact@birchseek.com. Do not open a public issue.

MIT.
