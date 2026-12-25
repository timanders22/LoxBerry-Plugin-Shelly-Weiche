<?php
/** Schaubild der Linie: was gezeigt wird. Zeichnen und Pruefen macht schaubild.php. */
if (!function_exists('sw_config')) {
    $sw_sb_ort = basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 3) . '/html/plugins/' . basename(__DIR__) : dirname(__DIR__) . '/html';
    require_once $sw_sb_ort . '/sw_lib.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('sw_schaubild')) {

/** Gespeicherte und erkannte Geraete: praefix, name, ein, empfang (0 = nie), zahl, abstand (Median, s), werte, batterie. */
function sw_schaubild_geraete(array $c, array $stand)
{
    $aus = array();
    foreach ($c['geraete'] as $e) { $aus[$e['praefix']] = array('name' => $e['name'], 'ein' => (int) $e['ein']); }
    foreach (array_keys($stand['geraete']) as $p) { if (!isset($aus[$p])) { $aus[$p] = array('name' => (string) $p, 'ein' => 0); } }
    foreach ($aus as $p => $x) {
        $g = isset($stand['geraete'][$p]) && is_array($stand['geraete'][$p]) ? $stand['geraete'][$p] : array();
        $a = isset($g['abstaende']) && is_array($g['abstaende']) ? array_filter($g['abstaende'], 'is_int') : array();
        sort($a);
        $aus[$p] = $x + array('praefix' => (string) $p, 'empfang' => isset($g['empfang']) ? (int) $g['empfang'] : 0, 'zahl' => isset($g['zahl']) ? (int) $g['zahl'] : 0,
            'abstand' => $a ? $a[intdiv(count($a), 2)] : null, 'werte' => isset($g['werte']) && is_array($g['werte']) ? $g['werte'] : array(), 'batterie' => isset($g['batterie']) ? sw_zahl($g['batterie']) : null);
    }
    return array_values($aus);
}

