<?php
/**
 * symfony-audit.php — Génère un brouillon d'audit de migration Symfony (rapport Markdown).
 *
 * Usage :
 *   php symfony-audit.php <chemin-du-projet> [--out rapport.md]
 *
 * Ce que l'outil fait :
 *   - lit composer.json / composer.lock (versions Symfony, PHP, bundles à risque)
 *   - scanne src/, config/, templates/, public/ à la recherche de patterns dépréciés/bloquants
 *   - recommande une cible de migration (7.4 LTS) et un chemin de mise à niveau
 *   - estime un effort indicatif en jours
 *
 * Le rapport produit est un BROUILLON à relire et enrichir avant livraison client.
 * Les dates de fin de support sont celles connues à la rédaction (déc. 2026) :
 * pensez à les mettre à jour dans SYMFONY_EOL et PHP_EOL_DATE si vous les utilisez plus tard.
 */

if (PHP_SAPI !== 'cli') { exit("CLI uniquement.\n"); }

const SYMFONY_EOL = [
    '3.4' => 'jan. 2022',
    '4.4' => 'nov. 2022',
    '5.4' => 'nov. 2025 (support standard fini — sécurité étendue à fév. 2029 par un sponsor, mais l\'écosystème avance)',
    '6.4' => 'nov. 2027 (bugs finis nov. 2026)',
    '7.4' => 'nov. 2029 (LTS actuelle)',
];
const PHP_EOL_DATE = 'PHP 8.2 : fin des correctifs de sécurité le 31 décembre 2026';
const TARGET = '7.4';

// ---------------------------------------------------------------- helpers

function fail(string $msg): void { fwrite(STDERR, "ERREUR : $msg\n"); exit(1); }

function normalizeVersion(string $v): string {
    return ltrim($v, 'vV');
}

function composerJson(string $root): array {
    $p = $root . '/composer.json';
    if (!is_file($p)) fail("composer.json introuvable dans $root — ce n'est pas un projet Composer/Symfony ?");
    $json = json_decode((string) file_get_contents($p), true);
    if (!is_array($json)) fail("composer.json illisible dans $root");
    return $json;
}

function composerLockPackages(string $root): array {
    $p = $root . '/composer.lock';
    $map = [];
    if (!is_file($p)) return $map;
    $json = json_decode((string) file_get_contents($p), true);
    foreach (['packages', 'packages-dev'] as $section) {
        foreach ($json[$section] ?? [] as $pkg) {
            if (isset($pkg['name'], $pkg['version'])) {
                $map[$pkg['name']] = normalizeVersion($pkg['version']);
            }
        }
    }
    return $map;
}

function frameworkVersion(array $packages): ?string {
    foreach (['symfony/framework-bundle', 'symfony/http-kernel', 'symfony/console'] as $pkg) {
        if (isset($packages[$pkg])) return $packages[$pkg];
    }
    return null;
}

/** Scan récursif des fichiers projet (hors vendor, var, node_modules, tests optionnels). */
function projectFiles(string $root, array $dirs): array {
    $files = [];
    foreach ($dirs as $dir) {
        $base = $root . '/' . $dir;
        if (!is_dir($base)) continue;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($it as $f) {
            /** @var SplFileInfo $f */
            $path = str_replace('\\', '/', $f->getPathname());
            if (preg_match('#/(vendor|var|node_modules|cache|public/build)/#', $path)) continue;
            if ($f->getSize() > 400_000) continue;
            $ext = strtolower($f->getExtension());
            if (in_array($ext, ['php', 'yaml', 'yml', 'twig', 'xml'], true)) $files[] = $path;
        }
    }
    return $files;
}

// ------------------------------------------------------------ les règles

/**
 * Chaque règle : [regex, label, sévérité, remède].
 * sévérité : BLOQUANT > MAJEUR > MINEUR
 */
