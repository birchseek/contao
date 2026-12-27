# Contao extension list

The rules were read on 2026-12-28: https://docs.contao.org/5.x/dev/guides/publishing-bundles/ and
https://github.com/contao/package-metadata/blob/main/docs/en/README.md. The list reads Packagist. It takes each
package of the type `contao-bundle` that has a version tag and a Contao Manager plugin. This package has them. No
published rule allows or forbids a bundle for a paid service. The description names the paid plan.

| Field | Text | Source |
| --- | --- | --- |
| Name | birchseek/contao-birchseek | `composer.json` |
| Title | BirchSeek | metadata |
| Short description | Saves articles from BirchSeek as Contao news, with images, SEO fields and structured data. Needs a paid BirchSeek plan. | `composer.json` |
| Long description, English and German | `package-metadata/meta/birchseek/contao-birchseek/en.yml` and `de.yml` | metadata |
| Icon | `package-metadata/meta/birchseek/contao-birchseek/logo.svg` | metadata |
| Keywords | contao, news, seo, structured data, webhook | `composer.json` |
| Contao versions | 5.3, 5.7, 6.0 | `composer.json` |
| License | MIT | `composer.json` |
| Homepage | https://birchseek.com | `composer.json` |
| Support | https://github.com/birchseek/contao/issues, contact@birchseek.com | `composer.json` |

The list takes no screenshots. `screenshot-*.png` (1440 x 900) are for other uses.

### Privacy

The bundle sends no data about the site or its visitors to BirchSeek. The answer to a delivery has the ID, the
status and the address of the news. It gets images from api.birchseek.com and makes no other external request.

### Release notes

First version, for Contao 5.3, 5.7 and 6.0.

## Test without an account

Turn on **Receive articles from BirchSeek** in a news archive and type `whsec_test` as the secret.

```sh
git clone https://github.com/birchseek/integrations && cd integrations
node tools/deliver.mjs --url https://YOUR-SITE/birchseek/deliver/ARCHIVE-ID --secret whsec_test --event article
```

## Steps

1. Packagist: submit `https://github.com/birchseek/contao`. The tag `1.0.0` gives the version. The package is in
   the list on the same or the next day.
2. Fork https://github.com/contao/package-metadata. Copy the folder `package-metadata/meta/birchseek` into `meta/`.
3. Add the line `BirchSeek` to `linter/allowlists/default.txt`, in alphabetical order. Without it the spell check
   fails.
4. Add `/meta/birchseek/ @GITHUB-NAME` to `CODEOWNERS`, with the account that owns the pull request.
5. Open the pull request after step 1. The check needs the package on Packagist, or it asks for a `homepage`.
   Title: `Add metadata and logo for birchseek/contao-birchseek`. Text: `Adds the title, the description in English
   and German, and the logo.`

## Package

There is no package file. Packagist builds it from the tag.