function sw_schaubild()
{
    $L = sw_schaubild_linie();
    $c = sw_config(false);
    if ($c === null) { $c = sw_vorgaben(); }
    $geraete = sw_schaubild_geraete($c, sw_geraete_lesen());
    $takt = sw_takt_lesen();
    $lauf = sw_haus_lauf_lesen();
    $jetzt = time();
    $vor = function ($ts) use ($jetzt) { return (int) $ts > 0 ? sw_alter_text($jetzt - (int) $ts) : sw_t('BILD.NIE'); };
    $frisch = function (array $g) use ($jetzt) { return $g['empfang'] > 0 && $jetzt - $g['empfang'] <= SW_STUMM; };
    list($liste) = sw_haus_zuordnung($c);
    $namen = array();
    foreach ($liste as $z) { $namen[$z['praefix']] = $z['name']; }
    $sitzung = isset($lauf['sitzung']['zeit'], $lauf['sitzung']['lage']) ? $lauf['sitzung'] : null;
    $sendet = $namen && $sitzung !== null && $sitzung['lage'] === 'ok' && $jetzt - (int) $sitzung['zeit'] < SW_TAKT_ALT;
    $fehler = $namen && $sitzung !== null && $sitzung['lage'] !== 'ok';

    $knoten = array();
    $kanten = array();
    $karten = array();
    $reihe = $geraete;
    usort($reihe, function ($a, $b) { return $a['empfang'] - $b['empfang']; });
    $einzeln = count($reihe) > 5 ? 4 : count($reihe);
    $zeilen = count($reihe) > 5 ? 5 : count($reihe);
    $y = function ($i) use ($zeilen) { return $zeilen < 2 ? 50 : 10 + 80 * $i / ($zeilen - 1); };
    foreach (array_slice($reihe, 0, $einzeln) as $i => $g) {
        $da = $frisch($g);
        $knoten[] = array('id' => 'g' . $i, 'name' => $g['name'], 'platz' => array(14, $y($i)), 'symbol' => 'geraet', 'unter' => $vor($g['empfang']), 'art' => $da ? 'gut' : 'grau');
        $kanten[] = array('von' => 'g' . $i, 'nach' => 'weiche', 'wert' => $da ? $g['zahl'] : null, 'einheit' => sw_t('BILD.MELDUNGEN'), 'art' => 'gut');
    }
    if ($einzeln < count($reihe)) {
        $rest = array_filter(array_slice($reihe, $einzeln), $frisch);
        $alle = count($reihe) - $einzeln;
        $knoten[] = array('id' => 'rest', 'name' => sprintf(sw_t('BILD.WEITERE'), $alle), 'platz' => array(14, $y(4)), 'symbol' => 'geraet', 'unter' => $vor(max(array_column($reihe, 'empfang'))),
            'art' => count($rest) === $alle ? 'gut' : ($rest ? 'warn' : 'grau'));
        $kanten[] = array('von' => 'rest', 'nach' => 'weiche', 'wert' => $rest ? array_sum(array_column($rest, 'zahl')) : null, 'einheit' => sw_t('BILD.MELDUNGEN'), 'art' => 'gut');
    }
    if ($reihe) {
        $laeuft = isset($takt['ts']) && $jetzt - (int) $takt['ts'] < SW_TAKT_ALT;
        $knoten[] = array('id' => 'weiche', 'name' => 'Shelly-Weiche', 'platz' => 'mitte', 'symbol' => 'netz', 'unter' => $vor(isset($takt['ts']) ? $takt['ts'] : 0), 'art' => $laeuft ? 'gut' : 'schlecht');
        $felder = 0;
        foreach (isset($lauf['frisch']) && is_array($lauf['frisch']) ? $lauf['frisch'] : array() as $f) { $felder += is_array($f) ? count($f) : 0; }
        $knoten[] = array('id' => 'haus', 'name' => 'haus/klima', 'platz' => 'rechts', 'symbol' => 'haus', 'unter' => $namen ? $vor($sitzung !== null ? $sitzung['zeit'] : 0) : sw_t('BILD.AUS'), 'art' => $fehler ? 'schlecht' : ($sendet ? 'gut' : 'grau'));
        $kanten[] = array('von' => 'weiche', 'nach' => 'haus', 'wert' => $sendet && $felder > 0 ? $felder : null, 'einheit' => sw_t('BILD.WERTE'), 'art' => 'gut');
    }
    foreach ($geraete as $g) {
        $da = $frisch($g);
        $w = array();
        foreach (sw_haus_felder() as $f) {
            $x = $da && isset($g['werte'][$f[0]]) ? sw_zahl($g['werte'][$f[0]]) : null;
            if ($x === null) { continue; }
            $w[] = array(sw_t('BILD.W_' . strtoupper($f[0])), schaubild_mit($x, $f[0] === 'temperatur' ? array('einheit' => '°C', 'stellen' => 1) : array('einheit' => '%'), $L));
        }
        if ($g['batterie'] !== null) { $w[] = array(sw_t('BILD.BATTERIE'), schaubild_mit($g['batterie'], array('einheit' => '%'), $L)); }
        if ($g['abstand'] !== null) { $w[] = array(sw_t('BILD.ABSTAND'), schaubild_dauer($g['abstand'], $L)); }
        $w[] = array(sw_t('BILD.ZIEL'), sw_t(isset($namen[$g['praefix']]) ? 'BILD.HAUS' : 'BILD.OHNE_ZIEL'));
        $rest = $g['empfang'] + SW_STUMM - $jetzt;
        $k = array('name' => $g['name'], 'text' => $vor($g['empfang']), 'lage' => $da ? ($g['batterie'] !== null && $g['batterie'] < 20 ? 'warn' : 'an') : ($g['empfang'] > 0 ? 'fehler' : 'weg'), 'werte' => $w);
        if ($g['empfang'] > 0) { $k += array('anteil' => max(0, min(100, 100 * $rest / SW_STUMM)), 'anteil_text' => $da ? sprintf(sw_t('BILD.GILT'), schaubild_dauer($rest, $L)) : sw_t('BILD.ABGELAUFEN')); }
        $karten[] = $k;
    }
    $bilder = array(array('art' => 'fluss', 'id' => 'weiche', 'titel' => sw_t('BILD.T_WEICHE'), 'knoten' => $knoten, 'kanten' => $kanten, 'leer' => sw_t('BILD.LEER')));
    if ($karten) { $bilder[] = array('art' => 'karten', 'id' => 'geraete', 'titel' => sw_t('BILD.T_GERAETE'), 'text' => sw_t('BILD.X_GERAETE'), 'karten' => $karten); }
    return array('stand' => empty($takt['ts']) ? null : (int) $takt['ts'], 'alt_ab' => SW_TAKT_ALT, 'teile' => $bilder, 'regler' => array());
}

function sw_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'sw_t',
        'titel' => 'Shelly-Weiche',
        'bild' => 'sw_schaubild',
        'cfg' => function () { $c = sw_config(false); return $c === null ? array() : $c; },
        'speichern' => function ($b) {
            $c = sw_config();
            $c['schaubild'] = $b;
            return sw_config_speichern($c) ? true : sw_t('TEXT.SCHREIBFEHLER');
        },
    );
    return $L;
}

}
return sw_schaubild_linie();
