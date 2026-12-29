<?php
// ═══════════════════════════════════════════════════════════════
// generate.php : génère les SVG animés du profil GitHub
// ───────────────────────────────────────────────────────────────
// Même identité que le portfolio mrebecca.net : crème #F5F6EF, vert
// encre #013E37, framboise #E0295F, polices Anton / JetBrains Mono /
// Hanken Grotesk. GitHub affiche les SVG comme des images, sans accès
// aux fichiers externes : tout est embarqué (polices réduites aux
// caractères utiles dans tools/polices/, images en base64).
//
// Usage (depuis la racine du dépôt 0nnen) :
//   php tools/generate.php [chemin/du/portfolio]
// Projets, étiquettes, éclats et motifs viennent du portfolio.
//
// Le README est une seule page continue : les images se touchent, et
// chaque SVG peint le fond de sa section jusqu'au bord.
// ═══════════════════════════════════════════════════════════════

$root = dirname(__DIR__);
$port = rtrim($argv[1] ?? dirname($root) . '/0nnen.github.io', '/\\');
$out  = "$root/assets";
if (!is_dir($out)) mkdir($out, 0755, true);
require "$port/inc/portfolio.php"; // label(), wideUrl(), ECLATS, ECLAT_FORMES

const INK = '#013E37', CREAM = '#F5F6EF', NIGHT = '#011E1A', ROSE = '#E0295F', ROSE_CLAIR = '#FF5C8A';
const SITE = 'https://mrebecca.net', MAIL = 'mathias.rebecca2@gmail.com', W = 1200;

// ── Données du portfolio ──────────────────────────────────────
$js = file_get_contents("$port/js/data.js");
$i = strpos($js, '|| ');
$data = json_decode(substr($js, $i + 3, strrpos($js, '}') - $i - 2), true);
if (!$data) { fwrite(STDERR, "js/data.js du portfolio illisible\n"); exit(1); }
$CHASSES = json_decode(file_get_contents(__DIR__ . '/polices/chasses.json'), true);

// ── Outils ────────────────────────────────────────────────────
function x($s): string { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }
function chars(string $s): array { return preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY); }

/** Largeur d'un texte en Anton ou Hanken Grotesk (chasses réelles) */
function large(string $s, float $size, string $f = 'anton'): float {
    global $CHASSES; $w = 0;
    foreach (chars($s) as $c) $w += $CHASSES[$f][$c] ?? 500;
    return $w * $size / 1000;
}
/** Largeur en JetBrains Mono (chasse fixe : 0,6 em) */
function monoW(string $s, float $size): float { return count(chars($s)) * $size * .6; }

/** Coupe un texte en lignes qui tiennent dans $max */
function lignes(string $s, float $size, float $max, string $f = 'hanken'): array {
    $l = ['']; 
    foreach (explode(' ', $s) as $mot) {
        $n = count($l) - 1; $essai = trim($l[$n] . ' ' . $mot);
        if ($l[$n] !== '' && large($essai, $size, $f) > $max) $l[] = $mot; else $l[$n] = $essai;
    }
    return $l;
}

function style(string $extra = ''): string {
    $css = '';
    foreach (['Anton' => 'anton', 'JetBrains Mono' => 'jetbrains-mono', 'Hanken Grotesk' => 'hanken-grotesk'] as $nom => $f)
        $css .= "@font-face{font-family:'$nom';src:url(data:font/woff2;base64," . base64_encode(file_get_contents(__DIR__ . "/polices/$f.woff2")) . ") format('woff2')}";
    return "<style>$css
.d{font-family:Anton,Impact,sans-serif}.m{font-family:'JetBrains Mono',Consolas,monospace}.b{font-family:'Hanken Grotesk','Segoe UI',sans-serif}
@keyframes monte{from{opacity:0;transform:translateY(46px)}to{opacity:1;transform:none}}
@keyframes flotte{from{transform:translateY(calc(var(--a)*-1)) rotate(calc(var(--r)*-1))}to{transform:translateY(var(--a)) rotate(var(--r))}}
@keyframes clig{0%,49%{opacity:1}50%,100%{opacity:0}}
@keyframes onde{0%{transform:none;opacity:.55}100%{transform:scale(2.9);opacity:0}}
.ecl{transform-box:fill-box;transform-origin:center;animation:flotte var(--d) ease-in-out infinite alternate}
$extra
@media (prefers-reduced-motion:reduce){*{animation:none!important}}
</style>";
}

/**
 * GitHub affiche le README sur 846 px. Chaque image y mesure un multiple de
 * 4 px ($px de large si elle partage sa rangée) : le compte reste rond quand
 * l'écran est à 125 ou 150 %, donc aucun trait clair entre deux morceaux.
 */
const LARGEUR = 846, COLS = [280, 284, 282], LIENS = [168, 172, 168, 172, 166];
function part(int $px): string { return round($px / LARGEUR * 100 + .0004, 3) . '%'; }
function svg(string $name, int $w, int $h, string $title, string $body, int $px = LARGEUR): void {
    global $out;
    $hp = 4 * (int)round($h * LARGEUR / W / 4);
    $s = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"$px\" height=\"$hp\" viewBox=\"0 0 $w $h\" preserveAspectRatio=\"none\" role=\"img\" aria-label=\"" . x($title) . "\"><title>" . x($title) . "</title>$body</svg>\n";
    file_put_contents("$out/$name", $s);
    printf("%-28s %4d Ko\n", $name, strlen($s) / 1024);
}
function fond(string $c, int $w, int $h): string { return "<rect width=\"$w\" height=\"$h\" fill=\"$c\"/>"; }

