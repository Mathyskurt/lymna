<?php
// Application VoltDJ : ne s'affiche jamais seule. Servie uniquement par index.php (licence vérifiée si LICENCE_REQUISE).
if (!defined('VOLTDJ_OK')) { http_response_code(404); exit; }
return <<<'VOLTDJ_APP_HTML'
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>VoltDJ</title>
<meta name="theme-color" content="#0a0a0f"><meta name="application-name" content="VoltDJ"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="VoltDJ"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="robots" content="noindex,nofollow"><meta name="description" content="VoltDJ : console DJ à deux platines pour PC et Mac."><link rel="manifest" href="manifest.webmanifest"><link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png"><link rel="apple-touch-icon" href="apple-touch-icon.png">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<style>
/* Console DJ PC : header, [Deck A | Mixer 300px | Deck B], bibliothèque importée depuis l'ordinateur. Un seul look sombre, choisi volontairement. */
:root {
  --bg: #0a0a0f;
  --panel: #14141a;
  --pad: #1a1a22;
  --line: rgba(255, 255, 255, 0.06);
  --deck-a: #22d3ee;
  --deck-b: #e879f9;
  --mix: #a78bfa;
  --ink: #f3f3f8;
  --ink-2: #b4b4c2;
  --ink-3: #8a8a99;
  --font: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  color-scheme: dark;
}
*, *::before, *::after { box-sizing: border-box; }
[hidden] { display: none !important; }
html, body { height: 100%; }
body {
  margin: 0;
  font-family: var(--font);
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  color: var(--ink);
  background:
    radial-gradient(ellipse 55% 60% at 18% 0%, rgba(34, 211, 238, 0.12), transparent 70%),
    radial-gradient(ellipse 55% 60% at 82% 0%, rgba(232, 121, 249, 0.12), transparent 70%),
    radial-gradient(ellipse 40% 45% at 50% 100%, rgba(167, 139, 250, 0.10), transparent 70%),
    var(--bg);
}
button { font: inherit; color: inherit; background: none; border: 0; padding: 0; margin: 0; cursor: pointer; }
:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }

.app {
  --jog: clamp(110px, min(24vh, 14vw), 210px);
  --lib-h: clamp(150px, 22vh, 250px);
  position: relative;
  height: 100%;
  display: grid;
  grid-template-rows: 52px minmax(0, 1fr) 14px auto;
  row-gap: 0;
  overflow: hidden;
  padding-left: max(16px, env(safe-area-inset-left, 0px));
  padding-right: max(16px, env(safe-area-inset-right, 0px));
  padding-block: 0 12px;
  -webkit-user-select: none;
  user-select: none;
}