function rules(): array {
    return [
        ['/SensioFrameworkExtraBundle|sensio\/framework-extra-bundle/i',
         'SensioFrameworkExtraBundle (annotations @Template/@ParamConverter/@Security)',
         'BLOQUANT',
         'Bundle retiré de Symfony 6+ : passer aux attributs #[Route], #[IsGranted], MapEntity, puis convertir annotations → attributs natifs.'],
        ['/@Route\s*\(/',
         'Routes en annotations @Route',
         'MAJEUR',
         'Convertir en attributs PHP #[Route(...)] (symfony/maker peut aider : annotations -> attributs).'],
        ['/@(Assert|ORM|Security|ParamConverter|Template)\\\\/',
         'Annotations Doctrine/Security en commentaires PHPDoc',
         'MAJEUR',
         'Convertir en attributs natifs #[ORM\...], #[Assert\...], etc. (script maker:doctrine:convert-annotations).'],
        ['/swiftmailer|Swift_Mailer|Swift_Message|swiftmailer-bundle/i',
         'SwiftMailer',
         'BLOQUANT',
         'SwiftMailer abandonné : migrer vers symfony/mailer (API différente, SMTP identique possible).'],
        ['/FOSUserBundle|fos_user/i',
         'FOSUserBundle',
         'BLOQUANT',
         'Jamais compatible Symfony 6+ : remplacer par symfony/security-bundle + registration form.'],
        ["/\\\$this->get\\('(doctrine|router|validator|mailer|form\\.factory|session|event_dispatcher|logger|twig)'\\)/",
         'Accès au container à la Symfony 2/3 ($this->get(...))',
         'MAJEUR',
         'Injecter les services via le constructeur (injection de dépendances).'],
        ['/ContainerInterface/',
         'Dépendance à ContainerInterface',
         'MAJEUR',
         'Retirer l\'injection du container au profit de services explicites.'],
        ['/templating:\s*$/m',
         'Clé framework.templating (config YAML)',
         'MINEUR',
         'Templating retiré depuis Symfony 4 : supprimer la clé, Twig est le moteur par défaut.'],
        ['/^\s*encoders:/m',
         'security.encoders (config YAML)',
         'MAJEUR',
         'Renommé password_hashers depuis Symfony 6.'],
        ['/type:\s*["\']?annotation["\']?/i',
         'Chargement de routes "type: annotation"',
         'MINEUR',
         'Utiliser attribute ou les fichiers de routes par bundle (S6+).'],
        ['/transchoice\b/',
         'Filtre Twig transchoice',
         'MINEUR',
         'Remplacer par le tag {% trans with {\'%count%\': n} %}.'],
        ['/doctrine\/annotations/i',
         'Dépendance doctrine/annotations',
         'MINEUR',
         'À terme, tout passer en attributs natifs PHP 8 et retirer le paquet.'],
        ['/getEntityManager\s*\(/',
         'getEntityManager() (ancienne API Doctrine)',
         'MAJEUR',
         'Utiliser ManagerRegistry / injecter EntityManagerInterface.'],
        ['/app\.php\//',
         'Références à app.php / front controller S2/S3',
         'MINEUR',
         'Structure public/index.php depuis Symfony 4.'],
    ];
}

// ------------------------------------------------------------------ main

$root = rtrim($argv[1] ?? '', "/\\");
if ($root === '' || !is_dir($root)) {
    fail("Usage : php symfony-audit.php <chemin-du-projet-symfony> [--out rapport.md]");
}
$outPath = 'symfony-audit-rapport.md';
for ($i = 2; $i < $argc; $i++) {
    if ($argv[$i] === '--out' && isset($argv[$i + 1])) { $outPath = $argv[++$i]; }
}

$cj = composerJson($root);
$pkgs = composerLockPackages($root);
$fw = frameworkVersion($pkgs);
if ($fw === null) fail("Aucun paquet symfony/framework-bundle|http-kernel|console trouvé — projet Symfony ?");
if (!preg_match('/^(\d+)\.(\d+)/', $fw, $m)) fail("Version Symfony illisible : $fw");
[$symfonyMajor, $symfonyMinor] = [(int) $m[1], (int) $m[2]];
$symfonyBranch = $symfonyMajor . '.' . $symfonyMinor;

$phpReq = $cj['require']['php'] ?? 'inconnue';

// scan des patterns
$rules = rules();
$findings = [];   // [ruleIndex, file, line, excerpt]
$files = projectFiles($root, ['src', 'config', 'templates', 'public', 'translations', 'bin']);
$scanned = 0;
foreach ($files as $file) {
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === false) continue;
    $scanned++;
    foreach ($lines as $n => $line) {
        foreach ($rules as $idx => [$re, $label, $sev, $fix]) {
            if (@preg_match($re, $line)) {
                $rel = str_replace('\\', '/', substr($file, strlen($root) + 1));
                $findings[] = [$idx, $rel, $n + 1, trim(mb_substr($line, 0, 120))];
            }
        }
    }
}

