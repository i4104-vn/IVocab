<!doctype html>
<html lang="vi" data-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f4f5fa" />
    <script src="/assets/js/common/theme-init.js"></script>
    <title><?= $escape($title) ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="stylesheet" href="/assets/css/tokens.css" />
    <link rel="stylesheet" href="/assets/css/site.css" />
  </head>
  <body class="study-page" data-page="<?= $escape($page) ?>" data-package-id="<?= $escape($packageId) ?>">
    <?= $content ?>
    <script src="/assets/vendor/jquery-3.7.1.min.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
  </body>
</html>