/* Header */
.top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.brand { display: flex; align-items: center; gap: 10px; }
.logo {
  width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
  font-weight: 800; font-size: 15px; color: #0a0a0f;
  background: linear-gradient(135deg, #22d3ee, #e879f9);
  box-shadow: 0 0 12px rgba(34, 211, 238, 0.4), 0 0 12px rgba(232, 121, 249, 0.3);
}
.brand-name { margin: 0; font-size: 14px; font-weight: 800; letter-spacing: 0.22em; }
.top-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
.chip {
  height: 34px; padding: 0 12px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  font-size: 12px; font-weight: 500; color: var(--ink-2); background: var(--panel); border: 1px solid var(--line);
  transition: background 0.15s, color 0.15s;
}
.chip:hover { background: rgba(255, 255, 255, 0.07); color: var(--ink); }
.chip[aria-expanded="true"], .chip[aria-pressed="true"] { color: var(--ink); border-color: rgba(167, 139, 250, 0.5); }
.chip.primary { color: #0a0a0f; font-weight: 700; background: var(--mix); border-color: var(--mix); }
.chip.primary:hover { background: #b9a5fb; color: #0a0a0f; }
.chip.am[aria-pressed="true"] { color: #0a0a0f; font-weight: 700; border-color: transparent; background: linear-gradient(90deg, var(--deck-a), var(--deck-b)); box-shadow: 0 0 14px rgba(34, 211, 238, 0.35), 0 0 14px rgba(232, 121, 249, 0.3); }
.chip.am[aria-pressed="true"]:hover { color: #0a0a0f; filter: brightness(1.08); }
.chip b { font-weight: 700; color: var(--ink); }
.dot { width: 8px; height: 8px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 6px rgba(74, 222, 128, 0.7); }
.sheet.midi { width: min(440px, calc(100% - 32px)); max-height: calc(100% - 64px); display: flex; flex-direction: column; }
.midi .mon { font-size: 12px; color: var(--ink-2); font-variant-numeric: tabular-nums; }
.midi .mlist { flex: 1 1 auto; min-height: 0; overflow-y: auto; margin-top: 8px; padding-right: 4px; }
.mgrp { margin: 12px 0 4px; font-size: 10px; font-weight: 800; letter-spacing: 0.12em; color: var(--ink-3); }
.mrow { display: flex; align-items: center; gap: 6px; padding: 3px 0; border-top: 1px solid var(--line); font-size: 12px; }
.mrow .ml { flex: 1 1 auto; min-width: 0; }
.mrow .mb { flex: none; width: 96px; text-align: right; font-size: 11px; color: var(--ink-3); }
.mrow .mb.set { color: var(--ink); }
.mrow button { flex: none; height: 28px; min-width: 28px; padding: 0 8px; border-radius: 7px; font-size: 11px; font-weight: 600; color: var(--ink-2); background: var(--pad); border: 1px solid var(--line); }
.mrow button:hover { color: var(--ink); }
.mrow button[aria-pressed="true"] { color: #0a0a0f; background: var(--mix); border-color: var(--mix); }
.midi-foot { flex: none; margin-top: 10px; }
.lib-body { flex: 1 1 0; min-height: 0; display: flex; }
.lib-body .lib-scroll { min-width: 0; }
.sug { flex: none; width: min(410px, 38%); display: flex; flex-direction: column; gap: 4px; padding: 6px 10px 8px; border-left: 1px solid var(--line); overflow-y: auto; min-height: 0; }
.sug-tabs { flex: none; display: flex; gap: 4px; }
.sug-tabs button { flex: 1 1 0; height: 24px; border-radius: 7px; font-size: 10px; font-weight: 800; letter-spacing: 0.06em; color: var(--ink-3); background: rgba(0, 0, 0, 0.3); }
.sug-tabs button:hover { color: var(--ink); }
.sug-tabs button[aria-selected="true"] { color: #0a0a0f; background: var(--mix); }
.sug-h { flex: none; font-size: 10px; font-weight: 700; letter-spacing: 0.04em; color: var(--ink-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sug-h b { color: var(--ink-2); font-weight: 700; }
.sug-empty { font-size: 12px; line-height: 1.45; color: var(--ink-2); }
.sg { flex: none; display: grid; grid-template-columns: 20px minmax(0, 1fr) auto auto; align-items: center; column-gap: 8px; min-height: 34px; padding: 2px 6px; border-radius: 9px; background: var(--pad); border: 1px solid var(--line); }
.sg .rk { grid-column: 1; grid-row: 1 / 3; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 800; color: #0a0a0f; background: var(--mix); }
.sg .st { grid-column: 2; grid-row: 1; font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sg .sw { grid-column: 2; grid-row: 2; font-size: 10px; color: var(--ink-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sg .sc { grid-column: 3; grid-row: 1 / 3; font-size: 12px; font-weight: 800; }
.sg .go { grid-column: 4; grid-row: 1 / 3; height: 28px; padding: 0 10px; border-radius: 7px; font-size: 11px; font-weight: 800; border: 1px solid; background: transparent; }
.sg .go.a { color: var(--deck-a); border-color: rgba(34, 211, 238, 0.5); }
.sg .go.b { color: var(--deck-b); border-color: rgba(232, 121, 249, 0.5); }
.sg .go.a:hover { background: rgba(34, 211, 238, 0.16); }
.sg .go.b:hover { background: rgba(232, 121, 249, 0.16); }
.sg .go[disabled] { opacity: 0.55; cursor: default; background: transparent; }
.ip-actions { flex: none; display: flex; gap: 6px; flex-wrap: wrap; }
.ip-actions .chip { height: 28px; font-size: 11px; }
.ip { flex: none; display: grid; grid-template-columns: 22px minmax(0, 1fr) auto 30px; align-items: center; column-gap: 8px; padding: 2px 4px; border-top: 1px solid var(--line); font-size: 12px; }
.ip .n { font-size: 10px; font-weight: 700; color: var(--ink-3); text-align: right; }
.ip .tt { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ip .mt { font-size: 10px; color: var(--ink-2); white-space: nowrap; }
.ip .tv { font-size: 11px; font-weight: 800; text-align: right; }
.ip.cur { background: rgba(167, 139, 250, 0.12); border-radius: 6px; }
@media (max-width: 1100px) { .lib-body { flex-direction: column; } .sug { width: auto; border-left: 0; border-top: 1px solid var(--line); max-height: 220px; flex: none; } .lib-body .lib-scroll { flex: none; max-height: 180px; } }

/* Séparateur redimensionnable platines / bibliothèque */
.top { margin-bottom: 10px; }
.split { position: relative; cursor: row-resize; touch-action: none; display: flex; align-items: center; justify-content: center; border-radius: 8px; outline-offset: -2px; }
.split::before { content: ""; width: 72px; height: 4px; border-radius: 4px; background: rgba(255, 255, 255, 0.22); transition: background 0.15s, width 0.15s; }
.split:hover::before, .split:focus-visible::before, .split.drag::before { background: var(--accent, #a78bfa); width: 110px; }
body.resizing { cursor: row-resize; -webkit-user-select: none; user-select: none; }
.app.sm .tabs, .app.sm .panels { display: none; }
.app.xs .jog, .app.xs .pitch-row, .app.xs .mixer .mx-top, .app.xs .mixer .mx-mid { display: none; }
.app.xs .deck, .app.xs .mixer { padding-top: 8px; padding-bottom: 8px; gap: 6px; justify-content: center; }
.app.xs .wave { height: 40px; }
.app.xs .ctrl { width: 100%; }
.app.xs .btn-sq { height: 40px; }
.app.xs .btn-play { width: 44px; height: 44px; }
.app.xs .btn-play svg { width: 18px; height: 18px; }
.mixer, .deck { overflow: hidden; }

/* Stage */
.stage { display: grid; grid-template-columns: minmax(0, 1fr) 300px minmax(0, 1fr); gap: 10px; min-height: 0; }
.deck, .mixer {
  display: flex; flex-direction: column; min-height: 0; min-width: 0; padding: 10px 12px; gap: 8px;
  background: var(--panel); border: 1px solid var(--line); border-radius: 16px;
  --glow: 0 0 14px rgb(var(--rgb) / 0.65), 0 0 3px var(--c);
}
.deck[data-deck="a"], .chan[data-ch="a"] { --c: var(--deck-a); --rgb: 34 211 238; }
.deck[data-deck="b"], .chan[data-ch="b"] { --c: var(--deck-b); --rgb: 232 121 249; }
.mixer { --c: var(--mix); --rgb: 167 139 250; }
.chan { --glow: 0 0 12px rgb(var(--rgb) / 0.65), 0 0 3px var(--c); }

.deck-head { flex: none; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.dh-left { min-width: 0; }
.deck-title { margin: 0; font-size: 12px; font-weight: 800; letter-spacing: 0.18em; color: var(--c); }
.trk { display: flex; align-items: baseline; gap: 8px; margin-top: 2px; min-width: 0; }
.trk-t { font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.trk-a { font-size: 12px; color: var(--ink-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dh-right { text-align: right; flex: none; }
.bpm-big { font-size: 22px; font-weight: 700; line-height: 1; }
.bpm-big small { font-size: 11px; font-weight: 600; color: var(--ink-3); margin-left: 4px; }
.time { margin-top: 4px; font-size: 11px; color: var(--ink-2); display: flex; align-items: center; justify-content: flex-end; }
.time .rem { color: var(--ink-3); margin-left: 8px; }
.bpm-fix { display: inline-flex; gap: 4px; margin-left: 8px; }
.bpm-fix button { height: 18px; padding: 0 6px; border-radius: 5px; font-size: 10px; font-weight: 700; color: var(--ink-3); background: rgba(0, 0, 0, 0.25); border: 1px solid var(--line); }
.bpm-fix button:hover { color: var(--ink); background: rgba(255, 255, 255, 0.08); }

.wave { position: relative; flex: none; height: clamp(64px, 12vh, 110px); border-radius: 10px; background: rgba(0, 0, 0, 0.35); overflow: hidden; cursor: pointer; touch-action: none; --p: 0; }
.bars { position: absolute; inset: 0; display: flex; align-items: center; gap: 1px; padding: 0 4px; pointer-events: none; }
.bars i { flex: 1 1 0; min-width: 0; border-radius: 1px; background: rgba(255, 255, 255, 0.2); }
.bars.lit { clip-path: inset(0 calc((1 - var(--p)) * 100%) 0 0); }
.bars.lit i { background: var(--c); }
.wave.empty .bars i { background: rgba(255, 255, 255, 0.1); }
.loop-reg { position: absolute; top: 0; bottom: 0; background: rgb(var(--rgb) / 0.25); border-left: 1px solid var(--c); border-right: 1px solid var(--c); pointer-events: none; }
.head-line { position: absolute; top: 0; bottom: 0; left: calc(var(--p) * 100%); width: 2px; margin-left: -1px; background: #fff; box-shadow: 0 0 6px #fff; pointer-events: none; }

.deck-mid { flex: none; display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 16px; }
.jog { position: relative; flex: none; width: var(--jog); height: var(--jog); border-radius: 50%; cursor: grab; touch-action: none; --p: 0; }
.jog:active { cursor: grabbing; }
.jog-ring {
  position: absolute; inset: 0; border-radius: 50%;
  background: conic-gradient(var(--c) calc(var(--p) * 360deg), rgba(255, 255, 255, 0.1) 0);
  -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 5px), #000 calc(100% - 4px));
  mask: radial-gradient(farthest-side, transparent calc(100% - 5px), #000 calc(100% - 4px));
}
.jog.playing { filter: drop-shadow(0 0 8px rgb(var(--rgb) / 0.45)); }
.platter {
  position: absolute; inset: 9%; border-radius: 50%;
  background: repeating-radial-gradient(circle at center, #1d1d26 0 2px, #15151c 2px 5px);
  border: 1px solid rgba(255, 255, 255, 0.07);
}
.platter .mark { position: absolute; left: 50%; top: 5%; width: 4px; height: 16%; margin-left: -2px; border-radius: 2px; background: var(--c); box-shadow: var(--glow); }
.jog-label {
  position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none;
  font-size: calc(var(--jog) * 0.22); font-weight: 800; color: var(--c); opacity: 0.9;
}

.ctrl { flex: 1 1 170px; min-width: 0; max-width: 340px; display: flex; flex-direction: column; gap: 14px; }
.transport { display: flex; align-items: center; justify-content: space-between; }
.btn-sq {
  width: 56px; height: 44px; border-radius: 10px; font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
  color: var(--c); background: var(--pad); border: 1px solid rgb(var(--rgb) / 0.4);
  transition: background 0.15s, transform 0.1s;
}
.btn-sq:hover { background: rgb(var(--rgb) / 0.16); }
.btn-sq:active { transform: scale(0.96); }
.btn-sq[aria-pressed="true"] { color: #0a0a0f; background: var(--c); border-color: var(--c); box-shadow: var(--glow); }
.btn-play {
  width: 58px; height: 58px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
  color: var(--c); background: var(--pad); border: 2px solid var(--c); transition: background 0.15s, transform 0.1s;
}
.btn-play:hover { background: rgb(var(--rgb) / 0.16); }
.btn-play:active { transform: scale(0.96); }
.btn-play[aria-pressed="true"] { color: #0a0a0f; background: var(--c); box-shadow: var(--glow), 0 0 28px rgb(var(--rgb) / 0.4); }
.btn-play .ic-pause { display: none; }
.btn-play[aria-pressed="true"] .ic-play { display: none; }
.btn-play[aria-pressed="true"] .ic-pause { display: block; }
.pitch-row { display: flex; align-items: center; gap: 8px; }
.pitch-row .slider { flex: 1 1 auto; min-width: 0; }
.lbl { font-size: 10px; font-weight: 700; letter-spacing: 0.08em; color: var(--ink-3); }
.val { min-width: 40px; text-align: right; font-size: 11px; font-weight: 500; color: var(--ink-2); }

.tabs { flex: none; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 4px; }
.tab { height: 34px; border-radius: 8px; font-size: 11px; font-weight: 700; letter-spacing: 0.06em; color: var(--ink-2); background: rgba(0, 0, 0, 0.35); transition: background 0.15s, color 0.15s; }
.tab:hover { color: var(--ink); background: rgba(255, 255, 255, 0.06); }
.tab[aria-selected="true"] { color: #0a0a0f; background: var(--c); box-shadow: var(--glow); }
.panels { flex: 1 1 0; min-height: 0; display: flex; flex-direction: column; overflow-y: auto; }
.panel { flex: 1 1 0; min-height: 0; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); grid-auto-rows: minmax(34px, 110px); align-content: start; gap: 6px; }
.panel[data-panel="fx"] { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 16px; }
.pad {
  min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px;
  border-radius: 10px; color: var(--c); background: var(--pad); border: 1px solid rgb(var(--rgb) / 0.35);
  transition: background 0.15s, transform 0.1s;
}
.pad:hover { background: rgb(var(--rgb) / 0.14); }
.pad:active { transform: scale(0.96); }
.pad-main { font-size: 16px; font-weight: 700; line-height: 1; }
.pad-sub { font-size: 10px; font-weight: 500; color: var(--ink-2); }
.pad[aria-pressed="true"] { color: #fff; background: rgb(var(--rgb) / 0.22); border-color: var(--c); box-shadow: var(--glow); }
.pad.empty { color: var(--ink-3); background: transparent; border: 1px dashed rgba(255, 255, 255, 0.2); }

/* Curseurs horizontaux */
.slider { position: relative; height: 28px; padding: 0 9px; display: flex; align-items: center; cursor: pointer; touch-action: none; border-radius: 8px; --v: 0; }
.rail { position: relative; width: 100%; height: 6px; border-radius: 3px; background: rgba(255, 255, 255, 0.12); }
.fill { position: absolute; left: 0; top: 0; bottom: 0; width: calc(var(--v) * 100%); border-radius: 3px; background: var(--c); }
.thumb { position: absolute; top: 50%; left: calc(var(--v) * 100%); width: 16px; height: 16px; margin: -8px 0 0 -8px; border-radius: 50%; background: var(--c); box-shadow: var(--glow); }
.slider:hover .thumb { transform: scale(1.12); }
.slider.fx { height: auto; min-height: 34px; flex-direction: column; align-items: stretch; justify-content: center; gap: 6px; }
.fx-top { display: flex; justify-content: space-between; font-size: 11px; font-weight: 500; color: var(--ink-2); }
.fx-top .val { min-width: 0; }

/* Mixer */
.mx-top { flex: none; display: flex; flex-direction: column; align-items: center; gap: 6px; }
.master {
  width: 56px; height: 56px; border-radius: 50%; font-size: 10px; font-weight: 800; letter-spacing: 0.04em;
  color: var(--mix); background: var(--pad); border: 2px solid var(--mix); transition: background 0.15s, transform 0.1s;
}
.master:hover { background: rgba(167, 139, 250, 0.16); }
.master:active { transform: scale(0.96); }
.master[aria-pressed="true"] { color: #0a0a0f; background: var(--mix); box-shadow: var(--glow), 0 0 28px rgb(var(--rgb) / 0.4); }
.mx-mid { flex: 1 1 0; min-height: 0; display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); gap: 8px; }
.chan { display: flex; flex-direction: column; align-items: center; gap: 8px; min-height: 0; min-width: 0; }
.ch-title { flex: none; font-size: 10px; font-weight: 800; letter-spacing: 0.14em; color: var(--c); }
.eq { flex: 0 0 40%; min-height: 0; display: flex; gap: 6px; align-self: stretch; justify-content: center; }
.eq-col { flex: 1 1 0; min-width: 0; min-height: 0; display: flex; flex-direction: column; align-items: center; gap: 2px; }
.eq-col > span { flex: none; font-size: 9px; font-weight: 700; letter-spacing: 0.06em; color: var(--ink-3); }
.ch-fader { flex: 1 1 0; min-height: 0; display: flex; gap: 10px; align-self: stretch; justify-content: center; }
.vs { position: relative; flex: 1 1 0; min-height: 0; width: 28px; padding: 8px 0; display: flex; justify-content: center; cursor: pointer; touch-action: none; border-radius: 8px; --v: 0.5; }
.vrail { position: relative; width: 6px; height: 100%; border-radius: 3px; background: rgba(255, 255, 255, 0.12); }
.vfill { position: absolute; left: 0; right: 0; bottom: 0; height: calc(var(--v) * 100%); border-radius: 3px; background: var(--c); }
.vthumb { position: absolute; left: 50%; bottom: calc(var(--v) * 100%); width: 18px; height: 18px; margin: 0 0 -9px -9px; border-radius: 50%; background: var(--c); box-shadow: var(--glow); }
.vs.fader { flex: none; align-self: stretch; width: 34px; }
.vs.fader .vthumb { width: 30px; height: 16px; margin: 0 0 -8px -15px; border-radius: 5px; }
.vs.eq-s::after { content: ""; position: absolute; left: 50%; top: 50%; width: 14px; height: 1px; margin-left: -7px; background: rgba(255, 255, 255, 0.3); pointer-events: none; }
.meter { flex: none; width: 10px; align-self: stretch; display: flex; flex-direction: column-reverse; gap: 2px; padding: 8px 0; }
.led { flex: 1 1 0; min-height: 2px; border-radius: 2px; background: rgba(255, 255, 255, 0.07); }
.led.on.g { background: #4ade80; box-shadow: 0 0 6px rgba(74, 222, 128, 0.55); }
.led.on.y { background: #fbbf24; box-shadow: 0 0 6px rgba(251, 191, 36, 0.55); }
.led.on.r { background: #f87171; box-shadow: 0 0 6px rgba(248, 113, 113, 0.55); }
.vu-master { display: flex; gap: 6px; align-self: stretch; padding-top: 24px; }
.vm-col { display: flex; flex-direction: column; align-items: center; gap: 2px; min-height: 0; }
.vm-col .meter { flex: 1 1 0; min-height: 0; padding: 0; width: 12px; }
.vm-col span { font-size: 9px; font-weight: 700; color: var(--ink-3); }
.xf-wrap { flex: none; display: flex; flex-direction: column; gap: 4px; }
.xf-labels { display: flex; justify-content: space-between; padding: 0 2px; font-size: 10px; font-weight: 800; letter-spacing: 0.1em; color: var(--ink-3); }
.xf-labels .a { color: var(--deck-a); }
.xf-labels .b { color: var(--deck-b); }
.xf {
  position: relative; height: 56px; border-radius: 14px; cursor: ew-resize; touch-action: none; --v: 0.5;
  border: 1px solid rgba(255, 255, 255, 0.1);
  background: linear-gradient(90deg, rgba(34, 211, 238, 0.22), rgba(10, 10, 15, 0.9) 50%, rgba(232, 121, 249, 0.22));
}
.xf::before { content: ""; position: absolute; left: 12px; right: 12px; top: 50%; height: 4px; margin-top: -2px; border-radius: 2px; background: rgba(255, 255, 255, 0.12); }
.xf-mid { position: absolute; left: 50%; top: 10px; bottom: 10px; width: 1px; background: rgba(255, 255, 255, 0.18); }
.xf-thumb {
  position: absolute; top: 5px; bottom: 5px; width: 40px; left: calc((100% - 40px) * var(--v));
  display: flex; align-items: center; justify-content: center; border-radius: 10px;
  background: linear-gradient(180deg, #c4b5fd, #8b5cf6); box-shadow: 0 0 16px rgba(167, 139, 250, 0.65), 0 0 3px #a78bfa;
}
.xf-thumb::after { content: ""; width: 3px; height: 60%; border-radius: 2px; background: rgba(10, 10, 15, 0.6); }

/* Bibliothèque */
.library { display: flex; flex-direction: column; height: var(--lib-h); min-height: 0; background: var(--panel); border: 1px solid var(--line); border-radius: 16px; overflow: hidden; -webkit-user-select: text; user-select: text; }
.lib-head { flex: none; display: flex; align-items: center; gap: 12px; padding: 6px 14px; border-bottom: 1px solid var(--line); }
.lib-head h2 { margin: 0; font-size: 12px; font-weight: 800; letter-spacing: 0.14em; }
.lib-head .count { font-size: 11px; color: var(--ink-3); }
.lib-actions { margin-left: auto; display: flex; gap: 8px; }
.lib-actions .chip { height: 28px; font-size: 11px; }
.lib-scroll { flex: 1 1 0; min-height: 0; overflow: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12px; }
th { position: sticky; top: 0; z-index: 1; padding: 6px 14px; text-align: left; font-size: 10px; font-weight: 700; letter-spacing: 0.08em; color: var(--ink-3); background: var(--panel); }
td { padding: 5px 14px; border-top: 1px solid var(--line); white-space: nowrap; }
tbody tr:hover td { background: rgba(255, 255, 255, 0.035); }
.num { text-align: right; }
td.t { font-weight: 600; max-width: 360px; overflow: hidden; text-overflow: ellipsis; }
td.mut { color: var(--ink-2); max-width: 240px; overflow: hidden; text-overflow: ellipsis; }
.slot { width: 56px; }
.badge { display: inline-block; min-width: 20px; margin-right: 4px; padding: 1px 6px; border-radius: 6px; text-align: center; font-size: 10px; font-weight: 800; color: #0a0a0f; }
.badge.a { background: var(--deck-a); }
.badge.b { background: var(--deck-b); }
.ld { width: 28px; height: 24px; margin-left: 4px; border-radius: 6px; font-size: 11px; font-weight: 800; border: 1px solid; background: transparent; transition: background 0.15s; }
.ld.a { color: var(--deck-a); border-color: rgba(34, 211, 238, 0.45); }
.ld.b { color: var(--deck-b); border-color: rgba(232, 121, 249, 0.45); }
.ld.a:hover { background: rgba(34, 211, 238, 0.18); }
.ld.b:hover { background: rgba(232, 121, 249, 0.18); }
.rm { width: 24px; height: 24px; margin-left: 8px; border-radius: 6px; font-size: 14px; line-height: 1; color: var(--ink-3); }
.rm:hover { color: var(--ink); background: rgba(255, 255, 255, 0.08); }
.empty-lib { height: 100%; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px 24px; padding: 10px 18px; }
.el-text { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.el-text strong { font-size: 14px; }
.el-text span { font-size: 12px; color: var(--ink-2); }
.el-actions { display: flex; flex-wrap: wrap; gap: 8px; }

.drop {
  position: absolute; inset: 0; z-index: 9; display: flex; align-items: center; justify-content: center; pointer-events: none;
  background: rgba(10, 10, 15, 0.84); border: 2px dashed var(--mix); border-radius: 16px;
  font-size: 22px; font-weight: 700; color: var(--mix);
}
.toast {
  position: absolute; left: 50%; bottom: 24px; transform: translateX(-50%); z-index: 10; max-width: min(560px, calc(100% - 32px));
  padding: 10px 16px; border-radius: 12px; font-size: 13px; color: var(--ink);
  background: var(--panel); border: 1px solid rgba(167, 139, 250, 0.5); box-shadow: 0 8px 24px rgba(0, 0, 0, 0.6);
}

/* Volet */
.sheet { position: absolute; z-index: 5; top: 52px; right: max(16px, env(safe-area-inset-right, 0px)); width: min(360px, calc(100% - 32px)); padding: 12px 16px 16px; border-radius: 16px; background: var(--panel); border: 1px solid rgba(255, 255, 255, 0.12); box-shadow: 0 12px 32px rgba(0, 0, 0, 0.6); }
.sheet-head { display: flex; align-items: center; justify-content: space-between; }
.sheet-head h3 { margin: 0; font-size: 14px; font-weight: 700; }
.sheet p { margin: 6px 0 0; font-size: 13px; line-height: 1.55; color: var(--ink-2); }
kbd { padding: 1px 6px; border-radius: 5px; font: inherit; font-size: 11px; font-weight: 700; color: var(--ink); background: var(--pad); border: 1px solid rgba(255, 255, 255, 0.15); }

/* Fenêtre étroite : tout s'empile et la page défile verticalement */
@media (max-width: 1100px) {
  .split { display: none; }
  .app.sm .tabs, .app.sm .panels { display: flex; }
  .app.xs .jog { display: block; }
  .app { row-gap: 10px; --jog: 130px; height: auto; min-height: 100%; display: flex; flex-direction: column; overflow: visible; }
  .top { flex: none; min-height: 52px; }
  .stage { display: flex; flex-direction: column; }
  .deck { flex: none; }
  .wave { height: 64px; }
  .panels { flex: none; min-height: 0; }
  .panel { flex: none; grid-auto-rows: minmax(44px, 60px); }
  .mixer { height: 400px; flex: none; }
  .library { height: 430px; flex: none; }
}
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
</head>
<body>

<div class="app" id="app">
  <header class="top">
    <div class="brand">
      <span class="logo" aria-hidden="true">V</span>
      <h1 class="brand-name">VOLTDJ</h1>
    </div>
    <div class="top-actions">
      <button class="chip am" id="btn-automix" type="button" aria-pressed="false" title="Enchaîne automatiquement les morceaux : tempo et temps calés, fondu sur le crossfader">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h13l-3-3M21 17H8l3 3"/></svg>
        <span id="am-label">Automix</span>
      </button>
      <button class="chip" id="btn-amlen" type="button" aria-label="Durée du fondu enchaîné, en temps" title="Durée du fondu enchaîné">Fondu : <b id="am-len">auto</b><span id="am-unit" hidden> temps</span></button>
      <button class="chip" id="btn-amearly" type="button" aria-label="Moment où le fondu démarre" title="Moment où le fondu démarre : normal, tôt ou très tôt">Départ : <b id="am-early">normal</b></button>
      <button class="chip primary" type="button" data-add="files">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Ajouter des morceaux
      </button>
      <button class="chip" id="btn-lib" type="button" aria-pressed="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h12M4 12h12M4 18h8M19 15v4.5a1.5 1.5 0 1 1-1.5-1.5H19V9l2 1"/></svg>
        Bibliothèque
      </button>
      <button class="chip" id="btn-midi" type="button" aria-expanded="false" aria-controls="midi" title="Brancher un contrôleur DJ (MIDI)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 4v16M12 4v16M18 4v16"/><circle cx="6" cy="15" r="2" fill="currentColor"/><circle cx="12" cy="8" r="2" fill="currentColor"/><circle cx="18" cy="12" r="2" fill="currentColor"/></svg>
        <span id="midi-label">Contrôleur</span><span class="dot" id="midi-dot" hidden></span>
      </button>
      <button class="chip" id="btn-settings" type="button" aria-expanded="false" aria-controls="sheet">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
        Paramètres
      </button>
      <button class="chip" id="btn-fs" type="button" aria-pressed="false" title="Afficher VoltDJ en plein écran (Échap pour quitter)" hidden>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
        <span id="fs-label">Plein écran</span>
      </button>
    </div>
  </header>

  <div class="sheet" id="sheet" role="dialog" aria-labelledby="sheet-title" hidden>
    <div class="sheet-head">
      <h3 id="sheet-title">Paramètres</h3>
      <button class="chip" id="sheet-close" type="button" aria-label="Fermer">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <p>Vos fichiers restent sur votre ordinateur : le navigateur les lit sur place, rien n'est envoyé. La bibliothèque est vidée quand vous fermez la page.</p>
    <p>Raccourcis : <kbd>Q</kbd> et <kbd>P</kbd> lecture ou pause des decks A et B, <kbd>Z</kbd> et <kbd>M</kbd> CUE. Double-clic sur un EQ, le pitch ou le crossfader pour le remettre au centre.</p>
    <p>Formats : MP3, WAV, OGG, M4A, AAC, FLAC et OPUS, selon votre navigateur.</p>
    <p>Automix : l'appli repère l'intro et l'outro de chaque morceau. Elle lance le fondu quand la partie forte du morceau en cours se termine (sans attendre la fin du fichier) et démarre le suivant sur son premier vrai temps, calé sur le même tempo, avec échange des basses. Le bouton « Fondu » fixe la durée (auto, 8, 16 ou 32 temps). SYNC cale aussi les temps.</p>
  </div>

  <div class="sheet midi" id="midi" role="dialog" aria-labelledby="midi-title" hidden>
    <div class="sheet-head">
      <h3 id="midi-title">Contrôleur MIDI</h3>
      <button class="chip" id="midi-close" type="button" aria-label="Fermer">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <p id="midi-status"></p>
    <p class="mon" id="midi-mon" aria-live="polite">Dernier message : aucun</p>
    <p>Cliquez sur « Assigner », puis bougez un bouton, un fader ou une molette de votre contrôleur. Les assignations sont gardées dans ce navigateur.</p>
    <div class="mlist" id="midi-list"></div>
    <div class="midi-foot"><button class="chip" id="midi-reset" type="button">Effacer les assignations</button></div>
  </div>

  <main class="stage">
    <section class="deck" id="deck-a" data-deck="a" aria-label="Deck A"></section>

    <section class="mixer" aria-label="Mixer">
      <div class="mx-top">
        <button class="master" id="master" type="button" aria-pressed="true">MASTER</button>
      </div>
      <div class="mx-mid">
        <div class="chan" id="chan-a" data-ch="a"></div>
        <div class="vu-master" id="vu-master" aria-hidden="true"></div>
        <div class="chan" id="chan-b" data-ch="b"></div>
      </div>
      <div class="xf-wrap">
        <div class="xf-labels"><span class="a">A</span><span>CROSSFADER</span><span class="b">B</span></div>
        <div class="xf" id="xf" role="slider" tabindex="0" aria-label="Crossfader" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50" aria-valuetext="Centre">
          <div class="xf-mid"></div>
          <div class="xf-thumb"></div>
        </div>
      </div>
    </section>

    <section class="deck" id="deck-b" data-deck="b" aria-label="Deck B"></section>
  </main>

  <div class="split" id="split" role="separator" aria-orientation="horizontal" tabindex="0" aria-label="Redimensionner : platines en haut, bibliothèque en bas" title="Glissez pour agrandir la bibliothèque (double-clic : plein / normal)"></div>

  <section class="library" id="library" aria-label="Bibliothèque">
    <div class="lib-head">
      <h2>BIBLIOTHÈQUE</h2>
      <span class="count" id="lib-count"></span>
      <div class="lib-actions">
        <button class="chip" type="button" data-add="folder">Ajouter un dossier</button>
      </div>
    </div>
    <div class="lib-body"><div class="lib-scroll" id="lib-scroll"></div><aside class="sug" id="sug" aria-label="Suggestions d'enchaînement"></aside></div>
  </section>

  <div class="drop" id="drop" hidden>Déposez vos fichiers audio ou un dossier</div>
  <div class="toast" id="toast" role="status" hidden></div>
  <input type="file" id="file-in" accept="audio/*,.mp3,.wav,.flac,.ogg,.oga,.opus,.m4a,.aac,.weba" multiple hidden>
  <input type="file" id="dir-in" webkitdirectory multiple hidden>
</div>

<script>
(function () {
  'use strict';

  var BAR_COUNT = 160;
  var LED_COUNT = 12;
  var THUMB_W = 40;
  var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var AUDIO_RE = /\.(mp3|wav|flac|ogg|oga|opus|m4a|aac|weba|webm)$/i;

  var TABS = [['fx', 'FX'], ['loop', 'LOOP'], ['cues', 'CUES'], ['samples', 'SAMPLES']];
  var CUE_POS = [0, 0.15, 0.3, 0.45, 0.6, 0.7, 0.8, 0.9];
  var LOOP_LABELS = ['1/4', '1/2', '1', '2', '4', '8', '16', '32'];
  var LOOP_BEATS = [0.25, 0.5, 1, 2, 4, 8, 16, 32];
  var FX_NAMES = ['Filtre', 'Écho', 'Reverb', 'Flanger'];
  var EQ_NAMES = ['HI', 'MID', 'LOW'];

  function newDeck(id, label) {
    return {
      id: id, label: label, item: null, buf: null, peaks: null, len: 0, bpm: 120, first: 0, played: false,
      pitch: 0.5, rate: 1, tab: 'cues', playing: false, sync: false,
      offset: 0, t0: 0, src: null, pos: 0, angle: 0,
      cue: -1, loop: -1, loopOn: false, loopStart: 0, loopEnd: 0,
      fx: [0.5, 0, 0, 0], loading: false, token: 0
    };
  }
  var state = {
    master: true,
    fader: 0.5,
    mixer: { a: { vol: 0.8, eq: [0.5, 0.5, 0.5] }, b: { vol: 0.8, eq: [0.5, 0.5, 0.5] } },
    decks: { a: newDeck('a', 'A'), b: newDeck('b', 'B') }
  };
  var lib = [];
  var libSeq = 0;

  function clamp(v, lo, hi) { return Math.min(hi, Math.max(lo, v)); }
  function fmt(sec) {
    var s = Math.max(0, Math.floor(sec));
    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  function rateOf(d) { return 1 + (d.pitch - 0.5) * 16 / 100; }
  function signed(p) { return (p >= 0 ? '+' : '') + p.toFixed(1) + '%'; }

  var app = document.getElementById('app');
  var refs = {};
  var toastTimer = 0;
  function toast(msg) {
    var el = document.getElementById('toast');
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 4200);
  }

  /* =====================================================================
     Moteur audio (Web Audio) : un canal par deck, EQ, filtre, écho,
     reverb, flanger, volume de canal, crossfader et master.
     ===================================================================== */
  var ctx = null, master = null, anL = null, anR = null, reverbIR = null;
  var nodes = {};
  var tdBuf = new Float32Array(512);

  function makeImpulse() {
    var n = Math.floor(ctx.sampleRate * 1.8);
    var ir = ctx.createBuffer(2, n, ctx.sampleRate);
    for (var c = 0; c < 2; c++) {
      var data = ir.getChannelData(c);
      for (var i = 0; i < n; i++) data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / n, 2.5);
    }
    return ir;
  }
  function biquad(type, freq, q) {
    var f = ctx.createBiquadFilter();
    f.type = type;
    f.frequency.value = freq;
    if (q) f.Q.value = q;
    return f;
  }
  function gainNode(v) { var g = ctx.createGain(); g.gain.value = v; return g; }
  function analyser() { var a = ctx.createAnalyser(); a.fftSize = 512; return a; }

  function buildNodes(id) {
    var n = {};
    var nyq = Math.min(22000, ctx.sampleRate / 2 - 100);
    n.hi = biquad('highshelf', 3200);
    n.mid = biquad('peaking', 1000, 0.7);
    n.lo = biquad('lowshelf', 320);
    n.lp = biquad('lowpass', nyq, 0.7);
    n.hp = biquad('highpass', 20, 0.7);
    n.fxIn = ctx.createGain();
    n.dry = gainNode(1);
    n.echo = ctx.createDelay(2); n.echo.delayTime.value = 0.375;
    n.echoFb = gainNode(0.2); n.echoWet = gainNode(0);
    n.rev = ctx.createConvolver(); n.rev.buffer = reverbIR; n.revWet = gainNode(0);
    n.fl = ctx.createDelay(0.05); n.fl.delayTime.value = 0.006;
    n.flFb = gainNode(0.4); n.flWet = gainNode(0);
    n.lfo = ctx.createOscillator(); n.lfo.frequency.value = 0.25; n.lfoG = gainNode(0.004);
    n.ch = gainNode(0);
    n.an = analyser();
    n.hi.connect(n.mid); n.mid.connect(n.lo); n.lo.connect(n.lp); n.lp.connect(n.hp); n.hp.connect(n.fxIn);
    n.fxIn.connect(n.dry); n.dry.connect(n.ch);
    n.fxIn.connect(n.echo); n.echo.connect(n.echoWet); n.echoWet.connect(n.ch); n.echo.connect(n.echoFb); n.echoFb.connect(n.echo);
    n.fxIn.connect(n.rev); n.rev.connect(n.revWet); n.revWet.connect(n.ch);
    n.fxIn.connect(n.fl); n.fl.connect(n.flWet); n.flWet.connect(n.ch); n.fl.connect(n.flFb); n.flFb.connect(n.fl);
    n.lfo.connect(n.lfoG); n.lfoG.connect(n.fl.delayTime); n.lfo.start();
    n.ch.connect(n.an); n.ch.connect(master);
    nodes[id] = n;
  }

  function setP(param, v) { param.setTargetAtTime(v, ctx.currentTime, 0.015); }

  function updateGains() {
    if (!ctx) return;
    ['a', 'b'].forEach(function (ch) {
      var g = ch === 'a' ? Math.cos(state.fader * Math.PI / 2) : Math.sin(state.fader * Math.PI / 2);
      setP(nodes[ch].ch.gain, state.mixer[ch].vol * Math.min(1, g * Math.SQRT2));
    });
    setP(master.gain, state.master ? 0.9 : 0);
  }
  function eqDb(v) { return v <= 0.02 ? -40 : (v - 0.5) * 24; }
  function applyEq(ch) {
    if (!ctx) return;
    var e = state.mixer[ch].eq, n = nodes[ch];
    setP(n.hi.gain, eqDb(e[0])); setP(n.mid.gain, eqDb(e[1])); setP(n.lo.gain, eqDb(e[2]));
  }
  function applyFx(id) {
    if (!ctx) return;
    var d = state.decks[id], n = nodes[id], f = d.fx;
    var nyq = Math.min(22000, ctx.sampleRate / 2 - 100);
    var v = f[0], lpF = nyq, hpF = 20;
    if (Math.abs(v - 0.5) >= 0.04) {
      if (v < 0.5) lpF = nyq * Math.pow(200 / nyq, (0.5 - v) / 0.5);
      else hpF = 20 * Math.pow(3000 / 20, (v - 0.5) / 0.5);
    }
    setP(n.lp.frequency, lpF); setP(n.hp.frequency, hpF);
    var beat = 60 / ((d.bpm || 120) * d.rate);
    setP(n.echo.delayTime, clamp(beat * 0.75, 0.05, 1.9));
    setP(n.echoWet.gain, f[1] * 0.8); setP(n.echoFb.gain, 0.15 + f[1] * 0.45);
    setP(n.revWet.gain, f[2] * 0.9);
    setP(n.flWet.gain, f[3] * 0.7);
  }
  function ensureCtx() {
    if (!ctx) {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) { toast('Ce navigateur ne gère pas l\'audio.'); return null; }
      ctx = new AC();
      master = ctx.createGain();
      var split = ctx.createChannelSplitter(2);
      anL = analyser(); anR = analyser();
      master.connect(ctx.destination); master.connect(split);
      split.connect(anL, 0); split.connect(anR, 1);
      reverbIR = makeImpulse();
      buildNodes('a'); buildNodes('b');
      updateGains(); applyEq('a'); applyEq('b'); applyFx('a'); applyFx('b');
    }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  }

  /* ---------- Lecture ---------- */
  function curPos(d) {
    if (!d.buf) return 0;
    if (!d.playing || !ctx) return d.offset;
    var p = d.offset + (ctx.currentTime - d.t0) * d.rate;
    if (d.loopOn) {
      var L = d.loopEnd - d.loopStart;
      if (L > 0 && p >= d.loopEnd) p = d.loopStart + ((p - d.loopStart) % L);
    }
    return Math.min(p, d.len);
  }
  function stopSource(d) {
    if (!d.src) return;
    var s = d.src;
    d.src = null;
    s.onended = null;
    try { s.stop(); } catch (e) { /* déjà arrêtée */ }
    try { s.disconnect(); } catch (e2) { /* déjà déconnectée */ }
  }
  function startSource(d) {
    if (!ensureCtx() || !d.buf) return;
    var s = ctx.createBufferSource();
    s.buffer = d.buf;
    s.playbackRate.value = d.rate;
    s.connect(nodes[d.id].hi);
    if (d.loopOn) { s.loop = true; s.loopStart = d.loopStart; s.loopEnd = d.loopEnd; }
    s.onended = function () {
      if (d.src === s) { d.src = null; d.playing = false; d.offset = 0; syncDeck(d.id); }
    };
    d.t0 = ctx.currentTime;
    s.start(0, clamp(d.offset, 0, Math.max(0, d.len - 0.01)));
    d.src = s;
  }
  function needTrack(d) {
    if (d.buf) return false;
    toast('Chargez d\'abord un morceau sur le deck ' + d.label + ' depuis la bibliothèque.');
    return true;
  }
  function beatPhase(d) {
    var x = (curPos(d) - d.first) / (60 / d.bpm);
    return x - Math.floor(x);
  }
  function alignDelta(f, l) {
    var dl = beatPhase(l) - beatPhase(f);
    dl -= Math.round(dl);
    return dl * 60 / f.bpm;
  }
  function play(d) {
    if (needTrack(d) || !ensureCtx()) return;
    if (d.offset >= d.len - 0.05) d.offset = 0;
    var o = state.decks[d.id === 'a' ? 'b' : 'a'];
    if (d.sync && o.playing && o.buf && !am.mix) {
      matchTo(d, o);
      d.offset = clamp(d.offset + alignDelta(d, o), 0, Math.max(0, d.len - 0.05));
    }
    d.playing = true;
    d.played = true;
    if (d.item) d.item.played = true;
    startSource(d);
  }
  function pause(d) {
    d.offset = curPos(d);
    stopSource(d);
    d.playing = false;
  }
  function togglePlay(id) {
    var d = state.decks[id];
    if (d.playing) pause(d); else play(d);
    syncDeck(id);
  }
  function cue(id) {
    var d = state.decks[id];
    if (needTrack(d)) return;
    if (d.playing) pause(d);
    d.offset = 0; d.loop = -1; d.loopOn = false; d.pos = 0;
    syncDeck(id);
  }
  function seekTo(d, sec) {
    if (!d.buf) return;
    sec = clamp(sec, 0, Math.max(0, d.len - 0.02));
    d.loop = -1; d.loopOn = false;
    if (d.playing) { stopSource(d); d.offset = sec; startSource(d); } else d.offset = sec;
    d.pos = d.len ? sec / d.len : 0;
    paintWave(d.id);
  }
  function setLoop(d, idx) {
    if (needTrack(d)) return;
    if (d.loop === idx) {
      if (d.loopOn) {
        d.offset = curPos(d);
        if (d.playing && ctx) d.t0 = ctx.currentTime;
        d.loopOn = false;
        if (d.src) d.src.loop = false;
      }
      d.loop = -1;
      return;
    }
    var start = curPos(d);
    var L = LOOP_BEATS[idx] * 60 / (d.bpm || 120);
    d.loop = idx;
    d.loopStart = start;
    d.loopEnd = Math.min(d.len, start + L);
    d.offset = start;
    if (d.playing && ctx) d.t0 = ctx.currentTime;
    d.loopOn = true;
    if (d.src) { d.src.loopStart = d.loopStart; d.src.loopEnd = d.loopEnd; d.src.loop = true; }
  }
  function applyRate(d) {
    var r = rateOf(d);
    if (d.playing && ctx) { d.offset = curPos(d); d.t0 = ctx.currentTime; }
    d.rate = r;
    if (d.src && ctx) d.src.playbackRate.setValueAtTime(r, ctx.currentTime);
    applyFx(d.id);
  }

  /* ---------- SYNC : le deck suiveur s'aligne sur le BPM de l'autre ---------- */
  function matchTo(f, l) {
    var target = l.bpm * rateOf(l);
    f.pitch = clamp(0.5 + ((target / f.bpm - 1) * 100) / 16, 0, 1);
    applyRate(f);
  }
  function resync() {
    var A = state.decks.a, B = state.decks.b;
    if (!A.buf || !B.buf) return;
    if (B.sync) matchTo(B, A); else if (A.sync) matchTo(A, B);
  }
  function isFollower(d) {
    var other = state.decks[d.id === 'a' ? 'b' : 'a'];
    return d.sync && (d.id === 'b' || !other.sync);
  }
  function refreshBoth() { syncDeck('a'); syncDeck('b'); }
  function phaseSync() {
    var A = state.decks.a, B = state.decks.b;
    if (!A.playing || !B.playing) return;
    var f = B.sync ? B : (A.sync ? A : null);
    if (!f) return;
    var l = f === B ? A : B;
    var np = clamp(curPos(f) + alignDelta(f, l), 0, Math.max(0, f.len - 0.05));
    stopSource(f);
    f.offset = np;
    startSource(f);
  }

  /* ---------- Automix : enchaîne les morceaux de la bibliothèque ---------- */
  var am = { on: false, follow: false, early: 0, beats: 'auto', mix: null, tried: null, warned: null };
  var AM_STEPS = ['auto', 8, 16, 32];
  var AM_EARLY = [[0, 'normal'], [16, 'tôt'], [32, 'très tôt']];
  function nextItem(item) {
    if (lib.length < 2) return null;
    var i = lib.indexOf(item), k, c;
    for (k = 1; k <= lib.length; k++) {
      c = lib[(i + k + lib.length) % lib.length];
      if (c !== item && !c.bad) return c;
    }
    return null;
  }
  /* Où et sur combien de temps lancer le fondu pour le morceau qui sort */
  function mixPlan(out) {
    var inf = out.item && out.item.info, bt = 60 / out.bpm, len = out.len;
    var oStart = inf && inf.outroStart != null ? inf.outroStart : len;
    var cEnd = inf && inf.contentEnd != null ? inf.contentEnd : len;
    var beats = am.beats === 'auto' ? clamp(Math.floor(((cEnd - oStart) / bt) / 4) * 4, 8, 16) : am.beats;
    var start = Math.min(oStart, cEnd - beats * bt) - AM_EARLY[am.early][0] * bt, bar = 4 * bt;
    start = out.first + Math.floor((start - out.first) / bar) * bar;
    start = Math.max(start, Math.min(len * 0.4, 30), 0);
    return { start: start, beats: beats };
  }
  function setEqLow(ch, v) {
    state.mixer[ch].eq[2] = v;
    applyEq(ch);
    var el = document.querySelector('.vs.eq-s[data-ch="' + ch + '"][data-i="2"]');
    if (el) paintVs(el, v);
  }
  function updateAmUi() {
    document.getElementById('btn-automix').setAttribute('aria-pressed', String(am.on));
    document.getElementById('am-label').textContent = am.mix ? 'Fondu ' + am.mix.from.toUpperCase() + ' → ' + am.mix.to.toUpperCase() : (am.on ? (am.follow ? 'Automix · playlist' : 'Automix activé') : 'Automix');
    document.getElementById('am-len').textContent = String(am.beats);
    document.getElementById('am-unit').hidden = am.beats === 'auto';
    document.getElementById('am-early').textContent = AM_EARLY[am.early][1];
  }
  function cancelMix() {
    if (!am.mix) return;
    var m = am.mix;
    am.mix = null;
    setEqLow(m.from, 0.5);
    setEqLow(m.to, 0.5);
    updateAmUi();
  }
  function startMix(out, inc, mixSecs) {
    var target = out.bpm * out.rate, best = inc.bpm;
    [0.5, 1, 2].forEach(function (m) {
      var c = inc.bpm * m;
      if (Math.abs(Math.log(c / target)) < Math.abs(Math.log(best / target))) best = c;
    });
    inc.bpm = best;
    matchTo(inc, out);
    var ii = inc.item && inc.item.info, ibt = 60 / inc.bpm, cs = ii && ii.contentStart ? ii.contentStart : 0, base = inc.first;
    if (cs > base) base = inc.first + Math.ceil((cs - inc.first) / (4 * ibt)) * 4 * ibt;
    inc.offset = clamp(base + beatPhase(out) * ibt, 0, Math.max(0, inc.len - 1));
    inc.pos = inc.offset / inc.len;
    inc.loop = -1; inc.loopOn = false;
    setEqLow(inc.id, 0.15);
    play(inc);
    am.mix = { from: out.id, to: inc.id, t0: ctx.currentTime, dur: mixSecs, f0: state.fader };
    refreshBoth();
    updateAmUi();
  }
  function endMix() {
    var m = am.mix, out = state.decks[m.from];
    am.mix = null;
    if (out.playing) pause(out);
    out.offset = 0; out.pos = 0; out.loop = -1; out.loopOn = false;
    setEqLow(m.from, 0.5);
    setEqLow(m.to, 0.5);
    setFader(m.to === 'b' ? 1 : 0);
    refreshBoth();
    updateAmUi();
  }
  function amStep() {
    var m = am.mix, out = state.decks[m.from], inc = state.decks[m.to];
    if (!inc.playing) { cancelMix(); return; }
    var p = clamp((ctx.currentTime - m.t0) / m.dur, 0, 1), e = p * p * (3 - 2 * p);
    var tgt = m.to === 'b' ? 1 : 0;
    setFader(m.f0 + (tgt - m.f0) * e);
    setEqLow(m.to, 0.15 + 0.35 * clamp(p / 0.5, 0, 1));
    setEqLow(m.from, 0.5 - 0.35 * clamp((p - 0.5) / 0.5, 0, 1));
    if (p >= 1 || !out.playing) endMix();
  }
  function amTick() {
    if (!ctx) return;
    if (am.mix) { amStep(); return; }
    if (!am.on) return;
    var A = state.decks.a, B = state.decks.b;
    var out = A.playing && !B.playing ? A : (B.playing && !A.playing ? B : null);
    if (!out || jogDrag || out.loopOn) return;
    var inc = state.decks[out.id === 'a' ? 'b' : 'a'];
    if (inc.loading) return;
    var plan = mixPlan(out);
    var mixSecs = plan.beats * 60 / (out.bpm * out.rate);
    var untilMix = (plan.start - curPos(out)) / out.rate;
    if (inc.buf && !inc.played) {
      if (untilMix <= 0) startMix(out, inc, mixSecs);
      return;
    }
    if (untilMix <= 60 && am.tried !== out.item) {
      am.tried = out.item;
      var nx = am.follow ? nextItem(out.item) : (smartNext(out) || nextItem(out.item));
      if (nx) loadToDeck(inc.id, nx);
      else if (am.warned !== out.item) { am.warned = out.item; toast('Automix : plus de morceau à enchaîner. Ajoutez-en dans la bibliothèque.'); }
    }
  }

  /* ---------- Analyse d'un morceau : forme d'onde et BPM estimé ---------- */
  function computePeaks(buf) {
    var n = BAR_COUNT, c0 = buf.getChannelData(0), c1 = buf.numberOfChannels > 1 ? buf.getChannelData(1) : null;
    var seg = Math.max(1, Math.floor(c0.length / n)), out = [], mx = 1e-6, i, j;
    for (i = 0; i < n; i++) {
      var s = i * seg, e = Math.min(c0.length, s + seg), m = 0;
      for (j = s; j < e; j += 4) {
        var v = Math.abs(c0[j]);
        if (c1) { var w = Math.abs(c1[j]); if (w > v) v = w; }
        if (v > m) m = v;
      }
      out.push(m);
      if (m > mx) mx = m;
    }
    return out.map(function (m) { return Math.pow(m / mx, 0.7); });
  }
  function detectBpm(buf) {
    var none = { bpm: 0, first: 0 };
    var x = buf.getChannelData(0), sr = buf.sampleRate;
    var hop = Math.floor(sr / 100), win = hop * 2, fps = sr / hop;
    var start = x.length > sr * 120 ? Math.floor(sr * 20) : 0;
    var maxN = Math.min(x.length - start, Math.floor(sr * 90));
    var frames = Math.floor((maxN - win) / hop);
    if (frames < 400) return none;
    var env = new Float32Array(frames), f, j, sum;
    for (f = 0; f < frames; f++) {
      var s0 = start + f * hop;
      sum = 0;
      for (j = 0; j < win; j += 2) { var v = x[s0 + j]; sum += v * v; }
      env[f] = Math.sqrt(sum / (win / 2));
    }
    var on = new Float32Array(frames), mean = 0;
    for (f = 1; f < frames; f++) { var dlt = env[f] - env[f - 1]; on[f] = dlt > 0 ? dlt : 0; mean += on[f]; }
    mean /= frames;
    for (f = 0; f < frames; f++) on[f] = Math.max(0, on[f] - mean);
    var lagMin = Math.round(fps * 60 / 200), lagMax = Math.round(fps * 60 / 65);
    var ac = [], best = -1, bestLag = lagMin, lag;
    for (lag = lagMin; lag <= lagMax; lag++) {
      sum = 0;
      for (f = 0; f + lag < frames; f++) sum += on[f] * on[f + lag];
      ac[lag] = sum / (frames - lag);
      if (ac[lag] > best) { best = ac[lag]; bestLag = lag; }
    }
    if (best <= 0) return none;
    var shift = 0;
    if (bestLag > lagMin && bestLag < lagMax) {
      var y0 = ac[bestLag - 1], y1 = ac[bestLag], y2 = ac[bestLag + 1], den = y0 - 2 * y1 + y2;
      if (den !== 0) shift = clamp((y0 - y2) / (2 * den), -1, 1);
    }
    var raw = 60 * fps / (bestLag + shift);
    while (raw < 80) raw *= 2;
    while (raw > 170) raw /= 2;
    /* Affinage : on cherche le tempo et la phase qui alignent le mieux une grille de temps sur les attaques */
    var onS = new Float32Array(frames);
    for (f = 1; f < frames - 1; f++) onS[f] = 0.5 * on[f - 1] + on[f] + 0.5 * on[f + 1];
    function comb(bpmC) {
      var per = 60 * fps / bpmC, bp = 0, bs = -1, p, k, idx, sc, cnt;
      for (p = 0; p < per; p += 0.5) {
        sc = 0; cnt = 0;
        for (k = 0; (idx = Math.round(p + k * per)) < frames; k++) { sc += onS[idx]; cnt++; }
        sc /= cnt;
        if (sc > bs) { bs = sc; bp = p; }
      }
      return { s: bs, p: bp };
    }
    var bestC = null, bestB = raw, c, r;
    for (c = raw - 0.6; c <= raw + 0.6001; c += 0.02) {
      r = comb(c);
      if (!bestC || r.s > bestC.s) { bestC = r; bestB = c; }
    }
    var beat = 60 / bestB;
    return { bpm: Math.round(bestB * 100) / 100, first: (start / sr + bestC.p / fps) % beat };
  }

  /* =====================================================================
     Interface
     ===================================================================== */
  function barsHTML(peaks) {
    var out = '';
    for (var i = 0; i < BAR_COUNT; i++) {
      var h = peaks ? Math.max(5, peaks[i] * 100) : 6;
      out += '<i style="height:' + h.toFixed(1) + '%"></i>';
    }
    return out;
  }
  function sliderHTML(key, label) {
    return '<div class="slider" role="slider" tabindex="0" aria-label="' + label + '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-slider="' + key + '">' +
      '<div class="rail"><div class="fill"></div><div class="thumb"></div></div></div>';
  }
  function fxSliderHTML(i, name, deckLabel) {
    return '<div class="slider fx" role="slider" tabindex="0" aria-label="' + name + ' (deck ' + deckLabel + ')" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-slider="fx' + i + '">' +
      '<div class="fx-top"><span>' + name + '</span><span class="val">0</span></div>' +
      '<div class="rail"><div class="fill"></div><div class="thumb"></div></div></div>';
  }
  function vsHTML(kind, ch, i, label) {
    return '<div class="vs ' + (kind === 'vol' ? 'fader' : 'eq-s') + '" role="slider" aria-orientation="vertical" tabindex="0" aria-label="' + label + '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50" data-vs="' + kind + '" data-ch="' + ch + '" data-i="' + i + '">' +
      '<div class="vrail"><div class="vfill"></div><div class="vthumb"></div></div></div>';
  }

  function deckHTML(id, d) {
    var tabs = TABS.map(function (t) {
      return '<button class="tab" role="tab" type="button" id="tab-' + id + '-' + t[0] + '" data-tab="' + t[0] + '" aria-controls="panel-' + id + '-' + t[0] + '" aria-selected="false" tabindex="-1">' + t[1] + '</button>';
    }).join('');
    var fx = FX_NAMES.map(function (n, i) { return fxSliderHTML(i, n, d.label); }).join('');
    var loops = LOOP_LABELS.map(function (l, i) {
      return '<button class="pad" type="button" data-loop="' + i + '" aria-pressed="false"><span class="pad-main">' + l + '</span><span class="pad-sub">BEAT</span></button>';
    }).join('');
    var cues = CUE_POS.map(function (c, i) {
      return '<button class="pad" type="button" data-pad="' + i + '" aria-pressed="false" aria-label="Hot cue ' + (i + 1) + '"><span class="pad-main">' + (i + 1) + '</span><span class="pad-sub">0:00</span></button>';
    }).join('');
    var samples = CUE_POS.map(function (c, i) {
      return '<button class="pad empty" type="button" aria-label="Sample ' + (i + 1) + ' vide"><span class="pad-main">+</span><span class="pad-sub">Vide</span></button>';
    }).join('');
    function panel(key, html) {
      return '<div class="panel" role="tabpanel" id="panel-' + id + '-' + key + '" aria-labelledby="tab-' + id + '-' + key + '" data-panel="' + key + '" hidden>' + html + '</div>';
    }
    return '' +
      '<div class="deck-head">' +
        '<div class="dh-left"><h2 class="deck-title">DECK ' + d.label + '</h2><div class="trk"><span class="trk-t" data-title></span><span class="trk-a" data-artist></span></div></div>' +
        '<div class="dh-right"><div class="bpm-big"><span data-bpm>—</span><small>BPM</small></div>' +
          '<div class="time"><span data-time>0:00</span><span class="rem" data-rem>-0:00</span>' +
          '<span class="bpm-fix"><button type="button" data-act="half" aria-label="Diviser le BPM par 2" title="BPM ÷ 2">½</button><button type="button" data-act="double" aria-label="Multiplier le BPM par 2" title="BPM × 2">×2</button></span></div></div>' +
      '</div>' +
      '<div class="wave empty" data-wave aria-label="Position dans le morceau"><div class="bars" data-bars></div><div class="bars lit" data-bars></div><div class="loop-reg" data-loopreg hidden></div><div class="head-line"></div></div>' +
      '<div class="deck-mid">' +
        '<div class="jog" data-jog aria-label="Platine deck ' + d.label + '"><div class="jog-ring"></div><div class="platter" data-platter><i class="mark"></i></div><span class="jog-label">' + d.label + '</span></div>' +
        '<div class="ctrl">' +
          '<div class="transport">' +
            '<button class="btn-sq" type="button" data-act="cue">CUE</button>' +
            '<button class="btn-play" type="button" data-act="play" aria-pressed="false" aria-label="Lecture">' +
              '<svg class="ic-play" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>' +
              '<svg class="ic-pause" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>' +
            '</button>' +
            '<button class="btn-sq" type="button" data-act="sync" aria-pressed="false">SYNC</button>' +
          '</div>' +
          '<div class="pitch-row"><span class="lbl">PITCH</span>' + sliderHTML('pitch', 'Pitch deck ' + d.label) + '<span class="val">0.0%</span></div>' +
        '</div>' +
      '</div>' +
      '<div class="tabs" role="tablist" aria-label="Outils du deck ' + d.label + '">' + tabs + '</div>' +
      '<div class="panels">' + panel('fx', fx) + panel('loop', loops) + panel('cues', cues) + panel('samples', samples) + '</div>';
  }

  function chanHTML(ch) {
    var L = ch.toUpperCase();
    var eq = EQ_NAMES.map(function (n, i) {
      return '<div class="eq-col">' + vsHTML('eq', ch, i, 'EQ ' + n + ' canal ' + L) + '<span>' + n + '</span></div>';
    }).join('');
    return '<div class="ch-title">CH ' + L + '</div>' +
      '<div class="eq">' + eq + '</div>' +
      '<div class="ch-fader">' + vsHTML('vol', ch, 0, 'Volume canal ' + L) + '<div class="meter" data-meter="' + ch + '"></div></div>';
  }

  /* ---------- Affichage ---------- */
  function fxText(key, v) {
    if (key === 'fx0') return Math.abs(v - 0.5) < 0.04 ? 'OFF' : (v < 0.5 ? 'PASSE-BAS ' : 'PASSE-HAUT ') + Math.round(Math.abs(v - 0.5) * 200) + '%';
    return v < 0.02 ? 'OFF' : Math.round(v * 100) + '%';
  }
  function paintSlider(el, v) {
    el.style.setProperty('--v', v.toFixed(3));
    var key = el.dataset.slider, text;
    if (key === 'pitch') text = signed((v - 0.5) * 16);
    else if (key.indexOf('fx') === 0) text = fxText(key, v);
    else text = String(Math.round(v * 100));
    el.setAttribute('aria-valuenow', String(Math.round(v * 100)));
    el.setAttribute('aria-valuetext', text);
    var val = el.querySelector('.val') || el.parentElement.querySelector('.val');
    if (val) val.textContent = text;
  }
  function paintVs(el, v) {
    el.style.setProperty('--v', v.toFixed(3));
    el.setAttribute('aria-valuenow', String(Math.round(v * 100)));
  }
  function paintWave(id) {
    var d = state.decks[id], r = refs[id];
    var p = d.len ? clamp(d.pos, 0, 1) : 0;
    r.wave.style.setProperty('--p', p.toFixed(4));
    r.jog.style.setProperty('--p', p.toFixed(4));
    var cur = p * d.len, t = fmt(cur);
    if (r.timeText !== t || r.lenText !== d.len) {
      r.time.textContent = t;
      r.rem.textContent = '-' + fmt(Math.max(0, d.len - cur));
      r.timeText = t; r.lenText = d.len;
    }
    if (d.loopOn && d.len) {
      r.loopReg.hidden = false;
      r.loopReg.style.left = (d.loopStart / d.len * 100) + '%';
      r.loopReg.style.width = ((d.loopEnd - d.loopStart) / d.len * 100) + '%';
    } else r.loopReg.hidden = true;
  }
  function paintJog(id) {
    refs[id].platter.style.transform = 'rotate(' + state.decks[id].angle.toFixed(1) + 'deg)';
  }
  function renderBars(id) {
    var d = state.decks[id], html = barsHTML(d.peaks);
    refs[id].el.querySelectorAll('[data-bars]').forEach(function (b) { b.innerHTML = html; });
    refs[id].wave.classList.toggle('empty', !d.buf);
  }

  function syncDeck(id) {
    var d = state.decks[id], el = refs[id].el;
    el.querySelector('[data-title]').textContent = d.loading ? 'Chargement…' : (d.item ? d.item.title : 'Aucun morceau');
    el.querySelector('[data-artist]').textContent = d.item ? d.item.artist : (d.loading ? '' : 'Choisissez-en un dans la bibliothèque');
    el.querySelector('[data-bpm]').textContent = d.buf ? (d.bpm * rateOf(d)).toFixed(1) : '—';
    var play = el.querySelector('[data-act="play"]');
    play.setAttribute('aria-pressed', String(d.playing));
    play.setAttribute('aria-label', d.playing ? 'Pause' : 'Lecture');
    el.querySelector('[data-act="sync"]').setAttribute('aria-pressed', String(d.sync));
    refs[id].jog.classList.toggle('playing', d.playing);
    el.querySelectorAll('[data-tab]').forEach(function (b) {
      var on = b.dataset.tab === d.tab;
      b.setAttribute('aria-selected', String(on));
      b.tabIndex = on ? 0 : -1;
    });
    el.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== d.tab; });
    paintSlider(el.querySelector('[data-slider="pitch"]'), d.pitch);
    d.fx.forEach(function (v, i) { paintSlider(el.querySelector('[data-slider="fx' + i + '"]'), v); });
    el.querySelectorAll('[data-pad]').forEach(function (b) {
      var n = Number(b.dataset.pad);
      b.setAttribute('aria-pressed', String(n === d.cue));
      b.querySelector('.pad-sub').textContent = fmt(CUE_POS[n] * d.len);
    });
    el.querySelectorAll('[data-loop]').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.dataset.loop) === d.loop)); });
    paintWave(id);
    paintJog(id);
  }

  ['a', 'b'].forEach(function (id) {
    var el = document.getElementById('deck-' + id);
    el.innerHTML = deckHTML(id, state.decks[id]);
    refs[id] = {
      el: el, wave: el.querySelector('[data-wave]'), jog: el.querySelector('[data-jog]'), platter: el.querySelector('[data-platter]'),
      time: el.querySelector('[data-time]'), rem: el.querySelector('[data-rem]'), loopReg: el.querySelector('[data-loopreg]'),
      timeText: '', lenText: -1
    };
    renderBars(id);
    syncDeck(id);
    document.getElementById('chan-' + id).innerHTML = chanHTML(id);
  });
  ['a', 'b'].forEach(function (ch) {
    document.getElementById('chan-' + ch).querySelectorAll('.vs').forEach(function (s) {
      paintVs(s, s.dataset.vs === 'vol' ? state.mixer[ch].vol : state.mixer[ch].eq[Number(s.dataset.i)]);
    });
  });

  /* ---------- Bibliothèque ---------- */
  var libScroll = document.getElementById('lib-scroll');
  var library = document.getElementById('library');

  function parseItem(file) {
    var base = file.name.replace(/\.[^.]+$/, '');
    var m = base.match(/^(.+?)\s+-\s+(.+)$/);
    return {
      id: ++libSeq, file: file, name: file.name,
      artist: m ? m[1].trim() : '', title: m ? m[2].trim() : base.trim(), genre: '',
      key: file.name + '|' + file.size + '|' + file.lastModified, info: null,
      played: false, tagged: false, tried: false, bad: false
    };
  }
  function rowHTML(t) {
    var i = t.info;
    var badges = (state.decks.a.item === t ? '<span class="badge a">A</span>' : '') + (state.decks.b.item === t ? '<span class="badge b">B</span>' : '');
    var wait = t.bad ? '!' : '…';
    return '<tr data-id="' + t.id + '"><td class="slot">' + badges + '</td>' +
      '<td class="t" title="' + esc(t.name) + '">' + esc(t.title) + '</td><td class="mut">' + esc(t.artist) + '</td>' +
      '<td class="mut">' + esc(t.genre || '—') + '</td>' +
      '<td class="num">' + (i ? (i.bpm ? i.bpm.toFixed(1) : '—') : wait) + '</td>' +
      '<td class="num mut"' + (i && i.key ? ' title="' + esc(i.key.name) + '"' : '') + '>' + (i ? (i.key ? i.key.camelot : '—') : wait) + '</td>' +
      '<td class="num mut">' + (i ? fmt(i.len) : wait) + '</td>' +
      '<td><button class="ld a" type="button" data-load="a" data-id="' + t.id + '" aria-label="Charger ' + esc(t.title) + ' sur le deck A">A</button>' +
      '<button class="ld b" type="button" data-load="b" data-id="' + t.id + '" aria-label="Charger ' + esc(t.title) + ' sur le deck B">B</button>' +
      '<button class="rm" type="button" data-rm="' + t.id + '" aria-label="Retirer ' + esc(t.title) + ' de la bibliothèque">×</button></td></tr>';
  }
  function updateCount() {
    var pend = lib.filter(function (x) { return !x.info && !x.bad; }).length;
    var txt = lib.length ? lib.length + (lib.length > 1 ? ' morceaux' : ' morceau') : '';
    if (pend) txt += ' · analyse ' + (lib.length - pend) + '/' + lib.length;
    document.getElementById('lib-count').textContent = txt;
  }
  function updateRow(t) {
    var tr = libScroll.querySelector('tr[data-id="' + t.id + '"]');
    if (tr) tr.outerHTML = rowHTML(t);
    updateCount();
  }
  function renderLib() {
    updateCount();
    if (!lib.length) {
      libScroll.innerHTML =
        '<div class="empty-lib"><div class="el-text"><strong>Aucun morceau pour l\'instant</strong>' +
        '<span>Glissez vos fichiers audio ou un dossier ici (MP3, WAV, OGG, M4A, FLAC), ou importez-les depuis votre ordinateur. L\'appli analyse tempo, clé et ambiance, puis propose la playlist idéale.</span></div>' +
        '<div class="el-actions"><button class="chip primary" type="button" data-add="files">Ajouter des morceaux</button>' +
        '<button class="chip" type="button" data-add="folder">Ajouter un dossier</button></div></div>';
      return;
    }
    libScroll.innerHTML = '<table><thead><tr><th class="slot">Deck</th><th>Titre</th><th>Artiste</th><th>Genre</th><th class="num">BPM</th><th class="num">Clé</th><th class="num">Durée</th><th>Charger</th></tr></thead><tbody>' + lib.map(rowHTML).join('') + '</tbody></table>';
  }
  renderLib();

  function isAudio(f) { return (f.type && f.type.indexOf('audio/') === 0) || AUDIO_RE.test(f.name); }
  function addFiles(files) {
    var added = 0, skipped = 0, batch = [];
    Array.prototype.forEach.call(files, function (f) {
      if (!isAudio(f)) { skipped++; return; }
      var it = parseItem(f);
      if (lib.some(function (x) { return x.key === it.key; }) || batch.some(function (x) { return x.key === it.key; })) return;
      batch.push(it);
    });
    batch.sort(function (a, b) { return a.name.localeCompare(b.name, undefined, { numeric: true }); });
    batch.forEach(function (it) { lib.push(it); added++; });
    renderLib();
    if (added) { libVer++; ideal.notify = true; pumpAnalysis(); }
    if (added) {
      if (library.hidden) setLibVisible(true);
      toast(added + (added > 1 ? ' morceaux ajoutés' : ' morceau ajouté') + ' à la bibliothèque.');
    } else if (skipped) toast('Aucun fichier audio reconnu dans cette sélection.');
  }

  async function loadToDeck(id, item) {
    var d = state.decks[id];
    if (!ensureCtx()) return;
    var token = ++d.token;
    d.loading = true;
    syncDeck(id);
    try {
      var ab = await item.file.arrayBuffer();
      var buf = await ctx.decodeAudioData(ab);
      if (token !== d.token) return;
      if (!item.info) { item.info = analyzeBuffer(buf); onInfo(item); }
      if (d.playing) pause(d);
      stopSource(d);
      d.buf = buf; d.item = item; d.len = buf.duration; d.peaks = item.info.peaks;
      d.bpm = item.info.bpm || 120; d.first = item.info.first || 0; d.played = false;
      d.offset = 0; d.pos = 0; d.pitch = 0.5; d.rate = 1; d.cue = -1; d.loop = -1; d.loopOn = false; d.angle = 0; d.playing = false;
      d.loading = false;
      renderBars(id);
      applyRate(d);
      resync();
      renderLib();
      refreshBoth();
      if (!item.info.bpm) toast('BPM non détecté pour « ' + item.title + ' » : 120 par défaut, ajustable avec ½ et ×2.');
    } catch (err) {
      item.bad = true;
      if (am.on) am.tried = null;
      if (token === d.token) { d.loading = false; syncDeck(id); }
      toast('Impossible de lire « ' + item.name + ' ». Essayez un MP3, WAV, OGG ou M4A.');
    }
  }

  /* ---------- Import : bouton, dossier, glisser-déposer ---------- */
  var fileIn = document.getElementById('file-in');
  var dirIn = document.getElementById('dir-in');
  function takeFiles(input) {
    var files = Array.prototype.slice.call(input.files || []);
    input.value = '';
    addFiles(files);
  }
  fileIn.addEventListener('change', function () { takeFiles(fileIn); });
  dirIn.addEventListener('change', function () { takeFiles(dirIn); });

  var dropEl = document.getElementById('drop');
  var dragDepth = 0;
  function hasFiles(e) { return !!(e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') >= 0); }
  function walk(entry, out) {
    return new Promise(function (resolve) {
      if (entry.isFile) { entry.file(function (f) { out.push(f); resolve(); }, function () { resolve(); }); return; }
      if (entry.isDirectory) {
        var rd = entry.createReader(), all = [];
        (function more() {
          rd.readEntries(function (list) {
            if (!list.length) Promise.all(all.map(function (e) { return walk(e, out); })).then(resolve);
            else { all = all.concat(Array.prototype.slice.call(list)); more(); }
          }, function () { resolve(); });
        })();
        return;
      }
      resolve();
    });
  }
  function collectDropped(dt) {
    var entries = [], items = dt.items || [], i;
    for (i = 0; i < items.length; i++) {
      var en = items[i].webkitGetAsEntry && items[i].webkitGetAsEntry();
      if (en) entries.push(en);
    }
    var plain = Array.prototype.slice.call(dt.files || []);
    if (!entries.length) return Promise.resolve(plain);
    var out = [];
    return Promise.all(entries.map(function (en) { return walk(en, out); })).then(function () { return out.length ? out : plain; });
  }
  document.addEventListener('dragenter', function (e) {
    if (!hasFiles(e)) return;
    e.preventDefault();
    dragDepth++;
    dropEl.hidden = false;
  });
  document.addEventListener('dragover', function (e) { if (hasFiles(e)) e.preventDefault(); });
  document.addEventListener('dragleave', function (e) {
    if (!hasFiles(e)) return;
    dragDepth = Math.max(0, dragDepth - 1);
    if (!dragDepth) dropEl.hidden = true;
  });
  document.addEventListener('drop', function (e) {
    if (!hasFiles(e)) return;
    e.preventDefault();
    dragDepth = 0;
    dropEl.hidden = true;
    collectDropped(e.dataTransfer).then(addFiles);
  });

  /* ---------- VU-mètres (niveaux réels mesurés sur le signal) ---------- */
  function buildMeter(host) {
    var leds = [];
    for (var i = 0; i < LED_COUNT; i++) {
      var led = document.createElement('div');
      led.className = 'led ' + (i >= 10 ? 'r' : i >= 8 ? 'y' : 'g');
      host.appendChild(led);
      leds.push(led);
    }
    return leds;
  }
  function levelOf(an) {
    if (!ctx || !an) return 0;
    an.getFloatTimeDomainData(tdBuf);
    var s = 0, i;
    for (i = 0; i < tdBuf.length; i++) s += tdBuf[i] * tdBuf[i];
    var r = Math.sqrt(s / tdBuf.length);
    if (r < 1e-4) return 0;
    return clamp((20 * Math.log10(r) + 42) / 42, 0, 1);
  }
  var meters = [];
  ['a', 'b'].forEach(function (ch) {
    meters.push({ leds: buildMeter(document.querySelector('[data-meter="' + ch + '"]')), lit: 0, an: function () { return nodes[ch] && nodes[ch].an; } });
  });
  var vuMaster = document.getElementById('vu-master');
  ['L', 'R'].forEach(function (name, k) {
    var col = document.createElement('div');
    col.className = 'vm-col';
    var m = document.createElement('div');
    m.className = 'meter';
    var label = document.createElement('span');
    label.textContent = name;
    col.appendChild(m); col.appendChild(label);
    vuMaster.appendChild(col);
    meters.push({ leds: buildMeter(m), lit: 0, an: function () { return k ? anR : anL; } });
  });
  function paintVu() {
    meters.forEach(function (m) {
      var target = Math.round(levelOf(m.an()) * LED_COUNT);
      var lit = target >= m.lit ? target : m.lit - 1;
      if (lit === m.lit) return;
      m.lit = lit;
      m.leds.forEach(function (led, i) { led.classList.toggle('on', i < lit); });
    });
  }

  /* ---------- Boucle d'animation ---------- */
  var lastFrame = performance.now();
  var vuClock = 0;
  function frame(now) {
    var dt = Math.min(0.25, (now - lastFrame) / 1000);
    lastFrame = now;
    ['a', 'b'].forEach(function (id) {
      var d = state.decks[id];
      if (!d.buf || jogDrag) return;
      var p = curPos(d) / d.len;
      if (Math.abs(p - d.pos) > 1e-5) { d.pos = p; paintWave(id); }
      if (d.playing && !reduceMotion) { d.angle = (d.angle + dt * 200 * d.rate) % 360; paintJog(id); }
    });
    amTick();
    flushMidi();
    sugTick(dt);
    vuClock += dt;
    if (vuClock >= 0.06) { vuClock = 0; paintVu(); }
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);

  /* ---------- Curseurs, waveform, jog ---------- */
  function deckOf(el) { return state.decks[el.closest('.deck').dataset.deck]; }

  function applySlider(s, v) {
    var d = deckOf(s), key = s.dataset.slider;
    if (key === 'pitch') {
      d.pitch = v;
      if (isFollower(d)) d.sync = false;
      applyRate(d);
      resync();
      refreshBoth();
      return;
    }
    d.fx[Number(key.slice(2))] = v;
    paintSlider(s, v);
    applyFx(d.id);
  }
  function sliderValue(s) {
    var d = deckOf(s), key = s.dataset.slider;
    return key === 'pitch' ? d.pitch : d.fx[Number(key.slice(2))];
  }
  function hValue(s, e) {
    var r = s.querySelector('.rail').getBoundingClientRect();
    return clamp((e.clientX - r.left) / r.width, 0, 1);
  }
  function applyVs(s, v) {
    var ch = s.dataset.ch;
    if (s.dataset.vs === 'vol') { state.mixer[ch].vol = v; updateGains(); }
    else { state.mixer[ch].eq[Number(s.dataset.i)] = v; applyEq(ch); }
    paintVs(s, v);
  }
  function vsValue(s) {
    return s.dataset.vs === 'vol' ? state.mixer[s.dataset.ch].vol : state.mixer[s.dataset.ch].eq[Number(s.dataset.i)];
  }
  function vValue(s, e) {
    var r = s.querySelector('.vrail').getBoundingClientRect();
    return clamp(1 - (e.clientY - r.top) / r.height, 0, 1);
  }
  function seekFromEvent(id, e) {
    var d = state.decks[id], r = refs[id].wave.getBoundingClientRect();
    if (!d.buf) return;
    seekTo(d, clamp((e.clientX - r.left) / r.width, 0, 1) * d.len);
  }
  var jogDrag = null;
  function jogAngle(el, e) {
    var r = el.getBoundingClientRect();
    return Math.atan2(e.clientY - (r.top + r.height / 2), e.clientX - (r.left + r.width / 2)) * 180 / Math.PI;
  }
  function endJog() {
    if (!jogDrag) return;
    var j = jogDrag, d = state.decks[j.id];
    jogDrag = null;
    if (j.wasPlaying) { play(d); }
    syncDeck(j.id);
  }

  var TARGETS = '.slider, .vs, [data-wave], [data-jog]';
  app.addEventListener('pointerdown', function (e) {
    var t = e.target.closest(TARGETS);
    if (!t || !app.contains(t)) return;
    if (t.matches('.slider')) { t.setPointerCapture(e.pointerId); applySlider(t, hValue(t, e)); }
    else if (t.matches('.vs')) { t.setPointerCapture(e.pointerId); applyVs(t, vValue(t, e)); }
    else if (t.matches('[data-wave]')) { t.setPointerCapture(e.pointerId); seekFromEvent(t.closest('.deck').dataset.deck, e); }
    else if (t.matches('[data-jog]')) {
      var id = t.closest('.deck').dataset.deck, d = state.decks[id];
      t.setPointerCapture(e.pointerId);
      jogDrag = { id: id, last: jogAngle(t, e), wasPlaying: d.playing };
      if (d.playing) { pause(d); syncDeck(id); }
    }
  });
  app.addEventListener('pointermove', function (e) {
    var t = e.target.closest(TARGETS);
    if (!t || !t.hasPointerCapture(e.pointerId)) return;
    if (t.matches('.slider')) applySlider(t, hValue(t, e));
    else if (t.matches('.vs')) applyVs(t, vValue(t, e));
    else if (t.matches('[data-wave]')) seekFromEvent(t.closest('.deck').dataset.deck, e);
    else if (t.matches('[data-jog]') && jogDrag) {
      var a = jogAngle(t, e), delta = a - jogDrag.last;
      if (delta > 180) delta -= 360;
      if (delta < -180) delta += 360;
      jogDrag.last = a;
      var d = state.decks[jogDrag.id];
      d.angle = (d.angle + delta + 360) % 360;
      if (d.buf) {
        d.loop = -1; d.loopOn = false;
        d.offset = clamp(d.offset + delta / 360 * 2, 0, Math.max(0, d.len - 0.02));
        d.pos = d.offset / d.len;
      }
      paintJog(jogDrag.id);
      paintWave(jogDrag.id);
    }
  });
  app.addEventListener('pointerup', endJog);
  app.addEventListener('pointercancel', endJog);
  app.addEventListener('dblclick', function (e) {
    var vs = e.target.closest('.vs');
    if (vs && vs.dataset.vs === 'eq') { applyVs(vs, 0.5); return; }
    var s = e.target.closest('.slider');
    if (s && s.dataset.slider === 'pitch') applySlider(s, 0.5);
  });

  /* ---------- Clics ---------- */
  function setLibVisible(on) {
    library.hidden = !on;
    document.getElementById('btn-lib').setAttribute('aria-pressed', String(on));
  }
  app.addEventListener('click', function (e) {
    var t = e.target.closest('button');
    if (!t) return;
    if (t.dataset.add) { (t.dataset.add === 'folder' ? dirIn : fileIn).click(); return; }
    if (t.dataset.load) {
      var it = lib.filter(function (x) { return String(x.id) === t.dataset.id; })[0];
      if (it) loadToDeck(t.dataset.load, it);
      return;
    }
    if (t.dataset.rm) {
      lib = lib.filter(function (x) { return String(x.id) !== t.dataset.rm; });
      ['a', 'b'].forEach(function (k) { if (state.decks[k].item && lib.indexOf(state.decks[k].item) < 0) state.decks[k].item = state.decks[k].item; });
      renderLib();
      return;
    }
    var deckEl = t.closest('.deck');
    if (!deckEl) return;
    var id = deckEl.dataset.deck, d = state.decks[id];
    if (t.dataset.act === 'play') { togglePlay(id); return; }
    if (t.dataset.act === 'cue') { cue(id); return; }
    if (t.dataset.act === 'sync') {
      var other = state.decks[id === 'a' ? 'b' : 'a'];
      if (!d.sync && (!d.buf || !other.buf)) { toast('Chargez un morceau sur chaque deck pour synchroniser leurs BPM.'); return; }
      d.sync = !d.sync;
      resync();
      if (d.sync) phaseSync();
      refreshBoth();
      return;
    }
    if (t.dataset.act === 'half' || t.dataset.act === 'double') {
      if (!d.buf) return;
      d.bpm = clamp(t.dataset.act === 'half' ? d.bpm / 2 : d.bpm * 2, 40, 300);
      if (d.item && d.item.info) d.item.info.bpm = d.bpm;
      applyFx(id);
      resync();
      renderLib();
      refreshBoth();
      return;
    }
    if (t.dataset.tab) d.tab = t.dataset.tab;
    else if (t.dataset.pad !== undefined) {
      if (needTrack(d)) return;
      var n = Number(t.dataset.pad);
      if (d.cue === n) d.cue = -1; else { d.cue = n; seekTo(d, CUE_POS[n] * d.len); }
    } else if (t.dataset.loop !== undefined) setLoop(d, Number(t.dataset.loop));
    else return;
    syncDeck(id);
  });

  /* ---------- Clavier ---------- */
  app.addEventListener('keydown', function (e) {
    var tab = e.target.closest('[role="tab"]');
    if (tab && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
      var id = tab.closest('.deck').dataset.deck;
      var keys = TABS.map(function (t) { return t[0]; });
      var i = keys.indexOf(tab.dataset.tab);
      var next = keys[(i + (e.key === 'ArrowRight' ? 1 : keys.length - 1)) % keys.length];
      state.decks[id].tab = next;
      syncDeck(id);
      refs[id].el.querySelector('[data-tab="' + next + '"]').focus();
      e.preventDefault();
      return;
    }
    var s = e.target.closest('.slider');
    if (s) {
      var v = sliderValue(s), nv = null;
      if (e.key === 'ArrowRight' || e.key === 'ArrowUp') nv = v + 0.05;
      else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') nv = v - 0.05;
      else if (e.key === 'Home') nv = 0;
      else if (e.key === 'End') nv = 1;
      if (nv !== null) { applySlider(s, clamp(nv, 0, 1)); e.preventDefault(); }
      return;
    }
    var vs = e.target.closest('.vs');
    if (vs) {
      var w = vsValue(vs), nw = null;
      if (e.key === 'ArrowUp' || e.key === 'ArrowRight') nw = w + 0.05;
      else if (e.key === 'ArrowDown' || e.key === 'ArrowLeft') nw = w - 0.05;
      else if (e.key === 'Home') nw = 0;
      else if (e.key === 'End') nw = 1;
      if (nw !== null) { applyVs(vs, clamp(nw, 0, 1)); e.preventDefault(); }
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    var tag = e.target && e.target.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA') return;
    var k = e.key.toLowerCase();
    if (k === 'q') togglePlay('a');
    else if (k === 'p') togglePlay('b');
    else if (k === 'z') cue('a');
    else if (k === 'm') cue('b');
    else if (k === 'escape') { if (midi.learn) stopLearn(); else if (openSheet) closeSheet(true); else if (midiOpen) closeMidi(true); }
  });

  /* ---------- Master ---------- */
  var masterBtn = document.getElementById('master');
  masterBtn.addEventListener('click', function () {
    state.master = !state.master;
    masterBtn.setAttribute('aria-pressed', String(state.master));
    updateGains();
  });

  /* ---------- Crossfader ---------- */
  var xf = document.getElementById('xf');
  function setFader(v) {
    state.fader = clamp(v, 0, 1);
    xf.style.setProperty('--v', state.fader.toFixed(3));
    xf.setAttribute('aria-valuenow', String(Math.round(state.fader * 100)));
    xf.setAttribute('aria-valuetext', state.fader < 0.45 ? 'Côté deck A' : state.fader > 0.55 ? 'Côté deck B' : 'Centre');
    updateGains();
  }
  function faderFromEvent(e) {
    var r = xf.getBoundingClientRect();
    return (e.clientX - r.left - xf.clientLeft - THUMB_W / 2) / (xf.clientWidth - THUMB_W);
  }
  xf.addEventListener('pointerdown', function (e) { cancelMix(); xf.setPointerCapture(e.pointerId); setFader(faderFromEvent(e)); });
  xf.addEventListener('pointermove', function (e) { if (xf.hasPointerCapture(e.pointerId)) setFader(faderFromEvent(e)); });
  xf.addEventListener('dblclick', function () { setFader(0.5); });
  xf.addEventListener('keydown', function (e) {
    if (['ArrowRight', 'ArrowUp', 'ArrowLeft', 'ArrowDown', 'Home', 'End'].indexOf(e.key) >= 0) cancelMix();
    if (e.key === 'ArrowRight' || e.key === 'ArrowUp') setFader(state.fader + 0.05);
    else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') setFader(state.fader - 0.05);
    else if (e.key === 'Home') setFader(0);
    else if (e.key === 'End') setFader(1);
    else return;
    e.preventDefault();
  });
  setFader(0.5);

  /* ---------- Header : bibliothèque et paramètres ---------- */
  document.getElementById('btn-lib').addEventListener('click', function () { setLibVisible(library.hidden); });
  var sheet = document.getElementById('sheet');
  var btnSettings = document.getElementById('btn-settings');
  var openSheet = false;
  function closeSheet(restoreFocus) {
    sheet.hidden = true;
    openSheet = false;
    btnSettings.setAttribute('aria-expanded', 'false');
    if (restoreFocus) btnSettings.focus();
  }
  btnSettings.addEventListener('click', function () {
    if (openSheet) { closeSheet(true); return; }
    if (midiOpen) closeMidi(false);
    openSheet = true;
    sheet.hidden = false;
    btnSettings.setAttribute('aria-expanded', 'true');
    document.getElementById('sheet-close').focus();
  });
  document.getElementById('sheet-close').addEventListener('click', function () { closeSheet(true); });

  /* ---------- Automix : boutons ---------- */
  document.getElementById('btn-automix').addEventListener('click', function () {
    am.on = !am.on;
    am.follow = false;
    am.tried = null;
    if (!am.on) cancelMix();
    updateAmUi();
    if (!am.on) { toast('Automix désactivé.'); return; }
    var A = state.decks.a, B = state.decks.b;
    if (!lib.length) { toast('Automix activé. Ajoutez d\'abord des morceaux à la bibliothèque.'); return; }
    if (!A.playing && !B.playing && !A.buf && !B.buf) {
      var first = lib.filter(function (x) { return !x.bad; })[0];
      setFader(0);
      toast('Automix activé : le premier morceau démarre sur le deck A, la suite s\'enchaîne toute seule.');
      loadToDeck('a', first).then(function () {
        if (state.decks.a.buf && am.on) { play(state.decks.a); syncDeck('a'); }
      });
    } else toast('Automix activé : la suite est chargée, calée sur le tempo et enchaînée en fin de morceau.');
  });
  document.getElementById('btn-amlen').addEventListener('click', function () {
    am.beats = AM_STEPS[(AM_STEPS.indexOf(am.beats) + 1) % AM_STEPS.length];
    updateAmUi();
  });
  document.getElementById('btn-amearly').addEventListener('click', function () {
    am.early = (am.early + 1) % AM_EARLY.length;
    updateAmUi();
  });
  updateAmUi();

  /* =====================================================================
     Intelligence : analyse (tempo, clé, énergie, genre), suggestions en direct
     et playlist idéale. Tout est calculé localement dans le navigateur.
     ===================================================================== */
  var GENRES_V1 = ['Blues', 'Classic Rock', 'Country', 'Dance', 'Disco', 'Funk', 'Grunge', 'Hip-Hop', 'Jazz', 'Metal', 'New Age', 'Oldies', 'Other', 'Pop', 'R&B', 'Rap', 'Reggae', 'Rock', 'Techno', 'Industrial', 'Alternative', 'Ska', 'Death Metal', 'Pranks', 'Soundtrack', 'Euro-Techno', 'Ambient', 'Trip-Hop', 'Vocal', 'Jazz+Funk', 'Fusion', 'Trance', 'Classical', 'Instrumental', 'Acid', 'House', 'Game', 'Sound Clip', 'Gospel', 'Noise', 'AlternRock', 'Bass', 'Soul', 'Punk', 'Space', 'Meditative', 'Instrumental Pop', 'Instrumental Rock', 'Ethnic', 'Gothic', 'Darkwave', 'Techno-Industrial', 'Electronic', 'Pop-Folk', 'Eurodance', 'Dream', 'Southern Rock', 'Comedy', 'Cult', 'Gangsta', 'Top 40', 'Christian Rap', 'Pop/Funk', 'Jungle', 'Native American', 'Cabaret', 'New Wave', 'Psychadelic', 'Rave', 'Showtunes', 'Trailer', 'Lo-Fi', 'Tribal', 'Acid Punk', 'Acid Jazz', 'Polka', 'Retro', 'Musical', 'Rock & Roll', 'Hard Rock'];
  var NOTES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
  var CAM_MAJ = [8, 3, 10, 5, 12, 7, 2, 9, 4, 11, 6, 1];
  var CAM_MIN = [5, 12, 7, 2, 9, 4, 11, 6, 1, 8, 3, 10];
  var KP_MAJ = [6.35, 2.23, 3.48, 2.33, 4.38, 4.09, 2.52, 5.19, 2.39, 3.66, 2.29, 2.88];
  var KP_MIN = [6.33, 2.68, 3.52, 5.38, 2.60, 3.53, 2.54, 4.75, 3.98, 2.69, 3.34, 3.17];

  /* ---------- Étiquettes (ID3 des MP3, commentaires Vorbis des FLAC) ---------- */
  function genreText(raw) {
    if (!raw) return '';
    var t = String(raw).trim(), m = t.match(/^((?:\(\d+\))+)(.*)$/);
    if (m) {
      var rest = m[2].trim();
      t = rest || GENRES_V1[parseInt(m[1].slice(1), 10)] || '';
    } else if (/^\d+$/.test(t)) t = GENRES_V1[Number(t)] || '';
    return t.trim();
  }
  function synchsafe(b, o) { return ((b[o] & 0x7f) << 21) | ((b[o + 1] & 0x7f) << 14) | ((b[o + 2] & 0x7f) << 7) | (b[o + 3] & 0x7f); }
  function be32(b, o) { return ((b[o] << 24) | (b[o + 1] << 16) | (b[o + 2] << 8) | b[o + 3]) >>> 0; }
  function decodeId3(d) {
    if (!d.length) return '';
    var enc = d[0], label = enc === 1 ? 'utf-16' : enc === 2 ? 'utf-16be' : enc === 3 ? 'utf-8' : 'iso-8859-1';
    try { return new TextDecoder(label).decode(d.subarray(1)).replace(/\0+$/, '').replace(/\0/g, '/').trim(); } catch (e) { return ''; }
  }
  function parseId3v2(b, out) {
    var ver = b[3], flags = b[5], size = synchsafe(b, 6), pos = 10, end = Math.min(b.length, 10 + size);
    if (flags & 0x40) pos += ver === 4 ? synchsafe(b, pos) : be32(b, pos) + 4;
    var hdr = ver === 2 ? 6 : 10;
    while (pos + hdr <= end && b[pos]) {
      var id = String.fromCharCode(b[pos], b[pos + 1], b[pos + 2]) + (ver > 2 ? String.fromCharCode(b[pos + 3]) : '');
      var sz = ver === 2 ? ((b[pos + 3] << 16) | (b[pos + 4] << 8) | b[pos + 5]) : (ver === 4 ? synchsafe(b, pos + 4) : be32(b, pos + 4));
      var data = b.subarray(pos + hdr, Math.min(end, pos + hdr + sz));
      if (id === 'TIT2' || id === 'TT2') out.title = decodeId3(data);
      else if (id === 'TPE1' || id === 'TP1') out.artist = decodeId3(data);
      else if (id === 'TCON' || id === 'TCO') out.genre = genreText(decodeId3(data));
      pos += hdr + sz;
    }
  }
  function le32(b, o) { return (b[o] | (b[o + 1] << 8) | (b[o + 2] << 16) | (b[o + 3] << 24)) >>> 0; }
  function parseFlac(b, out) {
    var pos = 4, dec = new TextDecoder('utf-8');
    while (pos + 4 <= b.length) {
      var h = b[pos], type = h & 0x7f, len = (b[pos + 1] << 16) | (b[pos + 2] << 8) | b[pos + 3];
      if (type === 4) {
        var q = pos + 4, vl = le32(b, q);
        q += 4 + vl;
        var n = le32(b, q), k;
        q += 4;
        for (k = 0; k < n && q + 4 <= b.length; k++) {
          var l = le32(b, q);
          q += 4;
          var kv = dec.decode(b.subarray(q, q + l)), eq = kv.indexOf('=');
          q += l;
          if (eq < 0) continue;
          var key = kv.slice(0, eq).toUpperCase(), val = kv.slice(eq + 1).trim();
          if (key === 'TITLE') out.title = val; else if (key === 'ARTIST') out.artist = val; else if (key === 'GENRE') out.genre = genreText(val);
        }
      }
      if (h & 0x80) break;
      pos += 4 + len;
    }
  }
  async function readTags(file) {
    var out = {};
    try {
      var h = new Uint8Array(await file.slice(0, 10).arrayBuffer());
      if (h[0] === 0x49 && h[1] === 0x44 && h[2] === 0x33 && h.length >= 10) {
        var total = Math.min(file.size, 10 + synchsafe(h, 6), 8388608);
        parseId3v2(new Uint8Array(await file.slice(0, total).arrayBuffer()), out);
      } else if (h[0] === 0x66 && h[1] === 0x4C && h[2] === 0x61 && h[3] === 0x43) {
        parseFlac(new Uint8Array(await file.slice(0, Math.min(file.size, 1048576)).arrayBuffer()), out);
      }
      if ((!out.genre || !out.title) && file.size > 128) {
        var t = new Uint8Array(await file.slice(file.size - 128).arrayBuffer());
        if (t[0] === 0x54 && t[1] === 0x41 && t[2] === 0x47) {
          var lat = new TextDecoder('iso-8859-1');
          if (!out.title) out.title = lat.decode(t.subarray(3, 33)).replace(/\0+$/, '').trim();
          if (!out.artist) out.artist = lat.decode(t.subarray(33, 63)).replace(/\0+$/, '').trim();
          if (!out.genre && t[127] < GENRES_V1.length) out.genre = GENRES_V1[t[127]];
        }
      }
    } catch (e) { /* étiquettes illisibles : on garde le nom du fichier */ }
    return out;
  }

  /* ---------- Analyse du signal : clé musicale, énergie, brillance ---------- */
  function fft(re, im) {
    var n = re.length, i, j = 0, k, t, len;
    for (i = 1; i < n; i++) {
      var bit = n >> 1;
      for (; j & bit; bit >>= 1) j ^= bit;
      j ^= bit;
      if (i < j) { t = re[i]; re[i] = re[j]; re[j] = t; t = im[i]; im[i] = im[j]; im[j] = t; }
    }
    for (len = 2; len <= n; len <<= 1) {
      var ang = -2 * Math.PI / len, wr = Math.cos(ang), wi = Math.sin(ang), half = len >> 1;
      for (i = 0; i < n; i += len) {
        var cr = 1, ci = 0;
        for (k = 0; k < half; k++) {
          var a = i + k, b = a + half;
          var vr = re[b] * cr - im[b] * ci, vi = re[b] * ci + im[b] * cr;
          re[b] = re[a] - vr; im[b] = im[a] - vi; re[a] += vr; im[a] += vi;
          var nr = cr * wr - ci * wi; ci = cr * wi + ci * wr; cr = nr;
        }
      }
    }
  }
  function corr(a, b) {
    var n = a.length, ma = 0, mb = 0, i, sa = 0, sb = 0, sab = 0;
    for (i = 0; i < n; i++) { ma += a[i]; mb += b[i]; }
    ma /= n; mb /= n;
    for (i = 0; i < n; i++) { var x = a[i] - ma, y = b[i] - mb; sa += x * x; sb += y * y; sab += x * y; }
    return sa && sb ? sab / Math.sqrt(sa * sb) : 0;
  }
  function audioFeatures(buf) {
    var x = buf.getChannelData(0), sr = buf.sampleRate, dec = Math.max(1, Math.floor(sr / 11025)), r = sr / dec;
    var segN = Math.min(x.length, Math.floor(60 * sr)), s0 = Math.max(0, Math.floor((x.length - segN) / 2));
    var m = Math.floor(segN / dec), y = new Float32Array(m), i, j, sq = 0, cnt = 0;
    for (i = 0; i < m; i++) {
      var a = 0;
      for (j = 0; j < dec; j++) a += x[s0 + i * dec + j];
      y[i] = a / dec;
    }
    for (i = 0; i < segN; i += 2) { sq += x[s0 + i] * x[s0 + i]; cnt++; }
    var rms = Math.sqrt(sq / Math.max(1, cnt));
    var energy = rms < 1e-5 ? 0 : clamp((20 * Math.log10(rms) + 40) / 30, 0, 1);
    var N = 4096, re = new Float32Array(N), im = new Float32Array(N), win = new Float32Array(N);
    for (i = 0; i < N; i++) win[i] = 0.5 - 0.5 * Math.cos(2 * Math.PI * i / (N - 1));
    var binPc = new Int8Array(N / 2).fill(-1), binF = new Float32Array(N / 2);
    for (i = 1; i < N / 2; i++) {
      var f = i * r / N;
      binF[i] = f;
      if (f >= 65 && f <= 2100) binPc[i] = ((Math.round(12 * Math.log2(f / 440) + 69) % 12) + 12) % 12;
    }
    var chroma = new Float64Array(12), frames = 0, cSum = 0, mSum = 0, p;
    for (p = 0; p + N <= m; p += N) {
      for (i = 0; i < N; i++) { re[i] = y[p + i] * win[i]; im[i] = 0; }
      fft(re, im);
      var cf = new Float64Array(12), tot = 0;
      for (i = 1; i < N / 2; i++) {
        var f2 = binF[i];
        if (f2 < 100 || f2 > 5000) continue;
        var mag = Math.sqrt(re[i] * re[i] + im[i] * im[i]);
        cSum += mag * f2; mSum += mag;
        if (binPc[i] >= 0) { var w = Math.sqrt(mag); cf[binPc[i]] += w; tot += w; }
      }
      if (tot > 1e-3) { for (i = 0; i < 12; i++) chroma[i] += cf[i] / tot; frames++; }
    }
    var bright = mSum > 0 ? clamp(Math.log2((cSum / mSum) / 200) / Math.log2(25), 0, 1) : 0.5;
    var key = null;
    if (frames > 2) {
      var best = -2, t, k2, prof = new Float64Array(12);
      for (t = 0; t < 12; t++) {
        for (k2 = 0; k2 < 12; k2++) prof[k2] = chroma[(t + k2) % 12];
        var cM = corr(prof, KP_MAJ), cm = corr(prof, KP_MIN);
        if (cM > best) { best = cM; key = { pc: t, minor: false, conf: cM }; }
        if (cm > best) { best = cm; key = { pc: t, minor: true, conf: cm }; }
      }
      key.camelot = (key.minor ? CAM_MIN : CAM_MAJ)[key.pc] + (key.minor ? 'A' : 'B');
      key.name = NOTES[key.pc] + (key.minor ? 'm' : '');
    }
    return { key: key, energy: energy, bright: bright };
  }
  /* Repère l'intro et l'outro : début du contenu, fin de la partie forte, fin audible */
  function sectionPoints(buf) {
    var dur = buf.duration, dflt = { contentStart: 0, outroStart: dur, contentEnd: dur };
    var x = buf.getChannelData(0), step = Math.floor(buf.sampleRate * 0.5), n = Math.floor(x.length / step), i, j;
    if (n < 8) return dflt;
    var env = new Float32Array(n);
    for (i = 0; i < n; i++) {
      var sm = 0, c = 0, o = i * step;
      for (j = 0; j < step; j += 8) { var v = x[o + j]; sm += v * v; c++; }
      env[i] = Math.sqrt(sm / c);
    }
    var sorted = Array.prototype.slice.call(env).sort(function (a, b) { return a - b; });
    var typ = sorted[Math.floor(n * 0.75)];
    if (!typ || typ < 1e-5) return dflt;
    var cs = 0, os = dur, ce = dur;
    for (i = 0; i < n - 1; i++) if (env[i] / typ >= 0.25 && env[i + 1] / typ >= 0.25) { cs = i * 0.5; break; }
    for (i = n - 1; i >= 1; i--) if (env[i] / typ >= 0.6 && env[i - 1] / typ >= 0.6) { os = (i + 1) * 0.5; break; }
    for (i = n - 1; i >= 0; i--) if (env[i] / typ >= 0.08) { ce = Math.min(dur, (i + 1) * 0.5); break; }
    return { contentStart: cs, outroStart: Math.min(os, ce), contentEnd: ce };
  }
  function analyzeBuffer(buf) {
    var det = detectBpm(buf), ft = audioFeatures(buf), sp = sectionPoints(buf);
    return { len: buf.duration, bpm: det.bpm, first: det.first, peaks: computePeaks(buf), key: ft.key, energy: ft.energy, bright: ft.bright, contentStart: sp.contentStart, outroStart: sp.outroStart, contentEnd: sp.contentEnd };
  }

  /* ---------- File d'analyse en arrière-plan ---------- */
  var libVer = 0, anRun = false, anFailed = 0;
  var ideal = { order: [], sig: '', notify: false, scores: [] };
  function onInfo(it) { libVer++; updateRow(it); }
  async function pumpAnalysis() {
    if (anRun) return;
    anRun = true;
    try {
      for (;;) {
        var it = lib.filter(function (x) { return !x.info && !x.bad && !x.tried; })[0];
        if (!it) break;
        it.tried = true;
        if (!it.tagged) {
          it.tagged = true;
          var tg = await readTags(it.file);
          if (tg.title) it.title = tg.title;
          if (tg.artist) it.artist = tg.artist;
          if (tg.genre) it.genre = tg.genre;
        }
        if (!ensureCtx()) break;
        try {
          var buf = await ctx.decodeAudioData(await it.file.arrayBuffer());
          if (!it.info) it.info = analyzeBuffer(buf);
        } catch (err) {
          it.bad = true;
          anFailed++;
        }
        libVer++;
        updateRow(it);
        await new Promise(function (res) { setTimeout(res, 15); });
      }
    } finally {
      anRun = false;
    }
    if (anFailed) { toast(anFailed + (anFailed > 1 ? ' fichiers n\'ont pas pu être lus.' : ' fichier n\'a pas pu être lu.')); anFailed = 0; }
  }

  /* ---------- Compatibilité entre deux morceaux ---------- */
  function genreFam(g) {
    g = String(g || '').toLowerCase();
    if (!g) return '';
    var F = [['electro', /house|techno|trance|electr|edm|dance|dnb|drum|bass|dubstep|garage|club|synth|rave|eurodance|jungle/], ['hiphop', /hip|rap|trap/], ['rock', /rock|metal|punk|grunge|indie|alternative/], ['rnb', /r&b|rnb|soul|funk/], ['reggae', /reggae|dancehall|ska/], ['latin', /latin|salsa|reggaeton|bachata|samba|kizomba/], ['jazz', /jazz|blues/], ['classical', /class|opera/], ['disco', /disco/], ['chanson', /chanson|vari[eé]t|french|fran[cç]ais/], ['pop', /pop/]];
    for (var i = 0; i < F.length; i++) if (F[i][1].test(g)) return F[i][0];
    return g;
  }
  function pct(v) { return (v >= 0 ? '+' : '−') + Math.abs(v * 100).toFixed(1).replace('.', ',') + ' %'; }
  function scorePair(ref, eff, c, noPlayed) {
    var ri = ref.info, ci = c.info, why = [];
    /* tempo : on teste le tempo tel quel, divisé et multiplié par deux */
    var bestDev = 9, mult = 1;
    [1, 0.5, 2].forEach(function (mu) {
      var dv = (ci.bpm * mu) / eff - 1;
      if (Math.abs(dv) < Math.abs(bestDev)) { bestDev = dv; mult = mu; }
    });
    var ad = Math.abs(bestDev), t = ad <= 0.02 ? 1 : ad <= 0.05 ? 0.9 : ad <= 0.08 ? 0.75 : ad <= 0.12 ? 0.4 : 0;
    if (mult !== 1) t *= 0.9;
    why.push(ad <= 0.02 ? 'tempo identique' : (ad <= 0.08 ? 'pitch ' + pct(-bestDev / (1 + bestDev)) : 'écart de tempo ' + pct(bestDev)) + (mult === 2 ? ' (×2)' : mult === 0.5 ? ' (÷2)' : ''));
    /* clé : roue de Camelot */
    var k = 0.5;
    if (ri.key && ci.key) {
      var an = parseInt(ri.key.camelot, 10), bn = parseInt(ci.key.camelot, 10), same = ri.key.camelot.slice(-1) === ci.key.camelot.slice(-1);
      var dn = Math.abs(an - bn); dn = Math.min(dn, 12 - dn);
      if (same) { k = dn === 0 ? 1 : dn === 1 ? 0.9 : dn === 2 ? 0.55 : 0.15; }
      else { k = dn === 0 ? 0.9 : dn === 1 ? 0.5 : 0.1; }
      why.push(k === 1 ? 'même clé ' + ci.key.camelot : k >= 0.9 ? 'clé compatible ' + ci.key.camelot : k >= 0.5 ? 'clé proche ' + ci.key.camelot : 'clé éloignée ' + ci.key.camelot);
    }
    /* genre (étiquette) ou ambiance (énergie + brillance) */
    var g, gr = genreFam(ref.genre), gc = genreFam(c.genre);
    if (gr && gc) {
      if (String(ref.genre).toLowerCase() === String(c.genre).toLowerCase()) { g = 1; why.push('même genre'); }
      else if (gr === gc) { g = 0.75; why.push('genre proche'); }
      else g = 0.1;
    } else {
      g = clamp(1 - (Math.abs(ri.energy - ci.energy) + Math.abs(ri.bright - ci.bright)) / 1.2, 0, 1);
      if (g >= 0.8) why.push('ambiance similaire');
    }
    /* progression d'énergie : légèrement ascendante de préférence */
    var df = ci.energy - ri.energy, e = 1 - Math.min(1, Math.abs(df - 0.04) / 0.3);
    if (df > 0.08) why.push('énergie qui monte'); else if (df < -0.08) why.push('énergie qui redescend');
    var total = 0.35 * t + 0.25 * k + 0.25 * g + 0.15 * e;
    if (!noPlayed && c.played) total *= 0.6;
    return { item: c, total: total, score: Math.round(total * 100), why: why };
  }
  function refDeck() {
    var A = state.decks.a, B = state.decks.b;
    var pl = [A, B].filter(function (x) { return x.playing && x.buf && x.item && x.item.info; });
    if (pl.length === 1) return pl[0];
    if (pl.length === 2) return pl[0].pos >= pl[1].pos ? pl[0] : pl[1];
    var ld = [A, B].filter(function (x) { return x.buf && x.item && x.item.info; });
    return ld.filter(function (x) { return x.played; })[0] || ld[0] || null;
  }
  function rankFor(ref) {
    if (!ref || !ref.item || !ref.item.info) return null;
    var eff = ref.bpm * ref.rate, out = [];
    lib.forEach(function (c) { if (c !== ref.item && !c.bad && c.info) out.push(scorePair(ref.item, eff, c)); });
    out.sort(function (a, b) { return b.total - a.total; });
    return out;
  }
  function smartNext(out) {
    var r = rankFor(out);
    return r && r.length ? r[0].item : null;
  }

  /* ---------- Playlist idéale : meilleur enchaînement de tout le dossier ---------- */
  function computeIdeal() {
    var items = lib.filter(function (x) { return x.info && !x.bad; }), n = items.length;
    if (n < 2) { ideal.order = items.slice(); ideal.scores = []; return; }
    var M = [], i, j;
    for (i = 0; i < n; i++) {
      M.push(new Float32Array(n));
      for (j = 0; j < n; j++) if (i !== j) M[i][j] = scorePair(items[i], items[i].info.bpm, items[j], true).total;
    }
    var ref = refDeck(), start = 0;
    if (ref && items.indexOf(ref.item) >= 0) start = items.indexOf(ref.item);
    else for (i = 1; i < n; i++) if (items[i].info.energy < items[start].info.energy) start = i;
    var used = new Array(n).fill(false), ord = [start];
    used[start] = true;
    while (ord.length < n) {
      var last = ord[ord.length - 1], bj = -1;
      for (j = 0; j < n; j++) if (!used[j] && (bj < 0 || M[last][j] > M[last][bj])) bj = j;
      used[bj] = true; ord.push(bj);
    }
    function tot(o) { var s2 = 0, q; for (q = 0; q + 1 < o.length; q++) s2 += M[o[q]][o[q + 1]]; return s2; }
    if (n <= 120) {
      var improved = true, pass = 0;
      while (improved && pass++ < 4) {
        improved = false;
        for (i = 1; i < n - 1; i++) for (j = i + 1; j < n; j++) {
          var cand = ord.slice(0, i).concat(ord.slice(i, j + 1).reverse(), ord.slice(j + 1));
          if (tot(cand) > tot(ord) + 1e-6) { ord = cand; improved = true; }
        }
      }
    }
    ideal.order = ord.map(function (k) { return items[k]; });
    ideal.scores = ord.map(function (k, idx) { return idx ? Math.round(M[ord[idx - 1]][k] * 100) : 0; });
  }
  function applyIdeal() {
    var set = ideal.order, rest = lib.filter(function (x) { return set.indexOf(x) < 0; });
    lib = set.concat(rest);
    libVer++;
    renderLib();
  }
  function launchIdeal() {
    if (!ideal.order.length) return;
    applyIdeal();
    am.follow = true; am.on = true; am.tried = null;
    updateAmUi();
    var A = state.decks.a, B = state.decks.b;
    if (!A.playing && !B.playing) {
      setFader(0);
      loadToDeck('a', lib[0]).then(function () { if (state.decks.a.buf && am.on) { play(state.decks.a); syncDeck('a'); } });
      toast('Playlist idéale lancée : le deck A démarre, la suite s\'enchaîne toute seule dans cet ordre.');
    } else toast('Automix en mode playlist idéale : la suite suit l\'ordre de la bibliothèque.');
  }

  /* ---------- Panneau de suggestions (mis à jour en direct) ---------- */
  var sugEl = document.getElementById('sug');
  var sugTab = 'next', sugClock = 0, sugSig = '';
  function scoreColor(v) { return v >= 80 ? '#4ade80' : v >= 60 ? '#fbbf24' : '#b4b4c2'; }
  function metaOf(it) { var i = it.info; return i.bpm.toFixed(0) + ' BPM' + (i.key ? ' · ' + i.key.camelot : '') + (it.genre ? ' · ' + esc(it.genre) : ''); }
  function titleOf(it) { return esc(it.title) + (it.artist ? ' <span style="color:var(--ink-3);font-weight:500">— ' + esc(it.artist) + '</span>' : ''); }
  function renderSug() {
    var pend = lib.filter(function (x) { return !x.info && !x.bad; }).length, ready = lib.filter(function (x) { return x.info; }).length;
    var tabs = '<div class="sug-tabs" role="tablist"><button type="button" role="tab" data-stab="next" aria-selected="' + (sugTab === 'next') + '">SUITE IDÉALE</button><button type="button" role="tab" data-stab="ideal" aria-selected="' + (sugTab === 'ideal') + '">PLAYLIST IDÉALE</button></div>';
    var body = '';
    if (!lib.length) body = '<div class="sug-empty">Ajoutez des morceaux ou un dossier : l\'appli analyse tempo, clé et ambiance, puis propose en direct les 3 meilleurs enchaînements et la playlist idéale.</div>';
    else if (sugTab === 'next') {
      var ref = refDeck();
      if (!ref) body = '<div class="sug-empty">' + (pend ? 'Analyse en cours…' : 'Chargez ou lancez un morceau sur un deck : les 3 meilleurs enchaînements apparaissent ici.') + '</div>';
      else {
        var tgt = ref.id === 'a' ? 'b' : 'a', rk = rankFor(ref), T = state.decks[tgt];
        body = '<div class="sug-h">Après <b>' + esc(ref.item.title) + '</b> · fin dans <b id="sug-rem">' + fmt(Math.max(0, (ref.len - curPos(ref)) / ref.rate)) + '</b> · vers le deck ' + tgt.toUpperCase() + '</div>';
        if (!rk || !rk.length) body += '<div class="sug-empty">' + (pend ? 'Analyse des autres morceaux en cours…' : 'Ajoutez d\'autres morceaux pour obtenir des suggestions.') + '</div>';
        else rk.slice(0, 3).forEach(function (r, idx) {
          var it = r.item, isReady = T.item === it && !T.played && T.buf;
          body += '<div class="sg"><span class="rk">' + (idx + 1) + '</span><span class="st" title="' + esc(it.name) + '">' + titleOf(it) + '</span>' +
            '<span class="sw" title="' + esc(r.why.join(' · ')) + '">' + metaOf(it) + ' · ' + esc(r.why.slice(0, 2).join(', ')) + '</span>' +
            '<span class="sc" style="color:' + scoreColor(r.score) + '">' + r.score + ' %</span>' +
            '<button class="go ' + tgt + '" type="button" data-sug="' + it.id + '" data-deck="' + tgt + '"' + (isReady ? ' disabled' : '') + ' aria-label="Charger ' + esc(it.title) + ' sur le deck ' + tgt.toUpperCase() + '">' + (isReady ? 'Prêt' : '→ ' + tgt.toUpperCase()) + '</button></div>';
        });
      }
    } else {
      if (pend) body = '<div class="sug-empty">Analyse des morceaux : ' + ready + '/' + lib.length + '. La playlist idéale se calcule dès que tout est prêt.</div>';
      else if (ideal.order.length < 2) body = '<div class="sug-empty">Il faut au moins 2 morceaux analysés pour proposer un enchaînement.</div>';
      else {
        var dur = ideal.order.reduce(function (a, x) { return a + x.info.len; }, 0), avg = ideal.scores.slice(1).reduce(function (a, v) { return a + v; }, 0) / Math.max(1, ideal.scores.length - 1);
        var cur = state.decks.a.playing ? state.decks.a.item : (state.decks.b.playing ? state.decks.b.item : null);
        body = '<div class="sug-h">' + ideal.order.length + ' morceaux · ' + fmt(dur) + ' · enchaînements ' + Math.round(avg) + ' % en moyenne</div>' +
          '<div class="ip-actions"><button class="chip" type="button" data-ip="apply">Appliquer l\'ordre</button><button class="chip primary" type="button" data-ip="launch">Lancer en automix</button></div>' +
          ideal.order.map(function (it, idx) {
            return '<div class="ip' + (it === cur ? ' cur' : '') + '"><span class="n">' + (idx + 1) + '</span><span class="tt" title="' + esc(it.name) + '">' + titleOf(it) + '</span><span class="mt">' + metaOf(it) + '</span>' +
              '<span class="tv" style="color:' + scoreColor(ideal.scores[idx]) + '">' + (idx ? ideal.scores[idx] : '') + '</span></div>';
          }).join('');
      }
    }
    sugEl.innerHTML = tabs + body;
  }
  function sugTick(dt) {
    sugClock += dt;
    if (sugClock < 0.4) return;
    sugClock = 0;
    var A = state.decks.a, B = state.decks.b, ref = refDeck();
    var pend = lib.filter(function (x) { return !x.info && !x.bad; }).length;
    if (!pend && ideal.notify) {
      ideal.notify = false;
      computeIdeal();
      ideal.sig = libVer + '|' + lib.length;
      if (ideal.order.length >= 3) { sugTab = 'ideal'; toast('Playlist idéale prête (' + ideal.order.length + ' morceaux) : voir l\'onglet « Playlist idéale ».'); }
      sugSig = '';
    } else if (!pend && ideal.sig !== libVer + '|' + lib.length && sugTab === 'ideal') {
      computeIdeal();
      ideal.sig = libVer + '|' + lib.length;
      sugSig = '';
    }
    var sig = [sugTab, ref ? ref.id + ':' + ref.item.id + ':' + (ref.bpm * ref.rate).toFixed(1) : '-', libVer, lib.length, pend, am.on, am.follow, A.playing, B.playing, A.played, B.played, A.item && A.item.id, B.item && B.item.id].join('|');
    if (sig !== sugSig) { sugSig = sig; renderSug(); }
    var rem = document.getElementById('sug-rem');
    if (rem && ref) rem.textContent = fmt(Math.max(0, (ref.len - curPos(ref)) / ref.rate));
  }
  sugEl.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-stab]');
    if (tab) {
      sugTab = tab.dataset.stab;
      if (sugTab === 'ideal' && ideal.sig !== libVer + '|' + lib.length && !lib.some(function (x) { return !x.info && !x.bad; })) { computeIdeal(); ideal.sig = libVer + '|' + lib.length; }
      sugSig = '';
      renderSug();
      return;
    }
    var ip = e.target.closest('[data-ip]');
    if (ip) { if (ip.dataset.ip === 'apply') { applyIdeal(); toast('Ordre de la playlist idéale appliqué à la bibliothèque.'); } else launchIdeal(); sugSig = ''; return; }
    var go = e.target.closest('[data-sug]');
    if (!go || go.disabled) return;
    var it = lib.filter(function (x) { return String(x.id) === go.dataset.sug; })[0], id = go.dataset.deck;
    if (!it) return;
    if (state.decks[id].playing) { toast('Le deck ' + id.toUpperCase() + ' joue : mettez-le en pause avant de charger.'); return; }
    loadToDeck(id, it);
  });
  renderSug();

  /* ---------- Contrôleurs MIDI (Web MIDI) : assignation par apprentissage ---------- */
  var MIDI_MAP = 'voltdj-midi-map', MIDI_AUTO = 'voltdj-midi-auto';
  var midi = { access: null, names: [], learn: null, bind: {}, rev: {}, err: '', busy: false, pend: {}, jog: {} };
  var midiOpen = false;
  var MT = {};
  var MLIST = [];
  function mt(id, group, label, kind) { var t = { id: id, group: group, label: label, kind: kind }; MT[id] = t; MLIST.push(t); }
  ['a', 'b'].forEach(function (k) {
    var G = 'DECK ' + k.toUpperCase(), i;
    mt('play-' + k, G, 'Lecture / pause', 'btn');
    mt('cue-' + k, G, 'CUE', 'btn');
    mt('sync-' + k, G, 'SYNC', 'btn');
    mt('pitch-' + k, G, 'Pitch', 'abs');
    mt('jog-' + k, G, 'Molette (relative)', 'jog');
    mt('vol-' + k, G, 'Volume du canal', 'abs');
    mt('eqhi-' + k, G, 'EQ aigus', 'abs');
    mt('eqmid-' + k, G, 'EQ médiums', 'abs');
    mt('eqlo-' + k, G, 'EQ basses', 'abs');
    for (i = 0; i < 8; i++) mt('hc' + i + '-' + k, G, 'Hot cue ' + (i + 1), 'btn');
  });
  mt('xf', 'MIXER', 'Crossfader', 'abs');
  mt('master', 'MIXER', 'Master', 'btn');
  mt('automix', 'MIXER', 'Automix', 'btn');

  function rebuildRev() {
    midi.rev = {};
    Object.keys(midi.bind).forEach(function (id) { midi.rev[midi.bind[id].key] = id; });
  }
  function saveBind() { try { localStorage.setItem(MIDI_MAP, JSON.stringify(midi.bind)); } catch (e) { /* stockage indisponible */ } }
  try {
    var saved = JSON.parse(localStorage.getItem(MIDI_MAP) || '{}');
    Object.keys(saved).forEach(function (id) { if (MT[id] && saved[id] && typeof saved[id].key === 'string') midi.bind[id] = { key: saved[id].key, inv: !!saved[id].inv }; });
  } catch (e) { /* rien de sauvegardé */ }
  rebuildRev();

  function keyText(key) {
    var p = key.split(':'), ch = Number(p[1]) + 1;
    if (p[0] === '144') return 'Note ' + p[2] + ' · c' + ch;
    if (p[0] === '176') return 'CC ' + p[2] + ' · c' + ch;
    return 'Pitch bend · c' + ch;
  }
  var mlistEl = document.getElementById('midi-list');
  (function buildMidiList() {
    var html = '', g = '';
    MLIST.forEach(function (t) {
      if (t.group !== g) { g = t.group; html += '<div class="mgrp">' + g + '</div>'; }
      html += '<div class="mrow" data-mid="' + t.id + '"><span class="ml">' + t.label + '</span><span class="mb" data-mb>—</span>' +
        (t.kind === 'abs' ? '<button type="button" data-minv aria-pressed="false" title="Inverser le sens">⇅</button>' : '') +
        '<button type="button" data-mlearn aria-pressed="false">Assigner</button>' +
        '<button type="button" data-mclear aria-label="Retirer l\'assignation">×</button></div>';
    });
    mlistEl.innerHTML = html;
  })();
  function renderMidiList() {
    mlistEl.querySelectorAll('.mrow').forEach(function (row) {
      var id = row.dataset.mid, b = midi.bind[id], mb = row.querySelector('[data-mb]'), lb = row.querySelector('[data-mlearn]');
      var learning = midi.learn === id;
      mb.textContent = learning ? 'Bougez un contrôle…' : (b ? keyText(b.key) : '—');
      mb.classList.toggle('set', !!b && !learning);
      lb.setAttribute('aria-pressed', String(learning));
      lb.textContent = learning ? 'Annuler' : (b ? 'Changer' : 'Assigner');
      var inv = row.querySelector('[data-minv]');
      if (inv) inv.setAttribute('aria-pressed', String(!!(b && b.inv)));
    });
  }
  function renderMidi() {
    var st;
    if (!navigator.requestMIDIAccess) st = 'Ce navigateur ne gère pas le MIDI. Utilisez Chrome ou Edge sur ordinateur.';
    else if (midi.err) st = midi.err;
    else if (!midi.access) st = midi.busy ? 'Connexion en cours… acceptez la demande d\'accès MIDI du navigateur.' : 'Accès MIDI non activé.';
    else if (midi.names.length) st = 'Connecté : ' + midi.names.join(', ') + '.';
    else st = 'Accès MIDI actif, aucun contrôleur détecté. Branchez-le en USB : il apparaît tout seul.';
    document.getElementById('midi-status').textContent = st;
    document.getElementById('midi-dot').hidden = !midi.names.length;
    btnMidi.title = midi.names.length ? 'Connecté : ' + midi.names.join(', ') : 'Brancher un contrôleur DJ (MIDI)';
    renderMidiList();
  }
  function attachInputs() {
    midi.names = [];
    if (!midi.access) return;
    midi.access.inputs.forEach(function (inp) {
      if (inp.state && inp.state !== 'connected') return;
      inp.onmidimessage = onMidi;
      midi.names.push(inp.name || 'Contrôleur');
    });
  }
  async function connectMidi() {
    if (midi.access || midi.busy) return;
    if (!navigator.requestMIDIAccess) { renderMidi(); return; }
    midi.busy = true;
    renderMidi();
    try {
      midi.access = await navigator.requestMIDIAccess({ sysex: false });
      midi.err = '';
      midi.access.onstatechange = function () { attachInputs(); renderMidi(); };
      attachInputs();
      try { localStorage.setItem(MIDI_AUTO, '1'); } catch (e) { /* ignoré */ }
    } catch (err) {
      midi.err = 'Accès MIDI refusé ou bloqué (' + ((err && err.name) || 'erreur') + '). Autorisez-le dans le navigateur ; sinon la fenêtre qui héberge cette page l\'interdit.';
    }
    midi.busy = false;
    renderMidi();
  }
  function stopLearn() { midi.learn = null; renderMidiList(); }

  function monText(t) { document.getElementById('midi-mon').textContent = 'Dernier message : ' + t; }
  function onMidi(e) {
    var d = e.data;
    if (!d || d.length < 2 || d[0] >= 0xF0) return;
    var type = d[0] & 0xF0, ch = d[0] & 0x0F, d1 = d[1], d2 = d.length > 2 ? d[2] : 0, key, val;
    if (type === 0x90 && d2 === 0) type = 0x80;
    if (type === 0x80) { monText('Note ' + d1 + ' relâchée · c' + (ch + 1)); return; }
    if (type === 0x90) { key = '144:' + ch + ':' + d1; val = d2 / 127; }
    else if (type === 0xB0) { key = '176:' + ch + ':' + d1; val = d2 / 127; }
    else if (type === 0xE0) { key = '224:' + ch + ':0'; val = ((d2 << 7) | d1) / 16383; }
    else return;
    monText(keyText(key) + ' · valeur ' + (type === 0xE0 ? Math.round(val * 16383) : d2));
    if (midi.learn) {
      var t = MT[midi.learn], okKind = t.kind === 'btn' ? (type === 0x90 || type === 0xB0) : t.kind === 'abs' ? (type === 0xB0 || type === 0xE0) : type === 0xB0;
      if (!okKind) return;
      var id = midi.learn, prevInv = midi.bind[id] ? midi.bind[id].inv : false;
      if (midi.rev[key] && midi.rev[key] !== id) delete midi.bind[midi.rev[key]];
      midi.bind[id] = { key: key, inv: prevInv };
      rebuildRev(); saveBind();
      midi.learn = null;
      renderMidiList();
      return;
    }
    var tid = midi.rev[key];
    if (!tid) return;
    var tg = MT[tid], b = midi.bind[tid];
    if (tg.kind === 'btn') { if ((type === 0x90 && d2 > 0) || (type === 0xB0 && d2 >= 64)) mBtn(tid); }
    else if (tg.kind === 'abs') midi.pend[tid] = b.inv ? 1 - val : val;
    else midi.jog[tid] = (midi.jog[tid] || 0) + (d2 < 64 ? d2 : d2 - 128);
  }
  var EQI = { eqhi: 0, eqmid: 1, eqlo: 2 };
  function mAbs(id, v) {
    var p = id.split('-'), n = p[0], k = p[1], el;
    if (id === 'xf') { cancelMix(); setFader(v); return; }
    if (n === 'pitch') el = document.querySelector('#deck-' + k + ' [data-slider="pitch"]');
    else if (n === 'vol') el = document.querySelector('.vs.fader[data-ch="' + k + '"]');
    else if (EQI[n] !== undefined) el = document.querySelector('.vs.eq-s[data-ch="' + k + '"][data-i="' + EQI[n] + '"]');
    if (!el) return;
    if (n === 'pitch') applySlider(el, v); else applyVs(el, v);
  }
  function mBtn(id) {
    var p = id.split('-'), n = p[0], k = p[1], el = null;
    if (id === 'master') el = document.getElementById('master');
    else if (id === 'automix') el = document.getElementById('btn-automix');
    else if (n === 'play' || n === 'cue' || n === 'sync') el = document.querySelector('#deck-' + k + ' [data-act="' + n + '"]');
    else if (n.indexOf('hc') === 0) el = document.querySelector('#deck-' + k + ' [data-pad="' + n.slice(2) + '"]');
    if (el) el.click();
  }
  function endNudge(d) {
    if (!d.nb) return;
    var nb = d.nb;
    d.nb = null;
    if (!ctx) return;
    var now = ctx.currentTime;
    if (d.src) d.src.playbackRate.setValueAtTime(d.rate, now);
    d.offset += d.rate * (nb.b - 1) * (now - nb.t);
  }
  function nudge(d, delta) {
    if (!d.buf || !delta) return;
    if (!d.playing) {
      d.offset = clamp(d.offset + delta * 0.02, 0, Math.max(0, d.len - 0.02));
      d.pos = d.offset / d.len;
      paintWave(d.id);
      return;
    }
    if (!d.src || !ctx) return;
    endNudge(d);
    var b = 1 + clamp(delta * 0.03, -0.25, 0.25), now = ctx.currentTime;
    d.nb = { b: b, t: now };
    d.src.playbackRate.setValueAtTime(d.rate * b, now);
    clearTimeout(d.nt);
    d.nt = setTimeout(function () { endNudge(d); }, 90);
  }
  function flushMidi() {
    var k;
    for (k in midi.pend) { var v = midi.pend[k]; delete midi.pend[k]; mAbs(k, clamp(v, 0, 1)); }
    for (k in midi.jog) { var dl = midi.jog[k]; delete midi.jog[k]; nudge(state.decks[k.split('-')[1]], dl); }
  }

  var midiPanel = document.getElementById('midi');
  var btnMidi = document.getElementById('btn-midi');
  function closeMidi(restoreFocus) {
    midiPanel.hidden = true;
    midiOpen = false;
    midi.learn = null;
    renderMidiList();
    btnMidi.setAttribute('aria-expanded', 'false');
    if (restoreFocus) btnMidi.focus();
  }
  btnMidi.addEventListener('click', function () {
    if (midiOpen) { closeMidi(true); return; }
    if (openSheet) closeSheet(false);
    midiOpen = true;
    midiPanel.hidden = false;
    btnMidi.setAttribute('aria-expanded', 'true');
    renderMidi();
    connectMidi();
    document.getElementById('midi-close').focus();
  });
  document.getElementById('midi-close').addEventListener('click', function () { closeMidi(true); });
  document.getElementById('midi-reset').addEventListener('click', function () {
    midi.bind = {}; midi.learn = null;
    rebuildRev(); saveBind(); renderMidiList();
  });
  mlistEl.addEventListener('click', function (e) {
    var row = e.target.closest('.mrow');
    var btn = e.target.closest('button');
    if (!row || !btn) return;
    var id = row.dataset.mid;
    if (btn.hasAttribute('data-mlearn')) {
      midi.learn = midi.learn === id ? null : id;
      if (midi.learn) connectMidi();
      renderMidiList();
    } else if (btn.hasAttribute('data-mclear')) {
      delete midi.bind[id];
      if (midi.learn === id) midi.learn = null;
      rebuildRev(); saveBind(); renderMidiList();
    } else if (btn.hasAttribute('data-minv') && midi.bind[id]) {
      midi.bind[id].inv = !midi.bind[id].inv;
      saveBind(); renderMidiList();
    }
  });
  renderMidi();
  try { if (localStorage.getItem(MIDI_AUTO) === '1') connectMidi(); } catch (e) { /* ignoré */ }


  /* Séparateur platines / bibliothèque */
  (function () {
    var KEY = 'voltdj.libh', app = document.querySelector('.app'), split = document.getElementById('split'), stage = document.querySelector('.stage'), lib = document.getElementById('library');
    if (!app || !split) return;
    var MIN_LIB = 110, MIN_STAGE = 170, saved = null, last = null;
    function maxLib() { return Math.max(MIN_LIB, app.clientHeight - 52 - 10 - 14 - 12 - MIN_STAGE); }
    function setH(h, keep) {
      h = Math.round(Math.min(maxLib(), Math.max(MIN_LIB, h)));
      app.style.setProperty('--lib-h', h + 'px');
      split.setAttribute('aria-valuenow', String(h));
      if (!keep) { try { localStorage.setItem(KEY, String(h)); } catch (e) { /* ignoré */ } }
      return h;
    }
    function classes() {
      var sh = stage.clientHeight;
      app.classList.toggle('sm', sh < 480);
      app.classList.toggle('xs', sh < 330);
    }
    try { saved = parseFloat(localStorage.getItem(KEY)); } catch (e) { saved = null; }
    if (saved > 0) setH(saved, true);
    var drag = null;
    split.addEventListener('pointerdown', function (e) {
      drag = { y: e.clientY, h: lib.getBoundingClientRect().height };
      split.classList.add('drag'); document.body.classList.add('resizing');
      try { split.setPointerCapture(e.pointerId); } catch (x) { /* ignoré */ }
      e.preventDefault();
    });
    split.addEventListener('pointermove', function (e) { if (drag) { setH(drag.h - (e.clientY - drag.y)); classes(); } });
    function end() { if (!drag) return; drag = null; split.classList.remove('drag'); document.body.classList.remove('resizing'); classes(); }
    split.addEventListener('pointerup', end); split.addEventListener('pointercancel', end);
    split.addEventListener('dblclick', function () {
      var cur = lib.getBoundingClientRect().height;
      if (cur < maxLib() - 4) { last = cur; setH(maxLib()); }
      else { try { localStorage.removeItem(KEY); } catch (e) { /* ignoré */ } app.style.removeProperty('--lib-h'); split.removeAttribute('aria-valuenow'); }
      classes();
    });
    split.addEventListener('keydown', function (e) {
      var cur = lib.getBoundingClientRect().height, d = e.key === 'ArrowUp' ? 24 : e.key === 'ArrowDown' ? -24 : 0;
      if (e.key === 'Home') { setH(maxLib()); classes(); e.preventDefault(); }
      else if (e.key === 'End') { try { localStorage.removeItem(KEY); } catch (x) { /* ignoré */ } app.style.removeProperty('--lib-h'); classes(); e.preventDefault(); }
      else if (d) { setH(cur + d); classes(); e.preventDefault(); }
    });
    window.addEventListener('resize', function () { var cur = lib.getBoundingClientRect().height; if (cur > maxLib()) setH(cur, true); classes(); });
    if (window.ResizeObserver) new ResizeObserver(classes).observe(stage);
    classes();
  })();

  window.__voltdj = { state: state, am: am, beatPhase: beatPhase, midi: midi, readTags: readTags, rankFor: rankFor, refDeck: refDeck, ideal: ideal, lib: function () { return lib; } };
})();
</script>

<script>
(function(){var b=document.getElementById("btn-fs"),l=document.getElementById("fs-label"),d=document,el=d.documentElement;
if(!b||!(d.fullscreenEnabled||d.webkitFullscreenEnabled))return;b.hidden=false;
function on(){return !!(d.fullscreenElement||d.webkitFullscreenElement);}
function sync(){var f=on();b.setAttribute("aria-pressed",f?"true":"false");l.textContent=f?"Quitter le plein écran":"Plein écran";}
b.addEventListener("click",function(){if(on()){(d.exitFullscreen||d.webkitExitFullscreen).call(d);}else{var r=el.requestFullscreen||el.webkitRequestFullscreen;if(r)r.call(el);}});
d.addEventListener("fullscreenchange",sync);d.addEventListener("webkitfullscreenchange",sync);sync();})();
</script>
<script>
if("serviceWorker" in navigator){window.addEventListener("load",function(){navigator.serviceWorker.register("sw.js").catch(function(){});});}
</script>
</body>
</html>
VOLTDJ_APP_HTML;