// composer.json : deps à risque hors lock
foreach (array_keys($cj['require'] ?? []) as $dep) {
    foreach ($rules as $idx => [$re, $label, $sev, $fix]) {
        if (@preg_match($re, $dep)) {
            $findings[] = [$idx, 'composer.json', 0, "require: $dep"];
        }
    }
}

// structure ancienne (web/app.php)
foreach (['web/app.php', 'web/app_dev.php', 'app/AppKernel.php'] as $legacy) {
    if (is_file($root . '/' . $legacy)) {
        $findings[] = [13, $legacy, 0, 'structure Symfony 2/3 détectée'];
    }
}

// agrégation par règle
$byRule = [];
foreach ($findings as [$idx, $file, $line, $excerpt]) {
    $byRule[$idx][] = [$file, $line, $excerpt];
}
uksort($byRule, function ($a, $b) use ($rules) {
    $order = ['BLOQUANT' => 0, 'MAJEUR' => 1, 'MINEUR' => 2];
    return $order[$rules[$a][2]] <=> $order[$rules[$b][2]];
});

// estimation indicative (jours) : base selon l'écart de versions + densité de findings
$jumps = max(0, $symfonyMajor - 5) + (str_starts_with($symfonyBranch, '5.4') ? 1 : 0);
$baseDays = match (true) {
    $symfonyMajor <= 3 => 15,
    $symfonyMajor === 4 => 10,
    $symfonyBranch === '5.4' => 5,
    $symfonyBranch === '6.4' => 3,
    default => 2,
};
$phpFiles = 0;
foreach (projectFiles($root, ['src']) as $f) { if (str_ends_with($f, '.php')) $phpFiles++; }
$sizeDays = (int) ceil($phpFiles / 80);
$findingsDays = (int) ceil(count($byRule) * 0.4);
$estimateDays = $baseDays + $sizeDays + $findingsDays;

// ---------------------------------------------------------------- rapport

$now = date('d/m/Y');
$md = "# Audit de migration Symfony — brouillon\n\n";
$md .= "*Généré le $now par symfony-audit.php — à relire et compléter avant livraison.*\n\n";
$md .= "## 1. Situation actuelle\n\n";
$md .= "| Élément | Valeur |\n|---|---|\n";
$md .= "| Version Symfony | $symfonyBranch |\n";
$md .= "| Fin de support Symfony $symfonyBranch | " . (SYMFONY_EOL[$symfonyBranch] ?? 'à vérifier') . " |\n";
$md .= "| PHP requis (composer.json) | $phpReq |\n";
$md .= "| Paquets installés (composer.lock) | " . count($pkgs) . " |\n";
$md .= "| Fichiers scannés | $scanned |\n";
$md .= "\n> Rappel contexte : " . PHP_EOL_DATE . ". Symfony " . TARGET . " LTS est la cible recommandée (support sécurité jusqu'à " . SYMFONY_EOL[TARGET] . ").\n\n";

$md .= "## 2. Verdict\n\n";
$warnings = [];
// PHP < 8.2 : EOL 31/12/2026
if (preg_match('/^[><~^=\s]*(7\.\d+|8\.[01])($|[^0-9])/', $phpReq)) {
    $warnings[] = "**PHP < 8.2 requis par composer.json ($phpReq)** : PHP 8.2 lui-même perd ses correctifs de sécurité le 31 décembre 2026 — la montée PHP fait partie du chantier, pas une option.";
}
// branche Symfony non-LTS (X.0-X.3) : cycle court (bugs ~8 mois)
if ($symfonyMinor < 4 && $symfonyMajor >= 5) {
    $warnings[] = "**Symfony $symfonyBranch est une branche standard (non LTS)** : cycle de support court (~8 mois). La cible doit être une branche .4 : **" . ($symfonyMajor) . ".4** puis " . TARGET . " LTS.";
}
if ($warnings) {
    foreach ($warnings as $w) { $md .= "> ⚠️ $w\n\n"; }
}
if ($symfonyMajor >= 7) {
    $md .= "Le projet est déjà sur Symfony 7. L'audit se concentre sur les dépréciations restantes et la montée PHP.\n\n";
} else {
    $md .= "**Le projet est sur Symfony $symfonyBranch**" .
        (isset(SYMFONY_EOL[$symfonyBranch]) ? " (support : " . SYMFONY_EOL[$symfonyBranch] . ")" : "") .
        ".\nChemin recommandé : **$symfonyBranch → 6.4 → " . TARGET . " LTS** (mettre à jour les dépréciations à chaque saut, pas de saut direct de 2 majeurs).\n\n";
}