/** Motif lunes, étoiles et points du site ; $dx/$dy le raccordent d'une image à l'autre */
function ciel(string $c, float $op, int $w, int $h, int $dx = 0, int $dy = 0, int $y0 = 0): string {
    global $port;
    $in = preg_replace('/^.*?<svg[^>]*>|<\/svg>\s*$/s', '', file_get_contents("$port/assets/logo/ciel.svg"));
    return "<defs><pattern id=\"ciel\" width=\"126\" height=\"201.6\" patternUnits=\"userSpaceOnUse\" patternTransform=\"translate(-$dx -$dy)\"><g fill=\"$c\">$in</g></pattern></defs>"
         . "<rect y=\"$y0\" width=\"$w\" height=\"" . ($h - $y0) . "\" fill=\"url(#ciel)\" opacity=\"$op\"/>";
}

/** Bord en dents (couronne du logo) : hauteurs dans l'unité 1200, répétées tous les 420 */
function dents(int $dec = 0): array {
    $p = [[0,18],[38,6],[64,20],[112,2],[150,22],[190,10],[226,24],[270,4],[312,20],[346,9],[386,25]];
    $pts = [];
    for ($k = -1; $k < 4; $k++) foreach ($p as [$x, $y]) $pts[] = [$x + $k * 420 - $dec, $y];
    return $pts;
}
/** Dents de $c qui pendent du haut de l'image */
function dentsHaut(string $c, int $dec = 0): string {
    $d = 'M-500 -2'; foreach (dents($dec) as [$x, $y]) $d .= "L$x " . (36 - $y);
    return "<path d=\"{$d}L2000 -2Z\" fill=\"$c\"/>";
}
/** Trait en dents, à la hauteur $y0 */
function dentsTrait(string $c, int $y0): string {
    $d = ''; foreach (dents(90) as $k => [$x, $y]) $d .= ($k ? 'L' : 'M') . "$x " . ($y0 + $y);
    return "<path d=\"$d\" fill=\"none\" stroke=\"$c\" stroke-width=\"4\" stroke-linejoin=\"round\"/>";
}

/** Grappe d'éclats du site, qui flotte */
function grappe(string $nom, float $x, float $y, float $s, string $c): string {
    $o = "<g transform=\"translate($x $y) scale($s)\" fill=\"$c\">";
    foreach (ECLATS[$nom][2] as $i => [$f, $ex, $ey, $es, $a, $amp, $rot]) {
        [$t, $d] = ECLAT_FORMES[$f];
        $o .= sprintf('<g class="ecl" style="--a:%spx;--r:%sdeg;--d:%ss"><path transform="translate(%s %s) rotate(%s) scale(%s) translate(%s)" d="%s"/></g>',
            $amp * ($i % 2 ? -1 : 1), $rot * ($i % 3 ? 1 : -1), 3 + ($i * 7 % 5) * .55, $ex, $ey, $a, $es, $t, $d);
    }
    return $o . '</g>';
}

/** Mascotte du site (930 × 826) */
function mascotte(float $x, float $y, float $w, string $attr = ''): string {
    global $port;
    $in = preg_replace('/^.*?<svg[^>]*>|<\/svg>\s*$/s', '', file_get_contents("$port/assets/logo/icone.svg"));
    return "<g transform=\"translate($x $y) scale(" . round($w / 930, 4) . ")\"><g $attr>$in</g></g>";
}

/** « Zone 02  Level select » */
function zone(string $n, string $t, string $fg, string $bg, int $y): string {
    return "<rect x=\"48\" y=\"$y\" width=\"118\" height=\"42\" fill=\"$fg\"/><text x=\"107\" y=\"" . ($y + 28) . "\" text-anchor=\"middle\" class=\"m\" font-size=\"20\" fill=\"$bg\">Zone $n</text>"
         . ($t !== '' ? "<text x=\"190\" y=\"" . ($y + 28) . "\" class=\"m\" font-size=\"20\" fill=\"$fg\">" . x($t) . '</text>' : '');
}
/** Titre Anton : premier mot plein, second en contour */
function titre(string $a, string $b, float $x, float $y, float $fs, string $c): string {
    return "<text x=\"$x\" y=\"$y\" class=\"d\" font-size=\"$fs\" fill=\"$c\">" . x($a) . '</text>'
         . '<text x="' . round($x + large("$a ", $fs), 1) . "\" y=\"$y\" class=\"d\" font-size=\"$fs\" fill=\"none\" stroke=\"$c\" stroke-width=\"2.6\">" . x($b) . '</text>';
}
/** Bouton du site : cadre net et ombre dure */
function bouton(float $x, float $y, float $w, float $h, string $t, string $bg, string $fg, string $ombre, float $fs = 20, string $pic = ''): string {
    $tw = monoW($t, $fs) + ($pic ? 30 : 0); $tx = $x + ($w - $tw) / 2;
    return '<rect x="' . ($x + 7) . '" y="' . ($y + 7) . "\" width=\"$w\" height=\"$h\" fill=\"$ombre\"/>"
         . "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" fill=\"$bg\" stroke=\"" . INK . '" stroke-width="3"/>'
         . ($pic ? "<path transform=\"translate($tx " . ($y + $h / 2) . ")\" d=\"$pic\" fill=\"$fg\"/>" : '')
         . '<text x="' . ($tx + ($pic ? 30 : 0)) . '" y="' . ($y + $h / 2 + $fs * .35) . "\" class=\"m\" font-size=\"$fs\" fill=\"$fg\">" . x($t) . '</text>';
}
const LECTURE = 'M0 -9L17 0L0 9Z';

