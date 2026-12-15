<?php

/**
 * Builds a local Composer repository (packages.json) from official GitHub
 * sources when packagist.org is unreachable. Metadata comes from
 * raw.githubusercontent.com at each tag; versions come from `git ls-remote`.
 *
 * Usage: php build.php <root composer.json> <out dir>
 */
// composer.phar doit porter l'extension .phar pour être inclus : make-mirror.sh le copie.
require 'phar://'.(getenv('COMPOSER_PHAR') ?: __DIR__.'/composer.phar').'/vendor/autoload.php';

use Composer\Semver\Semver;
use Composer\Semver\VersionParser;

$root = json_decode(file_get_contents($argv[1]), true);
$out = rtrim($argv[2], '/');
@mkdir("$out/cache", 0777, true);

$map = [
    'monolog/monolog' => 'Seldaek/monolog',
    'pragmarx/google2fa' => 'antonioribeiro/google2fa',
    'bacon/bacon-qr-code' => 'Bacon/BaconQrCode',
    'dasprid/enum' => 'DASPRiD/Enum',
    'iamcal/sql-parser' => 'iamcal/SQLParser',
    'nesbot/carbon' => 'briannesbitt/Carbon',
    'carbonphp/carbon-doctrine-types' => 'CarbonPHP/carbon-doctrine-types',
    'graham-campbell/result-type' => 'GrahamCampbell/Result-Type',
    'phpoption/phpoption' => 'schmittjoh/php-option',
    'guzzlehttp/guzzle' => 'guzzle/guzzle',
    'guzzlehttp/promises' => 'guzzle/promises',
    'guzzlehttp/psr7' => 'guzzle/psr7',
    'guzzlehttp/uri-template' => 'guzzle/uri-template',
    'psr/clock' => 'php-fig/clock',
    'psr/container' => 'php-fig/container',
    'psr/log' => 'php-fig/log',
    'psr/simple-cache' => 'php-fig/simple-cache',
    'psr/event-dispatcher' => 'php-fig/event-dispatcher',
    'psr/http-client' => 'php-fig/http-client',
    'psr/http-factory' => 'php-fig/http-factory',
    'psr/http-message' => 'php-fig/http-message',
    'psr/cache' => 'php-fig/cache',
    'league/commonmark' => 'thephpleague/commonmark',
    'league/config' => 'thephpleague/config',
    'league/flysystem' => 'thephpleague/flysystem',
    'league/flysystem-local' => 'thephpleague/flysystem-local',
    'league/mime-type-detection' => 'thephpleague/mime-type-detection',
    'league/uri' => 'thephpleague/uri',
    'league/uri-interfaces' => 'thephpleague/uri-interfaces',
    'fakerphp/faker' => 'FakerPHP/Faker',
    'mockery/mockery' => 'mockery/mockery',
    'hamcrest/hamcrest-php' => 'hamcrest/hamcrest-php',
    'myclabs/deep-copy' => 'myclabs/DeepCopy',
    'phar-io/manifest' => 'phar-io/manifest',
    'theseer/tokenizer' => 'theseer/tokenizer',
    'staabm/side-effects-detector' => 'staabm/side-effects-detector',
    'filp/whoops' => 'filp/whoops',
    'ta-tikoma/phpunit-architecture-test' => 'ta-tikoma/phpunit-architecture-test',
    'phpdocumentor/reflection-common' => 'phpDocumentor/ReflectionCommon',
    'phpdocumentor/reflection-docblock' => 'phpDocumentor/ReflectionDocBlock',
    'phpdocumentor/type-resolver' => 'phpDocumentor/TypeResolver',
    'webmozart/assert' => 'webmozarts/assert',
    'doctrine/deprecations' => 'doctrine/deprecations',
    'jean85/pretty-package-versions' => 'Jean85/pretty-package-versions',
    'fidry/cpu-core-counter' => 'theofidry/cpu-core-counter',
    'brianium/paratest' => 'paratestphp/paratest',
    'composer/semver' => 'composer/semver',
    'composer/pcre' => 'composer/pcre',
    'composer/class-map-generator' => 'composer/class-map-generator',
    'symfony/polyfill-php80' => 'symfony/polyfill-php80',
    'laravel/sail' => 'laravel/sail',
    'psy/psysh' => 'bobthecow/psysh',
    'nikic/php-parser' => 'nikic/PHP-Parser',
    'tijsverkoyen/css-to-inline-styles' => 'tijsverkoyen/CssToInlineStyles',
    'egulias/email-validator' => 'egulias/EmailValidator',
    'dragonmantank/cron-expression' => 'dragonmantank/cron-expression',
    'voku/portable-ascii' => 'voku/portable-ascii',
    'ramsey/collection' => 'ramsey/collection',
    'brick/math' => 'brick/math',
    'fruitcake/php-cors' => 'fruitcake/php-cors',
    'dflydev/dot-access-data' => 'dflydev/dflydev-dot-access-data',
    'nette/schema' => 'nette/schema',
    'nette/utils' => 'nette/utils',
    'paragonie/constant_time_encoding' => 'paragonie/constant_time_encoding',
];

$vp = new VersionParser;
$tagsCache = [];
$constraints = [];   // name => [constraint strings]
$candidates = [];    // name => [tag => composer.json array]
$queue = [];
$dev = getenv('NO_DEV') ? [] : ($root['require-dev'] ?? []);
foreach (($root['require'] ?? []) + $dev as $n => $c) {
    $constraints[strtolower($n)][] = $c;
    $queue[] = strtolower($n);
}