$md .= "## 3. Points bloquants et majeurs détectés\n\n";
if ($byRule === []) {
    $md .= "Aucun pattern bloquant détecté par le scanner. Reste à vérifier : dépréciations runtime (`bin/console` + logs), tests, config secrets.\n\n";
} else {
    foreach ($byRule as $idx => $occ) {
        [, $label, $sev, $fix] = $rules[$idx];
        $md .= "### [$sev] $label — " . count($occ) . " occurrence(s)\n\n";
        $md .= "**Remède :** $fix\n\n";
        foreach (array_slice($occ, 0, 8) as [$file, $line, $excerpt]) {
            $md .= "- `$file" . ($line ? ":$line" : "") . "` — `" . str_replace('`', "'", $excerpt) . "`\n";
        }
        if (count($occ) > 8) $md .= "- … et " . (count($occ) - 8) . " autre(s)\n";
        $md .= "\n";
    }
}

$md .= "## 4. Plan de migration proposé\n\n";
$md .= "1. Monter PHP d'abord si nécessaire (cible : PHP >= 8.2, idéalement 8.3).\n";
$md .= "2. Passer sur la dernière $symfonyBranch.x du projet actuel et purger les dépréciations (`bin/console` en mode debug, `phpunit`, var/logs).\n";
$md .= "3. Convertir annotations → attributs, retirer les bundles morts (Sensio, SwiftMailer, FOSUser si présents).\n";
$md .= "4. Saut vers 6.4 : mettre à jour recipes (composer recipes:update), corriger la config (encoders → password_hashers, etc.).\n";
$md .= "5. Saut vers " . TARGET . " : retirer les dépréciations 6.4, monter les bundles, retester.\n";
$md .= "6. CI : lancer la suite de tests à chaque étape, rollback tagué.\n\n";

$md .= "## 5. Estimation indicative\n\n";
$md .= "**~$estimateDays jour(s) de travail** (base version : $baseDays j + taille projet : $sizeDays j + points détectés : $findingsDays j). "
     . "Estimation automatique à affiner selon la couverture de tests et les dépendances tierces.\n\n";

$md .= "## 6. À vérifier manuellement (non couvert par le scanner)\n\n";
$md .= "- Dépréciations visibles seulement à l'exécution (lancer `bin/console` et la suite de tests avec logs).\n";
$md .= "- Bundles tiers sans version compatible " . TARGET . " (checker : `composer outdated --direct`, symfony/check-composer-requirements).\n";
$md .= "- JavaScript/CSS (webpack encore / asset mapper) et intégrations externes (paiement, SSO).\n";

// ------------------------------------------------------------- format

$format = 'md';
for ($i = 2; $i < $argc; $i++) {
    if ($argv[$i] === '--format' && isset($argv[$i + 1])) { $format = strtolower($argv[++$i]); }
}
if (!in_array($format, ['md', 'html'], true)) $format = 'md';

/** Mini convertisseur Markdown → HTML (limité au sous-ensemble produit ici). */
function inlineMd(string $s): string {
    $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
    return $s;
}