/** Image du portfolio, recadrée et embarquée ; $cx : point gardé au centre (0 à 1) */
function vue(string $rel, int $w, int $h, float $cx = .5): string {
    global $port;
    static $ff = null;
    if ($ff === null) {
        $ff = strtok(trim((string)shell_exec('where ffmpeg 2>NUL')), "\r\n") ?: '';
        if ($ff === '') $ff = glob(getenv('LOCALAPPDATA') . '/Microsoft/WinGet/Packages/Gyan.FFmpeg*/ffmpeg-*/bin/ffmpeg.exe')[0] ?? 'ffmpeg';
    }
    $src = $port . '/' . ltrim(strtok($rel, '?'), '/');
    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $src);
    if (is_file($webp)) $src = $webp;
    $tmp = sys_get_temp_dir() . '/vue_' . md5($rel . $w . $h . $cx) . '.webp';
    exec(escapeshellarg($ff) . ' -v error -y -i ' . escapeshellarg($src)
        . " -vf \"scale=$w:$h:force_original_aspect_ratio=increase,crop=$w:$h:(iw-ow)*$cx\" -frames:v 1 -c:v libwebp -quality 72 " . escapeshellarg($tmp), $o, $rc);
    if ($rc !== 0 || !is_file($tmp)) { fwrite(STDERR, "vignette impossible : $rel\n"); exit(1); }
    $b = base64_encode(file_get_contents($tmp)); unlink($tmp);
    return "data:image/webp;base64,$b";
}

// ══════════════════════════════════════════════════════════════
// 1. BANDEAU DES COMPÉTENCES, bordé de dents
// ══════════════════════════════════════════════════════════════
/** Texte défilant avec losanges framboise : [css, svg] */
function defile(array $mots, float $fs, float $y, string $c, string $rose, float $vit, bool $retour = false): array {
    $t = ''; $x = 0;
    foreach ($mots as $m) {
        $t .= "<text x=\"" . round($x, 1) . "\" y=\"$y\">" . x($m) . '</text>'; $x += large($m, $fs) + 28;
        $t .= '<path transform="translate(' . round($x, 1) . ' ' . ($y - $fs * .43) . ")\" d=\"M0 -6L6 0L0 6L-6 0Z\" fill=\"$rose\"/>"; $x += 28;
    }
    $L = round($x, 1); $n = (int)ceil(1500 / $L) + 1; $s = '';
    for ($k = 0; $k < $n; $k++) $s .= $k ? "<use href=\"#mots\" x=\"" . round($k * $L, 1) . '"/>' : "<g id=\"mots\">$t</g>";
    $sens = $retour ? "from{transform:translateX(-{$L}px)}to{transform:none}" : "to{transform:translateX(-{$L}px)}";
    return [".mq{animation:mq " . round($L / $vit) . "s linear infinite}@keyframes mq{{$sens}}", "<g class=\"mq\"><g class=\"d\" font-size=\"$fs\" fill=\"$c\">$s</g></g>"];
}
(function () {
    [$css, $t] = defile(['UNITY', 'UNREAL ENGINE', 'C#', 'C++', 'GAME DESIGN', 'LEVEL DESIGN', 'REACT', 'WEBGL', 'GAME JAMS'], 34, 52, CREAM, ROSE_CLAIR, 60);
    svg('marquee-skills.svg', W, 112, 'Unity, Unreal Engine, C#, C++, Game Design, Level Design, React, WebGL, Game Jams',
        style($css) . fond(CREAM, W, 112) . fond(INK, W, 74) . '<g transform="translate(0 72)">' . dentsHaut(INK) . '</g>' . $t);
})();