function isPlatform(string $n): bool
{
    return $n === 'php' || str_starts_with($n, 'ext-') || str_starts_with($n, 'lib-')
        || in_array($n, ['composer-plugin-api', 'composer-runtime-api', 'composer'], true)
        || str_ends_with($n, '-implementation') || ! str_contains($n, '/');
}

function platformOk(array $m): bool
{
    foreach (($m['require'] ?? []) as $dn => $dc) {
        $dn = strtolower($dn);
        try {
            if ($dn === 'php' && ! Semver::satisfies(PHP_VERSION, $dc)) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }
        if (str_starts_with($dn, 'ext-') && ! extension_loaded(substr($dn, 4))) {
            return false;
        }
    }

    return true;
}

function repoOf(string $n): string
{
    global $map;
    if (isset($map[$n])) {
        return $map[$n];
    }
    if (preg_match('#^(phpunit|sebastian)/(.+)$#', $n, $m)) {
        return 'sebastianbergmann/'.$m[2];
    }

    return $n;
}

function tags(string $n): array
{
    global $tagsCache, $vp, $out;
    if (isset($tagsCache[$n])) {
        return $tagsCache[$n];
    }
    $f = "$out/cache/".str_replace('/', '__', $n).'.tags';
    if (! is_file($f)) {
        $repo = repoOf($n);
        $raw = shell_exec('git ls-remote --tags https://github.com/'.escapeshellarg($repo).' 2>/dev/null');
        if (! $raw) {
            fwrite(STDERR, "!! no tags for $n ($repo)\n");
            $raw = '';
        }
        file_put_contents($f, $raw);
    }
    $res = [];
    foreach (explode("\n", trim(file_get_contents($f))) as $line) {
        if (! $line) {
            continue;
        }
        [$sha, $ref] = preg_split('/\s+/', $line);
        $peeled = str_ends_with($ref, '^{}');
        $tag = substr(str_replace('^{}', '', $ref), 10);
        try {
            $norm = $vp->normalize($tag);
        } catch (Throwable) {
            continue;
        }
        if (VersionParser::parseStability($norm) !== 'stable') {
            continue;
        }
        if (! isset($res[$tag]) || $peeled) {
            $res[$tag] = ['sha' => $sha, 'norm' => $norm];
        }
    }
    uasort($res, fn ($a, $b) => version_compare($b['norm'], $a['norm']));

    return $tagsCache[$n] = $res;
}

function meta(string $n, string $tag): ?array
{
    global $out;
    $f = "$out/cache/".str_replace('/', '__', $n).'@'.str_replace('/', '_', $tag).'.json';
    if (! is_file($f)) {
        $url = 'https://raw.githubusercontent.com/'.repoOf($n).'/'.rawurlencode($tag).'/composer.json';
        $j = @file_get_contents($url);
        if ($j === false) {
            fwrite(STDERR, "!! no composer.json $n@$tag\n");

            return null;
        }
        file_put_contents($f, $j);
    }

    return json_decode(file_get_contents($f), true);
}

$seen = [];
while ($queue) {
    $n = array_shift($queue);
    if (isPlatform($n)) {
        continue;
    }
    if (str_starts_with($n, 'illuminate/')) {
        continue;
    } // replaced by laravel/framework
    $all = tags($n);
    foreach (array_unique($constraints[$n]) as $c) {
        $key = "$n|$c";
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $picked = 0;
        foreach ($all as $tag => $info) {
            try {
                $ok = Semver::satisfies($info['norm'], $c);
            } catch (Throwable) {
                $ok = false;
            }
            if (! $ok) {
                continue;
            }
            if (! isset($candidates[$n][$tag])) {
                $m = meta($n, $tag);
                if (! $m) {
                    continue;
                }
                if (! platformOk($m)) {
                    continue;
                }
                if (strtolower($m['name'] ?? '') !== $n) {
                    fwrite(STDERR, "!! name mismatch $n vs ".($m['name'] ?? '?')."\n");
                }
                $m['__sha'] = $info['sha'];
                $candidates[$n][$tag] = $m;
                foreach (($m['require'] ?? []) as $dn => $dc) {
                    $dn = strtolower($dn);
                    if (isPlatform($dn)) {
                        continue;
                    }
                    $constraints[$dn][] = $dc;
                    foreach (($m['conflict'] ?? []) as $cn => $cc) {
                        if (strtolower($cn) === $dn && preg_match('/^>\s*([0-9.]+)$/', trim($cc), $mm)) {
                            $constraints[$dn][] = "$dc, <={$mm[1]}";
                        }
                    }
                    $queue[] = $dn;
                }
            }
            // keep the two best matches to give the solver some room
            if (++$picked >= (int) (getenv('PICKS') ?: 2)) {
                break;
            }
        }
        if (! $picked) {
            fwrite(STDERR, "!! nothing satisfies $n $c\n");
        }
    }
}

$packages = [];
foreach ($candidates as $n => $versions) {
    foreach ($versions as $tag => $m) {
        $sha = $m['__sha'];
        unset($m['__sha']);
        unset($m['require-dev'], $m['repositories'], $m['minimum-stability'], $m['prefer-stable'], $m['config'], $m['scripts']['post-root-package-install']);
        $m['name'] = $n;
        $m['version'] = $tag;
        $repo = repoOf($n);
        $m['source'] = ['type' => 'git', 'url' => "https://github.com/$repo.git", 'reference' => $sha];
        $m['dist'] = ['type' => 'zip', 'url' => "file://$out/dist/".str_replace('/', '__', $n)."@$tag.zip", 'reference' => $sha];
        $packages[$n][$tag] = $m;
    }
}
file_put_contents("$out/packages.json", json_encode(['packages' => $packages], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
fwrite(STDERR, 'packages: '.count($packages).', versions: '.array_sum(array_map('count', $packages))."\n");