function mdToHtml(string $md, string $title): string {
    $lines = explode("\n", $md);
    $out = []; $inList = false; $inOrderedList = false; $inTable = false; $tableHeader = false;
    $closeList = function () use (&$out, &$inList, &$inOrderedList) {
        if ($inList) { $out[] = '</ul>'; $inList = false; }
        if ($inOrderedList) { $out[] = '</ol>'; $inOrderedList = false; }
    };
    $closeTable = function () use (&$out, &$inTable) {
        if ($inTable) { $out[] = '</tbody></table>'; $inTable = false; $tableHeader = false; }
    };
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t === '') { $closeList(); $closeTable(); continue; }
        if (preg_match('/^###\s+(.*)/', $t, $m)) {
            $closeList(); $closeTable();
            $out[] = '<h3>' . inlineMd($m[1]) . '</h3>'; continue;
        }
        if (preg_match('/^##\s+(.*)/', $t, $m)) {
            $closeList(); $closeTable();
            $out[] = '<h2>' . inlineMd($m[1]) . '</h2>'; continue;
        }
        if (preg_match('/^#\s+(.*)/', $t, $m)) {
            $closeList(); $closeTable();
            $out[] = '<h1>' . inlineMd($m[1]) . '</h1>'; continue;
        }
        if (str_starts_with($t, '> ')) {
            $closeList(); $closeTable();
            $out[] = '<blockquote>' . inlineMd(substr($t, 2)) . '</blockquote>'; continue;
        }
        if (str_starts_with($t, '|')) {
            $closeList();
            if (!$inTable) { $out[] = '<table>'; $inTable = true; $tableHeader = true; }
            $cells = array_map('trim', explode('|', trim($t, '|')));
            if (preg_match('/^[-: ]+$/', implode('', $cells))) continue; // ligne séparatrice
            $tag = $tableHeader ? 'th' : 'td';
            $out[] = '<tr>' . implode('', array_map(fn($c) => "<$tag>" . inlineMd($c) . "</$tag>", $cells)) . '</tr>';
            $tableHeader = false;
            continue;
        }
        if (preg_match('/^-\s+(.*)/', $t, $m)) {
            $closeTable();
            if (!$inList) { $closeList(); $out[] = '<ul>'; $inList = true; }
            $out[] = '<li>' . inlineMd($m[1]) . '</li>'; continue;
        }
        if (preg_match('/^\d+\.\s+(.*)/', $t, $m)) {
            $closeTable();
            if (!$inOrderedList) { $closeList(); $out[] = '<ol>'; $inOrderedList = true; }
            $out[] = '<li>' . inlineMd($m[1]) . '</li>'; continue;
        }
        $closeList(); $closeTable();
        $out[] = '<p>' . inlineMd($t) . '</p>';
    }
    $closeList(); $closeTable();
    $body = implode("\n", $out);
    $css = <<<CSS
    body{font-family:'Segoe UI',system-ui,sans-serif;color:#1c2333;line-height:1.6;max-width:840px;margin:0 auto;padding:32px 24px;}
    h1{font-size:1.6rem;border-bottom:3px solid #4f8cff;padding-bottom:10px;}
    h2{font-size:1.2rem;margin-top:32px;color:#163a80;}
    h3{font-size:1rem;margin-top:22px;}
    table{width:100%;border-collapse:collapse;margin:12px 0;font-size:.92rem;}
    th,td{text-align:left;padding:8px 12px;border-bottom:1px solid #dde3ee;vertical-align:top;}
    th{background:#f0f4fb;}
    code{background:#eef1f7;padding:1px 5px;border-radius:4px;font-size:.86em;word-break:break-all;}
    blockquote{border-left:4px solid #ffb84f;background:#fff8ec;margin:14px 0;padding:10px 16px;}
    strong{color:#0f2a66;}
    @media print{body{padding:0;}h2{page-break-after:avoid;}h3{page-break-after:avoid;}}
    CSS;
    return "<!DOCTYPE html>\n<html lang=\"fr\">\n<head>\n<meta charset=\"UTF-8\">\n<title>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</title>\n<style>$css</style>\n</head>\n<body>\n$body\n</body>\n</html>\n";
}

if ($format === 'html') {
    file_put_contents($outPath, mdToHtml($md, "Audit de migration Symfony — $symfonyBranch"));
} else {
    file_put_contents($outPath, $md);
}

// ------------------------------------------------------------- sortie CLI

$counts = ['BLOQUANT' => 0, 'MAJEUR' => 0, 'MINEUR' => 0];
foreach ($byRule as $idx => $occ) { $counts[$rules[$idx][2]] += count($occ); }

echo "=== symfony-audit ===\n";
echo "Projet          : $root\n";
echo "Symfony         : $symfonyBranch (cible " . TARGET . " LTS)\n";
echo "PHP requis      : $phpReq\n";
echo "Fichiers scannés: $scanned\n";
echo "Findings        : {$counts['BLOQUANT']} bloquant(s), {$counts['MAJEUR']} majeur(s), {$counts['MINEUR']} mineur(s)\n";
echo "Estimation      : ~$estimateDays jour(s)\n";
echo "Format          : $format\n";
echo "Rapport écrit   : $outPath\n";