// ══════════════════════════════════════════════════════════════
// 2. EN-TÊTE : nom, machine à écrire, mur de jeux incliné
// ══════════════════════════════════════════════════════════════
(function () use ($data) {
    $H = 690;
    $css = '.n1{animation:monte .8s cubic-bezier(.2,.8,.2,1) .1s both}.n2{animation:monte .8s cubic-bezier(.2,.8,.2,1) .25s both}.n3{animation:monte .8s cubic-bezier(.2,.8,.2,1) .45s both}.cur{animation:clig 1.1s steps(1) infinite}';
    // machine à écrire : une ligne à la fois
    $tw = $data['TW_EN']; $per = 3.6; $tot = $per * count($tw); $fs = 22; $y = 438; $ecr = '';
    foreach ($tw as $k => $l) {
        $n = count(chars($l)); $w = round(monoW($l, $fs), 1);
        $a = $k * $per / $tot * 100; $b = ($k * $per + 1.5) / $tot * 100; $c = (($k + 1) * $per - .25) / $tot * 100;
        $css .= sprintf(".t$k{opacity:%d;animation:t$k {$tot}s steps(1) infinite}@keyframes t$k{0%%{opacity:0}%.2f%%{opacity:1}%.2f%%,100%%{opacity:0}}", $k ? 0 : 1, $a, $c)
              . sprintf(".c$k{animation:c$k {$tot}s infinite}@keyframes c$k{0%%,%.2f%%{transform:translateX(-{$w}px);animation-timing-function:steps($n)}%.2f%%,100%%{transform:none}}", $a, $b);
        $ecr .= "<g class=\"t$k\"><clipPath id=\"k$k\"><rect class=\"c$k\" x=\"48\" y=\"" . ($y - 24) . "\" width=\"$w\" height=\"34\"/></clipPath><text x=\"48\" y=\"$y\" class=\"m\" font-size=\"$fs\" fill=\"" . INK . "\" clip-path=\"url(#k$k)\">" . x($l) . '</text>'
              . "<g class=\"c$k\"><rect class=\"cur\" x=\"" . (52 + $w) . '" y="' . ($y - 19) . '" width="11" height="25" fill="' . ROSE . '"/></g></g>';
    }
    // mur : trois colonnes qui défilent en boucle, une sur deux à l'envers
    $cols = [['horde', 'cathy', 'overdrive', 'angrycats', 'tropical'], ['etheria', 'marble', 'voxel', 'menu-joueur', 'drip'], ['planeur', 'biomes', 'onnen', 'nigauland']];
    $vw = 196; $vh = 147; $g = 16; $mur = '';
    foreach ($cols as $k => $col) {
        $v = ''; $L = count($col) * ($vh + $g);
        foreach ($col as $j => $img) {
            $py = $j * ($vh + $g);
            $v .= '<rect x="7" y="' . ($py + 7) . "\" width=\"$vw\" height=\"$vh\" fill=\"" . INK . '" opacity=".22"/>'
                . "<image y=\"$py\" width=\"$vw\" height=\"$vh\" href=\"" . vue("assets/mur/$img.webp", 300, 225) . "\"/><rect y=\"$py\" width=\"$vw\" height=\"$vh\" fill=\"none\" stroke=\"" . INK . '" stroke-width="3"/>';
        }
        $css .= ".m$k{animation:m$k " . [46, 54, 50][$k] . "s linear infinite}@keyframes m$k{" . ($k % 2 ? "from{transform:translateY(-{$L}px)}to{transform:none}" : "to{transform:translateY(-{$L}px)}") . '}';
        $mur .= '<g transform="translate(' . ($k * ($vw + $g)) . " 0)\"><g class=\"m$k\"><g id=\"v$k\">$v</g><use href=\"#v$k\" y=\"$L\"/><use href=\"#v$k\" y=\"" . (2 * $L) . '"/></g></g>';
    }
    $bio = '';
    foreach (lignes('I design and build video games and interactive experiences, from deep game systems to the web platforms around them.', 23, 560) as $k => $l)
        $bio .= '<text x="48" y="' . (484 + $k * 33) . '" class="b" font-size="23" fill="' . INK . '">' . x($l) . '</text>';
    svg('header.svg', W, $H, 'Mathias REBECCA, Game & Web Developer', style($css) . fond(CREAM, W, $H)
        . '<defs><linearGradient id="voile" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".15"/><stop offset=".22" stop-color="#fff"/><stop offset=".78" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient><mask id="fondu"><rect width="1200" height="646" fill="url(#voile)"/></mask></defs>'
        . "<g mask=\"url(#fondu)\"><g transform=\"translate(716 -130) rotate(7)\">$mur</g></g>"
        . '<text x="48" y="62" class="m" font-size="20" fill="' . INK . '">Game &amp; web developer - France</text>'
        . '<g class="n1"><text x="44" y="226" class="d" font-size="166" fill="' . INK . '">MATHIAS</text></g>'
        . '<g class="n2"><text x="46" y="392" class="d" font-size="166" fill="' . CREAM . '" stroke="' . INK . '" stroke-width="3.4">REBECCA</text></g>'
        . $ecr . "<g class=\"n3\">$bio</g>"
        . '<g class="n3">' . bouton(48, 584, 212, 50, 'Press start', INK, CREAM, ROSE, 20, LECTURE) . '</g><g class="n3">' . bouton(290, 584, 200, 50, 'mrebecca.net', CREAM, INK, INK, 20) . '</g>'
        . dentsTrait(INK, $H - 28));
})();

