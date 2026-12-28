# Source pictures

Originals of the pictures used in the plugin and in its promotion. This folder is not part of the plugin.

## Banner of the plugin directory

The finished banners are in `assets/`. They are made from `banner-2-4x.png` (3088 × 1000).

**Typeface:** [EB Garamond](https://fonts.google.com/specimen/EB+Garamond), by Georg Duffner and Octavio Pardo, from Google Fonts, under the SIL Open Font License. It covers the Latin, Greek, and Cyrillic alphabets; a banner in any other script needs another typeface. The title cards of the videos and the YouTube thumbnails use it too.

Sizes for the 1544 × 500 banner. The small one, 772 × 250, is the same at half the size.

| Text | Weight | Size | Line height | Color |
| --- | --- | --- | --- | --- |
| Name | SemiBold (600) | 196 px, letter spacing −0.01 em | 156 px | `#f8f1e3` |
| Tagline | SemiBold (600) | 60 px | 60 px | `#ffc766` |
| Points | Medium (500) | 35 px | 48 px | `#f8f1e3` |
| Diamond before each point (◆, U+25C6, from the same typeface) | Regular (400) | 30 px | 48 px | `#ffc766` |

The text starts 72 px from the left. Between the picture and the text there is a shade of `#0f0a05`, from left to right: 80% opaque at the edge, 72% at 48% of the width, and transparent from 68%.

### Making it

`banner.mjs` makes the banners in both sizes and in every language. The texts are at the top of the script: to add a language, add its tagline and its three points. The phrases to translate are in `i18n-strings.php`.

It needs Node.js, Google Chrome, an internet connection for the typeface, and `playwright-core` (`npm install -g playwright-core`). From this folder:

    npm link playwright-core
    node banner.mjs

It writes PNG files in the current folder. The published ones are JPG files at quality 92, converted on macOS:

    sips -s format jpeg -s formatOptions 92 banner-es-1544x500.png --out ../assets/banner-1544x500-es.jpg

The English files have no language at the end (`banner-1544x500.jpg`). The PNG files are not kept in the repo.
