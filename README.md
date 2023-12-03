# WP Alt Text Auditor

Missing alt text hurts accessibility and image SEO. This plugin finds every image in your media library that has none and lets you fix them 50 at a time.

## Features

- **Media → Alt Text Audit** page, with a count badge in the menu
- Suggestions built from data you already have:
  1. the image caption
  2. the image title, if someone edited it
  3. a cleaned-up file name plus the post it's attached to (`IMG_2041-red-running-shoes-1024x768.jpg` becomes "Red running shoes")
- Edit any suggestion before saving, untick the ones to skip
- Caps alt text at 125 characters
- Count cached and refreshed automatically when alt text changes

## Install

1. Copy to `wp-content/plugins/wp-alt-text-auditor`
2. Activate it
3. Open **Media → Alt Text Audit**

Purely decorative images (dividers, backgrounds) should keep an empty alt. Untick them before saving.

## Requirements

- Requires: WordPress 5.9+, PHP 7.4+
- Tested up to: WordPress 6.4

## License

GPL-2.0-or-later