// ══════════════════════════════════════════════════════════════
// 3. TITRE « MY PROJECTS » : la mascotte dépasse de la première rangée
// ══════════════════════════════════════════════════════════════
$Y = 0; // hauteur déjà peinte avec le motif : il continue d'une image à l'autre
$H = 282;
svg('title-levels.svg', W, $H, 'My projects, level select', style('.t{animation:monte .8s cubic-bezier(.2,.8,.2,1) .1s both}.mas{transform-origin:465px 826px;animation:bal 5s ease-in-out infinite alternate}@keyframes bal{from{transform:rotate(-4deg)}to{transform:rotate(5deg) translateY(-24px)}}')
    . fond(CREAM, W, $H) . ciel(INK, .05, W, $H) . zone('02', 'Level select', INK, CREAM, 40)
    . '<g class="t">' . titre('MY', 'PROJECTS', 45, 206, 116, INK) . '</g>'
    . '<text x="48" y="254" class="b" font-size="22" fill="' . INK . '">Click a card to open its page.</text>'
    . mascotte(852, 84, 250, 'class="mas"'));
$Y += $H;

// ══════════════════════════════════════════════════════════════
// 4. LES JEUX : des boîtes, comme sur le site (tranche, visuel, titre)
// ══════════════════════════════════════════════════════════════
$CADRAGE = ['angrycats' => .12, 'moteur-de-jeu' => .26, 'onnen-games' => .42, 'drip-or-drop' => .08];
$CW = 400; $CH = 424; $cw = 356; $ch = 388; $tr = 46;
$cards = []; $total = count($data['PROJECTS']) + 1;
$cadre = function (int $k, string $css, string $in) use (&$Y, $CW, $CH): string {
    $col = $k % 3; $dx = $col * $CW; $dy = $Y + intdiv($k, 3) * $CH;
    return style(".c{animation:monte .7s cubic-bezier(.2,.8,.2,1) " . ($col * .12) . "s both}$css") . fond(CREAM, $CW, $CH) . ciel(INK, .05, $CW, $CH, $dx, $dy) . '<g transform="translate(' . [40, 22, 4][$col] . " 0)\"><g class=\"c\">$in</g></g>";
};
foreach ($data['PROJECTS'] as $k => $p) {
    $nom = $p['titleEn'] ?: $p['title'];
    $tags = strtolower(implode(' ', $p['pills']) . ' ' . $p['tag'] . ' ' . $p['techs']);
    $moteur = str_contains($tags, 'unreal') ? 'Unreal' : (str_contains($tags, 'unity') ? 'Unity' : ($p['kind'] === 'web' ? 'Web' : 'C++'));
    $genre = array_values(array_filter(explode(' · ', label($p['tagEn'] ?? $p['tag'])), fn($t) => !preg_match('/^(unreal|unity|webgl|c\+\+)$/i', $t)));
    foreach ($genre as $j => $t) if ($j && !preg_match('/^[A-Z0-9]{2}/', $t)) $genre[$j] = lcfirst($t);
    $acte = isset($data['DOWNLOAD_URLS'][$p['pid']]) ? 'Download' : (isset($data['WEBGL_URLS'][$p['pid']]) || isset($data['PROJECT_URLS'][$p['pid']]) ? 'Play' : '');
    $src = $p['slug'] === 'marble-ball-it' ? wideUrl($p['slug'], $p['img']) : $p['img'];
    $iw = $cw - $tr; $fs = 42; $t = '';
    $li = lignes(strtoupper($nom), $fs, $iw - 36, 'anton');
    foreach ($li as $j => $l) $t .= '<text x="' . ($tr + 18) . '" y="' . ($ch - 52 - (count($li) - 1 - $j) * 48) . "\" class=\"d\" font-size=\"$fs\" fill=\"" . CREAM . '">' . x($l) . '</text>';
    $aw = $acte ? monoW($acte, 18) + 66 : 0; $ax = $cw - $aw;
    $in = "<rect x=\"8\" y=\"8\" width=\"$cw\" height=\"$ch\" rx=\"5\" fill=\"" . INK . '" opacity=".22"/>'
        . "<clipPath id=\"cad\"><rect width=\"$cw\" height=\"$ch\" rx=\"5\"/></clipPath><clipPath id=\"vis\"><rect x=\"$tr\" width=\"$iw\" height=\"$ch\"/></clipPath>"
        . '<linearGradient id="omb" x2="0" y2="1"><stop offset=".42" stop-color="' . NIGHT . '" stop-opacity="0"/><stop offset=".86" stop-color="' . NIGHT . '" stop-opacity=".9"/></linearGradient>'
        . "<g clip-path=\"url(#cad)\"><rect width=\"$cw\" height=\"$ch\" fill=\"" . INK . '"/>'
        . "<g clip-path=\"url(#vis)\"><image class=\"z\" x=\"$tr\" width=\"$iw\" height=\"$ch\" preserveAspectRatio=\"xMidYMid slice\" href=\"" . vue($src, 434, 544, $CADRAGE[$p['slug']] ?? .5) . '"/></g>'
        . "<rect x=\"$tr\" width=\"$iw\" height=\"$ch\" fill=\"url(#omb)\"/>"
        . ($acte ? "<path d=\"M$ax 0H{$cw}V40H" . ($ax + 14) . 'Z" fill="' . ROSE . '"/><path transform="translate(' . ($ax + 28) . ' 20) scale(.85)" d="' . ($acte === 'Play' ? LECTURE : 'M6 -10H10V0H15L8 7L1 0H6ZM0 9H16V12H0Z') . "\" fill=\"#fff\"/><text x=\"" . ($ax + 52) . "\" y=\"26\" class=\"m\" font-size=\"18\" fill=\"#fff\">$acte</text>" : '')
        . '<g class="d" font-size="22" fill="' . CREAM . "\"><text transform=\"translate(31 " . ($ch - 16) . ") rotate(-90)\">$moteur</text><text transform=\"translate(31 16) rotate(-90)\" text-anchor=\"end\">{$p['year']}</text></g>"
        . $t . '<text x="' . ($tr + 18) . '" y="' . ($ch - 20) . '" class="b" font-size="21" fill="' . CREAM . '">' . x(implode(', ', $genre)) . '</text></g>';
    $f = "lvl-{$p['slug']}.svg";
    svg($f, $CW, $CH, "$nom: {$p['descEn']}", $cadre($k, '.z{transform-origin:' . ($tr + $iw / 2) . 'px ' . ($ch / 2) . 'px;animation:z 11s ease-in-out ' . (-$k * 1.7) . 's infinite alternate}@keyframes z{to{transform:scale(1.09)}}', $in), COLS[$k % 3]);
    $cards[] = [$f, SITE . "/en/projects/{$p['slug']}/", "$nom. {$p['descEn']}"];
}
// dernière case : tout voir sur le site
$k = count($cards); $li = '';
foreach (['ALL MY', 'PROJECTS'] as $j => $l) $li .= '<text x="' . ($cw / 2) . '" y="' . (262 + $j * 58) . '" text-anchor="middle" class="d" font-size="52" fill="' . CREAM . '">' . $l . '</text>';
svg('lvl-all.svg', $CW, $CH, 'All my projects on mrebecca.net', $cadre($k, '.f{transform-origin:465px 413px;animation:f 3.4s ease-in-out infinite alternate}@keyframes f{from{transform:rotate(-5deg)}to{transform:rotate(5deg) translateY(-34px)}}',
    "<rect x=\"8\" y=\"8\" width=\"$cw\" height=\"$ch\" rx=\"5\" fill=\"" . ROSE . "\"/><rect width=\"$cw\" height=\"$ch\" rx=\"5\" fill=\"" . INK . '"/>' . mascotte($cw / 2 - 80, 42, 160, 'class="f"') . $li
    . '<text x="' . ($cw / 2) . '" y="358" text-anchor="middle" class="m" font-size="19" fill="' . CREAM . '">mrebecca.net</text>'), COLS[$k % 3]);
