<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function showError($title, $message, $file = '', $line = 0) {
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Errore</title>';
    echo '<style>body{background:#111827;color:#eee;font-family:Arial;padding:25px}';
    echo '.box{background:#1f2937;padding:20px;border-radius:10px}';
    echo 'pre{white-space:pre-wrap;word-wrap:break-word;color:#fca5a5}</style>';
    echo '</head><body><div class="box"><h2>' . e($title) . '</h2>';
    echo '<pre>' . e($message) . '</pre>';
    if ($file) echo '<p>' . e($file) . ':' . (int)$line . '</p>';
    echo '</div></body></html>';
    exit;
}

set_exception_handler(function($ex) {
    showError('Errore applicazione PHP', $ex->getMessage(), $ex->getFile(), $ex->getLine());
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR))) {
        showError('Errore PHP fatale', $error['message'], $error['file'], $error['line']);
    }
});

$baseDir = __DIR__;

// Categories and display priorities
$categories = array(
    'Dashboard'    => 100,
    'Homelab'      => 99,
    'Apps'         => 90,
    'Games'        => 80,
    'Documenti'    => 70,
    'Rete'         => 60,
    'Esperimenti'  => 50,
    'Altro'        => 0
);

try {

    $directories = array();

    foreach (scandir($baseDir) as $dir) {

        if (
            $dir === '.' ||
            $dir === '..' ||
            substr($dir, 0, 1) === '.' ||
            strpos($dir, 'zz_') === 0
        ) {
            continue;
        }

        $path = $baseDir . DIRECTORY_SEPARATOR . $dir;

        if (!is_dir($path) || is_link($path)) {
            continue;
        }

        // Default values
        $entry = array(
            'nome' => $dir,
            'descrizione' => '',
            'icona' => '📁',
            'logo' => null,
            'categoria' => '',
            'ordinamento' => null,
            'enabled' => 1
        );

        // Read info.json
        $infoFile = $path . DIRECTORY_SEPARATOR . 'info.json';

        if (is_file($infoFile)) {
            $json = file_get_contents($infoFile);

            if ($json !== false) {
                $info = json_decode($json, true);

                if (is_array($info)) {
                    foreach (array(
                        'descrizione',
                        'icona',
                        'categoria',
                        'ordinamento',
                        'enabled'
                    ) as $key) {
                        if (array_key_exists($key, $info)) {
                            $entry[$key] = $info[$key];
                        }
                    }
                }
            }
        }

        // Look for a logo in the directory
        $logoExtensions = array('gif', 'png', 'jpeg', 'jpg');

        foreach ($logoExtensions as $ext) {
            $logoFile = $path . DIRECTORY_SEPARATOR . 'logo.' . $ext;

            if (is_file($logoFile)) {
                $entry['logo'] = rawurlencode($dir) . '/logo.' . $ext;
                break;
            }
        }

        // Skip disabled directories
        if ((int)$entry['enabled'] !== 1) {
            continue;
        }

        $directories[] = $entry;
    }

    // Read links from links*.json files
    $linkFiles = glob($baseDir . DIRECTORY_SEPARATOR . 'links*.json');

    if ($linkFiles !== false) {
        foreach ($linkFiles as $linkFile) {
            if (!is_file($linkFile)) {
                continue;
            }

            $json = file_get_contents($linkFile);

            if ($json === false) {
                continue;
            }

            $links = json_decode($json, true);

            if (!is_array($links)) {
                continue;
            }

            // Supports both a single JSON object and an array of objects.
            if (array_key_exists('url', $links) || array_key_exists('descrizione', $links)) {
                $links = array($links);
            }

            foreach ($links as $link) {
                if (!is_array($link) || !array_key_exists('url', $link)) {
                    continue;
                }

                $linkUrl = trim((string)$link['url']);

                if ($linkUrl === '') {
                    continue;
                }

                // The icon (or icona) field can contain either a Unicode character
                // or the path/URL of an image.
                $iconValue = '';
                if (isset($link['icon']) && trim((string)$link['icon']) !== '') {
                    $iconValue = trim((string)$link['icon']);
                } elseif (isset($link['icona']) && trim((string)$link['icona']) !== '') {
                    $iconValue = trim((string)$link['icona']);
                }

                $iconImage = null;
                $iconCharacter = '🌐';

                if ($iconValue !== '') {
                    if (preg_match('/\.(gif|png|jpe?g|webp|svg|ico)(?:[?#].*)?$/i', $iconValue)) {
                        $iconImage = $iconValue;
                    } else {
                        $iconCharacter = $iconValue;
                    }
                }

                $entry = array(
                    'nome' => isset($link['descrizione']) && trim((string)$link['descrizione']) !== ''
                        ? (string)$link['descrizione']
                        : $linkUrl,
                    'descrizione' => '',
                    'icona' => $iconCharacter,
                    'logo' => $iconImage,
                    'categoria' => isset($link['categoria']) ? $link['categoria'] : '',
                    'ordinamento' => array_key_exists('ordinamento', $link) ? $link['ordinamento'] : null,
                    'enabled' => array_key_exists('enabled', $link) ? $link['enabled'] : 1,
                    'url' => $linkUrl
                );

                // Skip disabled links.
                if ((int)$entry['enabled'] !== 1) {
                    continue;
                }

                $directories[] = $entry;
            }
        }
    }

    // Sort directories
    usort($directories, function($a, $b) use ($categories) {

        $catA = trim((string)$a['categoria']);
        $catB = trim((string)$b['categoria']);

        if ($catA === '') $catA = 'Altro';
        if ($catB === '') $catB = 'Altro';

        $priA = isset($categories[$catA]) ? $categories[$catA] : -1;
        $priB = isset($categories[$catB]) ? $categories[$catB] : -1;

        if ($priA != $priB) {
            return $priB <=> $priA;
        }

        $ordA = $a['ordinamento'];
        $ordB = $b['ordinamento'];

        if ($ordA === null && $ordB !== null) return 1;
        if ($ordA !== null && $ordB === null) return -1;

        if ($ordA !== null && $ordB !== null && $ordA != $ordB) {
            return $ordA <=> $ordB;
        }

        return strcasecmp($a['nome'], $b['nome']);
    });

    // Group entries by category
    $groups = array();

    foreach ($directories as $entry) {

        $categoria = trim((string)$entry['categoria']);

        if ($categoria === '') {
            $categoria = 'Altro';
        }

        if (!isset($groups[$categoria])) {
            $groups[$categoria] = array();
        }

        $groups[$categoria][] = $entry;
    }

} catch (Throwable $ex) {
    showError('Errore applicazione', $ex->getMessage(), $ex->getFile(), $ex->getLine());
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 22px;
    background: #111827;
    color: #e5e7eb;
    font-family: Arial, Helvetica, sans-serif;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.header {
    margin-bottom: 30px;
    overflow: hidden;
}

h1 {
    font-size: 27px;
    margin: 0;
    color: #f9fafb;
    float: left;
}

.admin {
    color: #9ca3af;
    text-decoration: none;
    font-size: 13px;
    background: #1f2937;
    padding: 9px 13px;
    border-radius: 7px;
    float: right;
}

.admin:hover {
    background: #374151;
}

/* Category navigation */
.category-nav {
    margin: 0 0 30px 0;
    padding: 12px;
    background: #1f2937;
    border: 1px solid #374151;
    border-radius: 10px;
    overflow: hidden;
}

.category-nav a {
    display: inline-block;
    padding: 9px 14px;
    margin: 3px;
    background: #374151;
    color: #e5e7eb;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    border-radius: 6px;
}

.category-nav a:hover {
    background: #2563eb;
    color: #ffffff;
}

/* Back-to-top button */
.back-top {
    float: right;
    color: #9ca3af;
    text-decoration: none;
    font-size: 15px;
    padding: 2px 7px;
    background: #1f2937;
    border-radius: 5px;
}

.back-top:hover {
    color: #ffffff;
    background: #2563eb;
}

/* Smooth scrolling */
html {
    scroll-behavior: smooth;
}

.category {
    margin-bottom: 32px;
    clear: both;
    scroll-margin-top: 15px;
}

.category-title {
    font-size: 17px;
    font-weight: bold;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 13px;
    padding-bottom: 9px;
    border-bottom: 1px solid #374151;
    overflow: hidden;
}

.grid {
    font-size: 0;
    margin: -5px;
}

.tile {
    display: inline-block;
    vertical-align: top;
    width: 23%;
    margin: 1%;
    min-height: 85px;
    padding: 12px;
    background: #1f2937;
    border: 1px solid #374151;
    border-radius: 10px;
    text-decoration: none;
    color: #f9fafb;
    font-size: 14px;
    overflow: hidden;
}

.tile:hover {
    background: #293548;
    border-color: #3b82f6;
}

.tile-header {
    display: block;
    overflow: hidden;
    min-height: 38px;
}

.icon {
    display: block;
    float: left;
    width: 42px;
    font-size: 29px;
    line-height: 36px;
    text-align: left;
}

.icon img {
    display: block;
    width: 36px;
    height: 36px;
    object-fit: contain;
}

.tile-name {
    display: block;
    margin-left: 46px;
    padding-top: 9px;
    font-size: 14px;
    font-weight: bold;
    line-height: 18px;
    word-wrap: break-word;
}

.tile-description {
    display: block;
    clear: both;
    font-size: 11px;
    color: #9ca3af;
    margin-top: 9px;
    line-height: 15px;
    text-align: left;
    word-wrap: break-word;
}

.tile-no-description {
    min-height: 85px;
}

@media screen and (max-width: 800px) {
    body {
        padding: 14px;
    }

    .tile {
        width: 31.33%;
        margin: 1%;
        min-height: 85px;
    }
}

@media screen and (max-width: 480px) {
    .tile {
        width: 48%;
        margin: 1%;
    }

    h1 {
        font-size: 23px;
    }
}

.empty {
    text-align: center;
    padding: 50px 20px;
    color: #9ca3af;
    background: #1f2937;
    border-radius: 10px;
}

.footer {
    text-align: center;
    color: #6b7280;
    font-size: 12px;
    margin-top: 40px;
    clear: both;
}
</style>
</head>

<body>
<div class="container" id="top">

<div class="header">
</div>

<?php if (count($groups) === 0): ?>

    <div class="empty">
        Nessuna directory abilitata.<br>
        Configura le directory dalla pagina Admin.
    </div>

<?php else: ?>

    <!-- Category navigation bar -->
    <nav class="category-nav">

        <?php
        $categoryIndex = 0;
        foreach ($groups as $categoria => $items):
            $categoryIndex++;
        ?>

            <a href="#categoria-<?php echo $categoryIndex; ?>">
                <?php echo e($categoria); ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <!-- Category sections -->
    <?php
    $categoryIndex = 0;
    foreach ($groups as $categoria => $items):
        $categoryIndex++;
    ?>

        <section class="category" id="categoria-<?php echo $categoryIndex; ?>">

            <div class="category-title">

                <?php echo e($categoria); ?>

                <a class="back-top" href="#top" title="Torna in cima">
                    ↑
                </a>

            </div>

            <div class="grid">

                <?php foreach ($items as $entry): ?>

                    <?php
                    $icon = $entry['icona'] ? $entry['icona'] : '📁';
                    $url = isset($entry['url'])
                        ? $entry['url']
                        : rawurlencode($entry['nome']) . '/';
                    $hasDescription = trim((string)$entry['descrizione']) !== '';

                    $title = $hasDescription ? $entry['descrizione'] : $entry['nome'];
                    $subtitle = $hasDescription ? $entry['nome'] : '';
                    ?>

                    <a class="tile" href="<?php echo e($url); ?>">

                        <div class="tile-header">

                            <span class="icon">
                                <?php if ($entry['logo'] !== null): ?>
                                    <img src="<?php echo e($entry['logo']); ?>" alt="">
                                <?php else: ?>
                                    <?php echo e($icon); ?>
                                <?php endif; ?>
                            </span>

                            <span class="tile-name">
                                <?php echo e($title); ?>
                            </span>

                        </div>

                        <?php if ($hasDescription): ?>
                            <div class="tile-description">
                                <?php echo e($subtitle); ?>
                            </div>
                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endforeach; ?>

<?php endif; ?>

<div class="footer">
    Dashboard personale
</div>

</div>
</body>
</html>

