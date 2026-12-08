# Fake Articles

A Joomla Sample Data plugin for generating placeholder articles for development and display testing.

## Features

- Generate between 1 and 5,000 articles in a selected Articles category.
- Configure the number of paragraphs used in each article's full text.
- Configure the number of paragraphs and sentences used in each article's intro text.
- Generate unique article titles from the bundled sample text and avoid aliases that already exist in the selected category.
- Create published Joomla articles using the site's configured workflow.
- Optionally include an intro image, a full article image, or both. Both options are disabled by default.
- Choose the dimensions and aspect ratio independently for intro and full images:
  - Intro: 400x300 (4:3) or 400x225 (16:9).
  - Full: 800x600 (4:3) or 800x450 (16:9).
- Configure the folder used to store downloaded images.
- Report the number of successful and failed article creations through the Sample Data module.

## Installation

Install the extension ZIP through **System → Install → Extensions**. Enable **Sample Data - Fake Articles** in the Sample Data plugin group, open its options and select an Articles category.

Configure the number of articles to create and the paragraph settings for intro and full text. If you want images, enable the intro image and/or full image options, choose the dimensions and set the folder where the downloaded images should be stored.

The plugin adds a **Fake Articles** entry to the Sample Data module. Click its Install button to generate articles using the saved plugin settings.

The plugin requires outbound HTTPS access to [Lorem Picsum](https://picsum.photos/) when either image option is enabled. Images are downloaded and stored locally. If an image cannot be downloaded or saved, the article is still created without that image.

Generated articles and images are not automatically removed; delete them through Joomla and your file manager when they are no longer needed.

This plugin is intended for testing and development, not production content.

## Text credit

The sample text **“The Garden That Opens”** is from [Open Stories](https://github.com/penwriterink/open-stories), a collection of original short fiction. The story is released under the [CC0 1.0 Universal licence](https://creativecommons.org/publicdomain/zero/1.0/).

- [Read the original story](https://github.com/penwriterink/open-stories/blob/main/stories/the-garden-that-opens.html)
- [Open Stories repository and licence](https://github.com/penwriterink/open-stories)

## Sample images

Optional intro and full article images are fetched from [Lorem Picsum](https://picsum.photos/), a random image service. Images are downloaded and stored locally in the configured image folder. The image options are disabled by default.

## Making a release

Releases are built and published automatically by GitHub Actions when a version tag is pushed. The workflow creates the installable `plg_sampledata_fakearticles.zip` from the contents of `plg_sampledata_fakearticles/` and attaches it to a GitHub Release. Joomla's update manifest points to the ZIP attached to the latest release.

To publish a release:

1. Update the version number in `plg_sampledata_fakearticles/fakearticles.xml`, `update.xml` and `plg_sampledata_fakearticles/changelog.xml`. Make sure all three version numbers match.
2. Add a new `<changelog>` entry at the top of `changelog.xml`, including the release date, a short description and the changes in that release. Keep previous entries so the file remains a history of releases.
3. Commit and push those changes to `main`.
4. Create and push a tag matching the version, prefixed with `v`. For example, for version `0.2.0`:

   ```bash
   git tag v0.2.0
   git push origin v0.2.0
   ```

5. Check the **Actions** tab on GitHub to confirm that the release workflow completed. The workflow creates the GitHub Release and uploads `plg_sampledata_fakearticles.zip`.

Do not create the GitHub Release or upload the ZIP manually; pushing the version tag triggers the release workflow.