$cards[] = ['lvl-all.svg', SITE . '/en/#projects', 'All my projects on mrebecca.net'];
$Y += (int)ceil(count($cards) / 3) * $CH;
// rangée incomplète : cases vides, le fond reste continu
while (count($cards) % 3) { $k = count($cards); $f = "vide-$k.svg"; svg($f, $CW, $CH, '', $cadre($k, '', ''), COLS[$k % 3]); $cards[] = [$f, SITE . '/en/#projects', '']; }
foreach (glob("$out/{lvl,vide}-*.svg", GLOB_BRACE) as $f) if (!in_array(basename($f), array_column($cards, 0), true)) { unlink($f); echo 'retiré : ' . basename($f) . "\n"; }

// ══════════════════════════════════════════════════════════════
// 5. BANDEAU DES JEUX, incliné entre la crème et le vert
// ══════════════════════════════════════════════════════════════
(function () use ($data, &$Y) {
    $H = 150;
    $noms = array_map(fn($p) => strtoupper($p['titleEn'] ?? $p['title']), array_merge([$data['VEDETTE']], $data['PROJECTS']));
    [$css, $t] = defile($noms, 34, 48, INK, ROSE, 60, true);
    svg('marquee-levels.svg', W, $H, implode(', ', $noms), style($css) . fond(CREAM, W, $H) . ciel(INK, .05, W, $H, 0, $Y)
        . '<path d="M0 84L1200 60V152H0Z" fill="' . INK . '"/><g transform="rotate(-1.2 600 75)"><rect x="-34" y="47" width="1290" height="68" fill="' . NIGHT . '" opacity=".5"/><rect x="-40" y="40" width="1280" height="68" fill="' . CREAM . '" stroke="' . INK . '" stroke-width="3"/><g transform="translate(-30 39)">' . $t . '</g></g>');
})();

// ══════════════════════════════════════════════════════════════
// 6. INVENTAIRE : chiffres et outils
// ══════════════════════════════════════════════════════════════
(function () use ($port) {
    $css = '.t{animation:monte .8s cubic-bezier(.2,.8,.2,1) .1s both}'; $s = '';
    foreach ([['2,048', '', 'Enemies at once in Birthday Survivor'], ['6', '', 'Years of dev'], ['100', '+', 'Downloads']] as $k => [$n, $plus, $l]) {
        $x = 48 + $k * 368;
        $s .= "<rect x=\"$x\" y=\"226\" width=\"368\" height=\"128\" fill=\"none\" stroke=\"" . CREAM . "\" stroke-opacity=\".45\" stroke-width=\"2\"/><text x=\"" . ($x + 22) . '" y="296" class="d" font-size="58" fill="' . CREAM . "\">$n" . ($plus ? '<tspan fill="' . ROSE_CLAIR . "\">$plus</tspan>" : '') . '</text>'
            . '<text x="' . ($x + 22) . '" y="332" class="b" font-size="19" fill="' . CREAM . "\" opacity=\".85\">$l</text>";
    }
    $slots = [
        ['jeu', '[Slot A] Game engines', 334, ['Unity', 'Unreal Engine', 'WebGL', 'Shader Graph', 'Blueprint', 'GAS', 'UI/UX']],
        ['code', '[Slot B] Languages', 334, ['C#', 'C++', 'JavaScript', 'SQL', 'PHP', 'MySQL', 'Python', 'HLSL', 'HTML5 / CSS3']],
        ['web', '[Slot C] Web & tools', 396, ['React', 'Next.js', 'Node.js', 'Supabase', 'Firebase', 'Tailwind', 'Figma', 'Blender', 'Aseprite', 'Rider', 'Git', 'GitHub Actions']],
    ];
    $x = 48; $y = 394; $bas = 0; $blocs = [];
    foreach ($slots as $k => [$pic, $l, $w, $tags]) {
        $in = preg_replace('/^.*?<svg[^>]*>|<\/svg>\s*$/s', '', file_get_contents("$port/assets/logo/picto-$pic.svg"));
        $b = '<g transform="translate(' . ($x + 20) . ' ' . ($y + 20) . ") scale(1.1)\">$in</g><text x=\"" . ($x + 20) . '" y="' . ($y + 104) . '" class="m" font-size="19" fill="' . CREAM . '">' . x($l) . '</text>';
        $tx = $x + 20; $ty = $y + 126;
        foreach ($tags as $t) {
            $tw = monoW($t, 18) + 24;
            if ($tx + $tw > $x + $w - 14) { $tx = $x + 20; $ty += 46; }
            $b .= "<rect x=\"$tx\" y=\"$ty\" width=\"$tw\" height=\"36\" fill=\"none\" stroke=\"" . CREAM . '" stroke-opacity=".6" stroke-width="2"/><text x="' . ($tx + 12) . '" y="' . ($ty + 24) . '" class="m" font-size="18" fill="' . CREAM . '">' . x($t) . '</text>';
            $tx += $tw + 10;
        }
        $bas = max($bas, $ty + 58); $blocs[] = [$x, $w, $b]; $x += $w + 20;
    }
    foreach ($blocs as $k => [$bx, $bw, $b]) { $css .= ".s$k{animation:monte .7s cubic-bezier(.2,.8,.2,1) " . (.2 + $k * .12) . 's both}'; $s .= "<g class=\"s$k\"><rect x=\"$bx\" y=\"$y\" width=\"$bw\" height=\"" . ($bas - $y) . '" fill="none" stroke="' . CREAM . "\" stroke-opacity=\".45\" stroke-width=\"2\"/>$b</g>"; }
    $H = $bas + 40;
    svg('inventory.svg', W, $H, 'The toolbox: Unity, Unreal Engine, C#, C++, JavaScript, React, PHP, MySQL', style($css) . fond(INK, W, $H) . ciel(CREAM, .05, W, $H)
        . zone('04', 'Inventory', CREAM, INK, 34) . '<g class="t">' . titre('THE', 'TOOLBOX', 45, 194, 104, CREAM) . '</g>' . grappe('contact', 890, 24, .95, CREAM) . $s);
})();

// ══════════════════════════════════════════════════════════════
// 7. CONTINUE ? : le contact du site
// ══════════════════════════════════════════════════════════════
(function () {
    $H = 610; $css = ''; $fs = 196; $mot = 'CONTINUE ?'; $xx = (W - large($mot, $fs)) / 2; $l = '';
    foreach (chars($mot) as $k => $c) {
        if ($c !== ' ') { $css .= ".w$k{animation:vague 1.8s ease-in-out " . ($k * .07) . 's infinite}'; $l .= "<g class=\"w$k\"><text x=\"" . round($xx, 1) . "\" y=\"346\" class=\"d\" font-size=\"$fs\" fill=\"" . INK . "\">$c</text></g>"; }
        $xx += large($c, $fs);
    }
    $css .= '@keyframes vague{0%,100%{transform:none}50%{transform:translateY(-16px)}}.o{transform-box:fill-box;transform-origin:center;animation:onde 2s ease-out infinite}.o2{animation-delay:1s}.mas{transform-origin:465px 413px;animation:f 3.6s ease-in-out infinite alternate}@keyframes f{from{transform:rotate(6deg)}to{transform:rotate(14deg) translateY(-40px)}}';
    $dispo = 'Available now: full-time, contract, work-study'; $dw = monoW($dispo, 19) + 62; $x0 = (W - 118 - 14 - $dw) / 2;
    svg('continue.svg', W, $H, "Continue? $dispo", style($css) . fond(CREAM, W, $H) . dentsHaut(INK)
        . "<g transform=\"translate(" . ($x0 - 48) . ' 0)">' . zone('05', '', INK, CREAM, 92) . '</g>'
        . '<rect x="' . ($x0 + 132) . "\" y=\"93\" width=\"$dw\" height=\"40\" fill=\"none\" stroke=\"" . INK . '" stroke-width="2"/>'
        . '<g fill="#1E9E5A">' . implode('', array_map(fn($c) => '<circle ' . $c . ' cx="' . ($x0 + 158) . '" cy="113" r="7"/>', ['class="o"', 'class="o o2"', ''])) . '</g>'
        . '<text x="' . ($x0 + 178) . '" y="120" class="m" font-size="19" fill="' . INK . "\">$dispo</text>"
        . $l . '<g class="b" font-size="25" text-anchor="middle" fill="' . INK . '"><text x="600" y="418">Game dev, web, jam collaboration:</text><text x="600" y="452">I am open to all creative conversations.</text></g>'
        . bouton(400, 492, 400, 74, MAIL, INK, CREAM, ROSE, 22)
        . grappe('salut', 36, 62, .85, INK) . grappe('contact', 880, 372, 1, INK) . mascotte(84, 384, 206, 'class="mas"'));
    // liens : une rangée de cases, le fond crème continue
    foreach ([['portfolio', 'Portfolio', INK, CREAM, ROSE], ['mail', 'E-mail', CREAM, INK, INK], ['linkedin', 'LinkedIn', CREAM, INK, INK], ['itch', 'itch.io', CREAM, INK, INK], ['onnen', 'onnen.games', CREAM, INK, INK]] as $k => [$f, $t, $bg, $fg, $o])
        svg("btn-$f.svg", 240, 116, $t, style() . fond(CREAM, 240, 116) . bouton(16, 18, 201, 60, $t, $bg, $fg, $o, 22), LIENS[$k]);
})();

// ══════════════════════════════════════════════════════════════
// 8. PIED DE PAGE
// ══════════════════════════════════════════════════════════════
svg('footer.svg', W, 84, 'Mathias Rebecca, France, Paris, remote', style() . fond(INK, W, 84)
    . '<g class="m" font-size="19" fill="' . CREAM . '"><text x="48" y="49">© ' . date('Y') . ' Mathias Rebecca</text><text x="1152" y="49" text-anchor="end">France · Paris · Remote</text></g>');

// ══════════════════════════════════════════════════════════════
// 9. README.md : une seule page continue
// ──────────────────────────────────────────────────────────────
// Aucun espace entre les balises (retours à la ligne à l'intérieur des
// chevrons) et align="top" : les images se touchent sans trait clair.
// Bandeau des compétences en haut et Etheria's End absent des cartes :
// choix faits sur GitHub en octobre 2026.
// ══════════════════════════════════════════════════════════════
$S = SITE . '/en/'; $M = 'mailto:' . MAIL; $SN = 'https://raw.githubusercontent.com/0nnen/0nnen/output/snake.svg';
$blocs = [
    [$S, 'assets/marquee-skills.svg', '100%', 'Unity, Unreal Engine, C#, C++, Game Design, Level Design, React, WebGL, Game Jams'],
    [$S, 'assets/header.svg', '100%', 'Mathias REBECCA, game and web developer based in France. Unity, Unreal Engine, C#, C++, web.'],
    ["{$S}#projects", 'assets/title-levels.svg', '100%', 'My projects. Click a card to open its page.'],
];
foreach ($cards as $k => [$f, $u, $alt]) $blocs[] = [$u, "assets/$f", part(COLS[$k % 3]), $alt];
array_push($blocs,
    ["{$S}#projects", 'assets/marquee-levels.svg', '100%', 'All the games'],
    ["{$S}#skills", 'assets/inventory.svg', '100%', 'The toolbox. Engines: Unity, Unreal Engine, WebGL, Shader Graph, Blueprint, GAS, UI/UX. Languages: C#, C++, JavaScript, SQL, PHP, MySQL, Python, HLSL, HTML5 / CSS3. Web and tools: React, Next.js, Node.js, Supabase, Firebase, Tailwind, Figma, Blender, Aseprite, Rider, Git, GitHub Actions.'],
    ['https://github.com/0nnen?tab=repositories', $SN, '100%', 'Contribution graph eaten by an arcade snake'],
    [$M, 'assets/continue.svg', '100%', 'Continue? Available now: full-time, contract, work-study. ' . MAIL],
    [$S, 'assets/btn-portfolio.svg', part(LIENS[0]), 'Portfolio'], [$M, 'assets/btn-mail.svg', part(LIENS[1]), 'E-mail'],
    ['https://www.linkedin.com/in/mathias-rebecca', 'assets/btn-linkedin.svg', part(LIENS[2]), 'LinkedIn'],
    ['https://onnen.itch.io', 'assets/btn-itch.svg', part(LIENS[3]), 'itch.io'], ['https://onnen.games', 'assets/btn-onnen.svg', part(LIENS[4]), 'onnen.games'],
    [$S, 'assets/footer.svg', '100%', 'Mathias Rebecca. France, Paris, remote.']);
$md = "<!-- Généré par tools/generate.php : modifier le script plutôt que ce fichier. -->\n<p align=\"center\"";
foreach ($blocs as [$u, $src, $w, $alt]) $md .= "\n><a href=\"" . x($u) . '"><img src="' . x($src) . "\" width=\"$w\" align=\"top\" alt=\"" . x($alt) . '"></a';
file_put_contents("$root/README.md", "$md\n></p>\n");
echo "README.md écrit\n";
