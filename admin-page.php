<?php
// Centre de Commandement : ce fichier ne s'affiche jamais seul. Il n'est servi que par admin-acces.php, après le mot de passe.
if (!defined('LYMNA_ADMIN_OK')) { http_response_code(404); exit; }
return <<<'LYMNA_ADMIN_HTML'
<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Centre de Commandement — Lymna.fr</title>
  <meta name="theme-color" content="#050810" />
  <meta name="description" content="Centre de pilotage unifié Lymna.fr — Veille IA FR, Audits & Refontes auto, Agenda Google Meet & Fathom, Clients, Comptabilité URSSAF & Documents" />
  <link id="dynamic-manifest" rel="manifest" href="/admin.webmanifest?v=3" />
  <link rel="icon" href="/favicon.ico?v=2" sizes="any" />
  <link rel="icon" type="image/png" href="/assets/favicon-48.png?v=2" />
  <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=2" />

  <!-- Polices Inter, Space Grotesk & JetBrains Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
            display: ['Space Grotesk', 'sans-serif'],
            mono: ['JetBrains Mono', 'monospace']
          }
        }
      }
    };
  </script>

  <!-- Chart.js, jsPDF & Firebase Compat -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
  <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-firestore-compat.js"></script>
  <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js"></script>

  <style>
    :root {
      --bg-main: #f1f5f9;
      --bg-sidebar: #ffffff;
      --bg-card: #ffffff;
      --bg-subcard: #f8fafc;
      --border-color: rgba(15, 23, 42, 0.11);
      --text-primary: #0f172a;
      --text-secondary: #475569;
      --accent: #0284c7;
      --accent-soft: rgba(2, 132, 199, 0.10);
      --input-bg: #ffffff;
    }

    html.dark {
      --bg-main: #040812;
      --bg-sidebar: #070d1c;
      --bg-card: #0b1326;
      --bg-subcard: #060b18;
      --border-color: rgba(56, 189, 248, 0.16);
      --text-primary: #f1f5f9;
      --text-secondary: #94a3b8;
      --accent: #00f2fe;
      --accent-soft: rgba(0, 242, 254, 0.12);
      --input-bg: #050a16;
    }

    body {
      background-color: var(--bg-main);
      color: var(--text-primary);
      font-family: 'Inter', sans-serif;
      transition: background-color 0.2s ease, color 0.2s ease;
    }

    html.dark body {
      background-image:
        radial-gradient(circle at 12% 10%, rgba(0, 242, 254, 0.07), transparent 36%),
        radial-gradient(circle at 88% 85%, rgba(16, 185, 129, 0.06), transparent 40%);
    }

    .lym-sidebar {
      background-color: var(--bg-sidebar);
      border-right: 1px solid var(--border-color);
    }

    .lym-topbar {
      background-color: var(--bg-sidebar);
      border-bottom: 1px solid var(--border-color);
    }

    .lym-card {
      background-color: var(--bg-card);
      border: 1px solid var(--border-color);
      box-shadow: 0 4px 20px -6px rgba(2, 6, 23, 0.08);
    }

    html.dark .lym-card {
      box-shadow: 0 12px 32px -12px rgba(0, 0, 0, 0.55);
    }

    .lym-sub {
      background-color: var(--bg-subcard);
      border: 1px solid var(--border-color);
    }

    .lym-input {
      background-color: var(--input-bg);
      color: var(--text-primary);
      border: 1px solid var(--border-color);
    }

    .lym-input:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 2px var(--accent-soft);
    }

    .text-muted { color: var(--text-secondary); }
    .text-accent { color: var(--accent); }

    .nav-btn.active {
      background-color: var(--accent-soft);
      border: 1px solid var(--accent);
      color: var(--text-primary);
      font-weight: 700;
    }

    .nav-btn:not(.active) {
      color: var(--text-secondary);
      border: 1px solid transparent;
    }

    .nav-btn:not(.active):hover {
      background-color: var(--bg-subcard);
      color: var(--text-primary);
    }

    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.35); border-radius: 999px; }
  </style>
</head>
<body class="min-h-screen flex flex-col lg:flex-row pb-20 lg:pb-0">

  <!-- NOTIFICATION TOAST -->
  <div id="toast-box" class="fixed top-4 right-4 z-50 hidden max-w-sm px-4 py-3 rounded-2xl lym-card border-cyan-400 text-xs font-semibold shadow-2xl"></div>

  <!-- ========================================================= -->
  <!-- SIDEBAR NAVIGATION (DESKTOP)                              -->
  <!-- ========================================================= -->
  <aside class="hidden lg:flex lg:w-72 lg:flex-col lg:fixed lg:inset-y-0 lym-sidebar p-4 justify-between z-30 overflow-y-auto">
    <div class="space-y-4">
      <!-- Identité Lymna.fr -->
      <div class="flex items-center justify-between p-2.5 rounded-2xl lym-sub">
        <div class="flex items-center gap-2.5 min-w-0">
          <div id="sidebar-lym-avatar" class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-400 to-emerald-400 flex items-center justify-center text-slate-950 font-extrabold text-xs overflow-hidden shrink-0">
            LYM
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="font-display font-bold text-sm tracking-tight">LYMNA<span class="text-accent">.FR</span></span>
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            </div>
            <p class="text-[11px] text-muted truncate">Centre de Commandement</p>
          </div>
        </div>
        <button onclick="toggleTheme()" id="theme-toggle-btn" class="p-2 rounded-xl lym-card hover:scale-105 transition text-sm" title="Basculer Mode Clair / Sombre">
          ☀️
        </button>
      </div>

      <!-- Focus Chrono -->
      <div class="p-3 rounded-2xl lym-sub space-y-2">
        <div class="flex items-center justify-between text-[11px]">
          <span class="text-muted font-semibold">⏱️ FOCUS CHRONO</span>
          <span id="chrono-display" class="font-mono font-bold text-accent">00:00:00</span>
        </div>
        <div class="flex gap-1.5">
          <button id="chrono-toggle-btn" onclick="toggleChrono()" class="flex-1 py-1.5 rounded-lg bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-600 dark:text-cyan-200 text-[11px] font-bold transition">▶ Démarrer</button>
          <button onclick="saveChronoSession()" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-600 dark:text-emerald-300 text-[11px] font-bold transition" title="Enregistrer le temps">💾</button>
          <button onclick="resetChrono()" class="px-2.5 py-1.5 rounded-lg lym-card text-muted text-[11px]" title="Remettre à zéro">↺</button>
        </div>
      </div>

      <!-- Menu Structuré -->
      <nav class="space-y-1">
        <div class="px-3 pt-1 pb-0.5 text-[10px] font-display uppercase tracking-wider text-muted font-bold">Pilotage & Commercial</div>
        <button data-tab="dashboard" onclick="switchTab('dashboard')" class="nav-btn active w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>📊</span> Aperçu & KPIs</span>
          <span id="nav-badge-mrr" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">0€</span>
        </button>
        <button data-tab="agenda" onclick="switchTab('agenda')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>📅</span> Agenda Meet & Fathom</span>
          <span id="nav-badge-rdv" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-600 dark:text-cyan-300">0</span>
        </button>
        <button data-tab="prospects" onclick="switchTab('prospects')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>🎯</span> Prospects & Audits</span>
          <span id="nav-badge-prospects" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-300">0</span>
        </button>
        <button data-tab="clients" onclick="switchTab('clients')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>💎</span> Clients & Abos</span>
          <span id="nav-badge-clients" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">0</span>
        </button>

        <button data-tab="frequentation" onclick="switchTab('frequentation')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>📈</span> Fréquentation du site</span>
          <span id="nav-badge-visites" title="Visiteurs aujourd’hui" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-600 dark:text-cyan-300">–</span>
        </button>
        <button data-tab="mails" onclick="switchTab('mails')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>📬</span> Boîte mail</span>
          <span id="nav-badge-mails" title="E-mails non lus" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-500/15 text-muted">–</span>
        </button>

        <div class="px-3 pt-2.5 pb-0.5 text-[10px] font-display uppercase tracking-wider text-muted font-bold">Contenu, IA & Ventes</div>
        <button data-tab="veille-ia" onclick="switchTab('veille-ia')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>🇫🇷</span> Veille IA France (10)</span>
          <span id="nav-badge-veille" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-600 dark:text-cyan-300">10</span>
        </button>
        <button data-tab="semaines" onclick="switchTab('semaines')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>🎨</span> Studio Lym & Réseaux</span>
          <span id="nav-badge-semaines" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-500/15 text-muted">0</span>
        </button>
        <button data-tab="store-sales" onclick="switchTab('store-sales')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>🛍️</span> Ventes & Répartition</span>
          <span id="nav-badge-store" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-600 dark:text-purple-300">0</span>
        </button>

        <div class="px-3 pt-2.5 pb-0.5 text-[10px] font-display uppercase tracking-wider text-muted font-bold">Gestion & Administration</div>
        <button data-tab="compta" onclick="switchTab('compta')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>💶</span> Comptabilité & URSSAF</span>
          <span class="text-[10px] font-mono text-amber-500">22.9%</span>
        </button>
        <button data-tab="documents" onclick="switchTab('documents')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>📄</span> Documents & Entreprise</span>
          <span id="nav-badge-docs" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-500/15 text-muted">0</span>
        </button>
        <button data-tab="taches" onclick="switchTab('taches')" class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition">
          <span class="flex items-center gap-2.5"><span>✅</span> Tâches & Site Web</span>
          <span id="nav-badge-taches" class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-500/15 text-muted">0</span>
        </button>
      </nav>
    </div>

    <!-- Sauvegarde serveur & rapide -->
    <div class="pt-3 border-t border-slate-500/20 flex items-center justify-between gap-2">
      <span id="sync-badge" class="text-[11px] font-semibold text-muted truncate">☁️ Sauvegarde…</span>
      <button onclick="ouvrirHistorique()" class="shrink-0 text-[11px] text-accent font-semibold hover:underline">Historique</button>
    </div>
    <div class="pt-2 flex gap-2">
      <button onclick="exportBackupJSON()" class="flex-1 py-2 px-2.5 rounded-xl lym-sub hover:border-cyan-400 text-[11px] font-semibold transition">⬇ Sauvegarde</button>
      <label class="flex-1 py-2 px-2.5 rounded-xl lym-sub hover:border-cyan-400 text-[11px] font-semibold text-center cursor-pointer transition">
        ⬆ Restaurer
        <input type="file" accept=".json" onchange="importBackupJSON(event)" class="hidden" />
      </label>
    </div>
    <div class="pt-2 flex gap-2">
      <a href="/admin-acces.php?mot-de-passe" class="flex-1 py-2 px-2.5 rounded-xl lym-sub hover:border-cyan-400 text-[11px] font-semibold text-center transition">🔑 Mot de passe</a>
      <a href="/admin-acces.php?deconnexion" class="flex-1 py-2 px-2.5 rounded-xl lym-sub hover:border-cyan-400 text-[11px] font-semibold text-center transition">⏻ Déconnexion</a>
    </div>
  </aside>

  <!-- ========================================================= -->
  <!-- CONTENU PRINCIPAL                                         -->
  <!-- ========================================================= -->
  <main class="flex-1 lg:pl-72 min-w-0">
    <!-- Topbar -->
    <header class="sticky top-0 z-20 lym-topbar backdrop-blur-xl px-4 sm:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 id="header-title" class="font-display text-lg sm:text-xl font-bold">Aperçu & KPIs</h1>
        <p id="header-subtitle" class="text-xs text-muted">Centre de commandement unifié pour lymna.fr</p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <button onclick="toggleTheme()" class="lg:hidden px-3 py-1.5 rounded-xl lym-sub text-xs font-semibold" id="theme-toggle-mobile">☀️ Clair / Sombre</button>
        <button id="live-sale-notif-pill" onclick="acknowledgeLiveSaleNotif()" class="hidden px-3 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/60 text-amber-600 dark:text-amber-200 text-xs font-bold flex items-center gap-1.5 animate-pulse">
          <span>🔔</span>
          <span id="live-sale-notif-text">Nouvelle vente Store !</span>
        </button>
        <button id="retract-pill" type="button" onclick="switchTab('store-sales')" class="hidden px-3 py-1.5 rounded-full bg-rose-500/15 border border-rose-400/60 text-rose-600 dark:text-rose-300 text-xs font-bold items-center gap-1.5"><span>↩️</span><span id="retract-pill-text"></span></button>
        <button id="mail-pill" type="button" onclick="switchTab('mails')" title="Boîte contact@lymna.fr" class="hidden px-3 py-1.5 rounded-full text-xs font-semibold items-center gap-1.5 border transition"><span>✉️</span><span id="mail-pill-text">Boîte mail</span></button>
        <span id="site-availability-pill" class="px-3 py-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-600 dark:text-emerald-300 text-xs font-semibold">● 2 places disponibles ce mois-ci</span>
        <a href="https://lymna.fr" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl lym-sub text-xs text-accent font-semibold hover:underline">lymna.fr ↗</a>
      </div>
    </header>

    <div class="p-4 sm:p-8 max-w-7xl mx-auto space-y-6">

      <!-- BANDEAU D'ALERTES INTELLIGENTES & RAPPELS H-1 -->
      <div id="global-alerts-container"></div>

      <!-- ========================================================= -->
      <!-- 1. APERÇU & KPIS                                          -->
      <!-- ========================================================= -->
      <section id="tab-dashboard" class="tab-section space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          <div class="lym-card rounded-2xl p-5">
            <div class="flex items-center justify-between text-xs text-muted mb-1">
              <span>Chiffre d'Affaires Encaissé</span>
              <span class="px-2 py-0.5 rounded-full bg-cyan-500/15 text-cyan-600 dark:text-cyan-300 font-mono">Global</span>
            </div>
            <div id="kpi-ca" class="font-display text-2xl sm:text-3xl font-bold font-mono">0 €</div>
            <p id="kpi-ca-sub" class="text-xs text-muted mt-1.5">Factures payées + MRR + Store</p>
          </div>

          <div class="lym-card rounded-2xl p-5">
            <div class="flex items-center justify-between text-xs text-muted mb-1">
              <span>Revenus Récurrents (MRR)</span>
              <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 font-mono">Abos</span>
            </div>
            <div id="kpi-mrr" class="font-display text-2xl sm:text-3xl font-bold font-mono text-emerald-500">0 €/mois</div>
            <p id="kpi-mrr-sub" class="text-xs text-muted mt-1.5">ARR projeté : 0 €/an</p>
          </div>

          <div class="lym-card rounded-2xl p-5">
            <div class="flex items-center justify-between text-xs text-muted mb-1">
              <span>Bénéfice Net Réel</span>
              <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-600 dark:text-sky-300 font-mono">-URSSAF</span>
            </div>
            <div id="kpi-net" class="font-display text-2xl sm:text-3xl font-bold font-mono text-sky-500">0 €</div>
            <p id="kpi-net-sub" class="text-xs text-muted mt-1.5">Après cotisations 22,9 % & charges</p>
          </div>

          <div class="lym-card rounded-2xl p-5">
            <div class="flex items-center justify-between text-xs text-muted mb-1">
              <span>Prochains RDV Meet</span>
              <span class="px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300 font-mono">Agenda</span>
            </div>
            <div id="kpi-rdv-count" class="font-display text-2xl sm:text-3xl font-bold font-mono text-purple-500">0</div>
            <p id="kpi-rdv-sub" class="text-xs text-muted mt-1.5">Aucun rendez-vous programmé</p>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
          <div class="xl:col-span-7 lym-card rounded-2xl p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="font-display text-base font-bold">Répartition Financière Consolidée</h2>
                <p class="text-xs text-muted">Prestations Web, Abonnements MRR, Store, URSSAF & Bénéfice Net</p>
              </div>
              <span id="kpi-annual-projection" class="text-xs font-mono px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-accent">Rythme : 0 €/an</span>
            </div>
            <div class="relative h-64 w-full">
              <canvas id="mrrChart"></canvas>
            </div>
          </div>

          <div class="xl:col-span-5 lym-card rounded-2xl p-6 space-y-3 flex flex-col justify-between">
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <h3 class="font-display text-base font-bold">📅 Prochains RDV Google Meet & Fathom</h3>
                <button onclick="switchTab('agenda')" class="text-xs text-accent font-semibold hover:underline">Voir l'agenda →</button>
              </div>
              <div id="dashboard-upcoming-rdv" class="space-y-2"></div>
            </div>
            <div class="pt-3 border-t border-slate-500/20 flex flex-wrap gap-2">
              <button onclick="openProspectModal('preparation')" class="flex-1 py-2.5 px-3 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs">
                ⚡ Audit & Refonte Auto
              </button>
              <button onclick="switchTab('store-sales')" class="py-2.5 px-3 rounded-xl lym-sub font-semibold text-xs hover:border-cyan-400">
                🛍️ Ventes & Répartition
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 2. AGENDA GOOGLE MEET, INVITATIONS CLIENT & FATHOM AI     -->
      <!-- ========================================================= -->
      <section id="tab-agenda" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-cyan-500/15 border border-cyan-400/40 flex items-center justify-center text-xl">🎥</div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h2 class="font-display text-base font-bold">Agenda Google Meet, Invitations Client & Fathom AI</h2>
                <span id="agenda-sync-badge" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-500 border border-emerald-500/30">Google Meet + Fathom prêts</span>
              </div>
              <p class="text-xs text-muted">Envoyez le lien Google Meet par e-mail, générez le fichier agenda (.ics) avec rappel automatique 1h avant et archivez les replays Fathom AI.</p>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-sky-500/20 border border-sky-400/40 text-sky-400 font-bold text-xs hover:opacity-90">
              🎥 Créer un Google Meet
            </a>
            <a href="https://fathom.video/home" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-xl bg-purple-500/20 border border-purple-400/40 text-purple-400 font-bold text-xs hover:opacity-90">
              🎙️ Ouvrir Fathom AI
            </a>
            <button onclick="openModal('modal-rdv')" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
              + Ajouter un RDV
            </button>
            <button onclick="forceSyncRdvFromFirebase()" id="btn-sync-rdv" class="px-3 py-2 rounded-xl lym-sub text-xs font-semibold hover:border-cyan-400">
              🔄 Sync site
            </button>
          </div>
        </div>

        <div class="lym-card rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
          <div class="flex flex-wrap items-center gap-3">
            <span class="px-2.5 py-1 rounded-lg bg-sky-500/15 text-sky-400 font-bold">Rappel H-1 & Agenda Client :</span>
            <span class="text-muted">Chaque rendez-vous propose un bouton <strong>✉️ Mail + Lien Meet</strong>, un bouton <strong>🔔 Rappel H-1</strong> (1h avant la visio) et l'export <strong>📅 Google Agenda / .ics</strong>.</span>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <input id="default-meet-room-input" type="url" placeholder="Lien Google Meet permanent (ex: https://meet.google.com/abc-defg-hij)" class="lym-input rounded-xl px-3 py-1.5 text-xs font-mono w-64" />
            <button onclick="saveDefaultMeetRoom()" class="px-3 py-1.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs">Enregistrer lien</button>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-2 text-xs">
            <button onclick="setAgendaFilter('upcoming')" data-af="upcoming" class="agenda-filter-btn px-3.5 py-1.5 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-semibold">À venir</button>
            <button onclick="setAgendaFilter('visio')" data-af="visio" class="agenda-filter-btn px-3.5 py-1.5 rounded-xl lym-card text-muted">🎥 Visios Google Meet</button>
            <button onclick="setAgendaFilter('recorded')" data-af="recorded" class="agenda-filter-btn px-3.5 py-1.5 rounded-xl lym-card text-muted">🎙️ Enregistrés (Fathom)</button>
            <button onclick="setAgendaFilter('all')" data-af="all" class="agenda-filter-btn px-3.5 py-1.5 rounded-xl lym-card text-muted">Tous les RDV</button>
          </div>
        </div>

        <div id="agenda-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
      </section>

      <!-- ========================================================= -->
      <!-- 3. PROSPECTS, AUDIT COMPARATIF PDF & REFONTE AUTO         -->
      <!-- ========================================================= -->
      <section id="tab-prospects" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 class="font-display text-base font-bold">🎯 Prospects, Audits Comparatifs & Refonte Automatique</h2>
            <p class="text-xs text-muted">Créez un prospect en mode rapide ou lancez une préparation complète (Comparatif PDF + Maquette HTML moderne + E-mail prêt à envoyer).</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button onclick="openProspectModal('rapide')" class="px-4 py-2 rounded-xl lym-sub hover:border-cyan-400 font-semibold text-xs">
              + Nouveau Prospect (Rapide)
            </button>
            <button onclick="openProspectModal('preparation')" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
              ⚡ Nouveau Prospect + Audit & Refonte Auto
            </button>
          </div>
        </div>

        <div id="prospects-grid" class="grid grid-cols-1 md:grid-cols-2 gap-5"></div>
      </section>

      <!-- ========================================================= -->
      <!-- 4. CLIENTS & ABONNEMENTS                                  -->
      <!-- ========================================================= -->
      <section id="tab-clients" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 class="font-display text-base font-bold">💎 Clients & Abonnements Maintenance</h2>
            <p class="text-xs text-muted">Consultez la fiche complète d'un client, gérez son renouvellement automatique ou retirez un client de la liste à tout moment.</p>
          </div>
          <button onclick="openModal('modal-client')" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs">
            + Nouveau Client
          </button>
        </div>

        <div class="lym-card rounded-2xl p-4 flex flex-wrap items-center gap-3">
          <div class="flex-1 min-w-[220px] relative">
            <span class="absolute left-3 top-2.5 text-xs text-muted">🔍</span>
            <input id="client-search-input" type="text" oninput="renderClients()" placeholder="Rechercher un client par nom, domaine, ville, e-mail ou téléphone..." class="w-full lym-input rounded-xl pl-8 pr-3 py-2 text-xs" />
          </div>
          <select id="client-filter-pack" onchange="renderClients()" class="lym-input rounded-xl px-3 py-2 text-xs">
            <option value="ALL">Tous les packs</option>
            <option value="Essentiel">Pack Essentiel (29 €/mois)</option>
            <option value="Confort">Pack Confort (69 €/mois)</option>
            <option value="Sérénité">Pack Sérénité (149 €/mois)</option>
            <option value="Aucun">Sans abonnement</option>
          </select>
          <select id="client-filter-status" onchange="renderClients()" class="lym-input rounded-xl px-3 py-2 text-xs">
            <option value="ALL">Tous les statuts</option>
            <option value="actif">Actifs</option>
            <option value="pause">En pause</option>
            <option value="fin">Terminés</option>
          </select>
        </div>

        <div id="clients-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
      </section>

      <!-- ========================================================= -->
      <!-- 5. VEILLE IA 100 % FRANÇAISE (TOP 10)                     -->
      <!-- ========================================================= -->
      <section id="tab-veille-ia" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-cyan-500/15 border border-cyan-400/40 flex items-center justify-center text-xl">🇫🇷</div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h2 class="font-display text-base font-bold">Veille IA France — Sélection Top 10</h2>
                <span id="veille-maj" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-500 border border-emerald-500/30">Vraies actualités</span>
                <span id="veille-pub-count" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-500 border border-purple-400/30">0 publiée(s) sur lymna.fr</span>
              </div>
              <p class="text-xs text-muted">Les 10 actus IA les plus récentes, lues à chaque actualisation : ActuIA, Le Big Data, Journal du Net, Siècle Digital (en priorité), puis TechCrunch, The Verge, OpenAI, Google… Chaque carte renvoie à l’article d’origine.</p>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button onclick="fetchLiveFrenchAINews()" id="btn-refresh-veille" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
              🔄 Actualiser les actus IA
            </button>
            <button onclick="openModal('modal-veille-item')" class="px-3.5 py-2 rounded-xl lym-sub text-xs font-semibold hover:border-cyan-400">
              + Ajouter une Actu FR
            </button>
            <button onclick="exportActualitesJSON()" class="px-3 py-2 rounded-xl bg-purple-500/15 border border-purple-400/40 text-purple-600 dark:text-purple-200 font-semibold text-xs">
              ⬇ Export JSON Site
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-2 text-xs" id="veille-filters">
            <button onclick="setVeilleFilter('ALL')" data-vcat="ALL" class="veille-filter-btn px-3 py-1.5 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-semibold">Toutes (10)</button>
            <button onclick="setVeilleFilter('PUBLISHED')" data-vcat="PUBLISHED" class="veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted">🌐 En ligne sur le site</button>
            <button onclick="setVeilleFilter('Modèles & Souveraineté')" data-vcat="Modèles & Souveraineté" class="veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted">🧠 Modèles & Souveraineté</button>
            <button onclick="setVeilleFilter('PME & Business')" data-vcat="PME & Business" class="veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted">🏢 PME & Business</button>
            <button onclick="setVeilleFilter('Outils & Agents')" data-vcat="Outils & Agents" class="veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted">⚙️ Outils & Agents</button>
            <button onclick="setVeilleFilter('Régulation & Sécurité')" data-vcat="Régulation & Sécurité" class="veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted">🛡️ Régulation & RGPD</button>
          </div>
          <span class="text-[11px] font-mono text-muted">Conservation auto : 7 jours</span>
        </div>

        <div id="veille-ia-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
      </section>

      <!-- ========================================================= -->
      <!-- 6. STUDIO RÉSEAUX                                         -->
      <!-- ========================================================= -->
      <section id="tab-semaines" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="font-display text-base font-bold">🎭 Studio Réseaux Sociaux & Assistant Créatif Lym « The Face »</h2>
              <p class="text-xs text-muted">Configurez votre post avec l'assistant intégré gratuit : génération d'angle percutant, vignette HD, bouton Call-To-Action au choix et hashtags contextuels.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <label class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs cursor-pointer">
                📸 Importer Planche 6 Expressions
                <input type="file" accept="image/*" onchange="handleSpriteSheetUpload(event)" class="hidden" />
              </label>
              <label class="px-3 py-2 rounded-xl lym-sub text-xs font-semibold cursor-pointer">
                🖼 Portrait actif
                <input type="file" accept="image/*" onchange="handleSingleExpressionUpload(event)" class="hidden" />
              </label>
            </div>
          </div>
          <div id="lym-expressions-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3"></div>
        </div>

        <div class="lym-card rounded-2xl p-5 space-y-3 border-cyan-400/30">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 font-mono text-[10px] font-bold">ADD-ON GRATUIT INTÉGRÉ</span>
              <h3 class="font-display text-sm font-bold">✨ Assistant Créatif Lymna (Angles, Vignettes & Textes Complets)</h3>
            </div>
            <span class="text-[11px] text-muted">1 clic pour remplir la vignette + la légende complète</span>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-12 gap-3 text-xs">
            <div class="md:col-span-4">
              <select id="studio-ai-preset" class="w-full lym-input rounded-xl px-3 py-2 font-semibold">
                <option value="site-vitrine">🌐 Offre Site Vitrine Clé en Main (299 €+)</option>
                <option value="refonte-audit">🔍 Avant / Après : Refonte & Audit Gratuit</option>
                <option value="automatisation">⚡ Gain de Temps : Devis & Relances Automatisés</option>
                <option value="seo-local">📍 Visibilité Locale Google (Artisans & Commerces)</option>
                <option value="voltdj">🎧 Découverte VoltDJ — Console DJ PC/Mac (9,90 €)</option>
                <option value="ia-souveraine">🇫🇷 L'IA Pratique & Sécurisée pour les PME</option>
              </select>
            </div>
            <div class="md:col-span-5">
              <input id="studio-ai-context" type="text" placeholder="Précisez un détail (ex: Bergerac, boulangerie, métallerie, promo...)" class="w-full lym-input rounded-xl px-3 py-2" />
            </div>
            <div class="md:col-span-3 flex gap-2">
              <button type="button" onclick="generateSmartPostFromAssistant()" class="flex-1 py-2 px-3 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
                🪄 Générer Post + Vignette
              </button>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
          <div class="xl:col-span-5 lym-card rounded-2xl p-6 space-y-4">
            <h3 class="font-display text-base font-bold">🎨 Configuration de la Vignette</h3>
            <div class="grid grid-cols-2 gap-3 text-xs">
              <div>
                <label class="block text-muted mb-1">Format</label>
                <select id="studio-format" onchange="renderSocialCanvas()" class="w-full lym-input rounded-xl px-3 py-2">
                  <option value="1080x1080">Carré 1:1 (1080×1080)</option>
                  <option value="1080x1350">Portrait 4:5 (1080×1350)</option>
                  <option value="1080x1920">Story / Reel (1080×1920)</option>
                </select>
              </div>
              <div>
                <label class="block text-muted mb-1">Style de rendu</label>
                <select id="studio-layout" onchange="renderSocialCanvas()" class="w-full lym-input rounded-xl px-3 py-2">
                  <option value="fullscreen-overlay">🖼️ Plein écran + Dégradé Pro</option>
                  <option value="fullscreen-glass">💎 Cartouche Verre & Néon</option>
                  <option value="split-right">📐 Carte Éditoriale (Lym à droite)</option>
                </select>
              </div>
            </div>

            <div class="space-y-3 text-xs">
              <div>
                <label class="block text-muted mb-1">Badge Rubrique</label>
                <input id="studio-badge" type="text" value="LYMNA.FR • CONSEIL PRO" oninput="renderSocialCanvas(); suggestDynamicHashtags();" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
              </div>
              <div>
                <label class="block text-muted mb-1">Titre d'accroche (*mot* pour surligner en cyan)</label>
                <textarea id="studio-title" rows="2" oninput="renderSocialCanvas(); suggestDynamicHashtags();" class="w-full lym-input rounded-xl p-2.5 font-bold">Votre site vitrine *clé en main* à partir de 299 €</textarea>
              </div>
              <div>
                <label class="block text-muted mb-1">Sous-titre sur la vignette</label>
                <textarea id="studio-subtitle" rows="2" oninput="renderSocialCanvas(); suggestDynamicHashtags();" class="w-full lym-input rounded-xl p-2.5">Artisans & commerçants : attirez plus de clients locaux avec un site moderne, rapide et optimisé Google.</textarea>
              </div>

              <div class="space-y-1.5">
                <label class="block text-muted">Bouton Call-to-Action (CTA)</label>
                <select id="studio-cta-preset" onchange="applyCtaPreset()" class="w-full lym-input rounded-xl px-3 py-2 font-semibold">
                  <option value="Audit gratuit sur lymna.fr">🎯 Audit gratuit sur lymna.fr</option>
                  <option value="Réservez votre visio 30 min gratuite">📅 Réservez votre visio 30 min gratuite</option>
                  <option value="Demandez votre devis sous 24h →">⚡ Demandez votre devis sous 24h →</option>
                  <option value="Découvrez la démo sur lymna.fr">🌐 Découvrez la démo sur lymna.fr</option>
                  <option value="Téléchargez VoltDJ (9,90 €) sur le Store">🎧 Téléchargez VoltDJ (9,90 €) sur le Store</option>
                  <option value="Contactez-nous au 07 65 65 22 12">📞 Contactez-nous au 07 65 65 22 12</option>
                  <option value="CUSTOM">✏️ Texte personnalisé ci-dessous...</option>
                </select>
                <input id="studio-cta" type="text" value="Audit gratuit sur lymna.fr" oninput="renderSocialCanvas()" class="w-full lym-input rounded-xl px-3 py-2 font-semibold text-accent" />
              </div>
            </div>
          </div>

          <div class="xl:col-span-7 space-y-4">
            <div class="lym-card rounded-2xl p-6 space-y-4">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-display text-sm font-bold">Aperçu Vignette HD</span>
                <div class="flex gap-2">
                  <button onclick="downloadSocialPNG()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs">⬇ Télécharger PNG</button>
                  <button onclick="savePostToCalendar()" class="px-3.5 py-2 rounded-xl lym-sub text-xs font-semibold">💾 Enregistrer</button>
                </div>
              </div>
              <div class="flex justify-center lym-sub rounded-2xl p-4">
                <canvas id="socialCanvas" class="max-w-full max-h-[420px] rounded-xl shadow-xl"></canvas>
              </div>
            </div>

            <div class="lym-card rounded-2xl p-5 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-xs font-bold">✍️ Descriptif complet du post (Facebook / LinkedIn / Instagram)</h4>
                <div class="flex gap-2">
                  <button type="button" onclick="appendAllSuggestedHashtags()" class="px-2.5 py-1 rounded-lg bg-cyan-500/15 text-accent text-[11px] font-bold hover:opacity-90">+ Ajouter tous les hashtags</button>
                  <button type="button" onclick="copyPostCaption()" class="px-3 py-1 rounded-lg bg-emerald-500 text-slate-950 text-[11px] font-bold">📋 Copier le post</button>
                </div>
              </div>

              <textarea id="studio-caption" rows="5" oninput="suggestDynamicHashtags()" class="w-full lym-input rounded-xl p-3 text-xs leading-relaxed">🌊 Artisans, commerçants & PME : démarquez-vous avec un site web rapide, moderne et optimisé pour Google à partir de 299 € !

✅ Design sur-mesure adapté mobile
✅ Prise de rendez-vous & formulaire devis intégrés
✅ Interlocuteur dédié en France

👉 Demandez votre audit gratuit sur https://lymna.fr</textarea>

              <div class="p-3 rounded-xl lym-sub space-y-2">
                <div class="flex items-center justify-between text-[11px]">
                  <span class="font-bold text-accent"># Hashtags suggérés selon votre texte (cliquez pour insérer) :</span>
                  <button type="button" onclick="suggestDynamicHashtags()" class="text-muted hover:text-accent">↻ Actualiser</button>
                </div>
                <div id="studio-hashtags-chips" class="flex flex-wrap gap-1.5"></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 7. VENTES & RÉPARTITION DÉTAILLÉE (STORE / PURES / ABOS)  -->
      <!-- ========================================================= -->
      <section id="tab-store-sales" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-display text-base font-bold">🛍️ Ventes & Répartition Consolidée Lymna.fr</h2>
            <p class="text-xs text-muted">Vue détaillée par source de revenus : Store (VoltDJ et abonnements Tournée, ventes Stripe ajoutées automatiquement), Ventes pures (création & prestations) et Abonnements récurrents.</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button onclick="simulateStripeTestSale()" class="px-3.5 py-2 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-600 dark:text-amber-200 text-xs font-bold">🧪 Simuler une vente test VoltDJ (9,90 €)</button>
            <button onclick="openModal('modal-store-app')" class="px-3.5 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs">+ Ajouter Appli Store</button>
          </div>
        </div>

        <div id="tournee-card" class="lym-card rounded-2xl p-5 border-amber-400/40 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-display text-base font-bold">🛠️ Abonnements Tournée</h3>
            <a href="/store/tournee/" target="_blank" rel="noopener" class="text-[11px] text-accent font-semibold hover:underline">Page du Store ↗</a>
          </div>
          <p class="text-[11px] text-muted">Achats et renouvellements Stripe ajoutés automatiquement aux ventes Store et au livre des recettes (24 €/mois ou 240 €/an, TVA non applicable). Un remboursement dans Stripe désactive la licence et s’inscrit en négatif.</p>
          <div id="tournee-kpi" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
          <div id="tournee-abos" class="space-y-1.5"></div>
        </div>

        <div id="offrir-card" class="lym-card rounded-2xl p-5 border-emerald-400/40 space-y-3">
          <h3 class="font-display text-base font-bold">🎁 Offrir une licence VoltDJ</h3>
          <p class="text-[11px] text-muted">Crée une clé de licence gratuite et l’envoie par e-mail (message « cadeau », sans reçu ni rétractation). Les licences offertes ne comptent ni dans les ventes ni dans le livre des recettes.</p>
          <div class="flex flex-wrap gap-2">
            <input id="offrir-nom" type="text" maxlength="80" placeholder="Prénom (facultatif)" class="lym-input rounded-xl px-3 py-1.5 text-xs w-40" />
            <input id="offrir-email" type="email" placeholder="E-mail de la personne" class="lym-input rounded-xl px-3 py-1.5 text-xs w-64" />
          </div>
          <textarea id="offrir-mot" rows="2" maxlength="1000" placeholder="Petit mot personnel (facultatif)" class="w-full lym-input rounded-xl px-3 py-1.5 text-xs"></textarea>
          <div class="flex flex-wrap items-center gap-3">
            <button id="offrir-btn" onclick="offrirLicence(true)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 text-xs font-bold">🎁 Offrir et envoyer par e-mail</button>
            <button onclick="offrirLicence(false)" class="px-3 py-2 rounded-xl lym-sub text-xs font-semibold">Créer la clé sans e-mail</button>
          </div>
          <div id="offrir-resultat" class="hidden p-3 rounded-xl lym-sub text-xs"></div>
          <div id="offrir-liste" class="space-y-1 text-[11px] text-muted"></div>
        </div>

        <div id="retract-card" class="hidden lym-card rounded-2xl p-5 border-rose-400/40 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-display text-base font-bold">↩️ Demandes de rétractation (Store)</h3>
            <a href="/store/retractation/" target="_blank" rel="noopener" class="text-[11px] text-accent font-semibold hover:underline">Page « Renoncer au contrat ici » ↗</a>
          </div>
          <p class="text-[11px] text-muted">Obligation légale : rembourser au plus tard 14 jours après la demande, sur le moyen de paiement utilisé. Le remboursement dans Stripe désactive automatiquement la licence.</p>
          <div id="retract-list" class="space-y-2"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="lym-card rounded-2xl p-5 border-purple-400/40 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-purple-400">🛍️ 1. Ventes Store (Applis)</span>
              <span id="rep-store-pct" class="font-mono text-[11px] px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-400">0 %</span>
            </div>
            <div id="rep-store-total" class="font-display text-2xl font-bold font-mono">0 €</div>
            <p id="rep-store-sub" class="text-xs text-muted">0 licence(s) vendue(s) sur le Store</p>
          </div>

          <div class="lym-card rounded-2xl p-5 border-cyan-400/40 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-accent">💼 2. Ventes Pures (Prestations)</span>
              <span id="rep-pure-pct" class="font-mono text-[11px] px-2 py-0.5 rounded-full bg-cyan-500/15 text-accent">0 %</span>
            </div>
            <div id="rep-pure-total" class="font-display text-2xl font-bold font-mono">0 €</div>
            <p id="rep-pure-sub" class="text-xs text-muted">Création sites, refontes, audits & devis</p>
          </div>

          <div class="lym-card rounded-2xl p-5 border-emerald-400/40 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-emerald-400">🔄 3. Abonnements (Maintenance)</span>
              <span id="rep-abo-pct" class="font-mono text-[11px] px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400">0 %</span>
            </div>
            <div id="rep-abo-total" class="font-display text-2xl font-bold font-mono">0 €</div>
            <p id="rep-abo-sub" class="text-xs text-muted">Encaissé abos • MRR actif : 0 €/mois</p>
          </div>
        </div>

        <div class="lym-card rounded-2xl p-6 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="font-display text-base font-bold">🛍️ Détail des Ventes Store (lymna.fr/store/)</h3>
              <p class="text-xs text-muted">Utilisez <strong>+1</strong> ou <strong>-1</strong> pour ajuster le compteur de ventes (utile après un test) ou retirez une vente/application.</p>
            </div>
            <button onclick="resetAllStoreSalesToZero()" class="px-3 py-1.5 rounded-xl lym-sub text-xs text-rose-400 hover:border-rose-400 font-semibold">
              ↺ Remettre les ventes tests à 0
            </button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="border-b border-slate-500/20 text-[11px] font-mono uppercase text-muted">
                  <th class="py-3 px-2">Rang</th>
                  <th class="py-3 px-3">Application</th>
                  <th class="py-3 px-2 text-right">Prix unitaire</th>
                  <th class="py-3 px-2 text-center">Ventes</th>
                  <th class="py-3 px-3 text-right">CA Store</th>
                  <th class="py-3 px-2 text-right">Ajuster / Retirer</th>
                </tr>
              </thead>
              <tbody id="store-ranking-tbody" class="divide-y divide-slate-500/15"></tbody>
            </table>
          </div>

          <div id="store-orders-history-box" class="pt-3 border-t border-slate-500/20 space-y-2"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="lym-card rounded-2xl p-6 space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="font-display text-base font-bold">💼 Détail des Ventes Pures (Sites, Audits, Applis)</h3>
              <button onclick="openNewDocumentModal('facture')" class="text-xs text-accent font-semibold hover:underline">+ Nouvelle vente</button>
            </div>
            <div id="sales-detail-pure-list" class="space-y-2 text-xs"></div>
          </div>

          <div class="lym-card rounded-2xl p-6 space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="font-display text-base font-bold">🔄 Détail des Abonnements & Mensualités</h3>
              <button onclick="switchTab('clients')" class="text-xs text-emerald-400 font-semibold hover:underline">Gérer les abonnés →</button>
            </div>
            <div id="sales-detail-abo-list" class="space-y-2 text-xs"></div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 8. COMPTABILITÉ, FACTURES, RELANCES & URSSAF              -->
      <!-- ========================================================= -->
      <section id="tab-compta" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 class="font-display text-base font-bold">💶 Comptabilité Micro-Entreprise, Factures & URSSAF</h2>
            <p class="text-xs text-muted">Renouvellement automatique des abonnements dès paiement d'une facture, suivi des encaissements, relances impayés et livre de recettes CSV.</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button onclick="generateMonthlySubscriptionInvoices()" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow">
              ⚡ Générer factures d'abos du mois
            </button>
            <button onclick="openNewDocumentModal('facture')" class="px-3.5 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold text-xs">
              + Nouvelle Facture
            </button>
            <button onclick="setComptaSub('livre')" class="px-3.5 py-2 rounded-xl lym-sub font-semibold text-xs hover:border-cyan-400">
              📒 Livre des recettes
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
          <div class="lym-card rounded-2xl p-4">
            <span class="text-[11px] uppercase tracking-wider text-muted font-semibold">Encaissé (Payé)</span>
            <div id="cmp-paid" class="font-display text-2xl font-bold font-mono text-emerald-500 mt-1">0 €</div>
            <p class="text-[11px] text-muted mt-1">Base déclaration URSSAF</p>
          </div>
          <div class="lym-card rounded-2xl p-4">
            <span class="text-[11px] uppercase tracking-wider text-muted font-semibold">En attente paiement</span>
            <div id="cmp-unpaid" class="font-display text-2xl font-bold font-mono text-amber-500 mt-1">0 €</div>
            <p id="cmp-unpaid-count" class="text-[11px] text-muted mt-1">0 facture(s) à encaisser</p>
          </div>
          <div class="lym-card rounded-2xl p-4">
            <span class="text-[11px] uppercase tracking-wider text-muted font-semibold">URSSAF (22,9 %)</span>
            <div id="cmp-urssaf" class="font-display text-2xl font-bold font-mono text-rose-500 mt-1">-0 €</div>
            <p class="text-[11px] text-muted mt-1">Provision cotisations sociales</p>
          </div>
          <div class="lym-card rounded-2xl p-4">
            <span class="text-[11px] uppercase tracking-wider text-muted font-semibold">Charges Fixes / Mois</span>
            <div id="cmp-charges" class="font-display text-2xl font-bold font-mono text-slate-500 mt-1">-0 €</div>
            <p class="text-[11px] text-muted mt-1">Hébergement, outils & frais</p>
          </div>
          <div class="lym-card rounded-2xl p-4 border-cyan-400/50">
            <span class="text-[11px] uppercase tracking-wider text-accent font-bold">Net Disponible</span>
            <div id="cmp-net" class="font-display text-2xl font-bold font-mono text-accent mt-1">0 €</div>
            <p class="text-[11px] text-muted mt-1">Après URSSAF et charges</p>
          </div>
        </div>

        <div id="tva-jauge" class="lym-card rounded-2xl p-5"></div>

        <div class="flex flex-wrap gap-2 text-xs">
          <button onclick="setComptaSub('factures')" data-csub="factures" class="compta-sub-btn px-4 py-2 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-bold">🧾 Factures & Encaissements</button>
          <button onclick="setComptaSub('relances')" data-csub="relances" class="compta-sub-btn px-4 py-2 rounded-xl lym-card text-muted font-semibold">🔔 Relances Factures & Abonnements</button>
          <button onclick="setComptaSub('livre')" data-csub="livre" class="compta-sub-btn px-4 py-2 rounded-xl lym-card text-muted font-semibold">📒 Livre des recettes</button>
          <button onclick="setComptaSub('charges')" data-csub="charges" class="compta-sub-btn px-4 py-2 rounded-xl lym-card text-muted font-semibold">📉 Charges & Paramètres URSSAF</button>
        </div>

        <div id="compta-view-factures" class="lym-card rounded-2xl p-6 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="font-display text-base font-bold">Suivi des Factures (Charte officielle FAC-2026 + RIB inclus)</h3>
              <p class="text-[11px] text-emerald-500">🔄 Renouvellement automatique actif : marquer une facture d'abonnement payée avance l'échéance de +1 mois et crée la suivante.</p>
            </div>
            <div class="flex gap-2 text-xs">
              <select id="invoice-filter-status" onchange="renderCompta()" class="lym-input rounded-xl px-3 py-1.5">
                <option value="ALL">Toutes les factures</option>
                <option value="unpaid">En attente / En retard</option>
                <option value="paid">Payées</option>
              </select>
            </div>
          </div>
          <div id="invoices-list" class="space-y-3"></div>
        </div>

        <div id="compta-view-relances" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="lym-card rounded-2xl p-6 space-y-3">
            <h3 class="font-display text-base font-bold">⚠️ Factures à relancer</h3>
            <p class="text-xs text-muted">Générez en 1 clic un e-mail courtois de relance avec vos coordonnées bancaires (IBAN / BIC).</p>
            <div id="relances-factures-list" class="space-y-2.5"></div>
          </div>
          <div class="lym-card rounded-2xl p-6 space-y-3">
            <h3 class="font-display text-base font-bold">🔄 Échéances & Relances Abonnements Maintenance</h3>
            <p class="text-xs text-muted">Suivez les renouvellements mensuels et envoyez un rappel de règlement ou d'échéance.</p>
            <div id="relances-abos-list" class="space-y-2.5"></div>
          </div>
        </div>

        <div id="compta-view-livre" class="hidden lym-card rounded-2xl p-6 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="font-display text-base font-bold">📒 Livre des recettes</h3>
              <p class="text-[11px] text-muted">Tenu automatiquement, dans l’ordre chronologique : factures payées (date de paiement) et ventes du Store (remboursements déduits). Obligatoire en micro-entreprise : à conserver et à présenter en cas de contrôle.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs items-center">
              <select id="livre-annee" onchange="livreAnnee=Number(this.value);renderLivreRecettes()" class="lym-input rounded-xl px-3 py-1.5"></select>
              <button onclick="exportComptaCSV()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">📊 Export CSV (Excel)</button>
              <button onclick="imprimerLivreRecettes()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">🖨️ Imprimer / PDF</button>
            </div>
          </div>
          <div id="livre-recettes"></div>
        </div>

        <div id="compta-view-charges" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div class="lg:col-span-7 lym-card rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
              <h3 class="font-display text-base font-bold">📉 Charges & Frais Professionnels</h3>
              <button onclick="openModal('modal-charge')" class="px-3 py-1.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs">+ Ajouter une charge</button>
            </div>
            <div id="charges-list" class="space-y-2"></div>
          </div>
          <div class="lg:col-span-5 lym-card rounded-2xl p-6 space-y-4">
            <h3 class="font-display text-base font-bold">⚙️ Paramètres Fiscaux & URSSAF</h3>
            <div class="space-y-3 text-xs">
              <div>
                <label class="block text-muted mb-1">Taux de cotisations sociales URSSAF (%)</label>
                <input id="cfg-urssaf-rate" type="number" step="0.1" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
              </div>
              <div>
                <label class="block text-muted mb-1">Objectif de chiffre d'affaires mensuel (€)</label>
                <input id="cfg-monthly-goal" type="number" step="50" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
              </div>
              <button onclick="saveFiscalSettings()" class="w-full py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs">💾 Enregistrer les paramètres</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 9. DOCUMENTS, BILAN DU MOIS, SAUVEGARDE & INFOS ENTREPRISE-->
      <!-- ========================================================= -->
      <section id="tab-documents" class="tab-section hidden space-y-6">
        <div class="lym-card rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 class="font-display text-base font-bold">📄 Documents Officiels, Bilan du Mois & Mes Informations</h2>
            <p class="text-xs text-muted">Modèle unifié haute précision (en-tête Lymna.fr, SIRET, IBAN/BIC automatique, art. 293 B du CGI) avec auto-remplissage client ou saisie libre.</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button onclick="openNewDocumentModal('devis')" class="px-3.5 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs">+ Nouveau Devis</button>
            <button onclick="openNewDocumentModal('facture')" class="px-3.5 py-2 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs">+ Nouvelle Facture</button>
            <button onclick="generateMonthlyBilanPDF()" class="px-3.5 py-2 rounded-xl bg-purple-500/20 border border-purple-400/40 text-purple-600 dark:text-purple-200 font-bold text-xs">📊 Bilan du Mois (PDF)</button>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
          <div class="xl:col-span-7 space-y-6">
            <div class="lym-card rounded-2xl p-6 space-y-4">
              <div class="flex items-center justify-between">
                <h3 class="font-display text-base font-bold">✍️ Créer / Éditer un Document PDF</h3>
                <span id="doc-next-number" class="text-xs font-mono text-accent">Prochain N° : FAC-2026-009</span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                  <label class="block text-muted mb-1">Type de document *</label>
                  <select id="doc-type" onchange="onDocTypeChange()" class="w-full lym-input rounded-xl px-3 py-2 font-semibold">
                    <option value="facture">🧾 Facture (FAC)</option>
                    <option value="devis">📋 Devis (DEV)</option>
                    <option value="maintenance">🔄 Contrat Maintenance (MNT)</option>
                    <option value="audit">🎯 Audit & Diagnostic (AUD)</option>
                  </select>
                </div>
                <div>
                  <label class="block text-muted mb-1">Pré-remplir depuis un client / prospect</label>
                  <select id="doc-entity-select" onchange="applyDocEntity()" class="w-full lym-input rounded-xl px-3 py-2">
                    <option value="">-- Saisie manuelle libre --</option>
                  </select>
                </div>
                <div>
                  <label class="block text-muted mb-1">Nom du Client / Raison sociale *</label>
                  <input id="doc-client-name" type="text" placeholder="Ex: Le Riff" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Représenté par (Nom, fonction)</label>
                  <input id="doc-client-rep" type="text" placeholder="Ex: M. Dupont, Gérant" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">SIRET du client (optionnel)</label>
                  <input id="doc-client-siret" type="text" placeholder="Ex: 123 456 789 00012" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Téléphone du client</label>
                  <input id="doc-client-phone" type="text" placeholder="Ex: 05 53 00 00 00" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Adresse</label>
                  <input id="doc-client-address" type="text" placeholder="N° et nom de rue" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Code postal et ville</label>
                  <input id="doc-client-city" type="text" placeholder="Ex: 24100 Bergerac" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Adresse e-mail</label>
                  <input id="doc-client-email" type="email" placeholder="contact@client.fr" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
                <div>
                  <label class="block text-muted mb-1">Échéance de paiement</label>
                  <input id="doc-due-date" type="date" class="w-full lym-input rounded-xl px-3 py-2" />
                </div>
              </div>

              <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                  <span class="font-bold">Lignes de prestation</span>
                  <button type="button" onclick="addDocLineRow()" class="text-accent font-semibold hover:underline">+ Ajouter une ligne</button>
                </div>
                <div id="doc-lines-container" class="space-y-2"></div>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-500/20">
                <div class="text-xs">
                  Total document : <strong id="doc-total-preview" class="font-mono text-base text-accent">490,00 €</strong>
                </div>
                <div class="flex flex-wrap gap-2">
                  <button type="button" onclick="saveAndDownloadDocument(true)" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
                    📥 Enregistrer & Télécharger PDF
                  </button>
                  <button type="button" onclick="prepareDocumentEmail()" class="px-3.5 py-2.5 rounded-xl lym-sub font-semibold text-xs hover:border-cyan-400">
                    ✉️ E-mail prêt à envoyer
                  </button>
                </div>
              </div>
            </div>

            <div class="lym-card rounded-2xl p-6 space-y-3">
              <h3 class="font-display text-base font-bold">🗂️ Historique des Documents émis</h3>
              <div id="documents-history-list" class="space-y-2.5"></div>
            </div>
          </div>

          <div class="xl:col-span-5 space-y-6">
            <div class="lym-card rounded-2xl p-6 space-y-3">
              <div class="flex items-center justify-between">
                <h3 class="font-display text-base font-bold">📈 Bilan du Mois en Cours</h3>
                <span id="bilan-month-label" class="text-xs font-mono text-accent">Novembre 2026</span>
              </div>
              <div id="bilan-month-summary" class="space-y-2 text-xs"></div>
              <button onclick="generateMonthlyBilanPDF()" class="w-full py-2.5 rounded-xl bg-purple-500/20 hover:bg-purple-500/30 border border-purple-400/40 text-purple-600 dark:text-purple-200 font-bold text-xs">
                📥 Télécharger le Bilan Mensuel PDF
              </button>
            </div>

            <div class="lym-card rounded-2xl p-6 space-y-3">
              <h3 class="font-display text-base font-bold">🏢 Mes Informations (En-tête & Pied de page PDF)</h3>
              <p class="text-[11px] text-muted">Ces mentions (dont votre RIB : IBAN & BIC) apparaissent automatiquement sur tous vos devis et factures PDF.</p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div>
                  <label class="block text-muted mb-0.5">Nom commercial</label>
                  <input id="ent-nom" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">Exploitant</label>
                  <input id="ent-exploitant" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div class="sm:col-span-2">
                  <label class="block text-muted mb-0.5">Adresse</label>
                  <input id="ent-adresse" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">SIRET</label>
                  <input id="ent-siret" type="text" class="w-full lym-input rounded-xl px-3 py-1.5 font-mono" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">Téléphone</label>
                  <input id="ent-tel" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">E-mail</label>
                  <input id="ent-email" type="email" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">Site Web</label>
                  <input id="ent-site" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div class="sm:col-span-2">
                  <label class="block text-muted mb-0.5">Mention TVA (Pied de page)</label>
                  <input id="ent-tva" type="text" class="w-full lym-input rounded-xl px-3 py-1.5" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">IBAN (Règlement virement)</label>
                  <input id="ent-iban" type="text" placeholder="FR76 2823 3000 0107 2043 7467 087" class="w-full lym-input rounded-xl px-3 py-1.5 font-mono" />
                </div>
                <div>
                  <label class="block text-muted mb-0.5">BIC</label>
                  <input id="ent-bic" type="text" placeholder="REVOFRP2" class="w-full lym-input rounded-xl px-3 py-1.5 font-mono" />
                </div>
              </div>
              <button onclick="saveEntrepriseInfo()" class="w-full py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs">
                💾 Enregistrer mes informations
              </button>
            </div>

            <div class="lym-card rounded-2xl p-6 space-y-3">
              <h3 class="font-display text-base font-bold">💾 Sauvegarde & Sécurité des Données</h3>
              <p class="text-xs text-muted">Exportez l'intégralité de votre Centre de Commandement (clients, factures, agenda, audits, prospects) en un fichier JSON.</p>
              <div class="flex gap-2">
                <button onclick="exportBackupJSON()" class="flex-1 py-2.5 rounded-xl bg-cyan-500/20 border border-cyan-400/40 text-accent font-bold text-xs">
                  ⬇ Télécharger Sauvegarde JSON
                </button>
                <label class="flex-1 py-2.5 rounded-xl lym-sub font-semibold text-xs text-center cursor-pointer hover:border-cyan-400">
                  ⬆ Restaurer un fichier
                  <input type="file" accept=".json" onchange="importBackupJSON(event)" class="hidden" />
                </label>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 10. TÂCHES, PARAMÈTRES SITE & FIREBASE                    -->
      <!-- ========================================================= -->
      <section id="tab-mails" class="tab-section hidden space-y-4">
        <div id="mail-setup" class="hidden lym-card rounded-2xl p-6 max-w-xl space-y-3">
          <h2 class="font-display text-base font-bold">📬 Connecter la boîte contact@lymna.fr</h2>
          <p class="text-xs text-muted leading-relaxed">Le Centre de Commandement lira votre boîte en IMAP sécurisé (comme votre téléphone) : notification des nouveaux e-mails et lecture ici même. Le mot de passe est vérifié auprès d’Amen puis conservé <b>chiffré</b> sur votre hébergement ; il n’est jamais réaffiché. Les e-mails restent sur le serveur Amen : rien ne change dans le webmail ni sur votre téléphone.</p>
          <form id="mail-setup-form" class="space-y-3 text-xs" onsubmit="saveMailConfig(event)">
            <div><label class="block text-muted mb-1">Adresse e-mail</label><input id="mail-cfg-adresse" type="email" required class="w-full lym-input rounded-xl px-3 py-2" value="contact@lymna.fr" autocomplete="username"></div>
            <div><label class="block text-muted mb-1">Mot de passe de la boîte mail (celui du webmail)</label><input id="mail-cfg-mdp" type="password" required class="w-full lym-input rounded-xl px-3 py-2" autocomplete="current-password"></div>
            <details class="text-muted"><summary class="cursor-pointer">Réglages du serveur (déjà remplis pour Amen)</summary>
              <div class="grid grid-cols-3 gap-2 mt-2">
                <div class="col-span-2"><label class="block mb-1">Serveur IMAP</label><input id="mail-cfg-serveur" class="w-full lym-input rounded-xl px-3 py-2" value="mail-fr.securemail.pro"></div>
                <div><label class="block mb-1">Port (SSL)</label><input id="mail-cfg-port" type="number" class="w-full lym-input rounded-xl px-3 py-2" value="993"></div>
              </div>
              <p class="mt-1">Si la connexion échoue, essayez le serveur <b>mail.lymna.fr</b>.</p>
            </details>
            <div class="flex flex-wrap gap-2 items-center">
              <button type="submit" id="mail-cfg-btn" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold">Tester et enregistrer</button>
              <button type="button" id="mail-cfg-annuler" onclick="showMailSetup(false)" class="hidden px-4 py-2 rounded-xl lym-sub font-semibold">Annuler</button>
              <button type="button" id="mail-cfg-oublier" onclick="forgetMailConfig()" class="hidden px-4 py-2 rounded-xl lym-sub font-semibold text-rose-500">Déconnecter la boîte</button>
            </div>
            <p id="mail-cfg-msg" class="min-h-[1em]"></p>
          </form>
        </div>
        <div id="mail-main" class="hidden space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap gap-1.5 text-xs">
              <button onclick="loadMails()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">↻ Actualiser</button>
              <button id="mail-filtre-btn" onclick="toggleMailFiltre()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">Non lus uniquement</button>
              <button onclick="mailNouveau()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">✏️ Nouveau message</button>
              <a href="https://webmail.amen.fr/?_task=mail&_mbox=INBOX" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl lym-sub font-semibold text-accent">Webmail Amen ↗</a>
            </div>
            <p class="text-[11px] text-muted"><span id="mail-info"></span> · <button onclick="showMailSetup(true)" class="underline">Réglages</button></p>
          </div>
          <div class="grid lg:grid-cols-5 gap-4">
            <div class="lg:col-span-2 lym-card rounded-2xl overflow-hidden"><div id="mail-list" class="max-h-[72vh] overflow-y-auto"></div></div>
            <div id="mail-reader" class="lg:col-span-3 lym-card rounded-2xl p-5 min-h-[40vh]"><p class="text-muted text-sm">Sélectionnez un message pour le lire.</p></div>
          </div>
        </div>
        <p id="mail-erreur" class="hidden lym-card rounded-2xl p-4 text-xs text-rose-500"></p>
      </section>

      <section id="tab-frequentation" class="tab-section hidden space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex gap-1.5 text-xs" id="freq-periodes">
            <button data-j="7" onclick="loadFrequentation(7)" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">7 jours</button>
            <button data-j="30" onclick="loadFrequentation(30)" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">30 jours</button>
            <button data-j="90" onclick="loadFrequentation(90)" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">90 jours</button>
            <button data-j="365" onclick="loadFrequentation(365)" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">1 an</button>
          </div>
          <p class="text-[11px] text-muted">Compteur du site lymna.fr · sans cookie · <span id="freq-maj"></span></p>
        </div>
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
          <div class="lym-card rounded-2xl p-5"><div class="text-xs text-muted mb-1">Visiteurs</div><div id="freq-visiteurs" class="font-display text-2xl sm:text-3xl font-bold font-mono">–</div><p id="freq-visiteurs-sub" class="text-xs text-muted mt-1.5"></p></div>
          <div class="lym-card rounded-2xl p-5"><div class="text-xs text-muted mb-1">Pages vues</div><div id="freq-vues" class="font-display text-2xl sm:text-3xl font-bold font-mono">–</div><p id="freq-vues-sub" class="text-xs text-muted mt-1.5"></p></div>
          <div class="lym-card rounded-2xl p-5"><div class="text-xs text-muted mb-1">Aujourd’hui</div><div id="freq-jour" class="font-display text-2xl sm:text-3xl font-bold font-mono">–</div><p id="freq-jour-sub" class="text-xs text-muted mt-1.5"></p></div>
          <div class="lym-card rounded-2xl p-5"><div class="text-xs text-muted mb-1">Contacts reçus</div><div id="freq-contacts" class="font-display text-2xl sm:text-3xl font-bold font-mono">–</div><p id="freq-contacts-sub" class="text-xs text-muted mt-1.5"></p></div>
        </div>
        <div class="lym-card rounded-2xl p-6">
          <h2 class="font-display text-base font-bold mb-3">Visiteurs par jour</h2>
          <div id="freq-graph" class="flex items-end gap-[2px] h-40"></div>
          <div class="flex justify-between text-[10px] text-muted mt-1.5"><span id="freq-debut"></span><span id="freq-fin"></span></div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="lym-card rounded-2xl p-6"><h2 class="font-display text-base font-bold mb-3">Pages les plus vues</h2><div id="freq-pages" class="space-y-1.5 text-xs"></div></div>
          <div class="lym-card rounded-2xl p-6"><h2 class="font-display text-base font-bold mb-3">D’où viennent les visiteurs</h2><div id="freq-sources" class="space-y-1.5 text-xs"></div></div>
          <div class="lym-card rounded-2xl p-6"><div class="flex items-center justify-between gap-2 mb-3"><h2 class="font-display text-base font-bold">Contacts, rendez-vous et ventes</h2><button type="button" onclick="razEvenements()" class="px-2.5 py-1 rounded-lg lym-sub text-[11px] font-semibold hover:text-rose-500" title="Efface ces compteurs (vos essais). Visiteurs et pages vues sont gardés.">↺ Remettre à zéro</button></div><div id="freq-evenements" class="space-y-1.5 text-xs"></div></div>
          <div class="lym-card rounded-2xl p-6"><h2 class="font-display text-base font-bold mb-3">Appareils</h2><div id="freq-appareils" class="space-y-1.5 text-xs"></div></div>
        </div>
        <p class="text-[11px] text-muted">Pour ne pas compter vos propres visites, ouvrez une fois <b>lymna.fr/?nostat=1</b> sur chacun de vos appareils. Vitesse du site : <a class="text-accent" href="https://pagespeed.web.dev/analysis?url=https%3A%2F%2Flymna.fr%2F" target="_blank" rel="noopener">tester sur PageSpeed Insights</a> · Recherches Google : <a class="text-accent" href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console</a>.</p>
      </section>

      <section id="tab-taches" class="tab-section hidden space-y-6">
        <div id="auto-card" class="lym-card rounded-2xl p-6 space-y-3"></div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div class="lg:col-span-6 lym-card rounded-2xl p-6 space-y-4">
            <h2 class="font-display text-base font-bold">✅ Tâches Opérationnelles</h2>
            <form onsubmit="addTask(event)" class="flex gap-2">
              <input id="task-input" type="text" required placeholder="Ajouter une tâche..." class="flex-1 lym-input rounded-xl px-3 py-2 text-xs" />
              <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs">+</button>
            </form>
            <div id="tasks-list" class="space-y-2"></div>
          </div>

          <div class="lg:col-span-6 lym-card rounded-2xl p-6 space-y-4">
            <h3 class="font-display text-base font-bold">🌐 Paramètres lymna.fr & Firebase</h3>
            <div class="space-y-3 text-xs">
              <div>
                <label class="block text-muted mb-1">Disponibilité affichée en haut</label>
                <input id="sc-availability" type="text" maxlength="80" placeholder="ex. 2 places disponibles ce mois-ci" class="w-full lym-input rounded-xl px-3 py-2" />
              </div>
              <div>
                <label class="block text-muted mb-1">« Projets Lymna en cours » sur la page d'accueil</label>
                <input id="sc-projets" type="number" min="0" max="999" step="1" placeholder="vide = ligne masquée" class="w-full lym-input rounded-xl px-3 py-2" />
                <p class="text-[11px] text-muted mt-1">Nombre réel de tes propres projets en cours (pas ceux des clients). Laisse vide pour masquer la ligne.</p>
              </div>
              <div>
                <label class="block text-muted mb-1">Configuration Firebase (JSON)</label>
                <textarea id="site-firebase-input" rows="3" placeholder='{"apiKey":"...","projectId":"lymna-c469f"}' class="w-full lym-input rounded-xl p-2.5 font-mono"></textarea>
              </div>
              <div class="p-3 rounded-xl lym-sub space-y-2">
                <div class="flex items-center justify-between">
                  <span class="font-bold">🖥️ Application Chrome & Raccourci Bureau</span>
                  <span id="current-app-origin" class="font-mono text-[10px] text-accent"></span>
                </div>
                <div class="flex flex-wrap gap-2">
                  <button type="button" id="btn-install-pwa" onclick="triggerChromeAppInstall()" class="flex-1 py-2 px-3 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs shadow">
                    📲 Installer l'Application Chrome
                  </button>
                  <button type="button" onclick="downloadDesktopShortcut()" class="py-2 px-3 rounded-xl lym-card text-accent font-semibold text-xs hover:border-cyan-400">
                    ⬇ Raccourci .url
                  </button>
                </div>
              </div>
              <div class="flex gap-2">
                <button onclick="saveSiteAndFirebase()" class="w-full py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs">💾 Enregistrer & Connecter</button>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div>
  </main>

  <!-- ========================================================= -->
  <!-- NAVIGATION MOBILE                                         -->
  <!-- ========================================================= -->
  <nav class="lg:hidden fixed bottom-0 inset-x-0 lym-topbar z-30 flex justify-around py-2 px-1">
    <button data-tab="dashboard" onclick="switchTab('dashboard')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-accent"><span class="text-base">📊</span>KPIs</button>
    <button data-tab="agenda" onclick="switchTab('agenda')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">📅</span>Meet</button>
    <button data-tab="prospects" onclick="switchTab('prospects')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">🎯</span>Audits</button>
    <button data-tab="clients" onclick="switchTab('clients')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">💎</span>Clients</button>
    <button data-tab="store-sales" onclick="switchTab('store-sales')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">🛍️</span>Ventes</button>
    <button data-tab="compta" onclick="switchTab('compta')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">💶</span>Compta</button>
    <button data-tab="documents" onclick="switchTab('documents')" class="mobile-nav-btn flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">📄</span>Docs</button>
    <button data-tab="mails" onclick="switchTab('mails')" class="mobile-nav-btn relative flex flex-col items-center p-1 text-[10px] text-muted"><span class="text-base">📬</span>Mails<span id="mobile-badge-mails" class="hidden absolute -top-0.5 right-0 min-w-[16px] h-4 px-1 rounded-full bg-amber-500 text-slate-950 text-[9px] font-bold leading-4 text-center"></span></button>
  </nav>

  <!-- ========================================================= -->
  <!-- MODALE NOUVEAU PROSPECT                                   -->
  <!-- ========================================================= -->
  <div id="modal-prospect" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="lym-card rounded-2xl max-w-xl w-full p-6 space-y-4 my-auto">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">🎯 Nouveau Prospect</h3>
        <button onclick="closeModal('modal-prospect')" class="text-muted hover:text-accent">✕</button>
      </div>

      <div class="grid grid-cols-2 gap-2 p-1 rounded-xl lym-sub text-xs">
        <button type="button" id="btn-pmode-rapide" onclick="setProspectModalMode('rapide')" class="py-2 rounded-lg font-bold transition">
          ⚡ Mode Rapide
        </button>
        <button type="button" id="btn-pmode-preparation" onclick="setProspectModalMode('preparation')" class="py-2 rounded-lg font-bold transition">
          🚀 Mode Préparation (Audit PDF + Refonte HTML)
        </button>
      </div>

      <form onsubmit="saveProspect(event)" class="space-y-3 text-xs">
        <input type="hidden" id="pr-mode" value="preparation" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-muted mb-1">Nom de l'entreprise *</label>
            <input id="pr-name" type="text" required placeholder="Ex: A2C Process" class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block text-muted mb-1">Secteur d'activité *</label>
            <input id="pr-sector" type="text" placeholder="Ex: Métallerie industrielle, Boulangerie..." class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-muted mb-1">Ville / Zone</label>
            <input id="pr-city" type="text" placeholder="Bergerac / Dordogne" class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block text-muted mb-1">E-mail contact</label>
            <input id="pr-email" type="email" placeholder="contact@entreprise.fr" class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block text-muted mb-1">Téléphone</label>
            <input id="pr-phone" type="text" placeholder="05 53 ..." class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
        </div>

        <div id="pr-preparation-fields" class="p-3.5 rounded-xl lym-sub border-cyan-400/40 space-y-3">
          <div>
            <label class="block text-accent font-bold mb-1">🌐 Lien du site web actuel du client *</label>
            <input id="pr-website" type="url" placeholder="https://www.exemple-client.fr" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
          </div>
          <div>
            <label class="block text-muted mb-1">Points forts / Savoir-faire à mettre en avant (optionnel)</label>
            <textarea id="pr-highlights" rows="2" placeholder="Ex: Laser fibre 12 kW, four de 7 m, bureau d'études intégré..." class="w-full lym-input rounded-xl p-2.5"></textarea>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-muted mb-1">Budget estimé (€)</label>
            <input id="pr-budget" type="number" value="790" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
          </div>
          <div>
            <label class="block text-muted mb-1">Date de relance prévue</label>
            <input id="pr-relance" type="date" class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-prospect')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" id="pr-submit-btn" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold">
            🚀 Créer & Générer Audit + Refonte
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODALE FICHE CLIENT DÉTAILLÉE                             -->
  <!-- ========================================================= -->
  <div id="modal-client-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="lym-card rounded-2xl max-w-2xl w-full p-6 space-y-4 my-auto">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <div>
          <h3 id="cd-title" class="font-display text-lg font-bold">Fiche Client</h3>
          <a id="cd-domain-link" href="#" target="_blank" rel="noopener" class="text-xs font-mono text-accent hover:underline"></a>
        </div>
        <button onclick="closeModal('modal-client-detail')" class="text-muted hover:text-accent text-lg">✕</button>
      </div>
      <div id="cd-body" class="space-y-4 text-xs"></div>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODALE NOUVEAU CLIENT                                     -->
  <!-- ========================================================= -->
  <div id="modal-client" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">💎 Nouveau Client</h3>
        <button onclick="closeModal('modal-client')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveClient(event)" class="space-y-3 text-xs">
        <input id="cl-name" type="text" required placeholder="Nom du client / entreprise *" class="w-full lym-input rounded-xl px-3 py-2" />
        <input id="cl-domain" type="text" placeholder="Site web (ex: https://monclient.fr)" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        <div class="grid grid-cols-2 gap-3">
          <input id="cl-email" type="email" placeholder="E-mail contact" class="w-full lym-input rounded-xl px-3 py-2" />
          <input id="cl-phone" type="text" placeholder="Téléphone" class="w-full lym-input rounded-xl px-3 py-2" />
        </div>
        <input id="cl-address" type="text" placeholder="Adresse complète (pour facturation)" class="w-full lym-input rounded-xl px-3 py-2" />
        <div class="grid grid-cols-2 gap-3">
          <input id="cl-setup" type="number" value="490" placeholder="Création (€)" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
          <select id="cl-pack" class="w-full lym-input rounded-xl px-3 py-2">
            <option value="Aucun">Sans abonnement</option>
            <option value="Essentiel">Pack Essentiel (29 €/mois)</option>
            <option value="Confort" selected>Pack Confort (69 €/mois)</option>
            <option value="Sérénité">Pack Sérénité (149 €/mois)</option>
          </select>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-client')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 font-bold">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODALE NOUVEAU RDV GOOGLE MEET & FATHOM                   -->
  <!-- ========================================================= -->
  <div id="modal-rdv" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">📅 Nouveau RDV Google Meet & Invitation Client</h3>
        <button onclick="closeModal('modal-rdv')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveRdv(event)" class="space-y-3 text-xs">
        <input id="rdv-title" type="text" required placeholder="Objet (ex: Visio Découverte 30 min - A2C Process) *" class="w-full lym-input rounded-xl px-3 py-2" />
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-muted mb-1">Date *</label>
            <input id="rdv-date" type="date" required class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block text-muted mb-1">Heure *</label>
            <input id="rdv-time" type="time" value="14:30" required class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-muted mb-1">Type</label>
            <select id="rdv-type" class="w-full lym-input rounded-xl px-3 py-2">
              <option value="visio">🎥 Google Meet + Fathom</option>
              <option value="telephone">📞 Appel Téléphonique</option>
              <option value="surplace">📍 Sur place / Client</option>
              <option value="perso">🗓️ RDV Personnel / Autre</option>
            </select>
          </div>
          <div>
            <label class="block text-muted mb-1">E-mail ou Contact Client *</label>
            <input id="rdv-contact" type="text" placeholder="client@entreprise.fr" class="w-full lym-input rounded-xl px-3 py-2" />
          </div>
        </div>
        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="text-muted">Lien Google Meet</label>
            <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="text-sky-400 font-semibold hover:underline">+ Générer sur Google Meet ↗</a>
          </div>
          <input id="rdv-link" type="url" placeholder="https://meet.google.com/xxx-yyyy-zzz" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        </div>
        <div>
          <label class="block text-muted mb-1">Lien Replay / Résumé Fathom AI (optionnel)</label>
          <input id="rdv-fathom-link" type="url" placeholder="https://fathom.video/share/..." class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        </div>
        <textarea id="rdv-notes" rows="2" placeholder="Notes préparatoires..." class="w-full lym-input rounded-xl p-2.5"></textarea>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-rdv')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Ajouter & Préparer invitation</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODALE ARCHIVAGE FATHOM AI SUR UN RDV                     -->
  <!-- ========================================================= -->
  <div id="modal-fathom-record" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">🎙️ Enregistrement & Résumé Fathom AI</h3>
        <button onclick="closeModal('modal-fathom-record')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveFathomArchive(event)" class="space-y-3 text-xs">
        <input type="hidden" id="fathom-rdv-id" />
        <div>
          <label class="block text-muted mb-1">Lien Google Meet de la réunion</label>
          <input id="fathom-meet-url" type="url" placeholder="https://meet.google.com/..." class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        </div>
        <div>
          <label class="block text-purple-400 font-bold mb-1">Lien vidéo / transcription Fathom AI</label>
          <input id="fathom-video-url" type="url" placeholder="https://fathom.video/share/..." class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        </div>
        <div>
          <label class="block text-muted mb-1">Points clés retenus de la visio</label>
          <textarea id="fathom-summary-notes" rows="4" placeholder="Collez ici les points clés ou actions décidées pendant l'enregistrement Fathom..." class="w-full lym-input rounded-xl p-2.5"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-fathom-record')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-purple-500 text-white font-bold">💾 Enregistrer le replay Fathom</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- MODALE E-MAIL PRÊT À ENVOYER                              -->
  <!-- ========================================================= -->
  <div id="modal-email-preview" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-xl w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">✉️ E-mail Professionnel Prêt à Envoyer</h3>
        <button onclick="closeModal('modal-email-preview')" class="text-muted">✕</button>
      </div>
      <div class="space-y-3 text-xs">
        <div>
          <label class="block text-muted mb-1">Destinataire</label>
          <input id="em-to" type="text" class="w-full lym-input rounded-xl px-3 py-2" />
        </div>
        <div>
          <label class="block text-muted mb-1">Objet de l'e-mail</label>
          <input id="em-subject" type="text" class="w-full lym-input rounded-xl px-3 py-2 font-semibold" />
        </div>
        <div>
          <label class="block text-muted mb-1">Corps du message</label>
          <textarea id="em-body" rows="9" class="w-full lym-input rounded-xl p-3 leading-relaxed"></textarea>
        </div>
        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" onclick="copyPreparedEmail()" class="px-4 py-2 rounded-xl lym-sub font-semibold">📋 Copier le texte</button>
          <a id="em-mailto-btn" href="#" target="_blank" rel="noopener" onclick="openWebmailCompose(event)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold">🚀 Ouvrir dans ma messagerie</a>
        </div>
        <p class="text-[11px] text-muted text-right">S'ouvre dans le webmail Amen (contact@lymna.fr). Le texte est aussi copié, au cas où. <a id="em-mailto-alt" href="#" class="underline">Autre messagerie</a></p>
      </div>
    </div>
  </div>

  <!-- MODALES CHARGE, STORE & VEILLE -->
  <div id="modal-charge" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">📉 Nouvelle Charge</h3>
        <button onclick="closeModal('modal-charge')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveCharge(event)" class="space-y-3 text-xs">
        <input id="ch-label" type="text" required placeholder="Libellé (ex: Hébergement Amen.fr) *" class="w-full lym-input rounded-xl px-3 py-2" />
        <input id="ch-amount" type="number" step="0.01" required placeholder="Montant mensuel (€) *" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-charge')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-store-app" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">🛍️ Application Store</h3>
        <button onclick="closeModal('modal-store-app')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveStoreApp(event)" class="space-y-3 text-xs">
        <input id="sa-name" type="text" required placeholder="Nom de l'application *" class="w-full lym-input rounded-xl px-3 py-2" />
        <div class="grid grid-cols-2 gap-3">
          <input id="sa-price" type="number" step="0.01" required placeholder="Prix (€) *" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
          <input id="sa-sales" type="number" value="0" placeholder="Ventes" class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-store-app')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-veille-item" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 backdrop-blur-sm p-4">
    <div class="lym-card rounded-2xl max-w-md w-full p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-500/20 pb-3">
        <h3 class="font-display text-base font-bold">🇫🇷 Ajouter une Actualité IA Française</h3>
        <button onclick="closeModal('modal-veille-item')" class="text-muted">✕</button>
      </div>
      <form onsubmit="saveCustomVeilleItem(event)" class="space-y-3 text-xs">
        <input id="vi-title" type="text" required placeholder="Titre en français *" class="w-full lym-input rounded-xl px-3 py-2" />
        <div class="grid grid-cols-2 gap-3">
          <select id="vi-category" class="w-full lym-input rounded-xl px-3 py-2">
            <option value="Modèles & Souveraineté">🧠 Modèles & Souveraineté</option>
            <option value="PME & Business">🏢 PME & Business</option>
            <option value="Outils & Agents">⚙️ Outils & Agents</option>
            <option value="Régulation & Sécurité">🛡️ Régulation & RGPD</option>
          </select>
          <input id="vi-source" type="text" required placeholder="Média FR (ex: ActuIA, BDM...)" class="w-full lym-input rounded-xl px-3 py-2" />
        </div>
        <textarea id="vi-summary" rows="3" required placeholder="Résumé clair pour les dirigeants et artisans..." class="w-full lym-input rounded-xl p-2.5"></textarea>
        <input id="vi-url" type="url" placeholder="https://www.actuia.com/..." class="w-full lym-input rounded-xl px-3 py-2 font-mono" />
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-veille-item')" class="px-4 py-2 rounded-xl lym-sub">Annuler</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================================================= -->
  <!-- LOGIQUE JAVASCRIPT INTÉGRALE                              -->
  <!-- ========================================================= -->
  <script>
    const STORAGE_KEY = 'lymna_command_center_v6';
    const SYNC_REV_KEY = STORAGE_KEY + '_rev', SYNC_DIRTY_KEY = STORAGE_KEY + '_dirty';
    const sync = { rev: Number(localStorage.getItem(SYNC_REV_KEY) || 0), dirty: localStorage.getItem(SYNC_DIRTY_KEY) === '1',
                   pret: false, timer: null, enCours: false, vierge: !localStorage.getItem(STORAGE_KEY) };
    const DEFAULT_IBAN = 'FR76 2823 3000 0107 2043 7467 087';
    const DEFAULT_BIC = 'REVOFRP2';

    // La veille IA est remplie par de vraies actualités (bouton « Actualiser », lues dans les flux RSS des sites spécialisés).
    const DEFAULT_VEILLE_IA_FR = [];

    const LYM_EXPRESSIONS = [
      { id: '1', short: 'Bienvenue', desc: 'Tablette Lymna.fr' },
      { id: '2', short: 'Concentration', desc: 'Analyse stratégique' },
      { id: '3', short: 'Joie', desc: 'Sourire confiant' },
      { id: '4', short: 'Réflexion', desc: 'Diagnostic & Audit' },
      { id: '5', short: 'Présentation', desc: 'Écran holographique' },
      { id: '6', short: 'Clin d’œil', desc: 'Portrait complice' }
    ];

    function addMonthStr(dateStr) {
      const d = new Date((dateStr || new Date().toISOString().slice(0, 10)) + 'T00:00:00');
      d.setMonth(d.getMonth() + 1);
      return d.toISOString().slice(0, 10);
    }

    const DEFAULT_DB = {
      theme: 'dark',
      entreprise: {
        nom: 'Lymna.fr',
        exploitant: 'Loïc MICHEL',
        adresse: '24240 Thénac',
        siret: '753 571 736 00044',
        email: 'contact@lymna.fr',
        tel: '07 65 65 22 12',
        site: 'lymna.fr',
        tva: 'TVA non applicable, art. 293 B du CGI',
        iban: DEFAULT_IBAN,
        bic: DEFAULT_BIC
      },
      fiscal: {
        urssafRate: 22.9,
        monthlyGoal: 2000
      },
      siteControl: {
        projets: 4,
        availability: '2 places disponibles ce mois-ci',
        defaultMeetLink: 'https://meet.google.com/uqa-zttt-aon',
        firebaseConfig: JSON.stringify({
          apiKey: "AIzaSyAxjWlsEYprSAVqDJOVECYBceJvqgThIe4",
          authDomain: "lymna-c469f.firebaseapp.com",
          projectId: "lymna-c469f",
          storageBucket: "lymna-c469f.firebasestorage.app",
          messagingSenderId: "300354545407",
          appId: "1:300354545407:web:28183808184a7bceeb4eca"
        }, null, 2)
      },
      rdvs: [
        {
          id: 'rdv_1',
          title: 'Visio Découverte 30 min — A2C Process',
          date: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
          time: '10:30',
          type: 'visio',
          source: 'Formulaire lymna.fr',
          contact: 'contact@a2c-process.fr',
          link: 'https://meet.google.com/new',
          fathomLink: '',
          notes: 'Présentation du comparatif et de la maquette de refonte (enregistrer avec Fathom AI).'
        },
        {
          id: 'rdv_2',
          title: 'Point suivi SEO local — Boulangerie du Marché',
          date: new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10),
          time: '14:00',
          type: 'telephone',
          source: 'Saisie manuelle',
          contact: '06 12 34 56 78',
          link: '',
          fathomLink: '',
          notes: 'Validation des photos et horaires Google Business.'
        }
      ],
      prospects: [
        {
          id: 'pr_a2c',
          mode: 'preparation',
          name: 'A2C Process',
          sector: 'Métallerie & Découpe Laser Industrielle',
          city: 'Bergerac / Dordogne',
          email: 'contact@a2c-process.fr',
          phone: '05 53 00 00 00',
          website: 'https://a2c-process.fr',
          highlights: 'Laser fibre 12 kW (acier 40 mm, inox 30 mm), four de thermolaquage 7 m / 700 kg, bureau d’études intégré, références Naval Group & Safran.',
          budget: 1290,
          relance: new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10),
          status: 'Audit & Refonte prêts',
          auditData: null,
          refonteHtml: '',
          emailDraft: null
        }
      ],
      clients: [
        { id: 'cl1', name: 'Le Riff Restaurant', domain: 'https://leriff-bergerac.fr', email: 'contact@leriff-bergerac.fr', phone: '05 53 57 12 34', address: 'Bergerac (24100)', setup: 790, pack: 'Confort', autoRenew: true, status: 'actif', echeance: addMonthStr(new Date().toISOString().slice(0, 10)), notes: 'Site vitrine + carte interactive + maintenance mensuelle.' },
        { id: 'cl2', name: 'Le Temps d’une Coiffure', domain: 'https://letempsdunecoiffure.fr', email: 'salon@letempsdunecoiffure.fr', phone: '06 45 78 90 12', address: 'Sigoulès (24240)', setup: 490, pack: 'Essentiel', autoRenew: true, status: 'actif', echeance: addMonthStr(new Date().toISOString().slice(0, 10)), notes: 'Réservation en ligne et référencement local.' },
        { id: 'cl3', name: 'Dordogne Toiture', domain: 'https://dordogne-toiture.fr', email: 'contact@dordogne-toiture.fr', phone: '06 89 12 34 56', address: 'Prigonrieux (24130)', setup: 790, pack: 'Sérénité', autoRenew: true, status: 'actif', echeance: addMonthStr(new Date().toISOString().slice(0, 10)), notes: 'Galerie chantiers + formulaire devis express.' }
      ],
      documents: [
        {
          id: 'doc_007',
          type: 'facture',
          numero: 'FAC-2026-007',
          date: new Date(Date.now() - 34 * 86400000).toISOString().slice(0, 10),
          client: 'Le Riff Restaurant',
          clientId: 'cl1',
          clientEmail: 'contact@leriff-bergerac.fr',
          clientAddress: 'Bergerac (24100)',
          isSubscription: false,
          lines: [{ desc: 'Création site web vitrine responsive & SEO local', qty: 1, price: 790 }],
          total: 790,
          paid: true,
          paidDate: new Date(Date.now() - 28 * 86400000).toISOString().slice(0, 10),
          relance1Le: '',
          relance2Le: ''
        },
        {
          id: 'doc_008',
          type: 'facture',
          numero: 'FAC-2026-008',
          date: new Date(Date.now() - 12 * 86400000).toISOString().slice(0, 10),
          client: 'Dordogne Toiture',
          clientId: 'cl3',
          clientEmail: 'contact@dordogne-toiture.fr',
          clientAddress: 'Prigonrieux (24130)',
          isSubscription: true,
          subscriptionPack: 'Sérénité',
          renewedNextDocId: '',
          lines: [{ desc: 'Forfait Maintenance Sérénité — Mensualité', qty: 1, price: 149 }],
          total: 149,
          paid: false,
          paidDate: '',
          relance1Le: '',
          relance2Le: ''
        }
      ],
      charges: [
        { id: 'ch1', label: 'Hébergement & Domaines (Amen.fr)', amount: 18.50 },
        { id: 'ch2', label: 'Outils IA & Développement', amount: 22.00 }
      ],
      veilleIA: DEFAULT_VEILLE_IA_FR,
      mascotSprites: {},
      selectedExpression: '3',
      semaines: [],
      storeApps: [
        { id: 'volt-dj', name: 'Volt DJ', category: 'Audio / DJ & Live', price: 9.90, sales: 1 }
      ],
      storeOrders: [],
      unreadStoreSalesCount: 0,
      lastStoreSaleLabel: '',
      taches: [
        { id: 't1', text: 'Envoyer le comparatif PDF et la refonte HTML à A2C Process', done: false },
        { id: 't2', text: 'Publier la veille IA française sur lymna.fr/actualites/', done: false }
      ],
      chronoSessions: [],
      automations: { rappelsRdv: false, relancesFactures: false, surveillance: true }
    };

    const PACK_PRICES = { Essentiel: 29, Confort: 69, Sérénité: 149, Aucun: 0 };

    let db = loadDB();
    db.veilleIA = (db.veilleIA || []).filter(v => !/^fr_\d{1,2}$/.test(v.id) || v.published);   // anciens exemples fictifs
    if (db.prospects && db.prospects[0] && db.prospects[0].id === 'pr_a2c' && !db.prospects[0].auditData) {
      const built = buildAutoAuditAndRefonte(db.prospects[0]);
      db.prospects[0].auditData = built.auditData;
      db.prospects[0].refonteHtml = built.refonteHtml;
      db.prospects[0].emailDraft = built.emailDraft;
    }

    let currentTab = 'dashboard';
    let agendaFilter = 'upcoming';
    let veilleFilter = 'ALL';
    let comptaSub = 'factures';
    let mrrChartInstance = null;
    let firestoreDB = null;
    let chronoInterval = null;
    let chronoSeconds = 0;
    let chronoRunning = false;

    const TAB_META = {
      'dashboard': ['Aperçu & KPIs', 'Vue d’ensemble financière, alertes prioritaires et prochains rendez-vous'],
      'agenda': ['Agenda Google Meet & Fathom AI', 'Visioconférences Google Meet, invitations e-mail/agenda client et archivage Fathom'],
      'prospects': ['Prospects, Audits & Refontes Auto', 'Génération automatique du comparatif PDF, de la refonte HTML et de l’e-mail client'],
      'clients': ['Clients & Abonnements', 'Fiches clients détaillées, recherche instantanée, suppression et renouvellement automatique'],
      'veille-ia': ['Veille IA (vraies actus)', 'Les 10 actualités IA les plus récentes, lues dans les flux des médias spécialisés, avec lien vers chaque article'],
      'semaines': ['Studio Lym & Réseaux', 'Assistant créatif, vignettes HD, Call-To-Action & hashtags intelligents'],
      'store-sales': ['Ventes & Répartition Consolidée', 'Répartition détaillée : Store, Ventes pures et Abonnements récurrents'],
      'compta': ['Comptabilité & URSSAF', 'Renouvellement auto des abonnements, factures avec RIB, relances, URSSAF et export CSV'],
      'documents': ['Documents, Bilan & Mes Informations', 'Devis, factures chartés FAC-2026 avec RIB, bilan mensuel PDF et coordonnées légales'],
      'taches': ['Tâches, Automatismes & Site', 'Automatismes (rappels, relances, surveillance), tâches, disponibilités vitrine et Firebase'],
      'frequentation': ['Fréquentation du site', 'Visiteurs, pages vues, provenance et demandes reçues sur lymna.fr'],
      'mails': ['Boîte mail contact@lymna.fr', 'E-mails reçus sur votre boîte Amen, lus directement dans le Centre']
    };

    // ---- Fréquentation du site (données du compteur lymna.fr, servies après connexion) ----
    let freqJours = 30;
    const FREQ_EVENEMENTS = { demande_devis: 'Demandes de devis', chat_coordonnees: 'Coordonnées laissées dans le chat', rdv_reserve: 'Rendez-vous réservés', rdv_annule: 'Rendez-vous annulés', vente_voltdj: 'Ventes VoltDJ', vente_tournee: 'Ventes Tournée' };
    const freqEsc = v => String(v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const freqNb = n => Number(n || 0).toLocaleString('fr-FR');
    function freqEvol(n, avant) {
      if (!avant) return n ? 'Nouveau sur la période' : 'Pas encore de visite';
      const p = Math.round((n - avant) / avant * 100);
      return (p >= 0 ? '▲ +' : '▼ ') + p + ' % par rapport à la période d’avant';
    }
    function freqBarres(id, obj, libelle) {
      const el = document.getElementById(id); if (!el) return;
      const ent = Object.entries(obj || {});
      if (!ent.length) { el.innerHTML = '<p class="text-muted">Pas encore de données.</p>'; return; }
      const max = Math.max(...ent.map(e => e[1]));
      el.innerHTML = ent.map(([k, v]) => `<div class="flex items-center gap-2"><span class="w-2/5 truncate" title="${freqEsc(libelle ? libelle(k) : k)}">${freqEsc(libelle ? libelle(k) : k)}</span><span class="flex-1 h-2.5 rounded bg-slate-500/15 overflow-hidden"><i class="block h-full rounded bg-cyan-400" style="width:${Math.max(3, Math.round(v / max * 100))}%"></i></span><b class="font-mono w-10 text-right">${freqNb(v)}</b></div>`).join('');
    }
    async function loadFrequentation(j) {
      if (j) freqJours = j;
      document.querySelectorAll('#freq-periodes button').forEach(b => { const on = +b.dataset.j === freqJours; b.classList.toggle('bg-cyan-500', on); b.classList.toggle('text-slate-950', on); });
      let d;
      try {
        const r = await fetch('/admin-acces.php?api=stats&j=' + freqJours, { credentials: 'same-origin', cache: 'no-store' });
        if (r.status === 401) { location.href = '/admin-acces.php'; return; }
        d = await r.json();
      } catch (e) { const m = document.getElementById('freq-maj'); if (m) m.textContent = 'statistiques indisponibles (hors ligne ?)'; return; }
      const badge = document.getElementById('nav-badge-visites'); if (badge) badge.textContent = freqNb(d.aujourdhui.visiteurs);
      const set = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
      set('freq-visiteurs', freqNb(d.visiteurs)); set('freq-visiteurs-sub', freqEvol(d.visiteurs, d.avant.visiteurs));
      set('freq-vues', freqNb(d.vues)); set('freq-vues-sub', d.visiteurs ? (d.vues / d.visiteurs).toFixed(1).replace('.', ',') + ' pages par visiteur' : '');
      set('freq-jour', freqNb(d.aujourdhui.visiteurs)); set('freq-jour-sub', freqNb(d.aujourdhui.vues) + ' pages vues aujourd’hui');
      const ev = d.evenements || {}; const contacts = (ev.demande_devis || 0) + (ev.chat_coordonnees || 0) + (ev.rdv_reserve || 0);
      set('freq-contacts', freqNb(contacts)); set('freq-contacts-sub', d.visiteurs ? 'soit ' + (contacts / d.visiteurs * 100).toFixed(1).replace('.', ',') + ' % des visiteurs' : 'devis, chat et rendez-vous');
      set('freq-maj', 'mis à jour à ' + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }));
      const g = document.getElementById('freq-graph');
      if (g) {
        const max = Math.max(1, ...d.serie.map(x => x[1]));
        g.innerHTML = d.serie.map(([jour, v, p]) => `<i class="flex-1 rounded-t bg-cyan-400/80 hover:bg-cyan-300" style="height:${Math.max(2, Math.round(v / max * 100))}%" title="${new Date(jour + 'T12:00').toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })} : ${v} visiteur(s), ${p} page(s) vue(s)"></i>`).join('');
        const f = x => new Date(x + 'T12:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
        set('freq-debut', d.serie.length ? f(d.serie[0][0]) : ''); set('freq-fin', d.serie.length ? f(d.serie[d.serie.length - 1][0]) : '');
      }
      freqBarres('freq-pages', d.pages, k => k === '/' ? 'Accueil (/)' : k);
      freqBarres('freq-sources', d.sources, k => k === 'direct' ? 'Accès direct / favoris' : k);
      freqBarres('freq-evenements', d.evenements, k => FREQ_EVENEMENTS[k] || k);
      freqBarres('freq-appareils', d.appareils, k => k === 'mobile' ? 'Mobile' : k === 'ordinateur' ? 'Ordinateur' : k);
    }

    // Remise à zéro des compteurs « Contacts, rendez-vous et ventes » (essais) : ne touche ni aux visiteurs, ni aux RDV, ventes ou clients du Centre
    async function razEvenements() {
      if (!confirm('Remettre à zéro « Contacts, rendez-vous et ventes » (et la case « Contacts reçus ») ?\n\nSeuls ces compteurs sont effacés : visiteurs, pages vues, rendez-vous, ventes, licences et clients restent intacts.')) return;
      try {
        const r = await fetch('/admin-acces.php?api=stats&a=raz-evenements', { method: 'POST', credentials: 'same-origin', cache: 'no-store' });
        if (r.status === 401) { location.href = '/admin-acces.php'; return; }
        const j = await r.json();
        if (!j.ok) throw new Error(j.erreur || 'erreur');
        alert('C’est fait : ' + j.retires + ' évènement(s) d’essai effacé(s).');
      } catch (e) { alert('La remise à zéro n’a pas pu se faire (hors ligne ?).'); return; }
      loadFrequentation();
    }

    // Lien Google Meet permanent de Lymna.fr (le même que LIEN_MEET dans rdv.php)
    const LYMNA_MEET = 'https://meet.google.com/uqa-zttt-aon';
    function meetPermanent(l) { l = (l || '').trim(); return (!l || l === 'https://meet.google.com/new') ? LYMNA_MEET : l; }

    // Lymna.ai devient Lymna.fr : on met à jour l'identité enregistrée si elle porte encore l'ancien nom
    function rebrandEntreprise(ent) {
      if (!ent) return ent;
      if (ent.nom === 'Lymna.ai') ent.nom = 'Lymna.fr';
      if (ent.email === 'admin@lymna-ai.fr') ent.email = 'contact@lymna.fr';
      if (/^(https?:\/\/)?(www\.)?lymna-ai\.fr\/?$/.test(ent.site || '')) ent.site = 'lymna.fr';
      return ent;
    }

    // =========================================================
    // SAUVEGARDE SERVEUR CHIFFRÉE & SYNCHRONISATION MULTI-APPAREILS
    // Chaque modification est envoyée (chiffrée) sur l'hébergement lymna.fr ; les autres appareils la récupèrent.
    // Historique des versions sur le serveur : rien n'est jamais écrasé sans copie.
    // =========================================================
    function syncAppareil() {
      const u = navigator.userAgent;
      const os = /iPhone|iPad/.test(u) ? 'iPhone/iPad' : /Android/.test(u) ? 'Android' : /Windows/.test(u) ? 'PC Windows' : /Mac/.test(u) ? 'Mac' : 'Ordinateur';
      const nav = /Edg\//.test(u) ? 'Edge' : /Chrome\//.test(u) ? 'Chrome' : /Firefox\//.test(u) ? 'Firefox' : /Safari\//.test(u) ? 'Safari' : 'navigateur';
      return os + ' · ' + nav;
    }
    const syncHeure = iso => iso ? new Date(iso).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : '';
    const syncDate = iso => iso ? new Date(iso).toLocaleString('fr-FR', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }) : '';
    function syncResumeLocal(d) {
      d = d || db;
      return { clients: (d.clients || []).length, factures: (d.documents || []).filter(x => x.type === 'facture').length, prospects: (d.prospects || []).length, rdv: (d.rdvs || []).length };
    }
    function syncResumeTxt(r) { r = r || {}; return `${r.clients || 0} client(s), ${r.factures || 0} facture(s), ${r.prospects || 0} prospect(s), ${r.rdv || 0} rendez-vous`; }
    function syncEstDemo(d) {   // données d'exemple livrées avec le Centre, jamais modifiées
      const ids = (a) => (a || []).map(x => x.id).sort().join(',');
      return ids(d.clients) === 'cl1,cl2,cl3' && ids(d.documents) === 'doc_007,doc_008' && ids(d.prospects) === 'pr_a2c';
    }
    function syncBadge(etat, txt) {
      const el = document.getElementById('sync-badge'); if (!el) return;
      el.className = 'text-[11px] font-semibold truncate ' + ({ ok: 'text-emerald-500', attente: 'text-amber-500', erreur: 'text-rose-500' }[etat] || 'text-muted');
      el.textContent = txt; el.title = txt;
    }
    function syncSetRev(r) { sync.rev = r; localStorage.setItem(SYNC_REV_KEY, String(r)); }
    function syncSetDirty(v) { sync.dirty = v; localStorage.setItem(SYNC_DIRTY_KEY, v ? '1' : '0'); }
    function syncMarquer() {
      if (window.__syncApplique) return;
      syncSetDirty(true);
      if (!sync.pret) return;
      clearTimeout(sync.timer);
      syncBadge('attente', '☁️ Enregistrement en cours…');
      sync.timer = setTimeout(() => syncEnvoyer(), 2500);
    }
    async function syncApi(a, body) {
      const opt = { credentials: 'same-origin', cache: 'no-store' };
      if (body) { opt.method = 'POST'; opt.headers = { 'Content-Type': 'application/json' }; opt.body = JSON.stringify(body); }
      const r = await fetch('/admin-acces.php?api=centre&a=' + a, opt);
      if (r.status === 401) { location.href = '/admin-acces.php'; throw new Error('connexion'); }
      return { status: r.status, j: await r.json() };
    }
    function syncB64(buf) { let s = ''; const b = new Uint8Array(buf); for (let i = 0; i < b.length; i += 0x8000) s += String.fromCharCode.apply(null, b.subarray(i, i + 0x8000)); return btoa(s); }
    async function syncPaquet(donnees) {
      const json = JSON.stringify(donnees || db);
      if (window.CompressionStream) {
        try { const buf = await new Response(new Blob([json]).stream().pipeThrough(new CompressionStream('gzip'))).arrayBuffer(); return { gz: syncB64(buf) }; } catch (e) {}
      }
      return { data: json };
    }
    async function syncEnvoyer(forcer) {
      if (sync.enCours) { clearTimeout(sync.timer); sync.timer = setTimeout(() => syncEnvoyer(forcer), 1500); return; }
      sync.enCours = true;
      try {
        const r = await syncApi('ecrire', { ...(await syncPaquet()), base: sync.rev, appareil: syncAppareil(), forcer: !!forcer });
        if (r.status === 409) { sync.enCours = false; return syncConflit(r.j); }
        if (!r.j.ok) throw new Error(r.j.erreur || 'erreur');
        syncSetRev(r.j.rev); syncSetDirty(false);
        syncBadge('ok', '☁️ Sauvegardé sur le serveur · ' + syncHeure(r.j.maj));
      } catch (e) {
        syncBadge('erreur', '☁️ Pas encore sauvegardé (hors ligne ?) · nouvel essai…');
        clearTimeout(sync.timer); sync.timer = setTimeout(() => syncEnvoyer(), 30000);
      }
      sync.enCours = false;
    }
    async function syncAppliquer(donneesJson, rev, maj) {
      if (donneesJson === undefined) {
        const r = await syncApi('lire');
        if (!r.j.ok || r.j.vide) return false;
        donneesJson = r.j.data; rev = r.j.rev; maj = r.j.maj;
      }
      window.__syncApplique = true;
      try {
        localStorage.setItem(STORAGE_KEY, donneesJson);
        db = loadDB();
        syncSetRev(rev); syncSetDirty(false);
        applyTheme(db.theme || 'dark'); refreshAllUI();
        if (typeof currentTab !== 'undefined' && currentTab) switchTab(currentTab);
      } catch (e) {}
      window.__syncApplique = false;
      syncBadge('ok', '☁️ À jour · ' + syncHeure(maj));
      return true;
    }
    async function syncArchiverLocal() { try { await syncApi('archiver', { ...(await syncPaquet()), appareil: syncAppareil() }); } catch (e) {} }
    function syncDemander(titre, html, libA, libB) {
      return new Promise(res => {
        const w = document.createElement('div');
        w.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-black/75 backdrop-blur-sm p-4';
        w.innerHTML = `<div class="lym-card rounded-2xl max-w-lg w-full p-6 space-y-3 text-sm"><h3 class="font-display text-base font-bold">☁️ ${titre}</h3><div class="space-y-2 text-xs leading-relaxed">${html}</div>
          <div class="flex flex-wrap gap-2 pt-2"><button data-c="a" class="flex-1 px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs">${libA}</button>
          <button data-c="b" class="flex-1 px-4 py-2 rounded-xl lym-sub font-semibold text-xs">${libB}</button></div></div>`;
        w.querySelectorAll('button').forEach(b => b.onclick = () => { w.remove(); res(b.dataset.c); });
        document.body.appendChild(w);
      });
    }
    async function syncConflit(srv) {
      const c = await syncDemander('Modifié sur deux appareils',
        `<p>Le Centre a été modifié sur <b>${freqEsc(srv.appareil || 'un autre appareil')}</b> le ${syncDate(srv.maj)} : ${syncResumeTxt(srv.resume)}.</p>
         <p>Cet appareil a aussi des modifications non envoyées : ${syncResumeTxt(syncResumeLocal())}.</p>
         <p class="text-muted">Quel que soit votre choix, l’autre version reste dans l’historique du serveur (bouton « Historique »).</p>`,
        'Garder la version de l’autre appareil', 'Garder celle de cet appareil');
      if (c === 'a') { await syncArchiverLocal(); await syncAppliquer(); showToast('☁️ Version de l’autre appareil chargée (la vôtre est dans l’historique).'); }
      else await syncEnvoyer(true);
    }
    async function syncDemarrer() {
      syncBadge('info', '☁️ Connexion à la sauvegarde…');
      let e;
      try { e = (await syncApi('etat')).j; } catch (err) { sync.pret = true; syncBadge('erreur', '☁️ Sauvegarde injoignable (hors ligne ?)'); return; }
      sync.pret = true;
      if (e.vide) { await syncEnvoyer(); showToast('☁️ Première sauvegarde du Centre envoyée sur le serveur.'); return; }
      if (sync.rev === 0) {      // ce navigateur n'a encore jamais été synchronisé
        if (sync.vierge || syncEstDemo(db)) { await syncAppliquer(); showToast('☁️ Données du Centre récupérées depuis le serveur.'); return; }
        const c = await syncDemander('Première synchronisation de ce navigateur',
          `<p>Une sauvegarde existe déjà sur le serveur (envoyée depuis <b>${freqEsc(e.appareil)}</b> le ${syncDate(e.maj)}) : ${syncResumeTxt(e.resume)}.</p>
           <p>Ce navigateur contient : ${syncResumeTxt(syncResumeLocal())}.</p>
           <p class="text-muted">La version non retenue est conservée dans l’historique du serveur.</p>`,
          'Utiliser les données du serveur', 'Envoyer celles de ce navigateur');
        if (c === 'a') { await syncArchiverLocal(); await syncAppliquer(); } else await syncEnvoyer(true);
        return;
      }
      if (e.rev === sync.rev) { if (sync.dirty) await syncEnvoyer(); else syncBadge('ok', '☁️ À jour · ' + syncHeure(e.maj)); return; }
      if (e.rev > sync.rev) { if (!sync.dirty) { await syncAppliquer(); showToast('☁️ Données mises à jour depuis ' + e.appareil); } else await syncConflit(e); return; }
      await syncEnvoyer(true);   // le serveur a une version plus ancienne (restauration) : on renvoie la nôtre
    }
    async function syncVerifier() {
      if (!sync.pret || sync.enCours || sync.dirty || document.hidden) return;
      if (document.querySelector('[id^="modal-"].flex') || document.querySelector('.fixed.inset-0.z-\\[60\\]')) return;   // une fenêtre est ouverte : on attend
      try {
        const r = await syncApi('etat');
        if (r.j.ok && !r.j.vide && r.j.rev > sync.rev) { await syncAppliquer(); showToast('☁️ Données mises à jour depuis ' + r.j.appareil); }
      } catch (e) {}
    }
    async function ouvrirHistorique() {
      let r;
      try { r = (await syncApi('versions')).j; } catch (e) { showToast('Historique indisponible (hors ligne ?)'); return; }
      const v = r.versions || [];
      const w = document.createElement('div');
      w.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-black/75 backdrop-blur-sm p-4';
      w.innerHTML = `<div class="lym-card rounded-2xl max-w-2xl w-full p-6 space-y-3 max-h-[85vh] flex flex-col">
          <div class="flex items-center justify-between"><h3 class="font-display text-base font-bold">☁️ Historique des sauvegardes</h3><button data-x class="text-muted text-lg">✕</button></div>
          <p class="text-[11px] text-muted">Une version est gardée toutes les 30 minutes d’activité (les 60 dernières), puis une par jour pendant 4 mois. Restaurer une version garde une copie de la version actuelle.</p>
          <div class="overflow-y-auto space-y-1.5 text-xs">${v.length ? v.map(x => `<div class="p-2.5 rounded-xl lym-sub flex flex-wrap items-center justify-between gap-2">
              <div><b>${syncDate(x.maj)}</b> · ${freqEsc(x.appareil)}${x.motif ? ' · <span class="text-amber-500">' + freqEsc(x.motif) + '</span>' : ''}<div class="text-[11px] text-muted">${syncResumeTxt(x.resume)} · ${Math.max(1, Math.round(x.taille / 1024))} Ko</div></div>
              <button data-r="${x.id}" class="px-3 py-1.5 rounded-lg lym-card font-semibold hover:border-cyan-400">Restaurer</button></div>`).join('') : '<p class="text-muted">Aucune version pour l’instant.</p>'}</div></div>`;
      w.querySelector('[data-x]').onclick = () => w.remove();
      w.querySelectorAll('[data-r]').forEach(b => b.onclick = async () => {
        if (!confirm('Restaurer cette version sur tous vos appareils ? (La version actuelle est gardée dans l’historique.)')) return;
        const res = (await syncApi('restaurer', { id: b.dataset.r, appareil: syncAppareil() })).j;
        if (!res.ok) { showToast('Restauration impossible : ' + (res.erreur || '')); return; }
        w.remove(); await syncAppliquer(res.data, res.rev, res.maj); showToast('☁️ Version restaurée.');
      });
      document.body.appendChild(w);
    }

    function loadDB() {
      try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) return structuredClone(DEFAULT_DB);
        const parsed = JSON.parse(raw);
        const mergedEnt = rebrandEntreprise({ ...DEFAULT_DB.entreprise, ...(parsed.entreprise || {}) });
        if (!mergedEnt.iban || !mergedEnt.iban.trim()) mergedEnt.iban = DEFAULT_IBAN;
        if (!mergedEnt.bic || !mergedEnt.bic.trim()) mergedEnt.bic = DEFAULT_BIC;
        return {
          ...structuredClone(DEFAULT_DB),
          ...parsed,
          entreprise: mergedEnt,
          fiscal: { ...DEFAULT_DB.fiscal, ...(parsed.fiscal || {}) },
          siteControl: (sc => ({ ...sc, defaultMeetLink: meetPermanent(sc.defaultMeetLink) }))({ ...DEFAULT_DB.siteControl, ...(parsed.siteControl || {}) })
        };
      } catch (e) {
        return structuredClone(DEFAULT_DB);
      }
    }

    function saveDB() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(db));
      } catch (e) {}
      syncMarquer();
      refreshAllUI();
    }

    // =========================================================
    // OUTILS AGENDA CLIENT : LIEN GOOGLE CALENDAR, .ICS & RAPPEL H-1
    // =========================================================
    function extractEmailFromText(txt) {
      const m = String(txt || '').match(/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/);
      return m ? m[0] : '';
    }

    function getRdvStartEndDates(r) {
      const dateStr = r.date || new Date().toISOString().slice(0, 10);
      const timeStr = r.time || '14:00';
      const start = new Date(`${dateStr}T${timeStr}:00`);
      const end = new Date(start.getTime() + 30 * 60000);
      return { start, end };
    }

    function buildGoogleCalendarUrl(r) {
      const { start, end } = getRdvStartEndDates(r);
      const fmtGCal = d => d.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
      const meetUrl = meetPermanent(r.link || db.siteControl.defaultMeetLink);
      const details = `Visioconférence Lymna.fr\nLien Google Meet : ${meetUrl}\n${r.notes ? 'Objet : ' + r.notes : ''}`;
      const guestEmail = extractEmailFromText(r.contact);
      let url = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(r.title)}&dates=${fmtGCal(start)}/${fmtGCal(end)}&details=${encodeURIComponent(details)}&location=${encodeURIComponent(meetUrl)}`;
      if (guestEmail) url += `&add=${encodeURIComponent(guestEmail)}`;
      return url;
    }

    function downloadRdvICS(rdvId) {
      const r = db.rdvs.find(x => x.id === rdvId);
      if (!r) return;
      const { start, end } = getRdvStartEndDates(r);
      const fmtICS = d => d.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
      const meetUrl = meetPermanent(r.link || db.siteControl.defaultMeetLink);
      const desc = `Rendez-vous visioconference Lymna.fr\\nRejoindre Google Meet : ${meetUrl}\\nContact : ${db.entreprise.tel} - ${db.entreprise.email}`;
      const icsContent = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Lymna.fr//Agenda Visio//FR',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        'BEGIN:VEVENT',
        `UID:${r.id}@lymna.fr`,
        `DTSTAMP:${fmtICS(new Date())}`,
        `DTSTART:${fmtICS(start)}`,
        `DTEND:${fmtICS(end)}`,
        `SUMMARY:${r.title}`,
        `DESCRIPTION:${desc}`,
        `LOCATION:${meetUrl}`,
        `URL:${meetUrl}`,
        'BEGIN:VALARM',
        'TRIGGER:-PT60M',
        'ACTION:DISPLAY',
        'DESCRIPTION:Rappel : Visio Lymna.fr dans 1 heure',
        'END:VALARM',
        'END:VEVENT',
        'END:VCALENDAR'
      ].join('\r\n');

      const blob = new Blob([icsContent], { type: 'text/calendar;charset=utf-8' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `RDV-Lymna-${r.date}.ics`;
      a.click();
      showToast('📅 Fichier agenda (.ics) avec rappel 1h avant téléchargé !');
    }

    function openRdvInvitationEmail(rdvId, isH1Reminder = false) {
      const r = db.rdvs.find(x => x.id === rdvId);
      if (!r) return;
      const clientEmail = extractEmailFromText(r.contact);
      const meetUrl = meetPermanent(r.link || db.siteControl.defaultMeetLink);
      const gcalUrl = buildGoogleCalendarUrl(r);
      const dateFr = fmtDateFr(r.date);

      if (isH1Reminder) {
        r.h1ReminderSent = true;
        saveDB();
      }

      const subject = isH1Reminder
        ? `Rappel H-1 : Notre visioconférence Google Meet aujourd'hui à ${r.time} — ${db.entreprise.nom}`
        : `Confirmation de votre rendez-vous Google Meet le ${dateFr} à ${r.time} — ${db.entreprise.nom}`;

      const body = isH1Reminder
        ? `Bonjour,\n\nPetit rappel : notre rendez-vous en visioconférence « ${r.title} » débute dans 1 heure, aujourd'hui à ${r.time}.\n\n🎥 Lien direct pour rejoindre la salle Google Meet :\n${meetUrl}\n\nÀ tout de suite !\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}\n${db.entreprise.tel} | ${db.entreprise.site}`
        : `Bonjour,\n\nVotre rendez-vous « ${r.title} » est bien confirmé :\n\n📅 Date : ${dateFr}\n🕒 Heure : ${r.time} (durée : 30 minutes)\n🎥 Lien de connexion Google Meet :\n${meetUrl}\n\n➕ Ajouter automatiquement ce rendez-vous à votre Google Agenda (avec rappel) :\n${gcalUrl}\n\nEn cas d'empêchement, vous pouvez me joindre directement au ${db.entreprise.tel}.\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}\n${db.entreprise.site}`;

      openEmailModal(clientEmail, subject, body);
    }

    // =========================================================
    // RENOUVELLEMENT AUTOMATIQUE DES ABONNEMENTS MENSUELS
    // =========================================================
    function detectSubscriptionClientForInvoice(inv) {
      if (!inv) return null;
      const clientObj = (db.clients || []).find(c =>
        (inv.clientId && c.id === inv.clientId) ||
        (c.name && inv.client && c.name.trim().toLowerCase() === inv.client.trim().toLowerCase())
      );
      if (!clientObj || clientObj.status !== 'actif') return null;
      if (clientObj.autoRenew === false) return null;

      const monthlyPrice = PACK_PRICES[clientObj.pack] || 0;
      if (monthlyPrice <= 0) return null;

      const firstDesc = (inv.lines?.[0]?.desc || '').toLowerCase();
      const looksLikeSub = inv.isSubscription === true ||
        /maintenance|forfait|mensualit|abonnement|essentiel|confort|sérénité|serenite/.test(firstDesc) ||
        Number(inv.total) === monthlyPrice;

      return looksLikeSub ? clientObj : null;
    }

    function renewClientSubscriptionAutomatically(clientObj, sourceInvoice = null) {
      if (!clientObj || clientObj.status !== 'actif') return null;
      const monthlyPrice = PACK_PRICES[clientObj.pack] || 0;
      if (monthlyPrice <= 0) return null;
      if (sourceInvoice && sourceInvoice.renewedNextDocId) return null;

      const baseDate = clientObj.echeance || new Date().toISOString().slice(0, 10);
      const nextDueDate = addMonthStr(baseDate);
      const nextMonthLabel = new Date(baseDate + 'T00:00:00').toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
      const nextNum = getNextDocumentNumber('facture');
      const nextDocId = 'doc_' + Date.now() + '_' + Math.floor(Math.random() * 1000);

      const nextInvoice = {
        id: nextDocId,
        type: 'facture',
        numero: nextNum,
        date: baseDate,
        dueDate: nextDueDate,
        client: clientObj.name,
        clientId: clientObj.id,
        clientEmail: clientObj.email || '',
        clientAddress: clientObj.address || '',
        isSubscription: true,
        subscriptionPack: clientObj.pack,
        renewedNextDocId: '',
        lines: [{
          desc: `Forfait Maintenance ${clientObj.pack} — Renouvellement ${nextMonthLabel}`,
          qty: 1,
          price: monthlyPrice
        }],
        total: monthlyPrice,
        paid: false,
        paidDate: '',
        relance1Le: '',
        relance2Le: ''
      };

      clientObj.echeance = nextDueDate;
      if (sourceInvoice) {
        sourceInvoice.isSubscription = true;
        sourceInvoice.subscriptionPack = clientObj.pack;
        sourceInvoice.renewedNextDocId = nextDocId;
      }

      db.documents.unshift(nextInvoice);
      return nextInvoice;
    }

    function checkAndProcessDueSubscriptions() {
      const todayIso = new Date().toISOString().slice(0, 10);
      let autoCreatedCount = 0;

      (db.clients || []).forEach(c => {
        if (c.status !== 'actif' || c.autoRenew === false) return;
        const monthlyPrice = PACK_PRICES[c.pack] || 0;
        if (monthlyPrice <= 0) return;
        if (!c.echeance || c.echeance > todayIso) return;

        const alreadyHasPendingSub = (db.documents || []).some(d =>
          d.type === 'facture' &&
          !d.paid &&
          ((d.clientId && d.clientId === c.id) || (d.client && d.client.trim().toLowerCase() === c.name.trim().toLowerCase())) &&
          (d.isSubscription || Number(d.total) === monthlyPrice)
        );

        if (!alreadyHasPendingSub) {
          const created = renewClientSubscriptionAutomatically(c, null);
          if (created) autoCreatedCount++;
        }
      });

      if (autoCreatedCount > 0) {
        saveDB();
        showToast(`🔄 ${autoCreatedCount} abonnement(s) arrivé(s) à échéance renouvelé(s) automatiquement !`);
      }
    }

    // =========================================================
    // THÈME & NAVIGATION
    // =========================================================
    function applyTheme(theme) {
      const isDark = theme !== 'light';
      document.documentElement.classList.toggle('dark', isDark);
      const btn = document.getElementById('theme-toggle-btn');
      const mBtn = document.getElementById('theme-toggle-mobile');
      if (btn) btn.textContent = isDark ? '☀️' : '🌙';
      if (mBtn) mBtn.textContent = isDark ? '☀️ Mode Clair' : '🌙 Mode Sombre';
    }

    function toggleTheme() {
      db.theme = db.theme === 'light' ? 'dark' : 'light';
      applyTheme(db.theme);
      saveDB();
      showToast(db.theme === 'light' ? 'Mode Clair activé ☀️' : 'Mode Sombre activé 🌙');
    }

    function showToast(msg) {
      const box = document.getElementById('toast-box');
      if (!box) return;
      box.textContent = msg;
      box.classList.remove('hidden');
      clearTimeout(box._t);
      box._t = setTimeout(() => box.classList.add('hidden'), 4200);
    }

    // ---- Boîte mail contact@lymna.fr (lue en IMAP par admin-acces.php ; le mot de passe ne revient jamais au navigateur) ----
    let mailData = null, mailFiltre = false, mailOuvert = null, mailVuMax = null, mailEnCours = false, mailVue = 'texte', mailImages = false;
    const mailEsc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    async function mailApi(a, body) {
      const opt = { credentials: 'same-origin', cache: 'no-store' };
      if (body) { opt.method = 'POST'; opt.headers = { 'Content-Type': 'application/json' }; opt.body = JSON.stringify(body); }
      const r = await fetch('/admin-acces.php?api=mail&a=' + a, opt);
      if (r.status === 401) { location.href = '/admin-acces.php'; throw new Error('connexion'); }
      return r.json();
    }
    function mailDateCourte(iso) {
      if (!iso) return '';
      const d = new Date(iso), now = new Date();
      if (d.toDateString() === now.toDateString()) return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
      const hier = new Date(now); hier.setDate(now.getDate() - 1);
      if (d.toDateString() === hier.toDateString()) return 'hier';
      return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: d.getFullYear() === now.getFullYear() ? undefined : '2-digit' });
    }
    function mailTaille(o) { return o > 1048576 ? (o / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(o / 1024)) + ' Ko'; }
    function mailPastilles(n, etat) {
      const pill = document.getElementById('mail-pill'), txt = document.getElementById('mail-pill-text');
      const badge = document.getElementById('nav-badge-mails'), mob = document.getElementById('mobile-badge-mails');
      const base = 'px-3 py-1.5 rounded-full text-xs font-semibold items-center gap-1.5 border transition flex ';
      if (etat === 'non_configure') {
        pill.className = base + 'bg-slate-500/10 border-slate-500/30 text-muted'; txt.textContent = 'Connecter ma boîte mail';
        badge.textContent = '–'; mob.classList.add('hidden'); return;
      }
      if (etat === 'erreur') {
        pill.className = base + 'bg-rose-500/10 border-rose-500/30 text-rose-500'; txt.textContent = 'Boîte mail injoignable';
        badge.textContent = '!'; mob.classList.add('hidden'); return;
      }
      if (n > 0) {
        pill.className = base + 'bg-amber-500/20 border-amber-400/60 text-amber-600 dark:text-amber-200 font-bold';
        txt.textContent = n + (n > 1 ? ' nouveaux e-mails' : ' nouvel e-mail');
        badge.className = 'font-mono text-[11px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-600 dark:text-amber-300 font-bold';
        mob.textContent = n > 99 ? '99+' : n; mob.classList.remove('hidden');
      } else {
        pill.className = base + 'bg-cyan-500/10 border-cyan-500/30 text-cyan-600 dark:text-cyan-300';
        txt.textContent = 'Aucun nouvel e-mail';
        badge.className = 'font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-500/15 text-muted';
        mob.classList.add('hidden');
      }
      badge.textContent = n;
    }
    async function loadMails() {
      if (mailEnCours) return; mailEnCours = true;
      let d;
      try { d = await mailApi('liste'); } catch (e) { d = { ok: false, configure: true, erreur: 'Boîte mail injoignable (connexion internet ?)' }; }
      mailEnCours = false;
      const err = document.getElementById('mail-erreur');
      if (d.configure === false) {
        mailPastilles(0, 'non_configure'); err.classList.add('hidden');
        showMailSetup(true, false); return;
      }
      if (!d.ok) {
        mailPastilles(0, 'erreur');
        err.innerHTML = '⚠️ ' + mailEsc(d.erreur || 'Erreur de lecture de la boîte mail.') + ' — <button class="underline" onclick="showMailSetup(true)">vérifier les réglages</button>';
        err.classList.remove('hidden'); return;
      }
      err.classList.add('hidden');
      // nouvel e-mail arrivé depuis la dernière vérification : petite alerte
      const maxUid = d.messages.reduce((m, x) => Math.max(m, x.uid), 0);
      if (mailVuMax !== null && maxUid > mailVuMax) {
        const nouveaux = d.messages.filter(x => x.uid > mailVuMax && !x.lu);
        if (nouveaux.length) showToast('✉️ ' + (nouveaux.length > 1 ? nouveaux.length + ' nouveaux e-mails' : 'Nouvel e-mail de ' + nouveaux[0].de + ' : ' + nouveaux[0].objet));
      }
      mailVuMax = maxUid;
      mailData = d;
      mailPastilles(d.non_lus);
      if (!document.getElementById('mail-setup').classList.contains('hidden') && document.getElementById('mail-cfg-annuler').classList.contains('hidden')) showMailSetup(false);
      if (!document.getElementById('mail-main').classList.contains('hidden') || document.getElementById('mail-setup').classList.contains('hidden')) document.getElementById('mail-main').classList.remove('hidden');
      document.getElementById('mail-info').textContent = d.adresse + ' · ' + d.total + ' message' + (d.total > 1 ? 's' : '') + ' · ' + d.non_lus + ' non lu' + (d.non_lus > 1 ? 's' : '') + ' · à jour à ' + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
      renderMailList();
    }
    function renderMailList() {
      const el = document.getElementById('mail-list'); if (!el || !mailData) return;
      const liste = mailData.messages.filter(m => !mailFiltre || !m.lu);
      document.getElementById('mail-filtre-btn').classList.toggle('text-accent', mailFiltre);
      if (!liste.length) { el.innerHTML = '<p class="p-5 text-sm text-muted">' + (mailFiltre ? 'Aucun e-mail non lu. 🎉' : 'Boîte de réception vide.') + '</p>'; return; }
      el.innerHTML = liste.map(m => `<button type="button" onclick="ouvrirMail(${m.uid})" class="w-full text-left px-4 py-3 border-b border-slate-500/15 hover:bg-cyan-500/5 transition ${mailOuvert === m.uid ? 'bg-cyan-500/10' : ''}">
          <div class="flex items-center justify-between gap-2 text-xs">
            <span class="truncate ${m.lu ? 'text-muted' : 'font-bold'}">${m.lu ? '' : '<span class="inline-block w-2 h-2 rounded-full bg-amber-500 mr-1.5 align-middle"></span>'}${mailEsc(m.de)}</span>
            <span class="shrink-0 text-[11px] text-muted">${m.pj ? '📎 ' : ''}${mailDateCourte(m.date)}</span>
          </div>
          <div class="text-xs truncate mt-0.5 ${m.lu ? 'text-muted' : 'font-semibold'}">${mailEsc(m.objet)}</div>
        </button>`).join('') + (mailData.total > mailData.messages.length ? `<p class="p-3 text-[11px] text-muted text-center">Les ${mailData.messages.length} derniers messages sont affichés ; les plus anciens sont dans le webmail.</p>` : '');
    }
    function toggleMailFiltre() { mailFiltre = !mailFiltre; renderMailList(); }
    async function ouvrirMail(uid) {
      mailOuvert = uid; mailVue = 'texte'; mailImages = false; renderMailList();
      const r = document.getElementById('mail-reader');
      r.innerHTML = '<p class="text-muted text-sm">Ouverture du message…</p>';
      if (window.innerWidth < 1024) r.scrollIntoView({ behavior: 'smooth', block: 'start' });
      let d;
      try { d = await mailApi('lire&uid=' + uid); } catch (e) { d = { ok: false, erreur: 'Connexion impossible.' }; }
      if (!d.ok) { r.innerHTML = '<p class="text-rose-500 text-sm">⚠️ ' + mailEsc(d.erreur || 'Message illisible.') + '</p>'; return; }
      const m = mailData && mailData.messages.find(x => x.uid === uid);
      if (m && !m.lu) { m.lu = true; mailData.non_lus = Math.max(0, mailData.non_lus - 1); mailPastilles(mailData.non_lus); renderMailList(); }
      r._mail = d; renderMailReader();
    }
    function mailLiens(t) { return mailEsc(t).replace(/(https?:\/\/[^\s<>"')]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-accent underline break-all">$1</a>'); }
    function renderMailReader() {
      const r = document.getElementById('mail-reader'), d = r._mail; if (!d) return;
      const date = d.date ? new Date(d.date).toLocaleString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
      const pj = (d.pj || []).length ? `<div class="flex flex-wrap gap-1.5 mt-3">${d.pj.map(p => `<span class="px-2 py-1 rounded-lg lym-sub text-[11px]">📎 ${mailEsc(p.nom)} · ${mailTaille(p.taille)}</span>`).join('')}<span class="text-[11px] text-muted self-center">Pièces jointes à ouvrir dans le webmail.</span></div>` : '';
      let corps;
      if (mailVue === 'html' && d.html) {
        const csp = `<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; font-src data:; img-src data: ${mailImages ? 'https: http:' : ''}">`;
        const doc = csp + '<base target="_blank"><style>body{font-family:system-ui,sans-serif;font-size:14px;color:#111;background:#fff;margin:12px;word-wrap:break-word}img{max-width:100%;height:auto}</style>' + d.html;
        corps = `<iframe sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" class="w-full h-[60vh] rounded-xl bg-white border border-slate-500/20" srcdoc="${mailEsc(doc)}"></iframe>`
          + (mailImages ? '' : '<p class="text-[11px] text-muted mt-1">Images distantes bloquées (protection contre le pistage). <button class="underline" onclick="mailImages=true;renderMailReader()">Afficher les images</button></p>');
      } else {
        corps = `<div class="text-sm leading-relaxed whitespace-pre-wrap break-words">${d.texte ? mailLiens(d.texte) : '<span class="text-muted">(message vide)</span>'}</div>`;
      }
      r.innerHTML = `<div class="space-y-1">
          <h2 class="font-display text-base sm:text-lg font-bold break-words">${mailEsc(d.objet)}</h2>
          <p class="text-xs"><b>${mailEsc(d.de)}</b> <span class="text-muted">&lt;${mailEsc(d.de_mail)}&gt;</span></p>
          <p class="text-[11px] text-muted">À : ${mailEsc(d.a)}${d.cc ? ' · Cc : ' + mailEsc(d.cc) : ''} · ${mailEsc(date)}</p>
        </div>
        <div class="flex flex-wrap gap-1.5 text-xs my-3">
          <a href="${mailReponseUrl(d, false)}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold">↩️ Répondre</a>
          <a href="${mailReponseUrl(d, true)}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">➡️ Transférer</a>
          ${d.html ? `<button onclick="mailVue=mailVue==='html'?'texte':'html';renderMailReader()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">${mailVue === 'html' ? '📝 Texte seul' : '🎨 Version mise en forme'}</button>` : ''}
          <button onclick="marquerMailNonLu(${d.uid})" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">Marquer non lu</button>
          <button onclick="mailVersProspect()" class="px-3 py-1.5 rounded-xl lym-sub font-semibold">🎯 Créer un prospect</button>
        </div>
        ${d.tronque ? '<p class="text-[11px] text-amber-500 mb-2">Message très lourd : seul le début est affiché ici.</p>' : ''}
        ${corps}${pj}`;
    }
    function mailReponseUrl(d, transfert) {
      const date = d.date ? new Date(d.date).toLocaleString('fr-FR') : '';
      const cite = (d.texte || '').slice(0, 1500).split('\n').map(l => '> ' + l).join('\n');
      const q = new URLSearchParams({ _task: 'mail', _action: 'compose',
        _to: transfert ? '' : (d.repondre_a || d.de_mail),
        _subject: (transfert ? 'Tr : ' : (/^re\s*:/i.test(d.objet) ? '' : 'Re : ')) + d.objet,
        _body: transfert ? `\n\n---------- Message transféré ----------\nDe : ${d.de} <${d.de_mail}>\nDate : ${date}\nObjet : ${d.objet}\n\n${(d.texte || '').slice(0, 4000)}`
                         : `\n\n\nLe ${date}, ${d.de} a écrit :\n${cite}` });
      return 'https://webmail.amen.fr/?' + q.toString().replace(/\+/g, '%20');
    }
    function mailNouveau() { window.open('https://webmail.amen.fr/?_task=mail&_action=compose', '_blank', 'noopener'); }
    async function marquerMailNonLu(uid) {
      try { const d = await mailApi('marquer', { uid, lu: false }); if (!d.ok) throw 0; } catch (e) { showToast('Impossible de marquer ce message.'); return; }
      const m = mailData && mailData.messages.find(x => x.uid === uid);
      if (m && m.lu) { m.lu = false; mailData.non_lus++; mailPastilles(mailData.non_lus); }
      mailOuvert = null; renderMailList();
      document.getElementById('mail-reader').innerHTML = '<p class="text-muted text-sm">Message marqué comme non lu.</p>';
    }
    function mailVersProspect() {
      const d = document.getElementById('mail-reader')._mail; if (!d) return;
      const p = { id: 'pr_' + Date.now(), mode: 'simple', name: d.de || d.de_mail, sector: 'Activité locale', city: 'Bergerac / Dordogne',
                  email: d.de_mail, phone: '', website: '', budget: 790, relance: addMonthStr(new Date().toISOString().slice(0, 10)),
                  status: 'Nouveau', highlights: 'E-mail reçu le ' + (d.date ? new Date(d.date).toLocaleDateString('fr-FR') : '') + ' : ' + d.objet + '\n\n' + (d.texte || '').slice(0, 800) };
      try { db.prospects.unshift(p); saveDB(); refreshAllUI(); showToast('Prospect créé : ' + p.name); }
      catch (e) { showToast('Création du prospect impossible.'); }
    }
    function showMailSetup(on, annulable = true) {
      document.getElementById('mail-setup').classList.toggle('hidden', !on);
      const cfgOk = !!(mailData && mailData.ok);
      document.getElementById('mail-main').classList.toggle('hidden', on || !cfgOk);
      document.getElementById('mail-cfg-annuler').classList.toggle('hidden', !(on && annulable && cfgOk));
      document.getElementById('mail-cfg-oublier').classList.toggle('hidden', !(on && cfgOk));
      if (on && mailData && mailData.serveur) {
        document.getElementById('mail-cfg-serveur').value = mailData.serveur;
        document.getElementById('mail-cfg-port').value = mailData.port;
        document.getElementById('mail-cfg-adresse').value = mailData.adresse;
      }
    }
    async function saveMailConfig(ev) {
      ev.preventDefault();
      const msg = document.getElementById('mail-cfg-msg'), btn = document.getElementById('mail-cfg-btn');
      btn.disabled = true; msg.className = 'min-h-[1em] text-muted'; msg.textContent = 'Connexion au serveur de messagerie…';
      let d;
      try {
        d = await mailApi('config', { adresse: document.getElementById('mail-cfg-adresse').value.trim(), mdp: document.getElementById('mail-cfg-mdp').value,
                                      serveur: document.getElementById('mail-cfg-serveur').value.trim(), port: +document.getElementById('mail-cfg-port').value });
      } catch (e) { d = { ok: false, erreur: 'Connexion impossible.' }; }
      btn.disabled = false;
      if (!d.ok) { msg.className = 'min-h-[1em] text-rose-500'; msg.textContent = '⚠️ ' + (d.erreur || 'Échec de la connexion.'); return; }
      document.getElementById('mail-cfg-mdp').value = '';
      msg.className = 'min-h-[1em] text-emerald-500'; msg.textContent = '✅ Boîte connectée.';
      mailVuMax = null; document.getElementById('mail-setup').classList.add('hidden');
      document.getElementById('mail-main').classList.remove('hidden');
      await loadMails(); showMailSetup(false);
    }
    async function forgetMailConfig() {
      if (!confirm('Déconnecter la boîte mail du Centre de Commandement ? (Vos e-mails restent sur le serveur Amen.)')) return;
      try { await mailApi('oublier', {}); } catch (e) {}
      mailData = null; mailVuMax = null; document.getElementById('mail-list').innerHTML = '';
      document.getElementById('mail-reader').innerHTML = '<p class="text-muted text-sm">Sélectionnez un message pour le lire.</p>';
      loadMails();
    }

    // ---- Store : ventes Stripe importées automatiquement + demandes de rétractation ----
    let storeSrv = { ventes: [], retractations: [] };
    async function loadStoreServeur() {
      let d;
      try {
        const r = await fetch('/admin-acces.php?api=store', { credentials: 'same-origin', cache: 'no-store' });
        if (r.status === 401) return;
        d = await r.json();
      } catch (e) { return; }
      if (!d || !d.ok) return;
      storeSrv = d;
      importerVentesStripe(d.ventes || []);
      importerVentesTournee(d.tournee || []);
      renderAbonnesTournee();
      renderRetractations();
      renderOffertes();
    }
    function importerVentesStripe(ventes) {
      db.storeOrders = db.storeOrders || [];
      const app = (db.storeApps || []).find(a => a.id === 'volt-dj');
      let nouvelles = 0, modif = false;
      ventes.filter(v => /^stripe/.test(v.env) && v.env !== 'stripe-test').forEach(v => {
        const id = 'stripe_' + v.id;
        let o = db.storeOrders.find(x => x.id === id);
        if (!o) {
          o = { id, appId: 'volt-dj', appName: 'VoltDJ', amount: v.montant != null ? v.montant : (app ? Number(app.price) : 9.9), customer: v.email || 'Client Store',
                date: new Date(v.date).toLocaleDateString('fr-FR'), dateIso: v.date.slice(0, 10), source: 'Stripe (automatique)', rembourse: false };
          db.storeOrders.unshift(o); if (app) app.sales = (Number(app.sales) || 0) + 1;
          nouvelles++; modif = true;
        }
        if (v.statut === 'refunded' && !o.rembourse) {
          o.rembourse = true; o.rembourseLe = (v.rembourse_le || new Date().toISOString()).slice(0, 10);
          if (app && app.sales > 0) app.sales = Number(app.sales) - 1;
          modif = true;
        }
      });
      if (nouvelles) {
        db.unreadStoreSalesCount = (Number(db.unreadStoreSalesCount) || 0) + nouvelles;
        db.lastStoreSaleLabel = nouvelles > 1 ? nouvelles + ' nouvelles ventes VoltDJ' : 'Nouvelle vente VoltDJ (' + eur(db.storeOrders[0].amount) + ')';
        showToast('🛍️ ' + db.lastStoreSaleLabel + ' ajoutée(s) automatiquement');
      }
      if (modif) saveDB();
      const pill = document.getElementById('live-sale-notif-pill');
      if (pill) {
        const n = Number(db.unreadStoreSalesCount) || 0;
        pill.classList.toggle('hidden', !n);
        document.getElementById('live-sale-notif-text').textContent = n ? (db.lastStoreSaleLabel || n + ' nouvelle(s) vente(s)') : '';
      }
    }
    // ---- Tournée : chaque paiement Stripe (achat puis renouvellements) devient une vente Store et une ligne du livre des recettes ----
    const TOURNEE_APPS = { mensuel: { id: 'tournee-mensuel', name: 'Tournée · abonnement mensuel', price: 24 }, annuel: { id: 'tournee-annuel', name: 'Tournée · abonnement annuel', price: 240 } };
    function appTournee(formule) {
      const def = TOURNEE_APPS[formule] || TOURNEE_APPS.mensuel;
      db.storeApps = db.storeApps || [];
      let a = db.storeApps.find(x => x.id === def.id);
      if (!a) { a = { id: def.id, name: def.name, category: 'Artisans & services', price: def.price, sales: 0 }; db.storeApps.push(a); }
      return a;
    }
    function importerVentesTournee(licences) {
      db.storeOrders = db.storeOrders || [];
      let nouvelles = 0, modif = false, derniere = null;
      licences.filter(l => l.env === 'stripe-production').forEach(l => {
        (l.paiements || []).forEach((p, i) => {
          if (!p.id) return;
          const app = appTournee(l.formule), id = 'stripe_trn_' + p.id;
          let o = db.storeOrders.find(x => x.id === id);
          if (!o) {
            o = { id, appId: app.id, appName: i === 0 ? app.name : app.name.replace('abonnement', 'renouvellement'), amount: Math.round(Number(p.montant) || 0) / 100,
                  customer: l.email || 'Client Store', date: new Date(p.date).toLocaleDateString('fr-FR'), dateIso: p.date.slice(0, 10), source: 'Stripe (automatique)', rembourse: false };
            db.storeOrders.unshift(o); app.sales = (Number(app.sales) || 0) + 1;
            nouvelles++; modif = true; derniere = o;
          }
          if (p.rembourse && !o.rembourse) {
            o.rembourse = true; o.rembourseLe = String(p.rembourse).slice(0, 10);
            o.montantRembourse = p.montant_rembourse != null ? Math.round(Number(p.montant_rembourse)) / 100 : o.amount;
            if (o.montantRembourse >= o.amount && app.sales > 0) app.sales = Number(app.sales) - 1;
            modif = true;
          }
        });
      });
      if (nouvelles) {
        db.unreadStoreSalesCount = (Number(db.unreadStoreSalesCount) || 0) + nouvelles;
        db.lastStoreSaleLabel = nouvelles > 1 ? nouvelles + ' nouveaux paiements Tournée' : derniere.appName + ' (' + eur(derniere.amount) + ')';
        showToast('🛠️ ' + db.lastStoreSaleLabel + ' ajouté(s) automatiquement');
        const pill = document.getElementById('live-sale-notif-pill');
        if (pill) { pill.classList.remove('hidden'); document.getElementById('live-sale-notif-text').textContent = db.lastStoreSaleLabel; }
      }
      if (modif) saveDB();
    }
    function renderAbonnesTournee() {
      const box = document.getElementById('tournee-abos'); if (!box) return;
      const esc = freqEsc, maintenant = new Date();
      const l = (storeSrv.tournee || []).filter(x => x.env !== 'stripe-test');
      const actifs = l.filter(x => x.statut === 'active' && (!x.jusqua || new Date(x.jusqua) > maintenant));
      const mrr = actifs.reduce((s, x) => s + (x.formule === 'annuel' ? 20 : x.formule === 'mensuel' ? 24 : 0), 0);
      const encaisse = l.reduce((s, x) => s + (x.paiements || []).reduce((t, p) => t + (Number(p.montant) || 0) - (Number(p.montant_rembourse) || 0), 0), 0) / 100;
      const nbM = actifs.filter(x => x.formule === 'mensuel').length, nbA = actifs.filter(x => x.formule === 'annuel').length;
      document.getElementById('tournee-kpi').innerHTML = `
        <div class="p-3 rounded-xl lym-sub"><div class="text-[11px] text-muted">Abonnés actifs</div><div class="font-display text-xl font-bold font-mono">${actifs.length}</div><div class="text-[11px] text-muted">${nbM} mensuel(s) · ${nbA} annuel(s)</div></div>
        <div class="p-3 rounded-xl lym-sub"><div class="text-[11px] text-muted">Revenu mensuel récurrent</div><div class="font-display text-xl font-bold font-mono">${eur(mrr)}</div><div class="text-[11px] text-muted">annuel compté 20 €/mois</div></div>
        <div class="p-3 rounded-xl lym-sub"><div class="text-[11px] text-muted">Encaissé depuis le début</div><div class="font-display text-xl font-bold font-mono">${eur(encaisse)}</div><div class="text-[11px] text-muted">remboursements déduits</div></div>`;
      const etat = x => x.statut === 'refunded' ? '<span class="text-rose-500 font-bold">remboursée</span>' : x.statut === 'termine' ? '<span class="text-muted font-bold">terminée</span>'
        : (x.jusqua && new Date(x.jusqua) < maintenant) ? '<span class="text-amber-500 font-bold">échéance dépassée</span>' : '<span class="text-emerald-500 font-bold">active</span>';
      box.innerHTML = l.length ? l.slice(0, 100).map(x => {
        const nb = (x.paiements || []).length;
        return `<div class="p-2.5 rounded-xl lym-sub flex flex-wrap items-center justify-between gap-2 text-xs">
          <div><b>${esc(x.email || 'sans e-mail')}</b> · ${x.formule === 'annuel' ? 'annuel' : x.formule === 'mensuel' ? 'mensuel' : esc(x.formule)} · ${etat(x)}
            <div class="text-[11px] text-muted">Depuis le ${new Date(x.creee).toLocaleDateString('fr-FR')} · ${nb} paiement(s)${x.jusqua ? ' · payé jusqu’au ' + new Date(x.jusqua).toLocaleDateString('fr-FR') : ''} · ${x.entreprises ? 'activée' : 'pas encore activée'} · <span class="font-mono">${esc(x.cle)}</span></div></div>
          <a href="https://dashboard.stripe.com/search?query=${encodeURIComponent(x.email || '')}" target="_blank" rel="noopener" class="text-[11px] text-accent font-semibold hover:underline">Voir dans Stripe ↗</a>
        </div>`;
      }).join('') : '<p class="text-[11px] text-muted">Aucun abonnement Tournée pour l’instant. Chaque achat et chaque renouvellement payés dans Stripe apparaissent ici automatiquement.</p>';
    }
    function renderRetractations() {
      const list = storeSrv.retractations || [];
      const aTraiter = list.filter(r => r.statut === 'a_traiter');
      const pill = document.getElementById('retract-pill');
      if (pill) { pill.classList.toggle('hidden', !aTraiter.length); pill.classList.toggle('flex', !!aTraiter.length);
        document.getElementById('retract-pill-text').textContent = aTraiter.length + (aTraiter.length > 1 ? ' rétractations à rembourser' : ' rétractation à rembourser'); }
      const box = document.getElementById('retract-list'); if (!box) return;
      document.getElementById('retract-card').classList.toggle('hidden', !list.length);
      const esc = freqEsc;
      box.innerHTML = list.slice(0, 30).map(r => {
        const recue = new Date(r.recue), limite = new Date(recue.getTime() + 14 * 86400000);
        const jours = Math.ceil((limite - new Date()) / 86400000);
        const etat = r.statut === 'rembourse' ? '<span class="text-emerald-500 font-bold">✓ Remboursée</span>' : r.statut === 'classe' ? '<span class="text-muted">Classée</span>'
          : `<span class="${jours <= 3 ? 'text-rose-500' : 'text-amber-500'} font-bold">À rembourser avant le ${limite.toLocaleDateString('fr-FR')} (${jours > 0 ? jours + ' j' : 'délai dépassé'})</span>`;
        const achat = r.achat_trouve ? `achat du ${new Date(r.achat_date).toLocaleDateString('fr-FR')}${r.achat_montant != null ? ' · ' + eur(r.achat_montant) : ''}${r.dans_delai === false ? ' · <b class="text-rose-500">hors délai de 14 jours</b>' : ''}` : '<span class="text-amber-500">achat non retrouvé automatiquement : vérifier dans Stripe</span>';
        return `<div class="p-3 rounded-xl lym-sub text-xs space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2"><span><b>${esc(r.nom)}</b> · ${esc(r.email)} · <span class="font-mono text-muted">${esc(r.id)}</span></span>${etat}</div>
          <div class="text-muted">Reçue le ${recue.toLocaleString('fr-FR')} · ${esc(r.produit)} · ${achat}${r.motif ? ' · « ' + esc(r.motif) + ' »' : ''}</div>
          ${r.statut === 'a_traiter' ? `<div class="flex flex-wrap gap-1.5 pt-1">
            <a href="https://dashboard.stripe.com/search?query=${encodeURIComponent(r.email)}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold">Rembourser dans Stripe ↗</a>
            <button onclick="statutRetractation('${esc(r.id)}','rembourse')" class="px-3 py-1.5 rounded-lg lym-card font-semibold">✓ Marquer remboursée</button>
            <button onclick="statutRetractation('${esc(r.id)}','classe')" class="px-3 py-1.5 rounded-lg lym-card font-semibold text-muted">Classer sans suite</button></div>` : ''}
        </div>`;
      }).join('');
    }
    function renderOffertes() {
      const box = document.getElementById('offrir-liste'); if (!box) return;
      const l = (storeSrv.ventes || []).filter(v => v.env === 'offerte');
      box.innerHTML = l.length ? '<div class="font-semibold">Licences déjà offertes :</div>' + l.slice(0, 20).map(v =>
        `<div>${new Date(v.date).toLocaleDateString('fr-FR')} · ${freqEsc(v.nom || '')} ${freqEsc(v.email || 'sans e-mail')}${v.statut !== 'active' ? ' · <b class="text-rose-500">désactivée</b>' : ''}</div>`).join('') : '';
    }
    async function offrirLicence(envoyer) {
      const email = document.getElementById('offrir-email').value.trim();
      const nom = document.getElementById('offrir-nom').value.trim();
      const mot = document.getElementById('offrir-mot').value.trim();
      if (envoyer && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { showToast('Indiquez une adresse e-mail valide.'); return; }
      if (!confirm(envoyer ? `Offrir une licence VoltDJ à ${email} ?` : 'Créer une clé de licence offerte (sans envoi d’e-mail) ?')) return;
      let d;
      try {
        const r = await fetch('/admin-acces.php?api=store&a=offrir', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email, nom, mot, envoyer }) });
        d = await r.json();
      } catch (e) { d = null; }
      if (!d || !d.ok) { showToast((d && d.erreur) || 'Création de la licence impossible.'); return; }
      const res = document.getElementById('offrir-resultat');
      res.classList.remove('hidden');
      res.innerHTML = `Clé créée : <b class="font-mono select-all">${freqEsc(d.cle)}</b> · ` + (envoyer ? (d.envoye ? '<span class="text-emerald-500 font-bold">✓ envoyée par e-mail</span>' : '<span class="text-rose-500 font-bold">e-mail non parti : copiez la clé et envoyez-la vous-même</span>') : 'à transmettre vous-même') +
        `<div class="text-muted mt-1">Lien d’activation : <span class="font-mono select-all">https://lymna.fr/store/voltdj/app/?k=${encodeURIComponent(d.cle)}</span></div>`;
      document.getElementById('offrir-email').value = ''; document.getElementById('offrir-nom').value = ''; document.getElementById('offrir-mot').value = '';
      showToast('🎁 Licence offerte créée.');
      loadStoreServeur();
    }
    async function statutRetractation(id, statut) {
      if (statut === 'classe' && !confirm('Classer cette demande sans remboursement ? (À réserver aux demandes hors délai ou en double.)')) return;
      try {
        const r = await fetch('/admin-acces.php?api=store&a=statut', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, statut }) });
        if (!(await r.json()).ok) throw 0;
      } catch (e) { showToast('Mise à jour impossible.'); return; }
      const d = storeSrv.retractations.find(x => x.id === id); if (d) d.statut = statut;
      renderRetractations(); showToast(statut === 'rembourse' ? 'Rétractation marquée remboursée.' : 'Demande classée.');
    }

    // ---- Livre des recettes (obligatoire en micro-entreprise) & seuil de franchise de TVA ----
    const TVA_SEUIL = 37500, TVA_SEUIL_MAJORE = 41250;   // prestations de services, seuils 2026 (art. 293 B du CGI)
    let livreAnnee = new Date().getFullYear();
    function dateFrVersIso(fr) { const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(fr || ''); return m ? `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}` : ''; }
    function recettes(annee) {
      const out = [];
      (db.documents || []).filter(d => d.type === 'facture' && d.paid).forEach(d => {
        const date = d.paidDate || d.date;
        out.push({ date, ref: d.numero, client: d.client || '', nature: (d.lines && d.lines[0] && d.lines[0].desc) || (isInvoiceSubscription(d) ? 'Maintenance (abonnement)' : 'Prestation'),
                   mode: d.modeReglement || 'Virement', montant: Number(d.total) || 0 });
      });
      (db.storeOrders || []).forEach(o => {
        const date = o.dateIso || dateFrVersIso(o.date);
        if (!date) return;
        out.push({ date, ref: String(o.id).startsWith('stripe_') ? 'Stripe ' + String(o.id).slice(7, 27) : o.id, client: o.customer || 'Client Store',
                   nature: 'Vente logiciel ' + (o.appName || ''), mode: 'Carte bancaire (Stripe)', montant: Number(o.amount) || 0 });
        if (o.rembourse && o.rembourseLe) out.push({ date: o.rembourseLe, ref: 'Remboursement', client: o.customer || 'Client Store', nature: 'Remboursement ' + (o.appName || ''), mode: 'Carte bancaire (Stripe)', montant: -(Number(o.montantRembourse != null ? o.montantRembourse : o.amount) || 0) });
      });
      return out.filter(r => !annee || r.date.slice(0, 4) === String(annee)).sort((a, b) => a.date.localeCompare(b.date));
    }
    function caAnnee(annee) { return Math.round(recettes(annee).reduce((s, r) => s + r.montant, 0) * 100) / 100; }
    function etatTVA() {
      const an = new Date().getFullYear(), ca = caAnnee(an), caPrec = caAnnee(an - 1);
      const jour = Math.max(1, Math.ceil((new Date() - new Date(an, 0, 1)) / 86400000));
      const projection = Math.round(ca / jour * 365);
      const pct = ca / TVA_SEUIL * 100;
      let niveau = 'ok', msg = `Vous êtes à ${Math.round(pct)} % du seuil de franchise. Rien à faire.`;
      if (caPrec > TVA_SEUIL) { niveau = 'alerte'; msg = `Votre CA ${an - 1} (${eur(caPrec)}) a dépassé ${eur(TVA_SEUIL)} : la franchise de TVA ne s’applique plus en ${an}. Vérifiez votre situation avec impots.gouv.fr ou votre comptable.`; }
      else if (ca > TVA_SEUIL_MAJORE) { niveau = 'alerte'; msg = `Seuil majoré de ${eur(TVA_SEUIL_MAJORE)} dépassé : la TVA est due dès le jour du dépassement. Facturez désormais avec TVA et contactez votre service des impôts.`; }
      else if (ca > TVA_SEUIL) { niveau = 'alerte'; msg = `Seuil de ${eur(TVA_SEUIL)} dépassé : franchise maintenue cette année tant que vous restez sous ${eur(TVA_SEUIL_MAJORE)}, mais TVA à facturer à partir du 1er janvier ${an + 1}.`; }
      else if (pct >= 80) { niveau = 'attention'; msg = `Attention : ${Math.round(pct)} % du seuil de franchise atteint. Au-delà de ${eur(TVA_SEUIL)} cette année, vous facturerez la TVA à partir de l’an prochain (dès le dépassement au-delà de ${eur(TVA_SEUIL_MAJORE)}).`; }
      else if (projection > TVA_SEUIL) { niveau = 'attention'; msg = `À ce rythme, vous atteindriez environ ${eur(projection)} sur l’année, au-delà du seuil de ${eur(TVA_SEUIL)}. À surveiller.`; }
      return { an, ca, caPrec, pct, projection, niveau, msg };
    }
    function renderJaugeTVA() {
      const el = document.getElementById('tva-jauge'); if (!el) return;
      const t = etatTVA();
      const echelle = TVA_SEUIL_MAJORE * 1.1, w = v => Math.min(100, v / echelle * 100);
      const coul = t.niveau === 'alerte' ? 'bg-rose-500' : t.niveau === 'attention' ? 'bg-amber-500' : 'bg-emerald-500';
      el.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <h3 class="font-display text-sm font-bold">🧮 Seuil de franchise de TVA ${t.an} <span class="text-muted font-normal">(prestations de services)</span></h3>
          <span class="font-mono text-sm font-bold">${eur(t.ca)} <span class="text-muted font-normal">/ ${eur(TVA_SEUIL)}</span></span></div>
        <div class="relative h-3 rounded-full bg-slate-500/20 overflow-visible">
          <div class="${coul} h-3 rounded-full transition-all" style="width:${w(t.ca)}%"></div>
          <div class="absolute -top-1 h-5 border-l-2 border-amber-500" style="left:${w(TVA_SEUIL)}%" title="Seuil ${eur(TVA_SEUIL)}"></div>
          <div class="absolute -top-1 h-5 border-l-2 border-rose-500" style="left:${w(TVA_SEUIL_MAJORE)}%" title="Seuil majoré ${eur(TVA_SEUIL_MAJORE)}"></div>
        </div>
        <div class="flex justify-between text-[10px] text-muted mt-1"><span>0 €</span><span>seuil ${eur(TVA_SEUIL)} · majoré ${eur(TVA_SEUIL_MAJORE)}</span></div>
        <p class="text-xs mt-2 ${t.niveau === 'alerte' ? 'text-rose-500 font-semibold' : t.niveau === 'attention' ? 'text-amber-500 font-semibold' : 'text-muted'}">${t.msg}</p>
        <p class="text-[11px] text-muted mt-1">CA encaissé ${t.an - 1} : ${eur(t.caPrec)} · projection ${t.an} : ${eur(t.projection)} · calcul sur les recettes du livre ci-dessous (factures payées + ventes Store).</p>`;
    }
    function renderLivreRecettes() {
      const box = document.getElementById('livre-recettes'); if (!box) return;
      const ans = new Set([new Date().getFullYear()]); recettes().forEach(r => ans.add(Number(r.date.slice(0, 4))));
      const sel = document.getElementById('livre-annee');
      sel.innerHTML = [...ans].sort((a, b) => b - a).map(a => `<option value="${a}" ${a === livreAnnee ? 'selected' : ''}>${a}</option>`).join('');
      const rows = recettes(livreAnnee);
      const mois = Array.from({ length: 12 }, () => 0); rows.forEach(r => mois[Number(r.date.slice(5, 7)) - 1] += r.montant);
      const trim = [0, 1, 2, 3].map(q => mois.slice(q * 3, q * 3 + 3).reduce((a, b) => a + b, 0));
      const nomsMois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
      const esc = freqEsc;
      box.innerHTML = `<div class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-12 gap-1.5 text-center text-[11px] mb-3">${mois.map((m, i) => `<div class="p-2 rounded-lg lym-sub"><div class="text-muted">${nomsMois[i]}</div><div class="font-mono font-bold">${Math.round(m)} €</div></div>`).join('')}</div>
        <p class="text-[11px] text-muted mb-3">Par trimestre (déclaration URSSAF) : ${trim.map((t, i) => `T${i + 1} <b class="font-mono">${eur(t)}</b>`).join(' · ')} · Total ${livreAnnee} : <b class="font-mono">${eur(rows.reduce((s, r) => s + r.montant, 0))}</b></p>
        <div class="overflow-x-auto"><table class="w-full text-xs"><thead><tr class="text-left text-muted border-b border-slate-500/20"><th class="py-2 pr-2">Date d’encaissement</th><th class="pr-2">Référence</th><th class="pr-2">Client</th><th class="pr-2">Nature</th><th class="pr-2">Règlement</th><th class="text-right">Montant</th></tr></thead>
        <tbody>${rows.length ? rows.map(r => `<tr class="border-b border-slate-500/10"><td class="py-1.5 pr-2 font-mono">${fmtDateFr(r.date)}</td><td class="pr-2 font-mono">${esc(r.ref)}</td><td class="pr-2">${esc(r.client)}</td><td class="pr-2">${esc(r.nature)}</td><td class="pr-2">${esc(r.mode)}</td><td class="text-right font-mono ${r.montant < 0 ? 'text-rose-500' : ''}">${eur(r.montant)}</td></tr>`).join('') : '<tr><td colspan="6" class="py-4 text-center text-muted">Aucune recette encaissée en ' + livreAnnee + '.</td></tr>'}</tbody></table></div>`;
    }
    function exportComptaCSV() {
      const rows = [['Date encaissement', 'Reference piece', 'Client', 'Nature', 'Mode de reglement', 'Montant EUR']];
      recettes(livreAnnee).forEach(r => rows.push([r.date, r.ref, r.client, r.nature, r.mode, r.montant.toFixed(2).replace('.', ',')]));
      const csv = '﻿' + rows.map(r => r.map(c => '"' + String(c).replace(/"/g, '""') + '"').join(';')).join('\r\n');
      const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
      a.download = `Livre-des-recettes-${livreAnnee}-Lymna.csv`; a.click();
    }
    function imprimerLivreRecettes() {
      const rows = recettes(livreAnnee), e = db.entreprise || {}, esc = freqEsc;
      const total = rows.reduce((s, r) => s + r.montant, 0);
      const w = window.open('', '_blank');
      if (!w) { showToast('Autorisez les fenêtres pour imprimer.'); return; }
      w.document.write(`<!doctype html><html lang="fr"><meta charset="utf-8"><title>Livre des recettes ${livreAnnee} — ${esc(e.nom)}</title>
        <style>body{font:12px Arial,sans-serif;margin:24px;color:#111}h1{font-size:18px;margin:0 0 4px}p{margin:2px 0 12px;color:#444}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:5px 6px;text-align:left}th{background:#f1f5f9}td.m{text-align:right;white-space:nowrap}tfoot td{font-weight:bold}</style>
        <h1>Livre des recettes ${livreAnnee}</h1><p>${esc(e.exploitant)} — ${esc(e.nom)} — SIRET ${esc(e.siret)} — ${esc(e.adresse)} — ${esc(e.tva)}</p>
        <table><thead><tr><th>Date d’encaissement</th><th>Référence de la pièce</th><th>Client</th><th>Nature</th><th>Mode de règlement</th><th>Montant</th></tr></thead><tbody>
        ${rows.map(r => `<tr><td>${fmtDateFr(r.date)}</td><td>${esc(r.ref)}</td><td>${esc(r.client)}</td><td>${esc(r.nature)}</td><td>${esc(r.mode)}</td><td class="m">${eur(r.montant)}</td></tr>`).join('')}
        </tbody><tfoot><tr><td colspan="5">Total ${livreAnnee}</td><td class="m">${eur(total)}</td></tr></tfoot></table><script>window.onload=()=>window.print()<\/script>`);
      w.document.close();
    }

    // ---- Automatismes (rappels RDV, relances, surveillance) exécutés par le serveur ----
    let autoEtat = null;
    async function loadAuto() {
      try {
        const r = await fetch('/admin-acces.php?api=auto', { credentials: 'same-origin', cache: 'no-store' });
        if (r.status === 401) return;
        autoEtat = await r.json();
      } catch (e) { return; }
      // les relances envoyées automatiquement apparaissent sur les factures
      let modif = false;
      Object.entries(autoEtat.relances || {}).forEach(([id, st]) => {
        const f = (db.documents || []).find(d => d.id === id); if (!f) return;
        if (st.r1 && !f.relance1Le) { f.relance1Le = st.r1; modif = true; }
        if (st.r2 && !f.relance2Le) { f.relance2Le = st.r2; modif = true; }
      });
      if (modif) saveDB();
      renderAuto(); renderGlobalAlerts();
      // Sans tâche planifiée : les automatismes tournent à l'ouverture du Centre, au plus une fois par heure
      const der = autoEtat && autoEtat.derniere_execution;
      if (autoEtat && autoEtat.ok && !autoAutoFait && (!der || Date.now() - new Date(der.date) > 3600000)) { autoAutoFait = true; autoLancer(true); }
    }
    let autoAutoFait = false;
    function autoToggle(cle, val) {
      db.automations = { ...(db.automations || {}), [cle]: val };
      saveDB(); renderAuto();
      showToast(val ? 'Automatisme activé (pris en compte à la prochaine exécution).' : 'Automatisme désactivé.');
    }
    async function autoLancer(discret) {
      const b = document.getElementById('auto-lancer'); if (b) { b.disabled = true; b.textContent = 'Exécution…'; }
      if (sync.dirty) await syncEnvoyer();
      try {
        const r = await fetch('/admin-acces.php?api=auto&a=lancer', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' });
        const j = await r.json();
        if (!discret || !j.ok || j.rappels || j.relances) showToast(j.ok ? `✅ Fait : ${j.rappels} rappel(s), ${j.relances} relance(s), surveillance ${j.surveillance ? 'vérifiée' : '—'}` : 'Échec : ' + (j.erreur || ''));
      } catch (e) { if (!discret) showToast('Exécution impossible (hors ligne ?)'); }
      await loadAuto();
    }
    async function autoNouvelleCle() {
      if (!confirm('Créer une nouvelle adresse secrète ? L’ancienne cessera de fonctionner : il faudra mettre à jour la tâche planifiée.')) return;
      await fetch('/admin-acces.php?api=auto&a=nouvelle_cle', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' });
      loadAuto();
    }
    function renderAuto() {
      const el = document.getElementById('auto-card'); if (!el) return;
      const a = db.automations || {}, e = autoEtat || {}, s = e.sante || {}, esc = freqEsc;
      const etat = (x, okTxt) => !x ? '<span class="text-muted">pas encore vérifié</span>' : x.ok === null || x.ok === undefined ? `<span class="text-muted">${esc(x.erreur || 'non disponible')}</span>` : x.ok === false ? `<span class="text-rose-500 font-bold">⚠️ ${esc(x.erreur || 'problème')}</span>` : `<span class="text-emerald-500 font-semibold">✓ ${okTxt}</span>`;
      const sw = (cle, label, desc, on) => `<label class="flex items-start gap-3 p-3 rounded-xl lym-sub cursor-pointer"><input type="checkbox" ${on ? 'checked' : ''} onchange="autoToggle('${cle}', this.checked)" class="mt-0.5 w-4 h-4 accent-cyan-500"><span><b class="text-xs">${label}</b><span class="block text-[11px] text-muted">${desc}</span></span></label>`;
      const der = e.derniere_execution;
      const retard = false;   // plus de tâche planifiée : exécution automatique à l'ouverture du Centre
      el.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="font-display text-base font-bold">⚙️ Automatismes & surveillance du site</h2>
          <button id="auto-lancer" onclick="autoLancer()" class="px-3.5 py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs">▶ Lancer maintenant</button></div>
        <div class="grid md:grid-cols-3 gap-2">
          ${sw('rappelsRdv', '📅 Rappel la veille des rendez-vous', 'E-mail envoyé au client la veille pour les RDV saisis dans le Centre dont le contact est une adresse e-mail (les réservations du site ont déjà leur rappel).', a.rappelsRdv)}
          ${sw('relancesFactures', '🔔 Relances des factures impayées', 'E-mail poli avec votre RIB 7 jours après l’échéance (30 j), puis un second rappel 21 jours après ; vous êtes prévenu si rien n’est réglé.', a.relancesFactures)}
          ${sw('surveillance', '🛡️ Surveillance de lymna.fr', 'Page d’accueil, certificat HTTPS (alerte 14 j avant) et nom de domaine (alerte 30 j avant) : alerte par e-mail et sur le téléphone.', a.surveillance !== false)}
        </div>
        <div class="grid md:grid-cols-3 gap-2 text-xs">
          <div class="p-3 rounded-xl lym-sub"><div class="text-muted text-[11px]">Page d’accueil</div>${etat(s.accueil, 'en ligne')}</div>
          <div class="p-3 rounded-xl lym-sub"><div class="text-muted text-[11px]">Certificat HTTPS</div>${s.certificat && s.certificat.expire ? etat(s.certificat, 'valide jusqu’au ' + fmtDateFr(s.certificat.expire.slice(0, 10)) + ' (' + s.certificat.jours + ' j)') : etat(s.certificat, '')}</div>
          <div class="p-3 rounded-xl lym-sub"><div class="text-muted text-[11px]">Nom de domaine lymna.fr</div>${s.domaine && s.domaine.expire ? etat(s.domaine, 'expire le ' + fmtDateFr(s.domaine.expire.slice(0, 10)) + ' (' + s.domaine.jours + ' j)') : etat(s.domaine, '')}</div>
        </div>
        <div class="p-3 rounded-xl ${retard ? 'bg-amber-500/10 border border-amber-400/40' : 'lym-sub'} text-[11px] space-y-1.5">
          <div>${der ? 'Dernière exécution : <b>' + new Date(der.date).toLocaleString('fr-FR') + '</b> (' + esc(der.source) + ')' : '<b>Jamais exécuté.</b>'}${retard ? ' — <b class="text-amber-500">pour que ça tourne tout seul, créez la tâche planifiée ci-dessous.</b>' : ''}</div>
          <div>Les automatismes s’exécutent <b>à chaque ouverture du Centre</b> (au plus une fois par heure), ou avec « Lancer maintenant ». Les rappels de rendez-vous partent aussi dès qu’un visiteur ouvre la page de réservation.</div>
          <details><summary class="cursor-pointer text-muted">Facultatif : adresse pour une tâche planifiée externe</summary>
          <div class="mt-1.5 flex flex-wrap items-center gap-2"><input readonly value="${esc(e.url_cron || '')}" class="flex-1 min-w-[220px] lym-input rounded-lg px-2 py-1 font-mono text-[10px]" onclick="this.select()">
            <button onclick="navigator.clipboard.writeText('${esc(e.url_cron || '')}');showToast('Adresse copiée')" class="px-2.5 py-1 rounded-lg lym-card font-semibold">Copier</button>
            <button onclick="autoNouvelleCle()" class="px-2.5 py-1 rounded-lg lym-card text-muted">Nouvelle clé</button></div></details>
        </div>
        <details class="text-xs"><summary class="cursor-pointer font-semibold">Journal des automatismes (${(e.journal || []).length})</summary>
          <div class="mt-2 space-y-1 max-h-64 overflow-y-auto">${(e.journal || []).map(j => `<div class="p-2 rounded-lg lym-sub"><span class="text-muted font-mono text-[10px]">${new Date(j.date).toLocaleString('fr-FR')}</span> ${j.type === 'alerte' ? '⚠️' : j.type === 'relance' ? '🔔' : '📅'} ${esc(j.texte)}</div>`).join('') || '<p class="text-muted">Rien pour l’instant.</p>'}</div></details>`;
    }

    function switchTab(tabId) {
      currentTab = tabId;
      document.querySelectorAll('.tab-section').forEach(s => s.classList.add('hidden'));
      const target = document.getElementById('tab-' + tabId);
      if (target) target.classList.remove('hidden');

      document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tabId));
      document.querySelectorAll('.mobile-nav-btn').forEach(b => {
        b.classList.toggle('text-accent', b.dataset.tab === tabId);
        b.classList.toggle('text-muted', b.dataset.tab !== tabId);
      });

      const meta = TAB_META[tabId];
      if (meta) {
        document.getElementById('header-title').textContent = meta[0];
        document.getElementById('header-subtitle').textContent = meta[1];
      }
      if (tabId === 'semaines') {
        setTimeout(() => { renderSocialCanvas(); suggestDynamicHashtags(); }, 30);
      }
      if (tabId === 'documents') populateDocEntitySelect();
      if (tabId === 'frequentation') loadFrequentation();
      if (tabId === 'mails') loadMails();
      if (tabId === 'veille-ia' && (!db.veilleMaj || Date.now() - db.veilleMaj > 3 * 3600000)) fetchLiveFrenchAINews(true);
      if (tabId === 'taches') loadAuto();
    }

    function openModal(id) {
      const el = document.getElementById(id);
      if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
    }
    function closeModal(id) {
      const el = document.getElementById(id);
      if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
    }

    function eur(n) {
      return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', minimumFractionDigits: n % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }).format(Number(n) || 0);
    }

    function fmtDateFr(iso) {
      if (!iso) return '—';
      try {
        return new Date(iso + 'T00:00:00').toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
      } catch (e) { return iso; }
    }

    // =========================================================
    // CALCULS FINANCIERS & RÉPARTITION
    // =========================================================
    function isInvoiceSubscription(inv) {
      if (!inv) return false;
      if (inv.isSubscription === true) return true;
      const desc = (inv.lines?.[0]?.desc || '').toLowerCase();
      return /maintenance|forfait|mensualit|abonnement|essentiel|confort|sérénité|serenite/.test(desc);
    }

    function computeFinances() {
      const invoices = (db.documents || []).filter(d => d.type === 'facture');
      const paidInvoices = invoices.filter(d => d.paid);
      const unpaidInvoices = invoices.filter(d => !d.paid);

      const paidAboInvoices = paidInvoices.filter(d => isInvoiceSubscription(d));
      const paidPureInvoices = paidInvoices.filter(d => !isInvoiceSubscription(d));

      const aboPaidAmount = paidAboInvoices.reduce((s, d) => s + (Number(d.total) || 0), 0);
      const purePaidAmount = paidPureInvoices.reduce((s, d) => s + (Number(d.total) || 0), 0);
      const paidAmount = paidInvoices.reduce((s, d) => s + (Number(d.total) || 0), 0);
      const unpaidAmount = unpaidInvoices.reduce((s, d) => s + (Number(d.total) || 0), 0);

      const storeRev = (db.storeApps || []).reduce((s, a) => s + ((Number(a.sales) || 0) * (Number(a.price) || 0)), 0);
      const mrr = (db.clients || []).filter(c => c.status === 'actif').reduce((s, c) => s + (PACK_PRICES[c.pack] || 0), 0);

      const caEncaisse = Math.round((paidAmount + storeRev) * 100) / 100;
      const urssafRate = Number(db.fiscal?.urssafRate) || 22.9;
      const urssaf = Math.round((caEncaisse * (urssafRate / 100)) * 100) / 100;
      const charges = Math.round((db.charges || []).reduce((s, c) => s + (Number(c.amount) || 0), 0) * 100) / 100;
      const net = Math.max(0, Math.round((caEncaisse - urssaf - charges) * 100) / 100);

      return {
        paidAmount, unpaidAmount, unpaidCount: unpaidInvoices.length, storeRev,
        purePaidAmount, aboPaidAmount, paidPureInvoices, paidAboInvoices,
        mrr, caEncaisse, urssaf, charges, net
      };
    }

    function renderGlobalAlerts() {
      const container = document.getElementById('global-alerts-container');
      if (!container) return;
      const now = Date.now();
      const today = new Date().toISOString().slice(0, 10);
      const alerts = [];

      // Détection automatique des RDV dans moins de 90 minutes pour envoyer le rappel H-1
      (db.rdvs || []).forEach(r => {
        const { start } = getRdvStartEndDates(r);
        const diffMin = Math.round((start.getTime() - now) / 60000);
        if (diffMin > 0 && diffMin <= 90) {
          alerts.push({
            urgent: true,
            text: `🔔 RAPPEL H-1 : ${r.title} dans ${diffMin} min (${r.time})`,
            action: `openRdvInvitationEmail('${r.id}', true)`,
            btnLabel: '✉️ Envoyer rappel H-1'
          });
        }
      });

      (db.documents || []).filter(d => d.type === 'facture' && !d.paid).forEach(f => {
        alerts.push({ tone: 'amber', text: `Facture en attente : ${f.numero} (${f.client} — ${eur(f.total)})`, tab: 'compta' });
      });

      try { const s = (autoEtat && autoEtat.sante) || {}; [['accueil', 'Site lymna.fr injoignable'], ['certificat', 'Certificat HTTPS à vérifier'], ['domaine', 'Nom de domaine à renouveler']].forEach(([k, t]) => { if (s[k] && s[k].ok === false) alerts.push({ tone: 'amber', text: '🛡️ ' + t, tab: 'taches' }); }); } catch (e) {}
      try { const t = etatTVA(); if (t.niveau !== 'ok') alerts.push({ tone: 'amber', text: `🧮 TVA : ${eur(t.ca)} encaissés en ${t.an} (${Math.round(t.pct)} % du seuil de franchise)`, tab: 'compta' }); } catch (e) {}
      (db.rdvs || []).filter(r => r.date >= today).slice(0, 2).forEach(r => {
        alerts.push({ tone: 'cyan', text: `RDV programmé : ${r.title} le ${fmtDateFr(r.date)} à ${r.time}`, tab: 'agenda' });
      });

      if (!alerts.length) {
        container.innerHTML = '';
        return;
      }

      container.innerHTML = `
        <div class="lym-card rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
          <div class="flex flex-wrap items-center gap-3">
            <span class="font-bold text-amber-500">⚡ À suivre (${alerts.length}) :</span>
            ${alerts.map(a => a.urgent
              ? `<button onclick="${a.action}" class="px-3 py-1.5 rounded-xl bg-amber-500 text-slate-950 font-bold animate-pulse">${a.text} → ${a.btnLabel}</button>`
              : `<button onclick="switchTab('${a.tab}')" class="px-2.5 py-1 rounded-lg lym-sub hover:border-cyan-400 text-left transition">${a.text}</button>`
            ).join('')}
          </div>
        </div>
      `;
    }

    // =========================================================
    // 1. DASHBOARD
    // =========================================================
    function renderDashboard() {
      const f = computeFinances();
      const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
      setTxt('kpi-ca', eur(f.caEncaisse));
      setTxt('kpi-ca-sub', `Pures : ${eur(f.purePaidAmount)} • Abos : ${eur(f.aboPaidAmount)} • Store : ${eur(f.storeRev)}`);
      setTxt('kpi-mrr', `${eur(f.mrr)}/mois`);
      setTxt('kpi-mrr-sub', `ARR annuel projeté : ${eur(f.mrr * 12)}/an`);
      setTxt('kpi-net', eur(f.net));
      setTxt('kpi-net-sub', `URSSAF : -${eur(f.urssaf)} • Charges : -${eur(f.charges)}`);

      const today = new Date().toISOString().slice(0, 10);
      const upcoming = (db.rdvs || []).filter(r => r.date >= today).sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time));
      setTxt('kpi-rdv-count', upcoming.length);
      setTxt('kpi-rdv-sub', upcoming[0] ? `Prochain : ${fmtDateFr(upcoming[0].date)} à ${upcoming[0].time}` : 'Aucun rendez-vous à venir');
      setTxt('kpi-annual-projection', `Rythme annualisé : ${eur(f.caEncaisse + f.mrr * 12)}/an`);

      setTxt('nav-badge-mrr', `${f.mrr}€`);
      setTxt('nav-badge-rdv', upcoming.length);
      setTxt('nav-badge-prospects', (db.prospects || []).length);
      setTxt('nav-badge-clients', (db.clients || []).length);
      setTxt('nav-badge-veille', (db.veilleIA || []).length);
      setTxt('nav-badge-store', (db.storeApps || []).reduce((s, a) => s + (Number(a.sales) || 0), 0));
      setTxt('nav-badge-docs', (db.documents || []).length);
      setTxt('nav-badge-taches', (db.taches || []).filter(t => !t.done).length);
      setTxt('site-availability-pill', `● ${db.siteControl.availability}`);

      const dashRdv = document.getElementById('dashboard-upcoming-rdv');
      if (dashRdv) {
        dashRdv.innerHTML = upcoming.length
          ? upcoming.slice(0, 3).map(r => `
            <div class="p-3 rounded-xl lym-sub flex items-center justify-between gap-2 text-xs">
              <div class="min-w-0">
                <div class="font-bold truncate">${r.title}</div>
                <div class="text-[11px] text-muted">${fmtDateFr(r.date)} à ${r.time} • ${r.contact || 'Agenda'}</div>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <button onclick="openRdvInvitationEmail('${r.id}', false)" class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-400 font-bold" title="Envoyer lien Meet + Agenda au client">✉️</button>
                ${r.link ? `<a href="${r.link}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-lg bg-sky-500/20 text-sky-400 font-bold">Meet ↗</a>` : ''}
              </div>
            </div>
          `).join('')
          : '<p class="text-xs text-muted">Aucun rendez-vous programmé. Cliquez sur « Agenda Meet & Fathom » pour planifier un créneau.</p>';
      }

      const canvas = document.getElementById('mrrChart');
      if (canvas && typeof Chart !== 'undefined') {
        if (mrrChartInstance) mrrChartInstance.destroy();
        const isDark = db.theme !== 'light';
        mrrChartInstance = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: ['Ventes Pures', 'Abos Encaissés', 'Store', 'En attente', 'URSSAF', 'Net Réel'],
            datasets: [{
              data: [f.purePaidAmount, f.aboPaidAmount, f.storeRev, f.unpaidAmount, f.urssaf, f.net],
              backgroundColor: ['#00f2fe', '#10b981', '#a855f7', '#f59e0b', '#f43f5e', '#0284c7'],
              borderRadius: 8
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
              x: { ticks: { color: isDark ? '#94a3b8' : '#475569', font: { size: 11 } }, grid: { display: false } },
              y: { ticks: { color: isDark ? '#94a3b8' : '#475569' }, grid: { color: 'rgba(148,163,184,0.12)' } }
            }
          }
        });
      }
    }

    // =========================================================
    // 2. AGENDA GOOGLE MEET, INVITATIONS CLIENT & FATHOM AI
    // =========================================================
    function setAgendaFilter(f) {
      agendaFilter = f;
      document.querySelectorAll('.agenda-filter-btn').forEach(btn => {
        const active = btn.dataset.af === f;
        btn.className = active
          ? 'agenda-filter-btn px-3.5 py-1.5 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-semibold'
          : 'agenda-filter-btn px-3.5 py-1.5 rounded-xl lym-card text-muted';
      });
      renderAgenda();
    }

    function saveDefaultMeetRoom() {
      const val = document.getElementById('default-meet-room-input')?.value.trim();
      db.siteControl.defaultMeetLink = meetPermanent(val);
      saveDB();
      showToast('Lien Google Meet par défaut enregistré !');
    }

    function renderAgenda() {
      const meetInp = document.getElementById('default-meet-room-input');
      if (meetInp && !meetInp.value) meetInp.value = db.siteControl.defaultMeetLink || '';

      const grid = document.getElementById('agenda-grid');
      if (!grid) return;
      const today = new Date().toISOString().slice(0, 10);
      let list = [...(db.rdvs || [])].sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time));
      if (agendaFilter === 'upcoming') list = list.filter(r => r.date >= today);
      if (agendaFilter === 'visio') list = list.filter(r => r.type === 'visio');
      if (agendaFilter === 'recorded') list = list.filter(r => Boolean(r.fathomLink));

      if (!list.length) {
        grid.innerHTML = `<div class="col-span-full lym-card rounded-2xl p-8 text-center text-xs text-muted">Aucun rendez-vous dans cette vue. Cliquez sur <strong>+ Ajouter un RDV</strong> pour planifier une visioconférence Google Meet.</div>`;
        return;
      }

      const typeBadges = {
        visio: '🎥 Google Meet + Fathom',
        telephone: '📞 Téléphone',
        surplace: '📍 Sur place',
        perso: '🗓️ Personnel / Autre'
      };

      grid.innerHTML = list.map(r => {
        const meetHref = r.link || (r.type === 'visio' ? meetPermanent(db.siteControl.defaultMeetLink) : '');
        const gcalHref = buildGoogleCalendarUrl(r);
        return `
        <div class="lym-card rounded-2xl p-5 flex flex-col justify-between space-y-3">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="px-2.5 py-0.5 rounded-full bg-sky-500/15 text-sky-400 font-semibold">${typeBadges[r.type] || '📅 RDV'}</span>
              <span class="font-mono font-bold">${fmtDateFr(r.date)} • ${r.time}</span>
            </div>
            <h3 class="font-display text-sm font-bold">${r.title}</h3>
            <p class="text-xs text-muted">Contact : <strong>${r.contact || '—'}</strong> • Source : ${r.source || 'Manuel'}</p>
            ${r.notes ? `<p class="text-xs text-muted lym-sub p-2.5 rounded-xl">${r.notes}</p>` : ''}

            <!-- Actions Invitation Client & Agenda (Google Calendar + .ics avec alarme 1h avant) -->
            <div class="p-2.5 rounded-xl lym-sub space-y-2">
              <div class="text-[10px] font-bold text-accent uppercase tracking-wider">Inviter & Rappel Client :</div>
              <div class="flex flex-wrap gap-1.5 text-[11px]">
                <button onclick="openRdvInvitationEmail('${r.id}', false)" class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-400 font-bold hover:opacity-90">
                  ✉️ Mail + Lien Meet
                </button>
                <button onclick="openRdvInvitationEmail('${r.id}', true)" class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-400 font-bold hover:opacity-90">
                  🔔 Rappel H-1
                </button>
                <a href="${gcalHref}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-lg bg-sky-500/15 text-sky-400 font-bold">
                  📅 Google Agenda ↗
                </a>
                <button onclick="downloadRdvICS('${r.id}')" class="px-2.5 py-1 rounded-lg lym-card font-semibold hover:border-cyan-400" title="Fichier Apple / Outlook / Google avec alarme 1h avant">
                  ⬇ .ics (H-1)
                </button>
              </div>
            </div>

            ${r.fathomLink ? `
              <div class="p-2.5 rounded-xl bg-purple-500/10 border border-purple-400/30 flex items-center justify-between gap-2 text-xs">
                <span class="text-purple-300 font-bold">🎙️ Replay Fathom enregistré</span>
                <a href="${r.fathomLink}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-lg bg-purple-500 text-white font-bold text-[11px]">Voir vidéo ↗</a>
              </div>
            ` : ''}
          </div>
          <div class="pt-3 border-t border-slate-500/20 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap gap-1.5">
              ${meetHref ? `<a href="${meetHref}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold">🎥 Google Meet ↗</a>` : ''}
              <button onclick="openFathomModal('${r.id}')" class="px-2.5 py-1.5 rounded-xl bg-purple-500/15 border border-purple-400/40 text-purple-400 font-bold hover:opacity-90">
                🎙️ ${r.fathomLink ? 'Éditer Fathom' : 'Lier Fathom'}
              </button>
            </div>
            <button onclick="deleteRdv('${r.id}')" class="text-muted hover:text-rose-500 px-2 py-1">Supprimer</button>
          </div>
        </div>
      `;
      }).join('');
    }

    function openFathomModal(rdvId) {
      const r = db.rdvs.find(x => x.id === rdvId);
      if (!r) return;
      document.getElementById('fathom-rdv-id').value = r.id;
      document.getElementById('fathom-meet-url').value = meetPermanent(r.link || db.siteControl.defaultMeetLink);
      document.getElementById('fathom-video-url').value = r.fathomLink || '';
      document.getElementById('fathom-summary-notes').value = r.notes || '';
      openModal('modal-fathom-record');
    }

    function saveFathomArchive(e) {
      e.preventDefault();
      const id = document.getElementById('fathom-rdv-id').value;
      const r = db.rdvs.find(x => x.id === id);
      if (!r) return;
      r.link = document.getElementById('fathom-meet-url').value.trim();
      r.fathomLink = document.getElementById('fathom-video-url').value.trim();
      r.notes = document.getElementById('fathom-summary-notes').value.trim();
      saveDB();
      closeModal('modal-fathom-record');
      showToast('🎙️ Enregistrement Fathom AI et lien Google Meet archivés !');
    }

    function saveRdv(e) {
      e.preventDefault();
      const title = document.getElementById('rdv-title').value.trim();
      const type = document.getElementById('rdv-type').value;
      let link = document.getElementById('rdv-link').value.trim();
      if (!link && type === 'visio') {
        link = meetPermanent(db.siteControl.defaultMeetLink);
      }
      const newId = 'rdv_' + Date.now();
      db.rdvs.push({
        id: newId,
        title,
        date: document.getElementById('rdv-date').value,
        time: document.getElementById('rdv-time').value,
        type,
        source: 'Saisie manuelle',
        contact: document.getElementById('rdv-contact').value.trim(),
        link,
        fathomLink: document.getElementById('rdv-fathom-link')?.value.trim() || '',
        notes: document.getElementById('rdv-notes').value.trim()
      });
      saveDB();
      closeModal('modal-rdv');
      e.target.reset();
      showToast('Rendez-vous ajouté ! Ouverture de l’invitation client...');
      if (type === 'visio') {
        setTimeout(() => openRdvInvitationEmail(newId, false), 300);
      }
    }

    // Un RDV supprimé est mémorisé (rdvsSupprimes) pour que la synchronisation Firebase ne le remette pas,
    // et il est aussi effacé de Firebase quand c'est possible.
    function rdvEstSupprime(id) { return (db.rdvsSupprimes || []).includes(id); }
    function effacerRdvFirebase(id) {
      if (firestoreDB) firestoreDB.collection('lymna_rdv').doc(id).delete().catch(() => {});
    }
    function deleteRdv(id) {
      db.rdvs = db.rdvs.filter(r => r.id !== id);
      db.rdvsSupprimes = (db.rdvsSupprimes || []).filter(x => x !== id);
      db.rdvsSupprimes.push(id);
      if (db.rdvsSupprimes.length > 500) db.rdvsSupprimes = db.rdvsSupprimes.slice(-500);
      effacerRdvFirebase(id);
      saveDB();
    }

    // =========================================================
    // 3. PROSPECTS, AUDIT COMPARATIF PDF & REFONTE SUR-MESURE
    // =========================================================
    function openProspectModal(mode) {
      setProspectModalMode(mode || 'preparation');
      openModal('modal-prospect');
    }

    function setProspectModalMode(mode) {
      document.getElementById('pr-mode').value = mode;
      const prepBox = document.getElementById('pr-preparation-fields');
      const webInp = document.getElementById('pr-website');
      const btnRapide = document.getElementById('btn-pmode-rapide');
      const btnPrep = document.getElementById('btn-pmode-preparation');
      const submitBtn = document.getElementById('pr-submit-btn');

      if (mode === 'preparation') {
        prepBox.classList.remove('hidden');
        webInp.required = true;
        btnPrep.className = 'py-2 rounded-lg font-bold bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950';
        btnRapide.className = 'py-2 rounded-lg font-semibold text-muted';
        submitBtn.textContent = '🚀 Créer & Générer Audit PDF + Refonte HTML';
      } else {
        prepBox.classList.add('hidden');
        webInp.required = false;
        btnRapide.className = 'py-2 rounded-lg font-bold bg-cyan-500/20 text-accent border border-cyan-400/50';
        btnPrep.className = 'py-2 rounded-lg font-semibold text-muted';
        submitBtn.textContent = 'Enregistrer le prospect';
      }
    }

    function detectSectorBlueprint(p) {
      const text = `${p.name} ${p.sector} ${p.highlights}`.toLowerCase();
      if (/métal|laser|acier|inox|chaudron|usine|process|mécanique|industrie|soudure|thermolaquage/.test(text)) {
        return {
          accentHex: '#D97706',
          heroTitleStart: 'Vos pièces métalliques sur-mesure avec une',
          heroTitleAccent: 'précision industrielle',
          heroTitleEnd: 'en Nouvelle-Aquitaine.'
        };
      }
      return {
        accentHex: '#C25934',
        heroTitleStart: 'Confiez vos projets à un',
        heroTitleAccent: 'spécialiste reconnu',
        heroTitleEnd: 'proche de chez vous.'
      };
    }

    function buildAutoAuditAndRefonte(p) {
      const name = p.name || 'Entreprise';
      const sector = p.sector || 'Votre activité professionnelle';
      const city = p.city || 'Bergerac et la Dordogne';
      const phone = p.phone || '05 53 00 00 00';
      const phoneClean = phone.replace(/\s+/g, '');
      const urlClean = (p.website || 'votre-site.fr').replace(/^https?:\/\//, '').replace(/\/$/, '');
      const highlights = p.highlights || `Expertise reconnue en ${sector}, accompagnement sur-mesure, réactivité et devis rapide.`;
      const dateStr = new Date().toLocaleDateString('fr-FR');
      const monthYear = new Date().toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
      const bp = detectSectorBlueprint(p);

      const auditData = {
        dateStr, monthYear, urlClean,
        intro: `${highlights} Votre savoir-faire mérite un site qui le montre en quelques secondes et qui transforme chaque visite en demande de devis.`,
        rows: [
          { critere: 'Devis et contact', actuel: "Pas de bouton devis dans l'en-tête ni de formulaire rapide sur l'accueil.", lymna: "Bouton « Devis Gratuit » toujours visible, téléphone cliquable et rappel express." },
          { critere: 'Référencement Google', actuel: "Structure H1 non hiérarchisée et absence de balisage local.", lymna: `Titres optimisés et données « entreprise locale » ciblées pour ${city}.` },
          { critere: 'Mobile et vitesse', actuel: "Affichage smartphone perfectible et navigation peu ergonomique.", lymna: "Mise en page 100 % fluide mobile-first avec barre d'action flottante." },
          { critere: 'Preuves & Simulateur', actuel: "Aucun outil interactif et avis clients peu valorisés.", lymna: "Avis Google vérifiés, galerie filtrable et simulateur de budget." }
        ]
      };

      const refonteHtml = `<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>${name} | ${sector}</title><script src="https://cdn.tailwindcss.com"><\/script></head>
<body class="bg-slate-50 text-slate-800 antialiased">
  <header class="bg-slate-900 text-white py-5 px-6 flex justify-between items-center">
    <div><strong class="text-xl">${name}</strong><span class="block text-xs text-slate-400">${sector}</span></div>
    <a href="tel:${phoneClean}" class="bg-amber-600 px-5 py-2.5 rounded-xl font-bold text-sm">Devis Gratuit • ${phone}</a>
  </header>
  <section class="relative bg-slate-900 text-white py-20 px-6">
    <div class="max-w-5xl mx-auto space-y-5">
      <h1 class="text-4xl sm:text-5xl font-extrabold">${bp.heroTitleStart} <span class="text-amber-500">${bp.heroTitleAccent}</span> ${bp.heroTitleEnd}</h1>
      <p class="text-lg text-slate-300 max-w-2xl">${highlights}</p>
    </div>
  </section>
  <footer class="bg-slate-950 text-slate-400 py-8 text-center text-xs">Maquette proposée par <a href="https://lymna.fr" class="text-cyan-400 underline">Lymna.fr</a></footer>
</body>
</html>`;

      const emailDraft = {
        to: p.email || '',
        subject: `Proposition de refonte & comparatif pour ${name} (${urlClean})`,
        body: `Bonjour,\n\nEn parcourant le site actuel de ${name} (${urlClean}), j’ai été particulièrement sensible à la qualité de votre savoir-faire (${sector}).\n\nJ’ai préparé pour vous sans engagement :\n1. Un comparatif synthétique (PDF joint) entre votre site actuel et une version modernisée.\n2. Une maquette interactive de refonte (fichier HTML joint).\n\nJe vous propose d'en discuter lors d'une visio Google Meet de 30 minutes : https://lymna.fr/#rdv\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}\n${db.entreprise.tel} | ${db.entreprise.site}`
      };

      return { auditData, refonteHtml, emailDraft };
    }

    function saveProspect(e) {
      e.preventDefault();
      const mode = document.getElementById('pr-mode').value;
      const prospect = {
        id: 'pr_' + Date.now(),
        mode,
        name: document.getElementById('pr-name').value.trim(),
        sector: document.getElementById('pr-sector').value.trim() || 'Activité locale',
        city: document.getElementById('pr-city').value.trim() || 'Bergerac / Dordogne',
        email: document.getElementById('pr-email').value.trim(),
        phone: document.getElementById('pr-phone').value.trim(),
        website: document.getElementById('pr-website').value.trim(),
        highlights: document.getElementById('pr-highlights').value.trim(),
        budget: Number(document.getElementById('pr-budget').value) || 790,
        relance: document.getElementById('pr-relance').value || addMonthStr(new Date().toISOString().slice(0, 10)),
        status: mode === 'preparation' ? 'Audit & Refonte prêts' : 'Nouveau'
      };
      if (mode === 'preparation') {
        const gen = buildAutoAuditAndRefonte(prospect);
        prospect.auditData = gen.auditData;
        prospect.refonteHtml = gen.refonteHtml;
        prospect.emailDraft = gen.emailDraft;
      }
      db.prospects.unshift(prospect);
      saveDB();
      closeModal('modal-prospect');
      e.target.reset();
      showToast(`Prospect ${prospect.name} enregistré !`);
    }

    function renderProspects() {
      const grid = document.getElementById('prospects-grid');
      if (!grid) return;
      if (!db.prospects.length) {
        grid.innerHTML = `<div class="col-span-full lym-card rounded-2xl p-8 text-center text-xs text-muted">Aucun prospect enregistré.</div>`;
        return;
      }
      grid.innerHTML = db.prospects.map(p => `
        <div class="lym-card rounded-2xl p-5 flex flex-col justify-between space-y-4">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="px-2.5 py-0.5 rounded-full ${p.mode === 'preparation' ? 'bg-cyan-500/15 text-accent font-bold' : 'lym-sub text-muted'}">
                ${p.mode === 'preparation' ? '⚡ Préparation Audit + Refonte' : 'Mode Rapide'}
              </span>
              <span class="font-mono font-bold text-emerald-500">${eur(p.budget)}</span>
            </div>
            <h3 class="font-display text-base font-bold">${p.name}</h3>
            <p class="text-xs text-muted">${p.sector || ''} • ${p.city || ''}</p>
            ${p.website ? `<a href="${p.website}" target="_blank" rel="noopener" class="inline-block text-xs font-mono text-accent hover:underline">🌐 ${p.website} ↗</a>` : ''}
          </div>
          ${p.mode === 'preparation' ? `
            <div class="p-3 rounded-xl lym-sub space-y-2">
              <div class="flex flex-wrap gap-2 text-xs">
                <button onclick="downloadComparativeAuditPDF('${p.id}')" class="px-3 py-1.5 rounded-lg bg-rose-500/15 border border-rose-400/40 text-rose-500 font-bold">📄 Comparatif PDF</button>
                <button onclick="previewRefonteHTML('${p.id}')" class="px-3 py-1.5 rounded-lg bg-purple-500/15 border border-purple-400/40 text-purple-400 font-bold">👁️ Aperçu Live</button>
                <button onclick="downloadRefonteHTML('${p.id}')" class="px-3 py-1.5 rounded-lg bg-cyan-500/15 border border-cyan-400/40 text-accent font-bold">🌐 Refonte HTML</button>
                <button onclick="openProspectEmailModal('${p.id}')" class="px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-400/40 text-emerald-500 font-bold">✉️ E-mail prêt</button>
              </div>
            </div>
          ` : ''}
          <div class="pt-3 border-t border-slate-500/20 flex items-center justify-between gap-2 text-xs">
            <button onclick="convertProspectToClient('${p.id}')" class="px-3 py-1.5 rounded-xl bg-emerald-500 text-slate-950 font-bold">✓ Convertir en Client</button>
            <button onclick="deleteProspect('${p.id}')" class="text-muted hover:text-rose-500 px-2">Supprimer</button>
          </div>
        </div>
      `).join('');
    }

    function downloadComparativeAuditPDF(prospectId) {
      const p = db.prospects.find(x => x.id === prospectId);
      if (!p || !window.jspdf) return;
      if (!p.auditData) Object.assign(p, buildAutoAuditAndRefonte(p));
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF({ unit: 'mm', format: 'a4' });
      const ent = db.entreprise;
      doc.setFillColor(11, 19, 38);
      doc.rect(0, 0, 210, 34, 'F');
      doc.setTextColor(0, 242, 254);
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(20);
      doc.text('Lymna.fr', 16, 17);
      doc.setTextColor(255, 255, 255);
      doc.setFontSize(11);
      doc.text(`Proposition de refonte ${p.name}`, 194, 17, { align: 'right' });
      let y = 48;
      doc.setTextColor(15, 23, 42);
      doc.setFontSize(15);
      doc.text('Votre site actuel, et votre site avec Lymna.fr', 16, y);
      y += 12;
      p.auditData.rows.forEach(row => {
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10);
        doc.text(`${row.critere} :`, 16, y);
        doc.setFont('helvetica', 'normal');
        doc.text(`Actuellement : ${row.actuel}`, 20, y + 5);
        doc.text(`Avec Lymna.fr : ${row.lymna}`, 20, y + 10);
        y += 18;
      });
      doc.text(`${ent.nom} • ${ent.tel} • ${ent.site}`, 16, 285);
      doc.save(`Comparatif-${p.name.replace(/\s+/g, '-')}-Lymna.pdf`);
    }

    function previewRefonteHTML(prospectId) {
      const p = db.prospects.find(x => x.id === prospectId);
      if (!p) return;
      const gen = buildAutoAuditAndRefonte(p);
      window.open(URL.createObjectURL(new Blob([gen.refonteHtml], { type: 'text/html;charset=utf-8' })), '_blank', 'noopener');
    }

    function downloadRefonteHTML(prospectId) {
      const p = db.prospects.find(x => x.id === prospectId);
      if (!p) return;
      const gen = buildAutoAuditAndRefonte(p);
      const a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([gen.refonteHtml], { type: 'text/html;charset=utf-8' }));
      a.download = `Refonte-${p.name.replace(/\s+/g, '-')}-Lymna.html`;
      a.click();
    }

    function openProspectEmailModal(prospectId) {
      const p = db.prospects.find(x => x.id === prospectId);
      if (!p) return;
      if (!p.emailDraft) Object.assign(p, buildAutoAuditAndRefonte(p));
      openEmailModal(p.emailDraft.to, p.emailDraft.subject, p.emailDraft.body);
    }

    function openEmailModal(to, subject, body) {
      document.getElementById('em-to').value = to || '';
      document.getElementById('em-subject').value = subject || '';
      document.getElementById('em-body').value = body || '';
      updateWebmailLinks();
      openModal('modal-email-preview');
    }

    // Webmail Amen (Roundcube) : ouvre directement une nouvelle fenêtre de rédaction pré-remplie
    const WEBMAIL_URL = 'https://webmail.amen.fr/';
    function updateWebmailLinks() {
      const to = document.getElementById('em-to').value.trim();
      const subject = document.getElementById('em-subject').value;
      const body = document.getElementById('em-body').value;
      const q = new URLSearchParams({ _task: 'mail', _action: 'compose', _to: to, _subject: subject, _body: body });
      document.getElementById('em-mailto-btn').href = WEBMAIL_URL + '?' + q.toString().replace(/\+/g, '%20');
      document.getElementById('em-mailto-alt').href = `mailto:${encodeURIComponent(to)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
    }
    function openWebmailCompose(ev) {
      updateWebmailLinks(); // prend en compte les retouches faites dans la fenêtre
      try {
        const ta = document.createElement('textarea');
        ta.value = document.getElementById('em-body').value;
        document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
      } catch (e) {}
      showToast('Webmail Amen ouvert — le message est aussi dans le presse-papiers.');
    }
    ['em-to', 'em-subject', 'em-body'].forEach(id => document.addEventListener('input', e => { if (e.target && e.target.id === id) updateWebmailLinks(); }));

    function copyPreparedEmail() {
      const subj = document.getElementById('em-subject').value;
      const body = document.getElementById('em-body').value;
      const ta = document.createElement('textarea');
      ta.value = `Objet : ${subj}\n\n${body}`;
      document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
      showToast('E-mail copié dans le presse-papiers !');
    }

    function convertProspectToClient(id) {
      const p = db.prospects.find(x => x.id === id);
      if (!p) return;
      db.clients.unshift({
        id: 'cl_' + Date.now(),
        name: p.name, domain: p.website || '', email: p.email || '', phone: p.phone || '',
        address: p.city || '', setup: Number(p.budget) || 790, pack: 'Confort', autoRenew: true,
        status: 'actif', echeance: addMonthStr(new Date().toISOString().slice(0, 10)), notes: p.highlights || ''
      });
      db.prospects = db.prospects.filter(x => x.id !== id);
      saveDB();
      showToast(`🎉 ${p.name} converti en client actif !`);
    }

    function deleteProspect(id) { db.prospects = db.prospects.filter(p => p.id !== id); saveDB(); }

    // =========================================================
    // 4. CLIENTS & ABONNEMENTS
    // =========================================================
    function toggleClientAutoRenew(clientId) {
      const c = db.clients.find(x => x.id === clientId);
      if (!c) return;
      c.autoRenew = c.autoRenew === false ? true : false;
      saveDB();
      openClientDetailModal(clientId);
      showToast(c.autoRenew ? `🔄 Renouvellement automatique activé pour ${c.name}` : `Renouvellement automatique mis en pause pour ${c.name}`);
    }

    function removeClientConfirm(clientId) {
      const c = db.clients.find(x => x.id === clientId);
      if (!c) return;
      if (!confirm(`Voulez-vous vraiment retirer le client « ${c.name} » de la liste Clients & Abonnements ?`)) return;
      db.clients = db.clients.filter(x => x.id !== clientId);
      saveDB();
      showToast(`Client « ${c.name} » retiré.`);
    }

    function renderClients() {
      const grid = document.getElementById('clients-grid');
      if (!grid) return;
      const q = (document.getElementById('client-search-input')?.value || '').toLowerCase().trim();
      const packFilter = document.getElementById('client-filter-pack')?.value || 'ALL';
      const statusFilter = document.getElementById('client-filter-status')?.value || 'ALL';

      const filtered = (db.clients || []).filter(c => {
        if (packFilter !== 'ALL' && (c.pack || 'Aucun') !== packFilter) return false;
        if (statusFilter !== 'ALL' && (c.status || 'actif') !== statusFilter) return false;
        if (!q) return true;
        const hay = `${c.name} ${c.domain || ''} ${c.email || ''} ${c.phone || ''} ${c.address || ''}`.toLowerCase();
        return hay.includes(q);
      });

      if (!filtered.length) {
        grid.innerHTML = `<div class="col-span-full lym-card rounded-2xl p-8 text-center text-xs text-muted">Aucun client ne correspond à votre recherche.</div>`;
        return;
      }

      grid.innerHTML = filtered.map(c => {
        const monthly = PACK_PRICES[c.pack] || 0;
        const cleanDomain = (c.domain || '').replace(/^https?:\/\//, '');
        const isAuto = monthly > 0 && c.autoRenew !== false && c.status === 'actif';
        return `
          <div class="lym-card rounded-2xl p-5 flex flex-col justify-between space-y-3 hover:border-cyan-400 transition">
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2 text-[11px]">
                <span class="px-2.5 py-0.5 rounded-full ${c.status === 'actif' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500'} font-bold uppercase">
                  ${c.status || 'actif'}
                </span>
                <div class="flex items-center gap-2">
                  <span class="font-mono font-bold text-accent">${c.pack || 'Aucun'} (${monthly}€/m)</span>
                  <button onclick="removeClientConfirm('${c.id}')" class="px-2 py-0.5 rounded-lg bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 font-bold" title="Retirer ce client">✕</button>
                </div>
              </div>
              <button onclick="openClientDetailModal('${c.id}')" class="text-left group block w-full">
                <h3 class="font-display text-base font-bold group-hover:text-accent transition">${c.name} →</h3>
              </button>
              ${cleanDomain ? `<a href="${c.domain.startsWith('http') ? c.domain : 'https://' + c.domain}" target="_blank" rel="noopener" class="block text-xs font-mono text-muted hover:text-accent truncate">🌐 ${cleanDomain} ↗</a>` : ''}
              <p class="text-xs text-muted">${c.email || 'Pas d’e-mail'} • ${c.phone || 'Pas de tél.'}</p>
              ${monthly > 0 ? `<p class="text-[11px] ${isAuto ? 'text-emerald-500' : 'text-muted'} font-medium">${isAuto ? '🔄 Renouvellement auto' : '⏸ Renouvellement manuel'} • Échéance : ${fmtDateFr(c.echeance)}</p>` : ''}
            </div>
            <div class="pt-3 border-t border-slate-500/20 flex items-center justify-between gap-2 text-xs">
              <button onclick="openClientDetailModal('${c.id}')" class="px-3 py-1.5 rounded-xl lym-sub hover:border-cyan-400 font-semibold">📋 Fiche client</button>
              <div class="flex gap-1.5">
                <button onclick="createInvoiceForClient('${c.id}')" class="px-3 py-1.5 rounded-xl bg-cyan-500/15 text-accent font-bold">+ Facture</button>
                <button onclick="removeClientConfirm('${c.id}')" class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 font-semibold">Retirer</button>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    function openClientDetailModal(clientId) {
      const c = db.clients.find(x => x.id === clientId);
      if (!c) return;
      document.getElementById('cd-title').textContent = c.name;
      const linkEl = document.getElementById('cd-domain-link');
      if (c.domain) {
        linkEl.href = c.domain.startsWith('http') ? c.domain : 'https://' + c.domain;
        linkEl.textContent = c.domain + ' ↗';
      } else {
        linkEl.textContent = 'Aucun site web renseigné';
        linkEl.removeAttribute('href');
      }

      const clientDocs = (db.documents || []).filter(d => d.client.toLowerCase() === c.name.toLowerCase());
      const monthly = PACK_PRICES[c.pack] || 0;
      const isAuto = monthly > 0 && c.autoRenew !== false;

      document.getElementById('cd-body').innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="p-3 rounded-xl lym-sub"><span class="text-muted block text-[11px]">E-mail</span><strong>${c.email || '—'}</strong></div>
          <div class="p-3 rounded-xl lym-sub"><span class="text-muted block text-[11px]">Téléphone</span><strong>${c.phone || '—'}</strong></div>
          <div class="p-3 rounded-xl lym-sub"><span class="text-muted block text-[11px]">Adresse</span><strong>${c.address || '—'}</strong></div>
          <div class="p-3 rounded-xl lym-sub">
            <span class="text-muted block text-[11px]">Abonnement & Prochaine Échéance</span>
            <strong class="text-emerald-500">Pack ${c.pack} (${monthly} €/mois) • ${fmtDateFr(c.echeance)}</strong>
            ${monthly > 0 ? `
              <div class="mt-2">
                <button type="button" onclick="toggleClientAutoRenew('${c.id}')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold ${isAuto ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-400/40' : 'bg-slate-500/20 text-muted'}">
                  ${isAuto ? '🔄 Renouvellement auto : ACTIVÉ' : '⏸ Renouvellement auto : DÉSACTIVÉ'}
                </button>
              </div>
            ` : ''}
          </div>
        </div>
        <div class="p-3 rounded-xl lym-sub"><span class="text-muted block text-[11px] mb-1">Notes & Prestations</span><p>${c.notes || 'Aucune note enregistrée.'}</p></div>
        <div class="space-y-2">
          <div class="font-bold">Documents liés (${clientDocs.length})</div>
          ${clientDocs.length
            ? clientDocs.map(d => `<div class="p-2.5 rounded-xl lym-sub flex justify-between"><span>${d.numero} (${fmtDateFr(d.date)})</span><strong>${eur(d.total)} — ${d.paid ? 'Payée' : 'En attente'}</strong></div>`).join('')
            : '<p class="text-muted">Aucun devis ni facture enregistré pour ce client.</p>'}
        </div>
        <div class="flex flex-wrap justify-between gap-2 pt-3 border-t border-slate-500/20">
          <div class="flex gap-2">
            <button onclick="closeModal('modal-client-detail'); createInvoiceForClient('${c.id}')" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 font-bold">+ Créer Facture</button>
            <button onclick="sendSubscriptionReminder('${c.id}')" class="px-4 py-2 rounded-xl lym-sub font-semibold">✉️ Relance Abonnement</button>
          </div>
          <button onclick="closeModal('modal-client-detail'); removeClientConfirm('${c.id}')" class="px-3.5 py-2 rounded-xl bg-rose-500/15 text-rose-400 font-bold">🗑️ Retirer ce client</button>
        </div>
      `;
      openModal('modal-client-detail');
    }

    function saveClient(e) {
      e.preventDefault();
      const pack = document.getElementById('cl-pack').value;
      db.clients.unshift({
        id: 'cl_' + Date.now(),
        name: document.getElementById('cl-name').value.trim(),
        domain: document.getElementById('cl-domain').value.trim(),
        email: document.getElementById('cl-email').value.trim(),
        phone: document.getElementById('cl-phone').value.trim(),
        address: document.getElementById('cl-address').value.trim(),
        setup: Number(document.getElementById('cl-setup').value) || 490,
        pack,
        autoRenew: (PACK_PRICES[pack] || 0) > 0,
        status: 'actif',
        echeance: addMonthStr(new Date().toISOString().slice(0, 10)),
        notes: ''
      });
      saveDB();
      closeModal('modal-client');
      e.target.reset();
      showToast('Client ajouté avec succès !');
    }

    function createInvoiceForClient(clientId) {
      const c = db.clients.find(x => x.id === clientId);
      if (!c) return;
      switchTab('documents');
      document.getElementById('doc-type').value = 'facture';
      onDocTypeChange();
      document.getElementById('doc-client-name').value = c.name;
      document.getElementById('doc-client-phone').value = c.phone || '';
      document.getElementById('doc-client-email').value = c.email || '';
      document.getElementById('doc-client-address').value = c.address || '';
      const monthly = PACK_PRICES[c.pack] || 0;
      setDocLines(monthly > 0
        ? [{ desc: `Forfait Maintenance ${c.pack} — Mensualité`, qty: 1, price: monthly }]
        : [{ desc: 'Prestation Web & Conseil IA Lymna.fr', qty: 1, price: c.setup || 490 }]
      );
      showToast(`Formulaire facture pré-rempli pour ${c.name}`);
    }

    // =========================================================
    // 5. VEILLE IA 100 % FRANÇAISE
    // =========================================================
    function setVeilleFilter(cat) {
      veilleFilter = cat;
      document.querySelectorAll('.veille-filter-btn').forEach(btn => {
        const active = btn.dataset.vcat === cat;
        btn.className = active
          ? 'veille-filter-btn px-3 py-1.5 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-semibold'
          : 'veille-filter-btn px-3 py-1.5 rounded-xl lym-card text-muted';
      });
      renderVeilleIA();
    }

    function renderVeilleIA() {
      const grid = document.getElementById('veille-ia-grid');
      if (!grid) return;
      const pubCount = (db.veilleIA || []).filter(v => v.published).length;
      const badge = document.getElementById('veille-pub-count');
      if (badge) badge.textContent = `${pubCount} publiée(s) sur lymna.fr`;

      const list = (db.veilleIA || []).filter(v => {
        if (veilleFilter === 'ALL') return true;
        if (veilleFilter === 'PUBLISHED') return Boolean(v.published);
        return v.category === veilleFilter;
      }).slice(0, 10);

      const maj = document.getElementById('veille-maj');
      if (maj) maj.textContent = db.veilleMaj ? 'Mise à jour ' + new Date(db.veilleMaj).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Cliquez sur Actualiser';
      const e = freqEsc, lien = u => /^https?:\/\//i.test(u || '') ? e(u) : '#';
      const ilya = t => { const h = Math.round((Date.now() - t) / 3600000); return !t ? '' : h < 1 ? 'il y a moins d’1 h' : h < 24 ? `il y a ${h} h` : `il y a ${Math.round(h / 24)} j`; };
      if (!list.length) { grid.innerHTML = `<div class="lym-card rounded-2xl p-6 text-sm text-muted md:col-span-2 xl:col-span-3">Aucune actu pour l’instant : cliquez sur <b>🔄 Actualiser les actus IA</b> pour récupérer les dernières actualités.</div>`; return; }
      grid.innerHTML = list.map((v, idx) => `
        <div class="lym-card rounded-2xl p-5 flex flex-col justify-between space-y-3">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/15 text-accent font-bold">#${v.rank || idx + 1} • ${e(v.category)}</span>
              <span class="font-mono text-[10px] text-muted">${v.lang === 'en' ? '🌍' : '🇫🇷'} ${e(v.source)} · ${ilya(v.createdAt)}</span>
            </div>
            <h3 class="font-display text-sm font-bold leading-snug">${e(v.title)}</h3>
            <p class="text-xs text-muted leading-relaxed">${e(v.summary)}</p>${v.lang === 'en' && !v.traduit ? '<p class="text-[10px] text-amber-500">Article en anglais (ajoutez la clé IA dans chat-config.php pour la traduction automatique).</p>' : ''}
          </div>
          <div class="pt-3 border-t border-slate-500/20 flex flex-wrap items-center justify-between gap-2 text-xs">
            <a href="${lien(v.url)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-mono text-accent hover:underline">Lire sur ${e(v.source)} ↗</a>
            <div class="flex gap-1.5">
              <button onclick="togglePublishVeilleOnSite('${v.id}')" class="px-2.5 py-1.5 rounded-xl font-bold text-[11px] ${v.published ? 'bg-emerald-500/20 text-emerald-500 border border-emerald-400/40' : 'lym-sub hover:border-cyan-400'}">
                ${v.published ? '✓ En ligne' : '🌐 Publier'}
              </button>
              <button onclick="sendVeilleToStudio('${v.id}')" class="px-2.5 py-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-[11px]">
                🎨 Post Lym
              </button>
            </div>
          </div>
        </div>
      `).join('');
    }

    async function fetchLiveFrenchAINews(auto) {
      const btn = document.getElementById('btn-refresh-veille');
      if (btn) { btn.disabled = true; btn.textContent = '⏳ Recherche des dernières actus…'; }
      let d;
      try {
        const r = await fetch('/admin-acces.php?api=veille' + (auto ? '' : '&forcer=1'), { credentials: 'same-origin', cache: 'no-store' });
        if (r.status === 401) { location.href = '/admin-acces.php'; return; }
        d = await r.json();
      } catch (e) { d = { ok: false, erreur: 'Connexion impossible (hors ligne ?)' }; }
      if (btn) { btn.disabled = false; btn.textContent = '🔄 Actualiser les actus IA'; }
      if (!d.ok) { showToast('⚠️ ' + (d.erreur || 'Actualisation impossible.')); return; }
      const anciens = db.veilleIA || [];
      const publies = new Set(anciens.filter(v => v.published).map(v => v.id));
      const nouveaux = d.articles.map(a => ({ ...a, published: publies.has(a.id), createdAt: Date.parse(a.publishedAt) || Date.now() }));
      const ids = new Set(nouveaux.map(a => a.id));
      // les articles déjà publiés sur le site restent dans la liste, pour pouvoir les retirer
      db.veilleIA = nouveaux.concat(anciens.filter(v => v.published && !ids.has(v.id)));
      db.veilleMaj = d.genere ? d.genere * 1000 : Date.now();
      saveDB();
      const nouv = nouveaux.filter(a => !anciens.some(v => v.id === a.id)).length;
      if (!auto) showToast(d.depuis_cache ? (d.avertissement || 'Déjà à jour (dernière recherche il y a moins d’une minute).') : `✅ Veille actualisée : ${nouv} nouvel(le)s actu(s) sur ${nouveaux.length}${d.ia ? ', rédigées en français par l’IA' : ''}.`);
    }

    function saveCustomVeilleItem(e) {
      e.preventDefault();
      db.veilleIA.unshift({
        id: 'fr_' + Date.now(),
        rank: 1,
        title: document.getElementById('vi-title').value.trim(),
        category: document.getElementById('vi-category').value,
        source: document.getElementById('vi-source').value.trim(),
        summary: document.getElementById('vi-summary').value.trim(),
        url: document.getElementById('vi-url').value.trim(),
        hook: document.getElementById('vi-title').value.trim(),
        createdAt: Date.now()
      });
      db.veilleIA = db.veilleIA.slice(0, 10);
      saveDB();
      closeModal('modal-veille-item');
      e.target.reset();
    }

    function togglePublishVeilleOnSite(id) {
      const item = db.veilleIA.find(v => v.id === id);
      if (!item) return;
      if (!firestoreDB) { showFirebaseLogin(); showToast('Connectez Firebase pour publier sur le site.'); return; }
      if (item.published) {
        if (!confirm('Retirer cet article de lymna.fr/actualites/ ?')) return;
        firestoreDB.collection('lymna_actualites').doc(item.id).delete().catch(() => {});
        item.published = false; saveDB(); showToast('Article retiré du site.');
        return;
      }
      ouvrirPublicationVeille(item);
    }
    // Fenêtre de relecture : le serveur lit l'article d'origine et l'IA rédige un résumé détaillé, modifiable avant publication
    async function ouvrirPublicationVeille(item) {
      const e = freqEsc;
      const w = document.createElement('div');
      w.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-black/75 backdrop-blur-sm p-4';
      w.innerHTML = `<div class="lym-card rounded-2xl max-w-3xl w-full p-6 space-y-3 max-h-[92vh] overflow-y-auto">
          <div class="flex items-center justify-between gap-2"><h3 class="font-display text-base font-bold">🌐 Publier sur lymna.fr/actualites</h3><button data-x class="text-muted text-lg" aria-label="Fermer">✕</button></div>
          <p class="text-[11px] text-muted">Source : <b>${e(item.source)}</b> · <a href="${/^https?:\/\//.test(item.url || '') ? e(item.url) : '#'}" target="_blank" rel="noopener noreferrer" class="text-accent underline">lire l’article d’origine ↗</a></p>
          <div data-etat class="p-4 rounded-xl lym-sub text-xs">⏳ Lecture de l’article et rédaction du résumé détaillé… (30 secondes à 1 minute)</div>
          <div data-form class="hidden space-y-3 text-xs">
            <label class="block"><span class="text-muted">Titre</span><input data-titre class="mt-1 w-full lym-input rounded-xl px-3 py-2 text-sm font-semibold"></label>
            <label class="block"><span class="text-muted">Résumé court (carte de la page Actualités)</span><textarea data-court rows="2" class="mt-1 w-full lym-input rounded-xl px-3 py-2"></textarea></label>
            <label class="block"><span class="text-muted">Article (paragraphes séparés par une ligne vide ; les lignes qui commencent par « • » s’affichent en liste)</span><textarea data-texte rows="20" class="mt-1 w-full lym-input rounded-xl px-3 py-2 leading-relaxed"></textarea></label>
            <label class="block"><span class="text-muted">Ce qu’il faut retenir pour votre activité</span><textarea data-retenir rows="2" class="mt-1 w-full lym-input rounded-xl px-3 py-2"></textarea></label>
            <p data-note class="text-[11px] text-muted"></p>
          </div>
          <div class="flex flex-wrap gap-2 justify-end pt-1">
            <button data-x class="px-4 py-2 rounded-xl lym-sub font-semibold text-xs">Annuler</button>
            <button data-pub disabled class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-emerald-400 text-slate-950 font-bold text-xs disabled:opacity-50">Publier sur le site</button>
          </div></div>`;
      document.body.appendChild(w);
      const q = s => w.querySelector(s);
      w.querySelectorAll('[data-x]').forEach(b => b.onclick = () => w.remove());
      const remplir = (titre, court, texte, retenir, note) => {
        q('[data-titre]').value = titre; q('[data-court]').value = court; q('[data-texte]').value = texte; q('[data-retenir]').value = retenir;
        q('[data-note]').innerHTML = note; q('[data-etat]').classList.add('hidden'); q('[data-form]').classList.remove('hidden'); q('[data-pub]').disabled = false;
      };
      let d;
      try { d = await (await fetch('/admin-acces.php?api=veille&a=article&id=' + encodeURIComponent(item.id), { credentials: 'same-origin', cache: 'no-store' })).json(); }
      catch (err) { d = { ok: false, erreur: 'Connexion impossible.' }; }
      if (d.ok) {
        const bloc = (titre, ps) => ps && ps.length ? '\n\n' + titre + ' :\n' + ps.join('\n\n') : '';
        const texte = [d.chapeau, ...d.paragraphes].filter(Boolean).join('\n\n')
          + (d.points.length ? '\n\nLes grandes lignes :\n' + d.points.map(p => '• ' + p).join('\n') : '')
          + bloc('Pour bien comprendre', d.contexte) + bloc('Ce que ça change pour les entreprises', d.entreprises);
        remplir(d.titre || item.title, d.chapeau || item.summary, texte, d.a_retenir || item.hook || '',
          (d.article_lu ? '✅ Résumé rédigé par l’IA à partir de l’article complet, avec ses propres mots.' : '⚠️ L’article d’origine n’a pas pu être lu : résumé court rédigé à partir de l’extrait.') + ' Relisez-le avant de publier : vous en êtes l’éditeur.');
      } else {
        remplir(item.title, item.summary, item.summary, item.hook || item.summary,
          '⚠️ ' + e(d.erreur || 'Résumé détaillé indisponible.') + ' Vous pouvez compléter le texte vous-même ou publier la version courte.');
      }
      q('[data-pub]').onclick = () => {
        const titre = q('[data-titre]').value.trim(), texte = q('[data-texte]').value.trim();
        if (!titre || !texte) { showToast('Le titre et le texte sont nécessaires.'); return; }
        const court = q('[data-court]').value.trim() || texte.split('\n')[0].slice(0, 280), retenir = q('[data-retenir]').value.trim();
        firestoreDB.collection('lymna_actualites').doc(item.id).set({
          title: titre, category: ({ 'Modèles & Souveraineté': 'Modèles & LLM', 'Outils & Agents': 'Agents & Dev', 'PME & Business': 'Business & France', 'Régulation & Sécurité': 'Sécurité & Crypto' })[item.category] || item.category,
          source: item.source, summary: court, content: texte, takeaway: retenir || court,
          url: item.url || '', publishedAt: firebase.firestore.FieldValue.serverTimestamp(),
          dateLabel: new Date().toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })
        }, { merge: true }).then(() => {
          item.published = true; item.publie = { titre, court, texte, retenir }; saveDB();
          w.remove(); showToast('✅ Article publié sur lymna.fr/actualites/ !');
        }).catch(() => showToast('Publication impossible : vérifiez la connexion Firebase.'));
      };
    }

    function exportActualitesJSON() {
      const published = (db.veilleIA || []).filter(v => v.published);
      const blob = new Blob([JSON.stringify({ updatedAt: new Date().toISOString(), articles: published }, null, 2)], { type: 'application/json' });
      const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'actualites-data.json'; a.click();
    }

    function sendVeilleToStudio(id) {
      const item = db.veilleIA.find(v => v.id === id);
      if (!item) return;
      document.getElementById('studio-badge').value = `ACTU IA FRANCE • ${item.source.toUpperCase()}`;
      document.getElementById('studio-title').value = item.title;
      document.getElementById('studio-subtitle').value = item.summary;
      document.getElementById('studio-caption').value = `🇫🇷 ${item.hook || item.title}\n\n${item.summary}\n\n📰 Source : ${item.source}\n👉 Accompagnement Web & IA sur https://lymna.fr`;
      switchTab('semaines');
    }

    // =========================================================
    // 6. STUDIO RÉSEAUX
    // =========================================================
    const STUDIO_TEMPLATES = {
      'site-vitrine': {
        exp: '3',
        badge: 'LYMNA.FR • SITE WEB CLÉ EN MAIN',
        title: 'Votre site vitrine *moderne & rapide* dès 299 €',
        sub: 'Attirez plus de clients chaque semaine grâce à un site pensé pour mobile et optimisé sur Google.',
        cta: 'Audit gratuit sur lymna.fr',
        caption: `🌐 Et si votre site internet devenait votre meilleur commercial 24h/24 ?\n\nChez Lymna.fr, nous concevons des sites vitrines modernes, ultra-rapides et 100 % adaptés au mobile à partir de 299 € :\n✅ Design sur-mesure à votre image\n✅ Référencement local Google optimisé\n✅ Formulaire devis & prise de rendez-vous intégrés\n\n👉 Demandez votre audit gratuit ou réservez un échange de 30 min sur https://lymna.fr`
      },
      'refonte-audit': {
        exp: '4',
        badge: 'LYMNA.FR • AVANT / APRÈS',
        title: 'Votre site date de plusieurs années ? *Offrez-lui une refonte*',
        sub: 'Nous réalisons gratuitement un comparatif détaillé et une maquette de votre futur site.',
        cta: 'Réservez votre visio 30 min gratuite',
        caption: `🔍 Votre site actuel reflète-t-il vraiment la qualité de votre savoir-faire ?\n\nUn site lent ou peu lisible sur téléphone fait fuir plus de 60 % des visiteurs.\nChez Lymna.fr, nous préparons gratuitement :\n1️⃣ Un audit comparatif clair de votre site actuel\n2️⃣ Une maquette moderne adaptée à votre métier\n\n👉 Réservez votre créneau découverte de 30 min sur https://lymna.fr/#rdv`
      },
      'automatisation': {
        exp: '2',
        badge: 'LYMNA.FR • AUTOMATISATION IA',
        title: 'Gagnez *6h par semaine* sur vos devis & relances',
        sub: 'Automatisez vos tâches administratives répétitives avec des outils simples et fiables.',
        cta: 'Demandez votre devis sous 24h →',
        caption: `⚡ Fini les soirées passées à rédiger des devis et relancer les factures à la main !\n\nLymna.fr met en place des automatisations sur-mesure pour les artisans, commerçants et PME :\n✅ Génération instantanée de devis & factures PDF\n✅ Relances automatiques courtoises\n✅ Synchronisation directe de vos rendez-vous\n\n👉 Discutons de vos besoins sur https://lymna.fr`
      },
      'seo-local': {
        exp: '5',
        badge: 'LYMNA.FR • VISIBILITÉ LOCALE',
        title: 'Soyez le *premier choix* sur Google près de chez vous',
        sub: 'Optimisez votre présence locale en Dordogne et partout en France pour capter de nouveaux clients.',
        cta: 'Audit gratuit sur lymna.fr',
        caption: `📍 Quand un client cherche votre métier près de chez lui, tombe-t-il sur vous ou sur vos concurrents ?\n\nNous optimisons votre site web et votre fiche Google pour booster vos appels et demandes de devis locaux.\n\n👉 Testez votre visibilité gratuitement sur https://lymna.fr`
      },
      'voltdj': {
        exp: '6',
        badge: 'STORE LYMNA.FR • APPLICATION DJ',
        title: 'Mixez vos morceaux avec *VoltDJ* sur PC & Mac',
        sub: 'Deux platines, Automix intelligent, Suite Idéale et compatibilité contrôleurs MIDI. Licence à vie 9,90 €.',
        cta: 'Téléchargez VoltDJ (9,90 €) sur le Store',
        caption: `🎧 Découvrez VoltDJ, la console DJ à deux platines développée par Lymna.fr !\n\n✅ Import direct de votre dossier musical (100 % privé sur votre PC)\n✅ Suggestion harmonique « Suite Idéale » & Automix intelligent\n✅ Compatible contrôleurs MIDI (DDJ-400, etc.)\n✅ Licence à vie à 9,90 € — sans compte ni abonnement\n\n👉 Disponible dès maintenant sur https://lymna.fr/store/voltdj/`
      },
      'ia-souveraine': {
        exp: '1',
        badge: 'LYMNA.FR • IA POUR LES PROS',
        title: 'L’Intelligence Artificielle *simple et utile* pour votre PME',
        sub: 'Des outils concrets, sécurisés et sans jargon technique pour accélérer votre quotidien.',
        cta: 'Découvrez la démo sur lymna.fr',
        caption: `🤖 L'intelligence artificielle n'est pas réservée aux grands groupes !\n\nChez Lymna.fr, nous intégrons des solutions IA concrètes, rapides et respectueuses de vos données pour aider les dirigeants, artisans et commerçants à gagner du temps chaque jour.\n\n👉 En savoir plus sur https://lymna.fr`
      }
    };

    function generateSmartPostFromAssistant() {
      const presetKey = document.getElementById('studio-ai-preset')?.value || 'site-vitrine';
      const customDetail = (document.getElementById('studio-ai-context')?.value || '').trim();
      const tpl = STUDIO_TEMPLATES[presetKey] || STUDIO_TEMPLATES['site-vitrine'];

      db.selectedExpression = tpl.exp;
      document.getElementById('studio-badge').value = tpl.badge;
      document.getElementById('studio-title').value = customDetail ? `${tpl.title} (${customDetail})` : tpl.title;
      document.getElementById('studio-subtitle').value = tpl.sub;
      document.getElementById('studio-cta').value = tpl.cta;

      let fullCaption = tpl.caption;
      if (customDetail) {
        fullCaption = `📍 Spécial ${customDetail} :\n\n` + fullCaption;
      }
      document.getElementById('studio-caption').value = fullCaption;

      saveDB();
      renderSocialCanvas();
      suggestDynamicHashtags();
      showToast('✨ Vignette HD, Call-To-Action et descriptif complet générés !');
    }

    function applyCtaPreset() {
      const sel = document.getElementById('studio-cta-preset');
      const inp = document.getElementById('studio-cta');
      if (!sel || !inp) return;
      if (sel.value !== 'CUSTOM') {
        inp.value = sel.value;
        renderSocialCanvas();
      } else {
        inp.focus();
      }
    }

    let currentSuggestedHashtags = [];

    function suggestDynamicHashtags() {
      const combined = `${document.getElementById('studio-badge')?.value || ''} ${document.getElementById('studio-title')?.value || ''} ${document.getElementById('studio-subtitle')?.value || ''} ${document.getElementById('studio-caption')?.value || ''}`.toLowerCase();

      const tags = new Set(['#LymnaFr', '#CréationSiteWeb', '#PME', '#Artisans', '#Entrepreneurs']);

      if (/dordogne|bergerac|périgord|nouvelle-aquitaine/.test(combined)) {
        ['#Dordogne', '#Bergerac', '#Perigord', '#NouvelleAquitaine'].forEach(t => tags.add(t));
      }
      if (/ia|intelligence artificielle|mistral|chatgpt|gemini/.test(combined)) {
        ['#IntelligenceArtificielle', '#IAFrance', '#Innovation', '#OutilsIA'].forEach(t => tags.add(t));
      }
      if (/devis|automatis|facture|temps|gestion/.test(combined)) {
        ['#Automatisation', '#Productivité', '#GainDeTemps', '#GestionEntreprise'].forEach(t => tags.add(t));
      }
      if (/google|seo|local|visibilit/.test(combined)) {
        ['#SEOLocal', '#GoogleBusiness', '#VisibilitéEnLigne', '#MarketingDigital'].forEach(t => tags.add(t));
      }
      if (/voltdj|dj|mix|musique|midi/.test(combined)) {
        ['#VoltDJ', '#DJSoftware', '#MixDJ', '#WebMIDI', '#Musique'].forEach(t => tags.add(t));
      }
      if (/refonte|audit|vitrine|site/.test(combined)) {
        ['#RefonteSiteWeb', '#SiteVitrine', '#WebDesign', '#TPE'].forEach(t => tags.add(t));
      }

      currentSuggestedHashtags = Array.from(tags).slice(0, 12);
      const box = document.getElementById('studio-hashtags-chips');
      if (!box) return;
      box.innerHTML = currentSuggestedHashtags.map(tag => `
        <button type="button" onclick="insertHashtagIntoCaption('${tag}')" class="px-2.5 py-1 rounded-lg bg-cyan-500/15 hover:bg-cyan-500/30 border border-cyan-400/30 text-accent font-mono text-[11px] font-semibold transition">
          + ${tag}
        </button>
      `).join('');
    }

    function insertHashtagIntoCaption(tag) {
      const ta = document.getElementById('studio-caption');
      if (!ta) return;
      if (!ta.value.includes(tag)) {
        ta.value = ta.value.trim() + (ta.value.includes('#') ? ' ' : '\n\n') + tag;
        showToast(`${tag} ajouté au post !`);
      }
    }

    function appendAllSuggestedHashtags() {
      const ta = document.getElementById('studio-caption');
      if (!ta) return;
      const missing = currentSuggestedHashtags.filter(t => !ta.value.includes(t));
      if (!missing.length) {
        showToast('Tous les hashtags suggérés sont déjà présents.');
        return;
      }
      ta.value = ta.value.trim() + '\n\n' + missing.join(' ');
      showToast(`${missing.length} hashtags ajoutés au descriptif !`);
    }

    function renderSemaines() {
      const grid = document.getElementById('lym-expressions-grid');
      if (!grid) return;
      grid.innerHTML = LYM_EXPRESSIONS.map(exp => {
        const active = db.selectedExpression === exp.id;
        const src = db.mascotSprites[exp.id];
        return `
          <button onclick="db.selectedExpression='${exp.id}'; saveDB(); renderSocialCanvas();" class="p-2.5 rounded-2xl border text-left transition ${active ? 'border-cyan-400 bg-cyan-500/15' : 'lym-sub'}">
            <div class="aspect-[3/4] rounded-xl overflow-hidden flex items-center justify-center mb-1.5 bg-slate-900">
              ${src ? `<img src="${src}" class="w-full h-full object-cover object-top" />` : `<span class="text-xl">👤 #${exp.id}</span>`}
            </div>
            <div class="text-xs font-bold truncate">${exp.id}. ${exp.short}</div>
            <div class="text-[10px] text-muted truncate">${exp.desc}</div>
          </button>
        `;
      }).join('');
    }

    function handleSpriteSheetUpload(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = e => {
        const img = new Image();
        img.onload = () => {
          const cols = [{ x: 0.068, w: 0.272 }, { x: 0.364, w: 0.272 }, { x: 0.660, w: 0.272 }];
          const rows = [{ y: 0.112, h: 0.345 }, { y: 0.525, h: 0.345 }];
          let idx = 1;
          rows.forEach((r, rIdx) => cols.forEach((c, cIdx) => {
            const cnv = document.createElement('canvas');
            cnv.width = 600; cnv.height = 760;
            const effH = (rIdx === 0 && cIdx === 1) ? r.h * 0.90 : r.h;
            cnv.getContext('2d').drawImage(img, img.width * c.x, img.height * r.y, img.width * c.w, img.height * effH, 0, 0, 600, 760);
            db.mascotSprites[String(idx++)] = cnv.toDataURL('image/png', 0.92);
          }));
          saveDB();
          renderSocialCanvas();
          showToast('6 expressions de Lym découpées !');
        };
        img.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }

    function handleSingleExpressionUpload(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = e => { db.mascotSprites[db.selectedExpression] = e.target.result; saveDB(); renderSocialCanvas(); };
      reader.readAsDataURL(file);
    }

    function renderSocialCanvas() {
      const canvas = document.getElementById('socialCanvas');
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      const [W, H] = (document.getElementById('studio-format')?.value || '1080x1080').split('x').map(Number);
      const layout = document.getElementById('studio-layout')?.value || 'fullscreen-overlay';
      canvas.width = W; canvas.height = H;

      const grad = ctx.createLinearGradient(0, 0, W, H);
      grad.addColorStop(0, '#040a18');
      grad.addColorStop(1, '#0b1d3a');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, W, H);

      const drawOverlay = () => {
        const ov = ctx.createLinearGradient(0, H * 0.25, 0, H);
        ov.addColorStop(0, 'rgba(4,10,24,0.08)');
        ov.addColorStop(1, 'rgba(4,10,24,0.95)');
        ctx.fillStyle = ov;
        ctx.fillRect(0, 0, W, H);

        // ---- Mise en page du texte : retour à la ligne automatique, rien ne déborde de l'image ----
        const X = 68;
        const maxW = layout === 'split-right' ? Math.round(W * 0.54) - X : W - 2 * X;
        const couper = (texte, police, maxLignes) => {
          ctx.font = police;
          const mots = String(texte || '').replace(/\s+/g, ' ').trim().split(' ').filter(Boolean);
          const lignes = []; let ligne = '';
          mots.forEach(m => {
            const essai = ligne ? ligne + ' ' + m : m;
            if (ligne && ctx.measureText(essai).width > maxW) { lignes.push(ligne); ligne = m; } else ligne = essai;
          });
          if (ligne) lignes.push(ligne);
          const coupe = lignes.length > maxLignes;
          const out = lignes.slice(0, maxLignes).map(l => { while (l.length > 1 && ctx.measureText(l).width > maxW) l = l.slice(0, -1); return l; });
          if (coupe && out.length) {
            let l = out[out.length - 1];
            while (l.length > 1 && ctx.measureText(l + '…').width > maxW) l = l.slice(0, -1);
            out[out.length - 1] = l.replace(/[\s,;:.–-]+$/, '') + '…';
          }
          return out;
        };
        const title = (document.getElementById('studio-title')?.value || '').replace(/\*/g, '');
        const sub = document.getElementById('studio-subtitle')?.value || '';
        const ctaText = (document.getElementById('studio-cta')?.value || '').trim();
        // titre : la taille baisse jusqu'à tenir sur 3 lignes
        let tSize = 46, tLignes = [];
        const maxT = layout === 'split-right' ? 4 : 3;
        for (const t of [46, 42, 38, 34]) { tSize = t; tLignes = couper(title, `bold ${t}px "Space Grotesk", sans-serif`, 99); if (tLignes.length <= maxT) break; }
        if (tLignes.length > maxT) tLignes = couper(title, `bold ${tSize}px "Space Grotesk", sans-serif`, maxT);
        const tLH = Math.round(tSize * 1.16);
        const sSize = 25, sLH = 34;
        const sLignes = sub.trim() ? couper(sub, `${sSize}px Inter, sans-serif`, H >= 1300 ? 4 : 3) : [];
        const btnY = H - 132;
        const bas = ctaText ? btnY - 32 : H - 92;
        const hBloc = 22 + 22 + tLignes.length * tLH + (sLignes.length ? 14 + sLignes.length * sLH : 0);
        const haut = Math.max(40, bas - hBloc);

        if (layout === 'fullscreen-glass') {
          ctx.fillStyle = 'rgba(11, 19, 38, 0.82)';
          ctx.strokeStyle = 'rgba(0, 242, 254, 0.45)';
          ctx.lineWidth = 3;
          ctx.beginPath();
          ctx.roundRect(44, haut - 44, W - 88, H - 60 - (haut - 44), 28);
          ctx.fill();
          ctx.stroke();
        }

        ctx.textBaseline = 'top';
        ctx.fillStyle = '#00f2fe';
        ctx.font = 'bold 22px "JetBrains Mono", monospace';
        ctx.fillText(document.getElementById('studio-badge')?.value || 'LYMNA.FR', X, haut, maxW);

        let y = haut + 44;
        ctx.fillStyle = '#ffffff';
        ctx.font = `bold ${tSize}px "Space Grotesk", sans-serif`;
        tLignes.forEach(l => { ctx.fillText(l, X, y); y += tLH; });

        if (sLignes.length) {
          y += 14;
          ctx.fillStyle = '#cbd5e1';
          ctx.font = `${sSize}px Inter, sans-serif`;
          sLignes.forEach(l => { ctx.fillText(l, X, y); y += sLH; });
        }
        ctx.textBaseline = 'alphabetic';

        if (ctaText) {
          const cta = couper(ctaText, 'bold 24px Inter, sans-serif', 1)[0] || '';
          ctx.font = 'bold 24px Inter, sans-serif';
          const btnW = Math.min(W - 136, ctx.measureText(cta).width + 56);
          const btnGrad = ctx.createLinearGradient(X, btnY, X + btnW, btnY);
          btnGrad.addColorStop(0, '#00f2fe');
          btnGrad.addColorStop(1, '#10b981');
          ctx.fillStyle = btnGrad;
          ctx.beginPath();
          ctx.roundRect(X, btnY, btnW, 54, 27);
          ctx.fill();

          ctx.fillStyle = '#040812';
          ctx.fillText(cta, X + 28, btnY + 35);
        }

        ctx.fillStyle = '#94a3b8';
        ctx.font = 'bold 21px "JetBrains Mono", monospace';
        ctx.fillText('LYMNA.FR • Dordogne & France', 68, H - 38);
      };

      const sprite = db.mascotSprites[db.selectedExpression];
      if (sprite) {
        const img = new Image();
        img.onload = () => {
          if (layout === 'split-right') {
            const targetW = W * 0.48;
            const s = Math.max(targetW / img.width, H / img.height);
            ctx.drawImage(img, W - img.width * s + 30, 0, img.width * s, img.height * s);
          } else {
            const s = Math.max(W / img.width, H / img.height);
            ctx.drawImage(img, (W - img.width * s) / 2, 0, img.width * s, img.height * s);
          }
          drawOverlay();
        };
        img.src = sprite;
      } else {
        drawOverlay();
      }
    }

    function downloadSocialPNG() {
      const c = document.getElementById('socialCanvas');
      if (!c) return;
      const a = document.createElement('a');
      a.download = `Lymna-Post-${Date.now()}.png`;
      a.href = c.toDataURL('image/png');
      a.click();
    }

    function savePostToCalendar() { showToast('Visuel enregistré !'); }
    function copyPostCaption() {
      const ta = document.getElementById('studio-caption');
      ta.select(); document.execCommand('copy');
      showToast('Descriptif complet et hashtags copiés !');
    }

    // =========================================================
    // 7. VENTES & RÉPARTITION
    // =========================================================
    function renderStoreSales() {
      const f = computeFinances();
      const totalGlobal = f.caEncaisse || 0;
      const pct = val => totalGlobal > 0 ? Math.round((val / totalGlobal) * 100) + ' %' : '0 %';

      const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
      setTxt('rep-store-total', eur(f.storeRev));
      setTxt('rep-store-pct', pct(f.storeRev));
      const totalStoreUnits = (db.storeApps || []).reduce((s, a) => s + (Number(a.sales) || 0), 0);
      setTxt('rep-store-sub', `${totalStoreUnits} vente(s) Store (licences et paiements d’abonnement)`);

      setTxt('rep-pure-total', eur(f.purePaidAmount));
      setTxt('rep-pure-pct', pct(f.purePaidAmount));
      setTxt('rep-pure-sub', `${f.paidPureInvoices.length} prestation(s) encaissée(s)`);

      setTxt('rep-abo-total', eur(f.aboPaidAmount));
      setTxt('rep-abo-pct', pct(f.aboPaidAmount));
      setTxt('rep-abo-sub', `${f.paidAboInvoices.length} mensualité(s) encaissée(s) • MRR : ${eur(f.mrr)}/m`);

      const tbody = document.getElementById('store-ranking-tbody');
      if (tbody) {
        const sorted = [...(db.storeApps || [])].sort((a, b) => (b.sales * b.price) - (a.sales * a.price));
        tbody.innerHTML = sorted.length ? sorted.map((a, i) => `
          <tr>
            <td class="py-3 px-2 font-bold">${i === 0 ? '🥇' : '#' + (i + 1)}</td>
            <td class="py-3 px-3 font-bold">${a.name}</td>
            <td class="py-3 px-2 text-right font-mono">${eur(a.price)}</td>
            <td class="py-3 px-2 text-center font-mono font-bold">${a.sales}</td>
            <td class="py-3 px-3 text-right font-mono font-bold text-accent">${eur(a.sales * a.price)}</td>
            <td class="py-3 px-2 text-right">
              <div class="inline-flex items-center gap-1.5">
                <button onclick="adjustStoreSale('${a.id}', -1)" class="px-2 py-1 rounded bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 font-bold" title="Retirer 1 vente">-1</button>
                <button onclick="adjustStoreSale('${a.id}', 1)" class="px-2 py-1 rounded bg-emerald-500/20 text-emerald-500 hover:bg-emerald-500/30 font-bold" title="Ajouter 1 vente">+1</button>
                ${a.id !== 'volt-dj' ? `<button onclick="deleteStoreApp('${a.id}')" class="px-2 py-1 rounded lym-sub text-muted hover:text-rose-400" title="Supprimer l'application">🗑️</button>` : ''}
              </div>
            </td>
          </tr>
        `).join('') : '<tr><td colspan="6" class="py-4 text-center text-muted">Aucune application Store.</td></tr>';
      }

      const ordersBox = document.getElementById('store-orders-history-box');
      if (ordersBox) {
        const orders = db.storeOrders || [];
        ordersBox.innerHTML = orders.length ? `
          <div class="text-xs font-bold text-muted mb-2">Historique détaillé des commandes Store (${orders.length}) :</div>
          ${orders.map(o => `
            <div class="p-2.5 rounded-xl lym-sub flex flex-wrap items-center justify-between gap-2 text-xs">
              <div>
                <strong>${o.appName}</strong>${o.rembourse ? ' <span class="text-rose-400 font-semibold">· remboursée le ' + fmtDateFr(o.rembourseLe) + '</span>' : ''} • <span class="text-muted">${o.customer || 'Client Store'} (${o.date || ''})${o.source ? ' · ' + o.source : ''}</span>
              </div>
              <div class="flex items-center gap-2">
                <strong class="font-mono text-purple-400">${eur(o.amount)}</strong>
                ${String(o.id).startsWith('stripe_') ? '<span class="text-[10px] text-muted">via Stripe</span>' : `<button onclick="removeStoreOrder('${o.id}')" class="px-2.5 py-1 rounded-lg bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 font-semibold">Retirer</button>`}
              </div>
            </div>
          `).join('')}
        ` : `<p class="text-[11px] text-muted">Les ventes Stripe s’ajoutent ici automatiquement (vérification toutes les 2 minutes).</p>`;
      }

      const pureList = document.getElementById('sales-detail-pure-list');
      if (pureList) {
        const allPure = (db.documents || []).filter(d => d.type === 'facture' && !isInvoiceSubscription(d));
        pureList.innerHTML = allPure.length ? allPure.map(d => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between gap-2">
            <div>
              <span class="font-mono font-bold text-accent">${d.numero}</span> • <strong>${d.client}</strong>
              <div class="text-[11px] text-muted">${d.lines?.[0]?.desc || 'Prestation web'} • ${d.paid ? '✓ Encaissée' : '⏳ En attente'}</div>
            </div>
            <strong class="font-mono ${d.paid ? 'text-emerald-400' : 'text-amber-400'}">${eur(d.total)}</strong>
          </div>
        `).join('') : '<p class="text-muted">Aucune vente pure enregistrée.</p>';
      }

      const aboList = document.getElementById('sales-detail-abo-list');
      if (aboList) {
        const activeAbos = (db.clients || []).filter(c => c.status === 'actif' && (PACK_PRICES[c.pack] || 0) > 0);
        aboList.innerHTML = activeAbos.length ? activeAbos.map(c => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between gap-2">
            <div>
              <strong>${c.name}</strong> — Pack ${c.pack}
              <div class="text-[11px] text-muted">Prochaine échéance : ${fmtDateFr(c.echeance)}</div>
            </div>
            <strong class="font-mono text-emerald-400">${eur(PACK_PRICES[c.pack])}/mois</strong>
          </div>
        `).join('') : '<p class="text-muted">Aucun abonnement actif.</p>';
      }
    }

    function adjustStoreSale(id, delta) {
      const a = db.storeApps.find(x => x.id === id);
      if (!a) return;
      a.sales = Math.max(0, (Number(a.sales) || 0) + delta);
      if (delta < 0 && db.storeOrders && db.storeOrders.length > 0) {
        const idx = db.storeOrders.findIndex(o => o.appId === id);
        if (idx !== -1) db.storeOrders.splice(idx, 1);
      }
      saveDB();
      showToast(delta > 0 ? `+1 vente ajoutée pour ${a.name}` : `-1 vente retirée pour ${a.name}`);
    }

    function removeStoreOrder(orderId) {
      const ord = (db.storeOrders || []).find(o => o.id === orderId);
      if (!ord) return;
      db.storeOrders = db.storeOrders.filter(o => o.id !== orderId);
      const app = db.storeApps.find(a => a.id === ord.appId);
      if (app && app.sales > 0) app.sales = Math.max(0, Number(app.sales) - 1);
      saveDB();
      showToast('Vente retirée du Store.');
    }

    function resetAllStoreSalesToZero() {
      if (!confirm('Remettre tous les compteurs de ventes Store (tests) à 0 ?')) return;
      (db.storeApps || []).forEach(a => a.sales = 0);
      db.storeOrders = [];
      saveDB();
      showToast('Compteurs de ventes Store remis à 0.');
    }

    function deleteStoreApp(id) {
      db.storeApps = db.storeApps.filter(a => a.id !== id);
      saveDB();
    }

    function simulateStripeTestSale() {   // vente fictive pour tester les tableaux (aucun paiement réel)
      adjustStoreSale('volt-dj', 1);
      db.storeOrders = db.storeOrders || [];
      db.storeOrders.unshift({
        id: 'test_' + Date.now(),
        appId: 'volt-dj',
        appName: 'Volt DJ',
        amount: 9.90,
        customer: 'Test (simulation)',
        date: new Date().toLocaleDateString('fr-FR')
      });
      saveDB();
    }

    function saveStoreApp(e) {
      e.preventDefault();
      db.storeApps.push({ id: 'app_' + Date.now(), name: document.getElementById('sa-name').value.trim(), price: Number(document.getElementById('sa-price').value) || 9.9, sales: Number(document.getElementById('sa-sales').value) || 0 });
      saveDB(); closeModal('modal-store-app'); e.target.reset();
    }

    // =========================================================
    // 8. COMPTABILITÉ, FACTURES, RELANCES & URSSAF
    // =========================================================
    function setComptaSub(sub) {
      comptaSub = sub;
      document.querySelectorAll('.compta-sub-btn').forEach(btn => {
        const active = btn.dataset.csub === sub;
        btn.className = active
          ? 'compta-sub-btn px-4 py-2 rounded-xl bg-cyan-500/20 border border-cyan-400/50 text-accent font-bold'
          : 'compta-sub-btn px-4 py-2 rounded-xl lym-card text-muted font-semibold';
      });
      ['factures', 'relances', 'livre', 'charges'].forEach(v => {
        const el = document.getElementById('compta-view-' + v);
        if (el) el.classList.toggle('hidden', v !== sub);
      });
    }

    function renderCompta() {
      const f = computeFinances();
      const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
      setTxt('cmp-paid', eur(f.caEncaisse));
      setTxt('cmp-unpaid', eur(f.unpaidAmount));
      setTxt('cmp-unpaid-count', `${f.unpaidCount} facture(s) à encaisser`);
      setTxt('cmp-urssaf', `-${eur(f.urssaf)}`);
      setTxt('cmp-charges', `-${eur(f.charges)}`);
      setTxt('cmp-net', eur(f.net));
      renderJaugeTVA(); renderLivreRecettes();

      const statusFilter = document.getElementById('invoice-filter-status')?.value || 'ALL';
      const invoices = (db.documents || [])
        .filter(d => d.type === 'facture')
        .filter(d => statusFilter === 'ALL' ? true : (statusFilter === 'paid' ? d.paid : !d.paid));

      const invList = document.getElementById('invoices-list');
      if (invList) {
        invList.innerHTML = invoices.length ? invoices.map(inv => {
          const isSub = Boolean(detectSubscriptionClientForInvoice(inv) || inv.isSubscription);
          return `
          <div class="p-4 rounded-2xl lym-sub flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="space-y-1 min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono font-bold text-accent">${inv.numero}</span>
                <span class="font-bold">${inv.client}</span>
                ${isSub ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-500/15 text-accent">🔄 Abonnement</span>` : ''}
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${inv.paid ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500'}">
                  ${inv.paid ? `✓ Payée le ${fmtDateFr(inv.paidDate)}` : '⏳ En attente de règlement'}
                </span>
              </div>
              <div class="text-muted">Émise le ${fmtDateFr(inv.date)} • ${(inv.lines?.[0]?.desc || 'Prestation Lymna.fr')}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <span class="font-mono font-bold text-sm mr-2 whitespace-nowrap">${eur(inv.total)}</span>
              <button onclick="downloadOfficialDocPDF('${inv.id}')" class="px-2.5 py-1.5 rounded-lg lym-card font-semibold hover:border-cyan-400">📄 PDF</button>
              <button onclick="sendDocumentByEmail('${inv.id}')" class="px-2.5 py-1.5 rounded-lg lym-card font-semibold hover:border-cyan-400">✉️ E-mail</button>
              ${!inv.paid ? `
                <button onclick="markInvoicePaid('${inv.id}')" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 font-bold whitespace-nowrap">✓ Marquer payée</button>
                <button onclick="sendInvoiceReminder('${inv.id}')" class="px-2.5 py-1.5 rounded-lg bg-amber-500/20 text-amber-500 font-bold whitespace-nowrap">🔔 Relancer</button>
              ` : ''}
              <button onclick="deleteDocument('${inv.id}')" class="px-2 py-1.5 rounded-lg text-muted hover:text-rose-400" title="Supprimer cette facture">🗑️</button>
            </div>
          </div>
        `;
        }).join('') : '<p class="text-xs text-muted">Aucune facture dans cette catégorie.</p>';
      }

      const relFac = document.getElementById('relances-factures-list');
      const unpaid = (db.documents || []).filter(d => d.type === 'facture' && !d.paid);
      if (relFac) {
        relFac.innerHTML = unpaid.length ? unpaid.map(inv => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between gap-2 text-xs">
            <div>
              <strong>${inv.numero} — ${inv.client}</strong> (${eur(inv.total)})
              <div class="text-[11px] text-muted">Émise le ${fmtDateFr(inv.date)} ${inv.relance1Le ? '• Relancée le ' + fmtDateFr(inv.relance1Le) : ''}</div>
            </div>
            <button onclick="sendInvoiceReminder('${inv.id}')" class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 font-bold">✉️ Relancer</button>
          </div>
        `).join('') : '<p class="text-xs text-muted">Toutes vos factures sont réglées !</p>';
      }

      const relAbos = document.getElementById('relances-abos-list');
      const activeAbos = (db.clients || []).filter(c => c.status === 'actif' && (PACK_PRICES[c.pack] || 0) > 0);
      if (relAbos) {
        relAbos.innerHTML = activeAbos.map(c => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between gap-2 text-xs">
            <div>
              <strong>${c.name}</strong> — Pack ${c.pack} (${eur(PACK_PRICES[c.pack])}/mois)
              <div class="text-[11px] text-muted">Prochaine échéance : ${fmtDateFr(c.echeance)} • ${c.autoRenew !== false ? '🔄 Renouvellement auto' : 'Manuel'}</div>
            </div>
            <button onclick="sendSubscriptionReminder('${c.id}')" class="px-3 py-1.5 rounded-lg bg-cyan-500/20 text-accent font-bold">🔔 Rappel Abo</button>
          </div>
        `).join('');
      }

      const chList = document.getElementById('charges-list');
      if (chList) {
        chList.innerHTML = (db.charges || []).map(ch => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between text-xs">
            <span>${ch.label}</span>
            <div class="flex items-center gap-3">
              <strong class="font-mono text-rose-500">${eur(ch.amount)}/mois</strong>
              <button onclick="deleteCharge('${ch.id}')" class="text-muted hover:text-rose-500">✕</button>
            </div>
          </div>
        `).join('');
      }
      if (document.getElementById('cfg-urssaf-rate')) document.getElementById('cfg-urssaf-rate').value = db.fiscal.urssafRate;
      if (document.getElementById('cfg-monthly-goal')) document.getElementById('cfg-monthly-goal').value = db.fiscal.monthlyGoal;
    }

    function markInvoicePaid(docId) {
      const inv = db.documents.find(d => d.id === docId);
      if (!inv) return;
      inv.paid = true;
      inv.paidDate = new Date().toISOString().slice(0, 10);

      const subClient = detectSubscriptionClientForInvoice(inv);
      let nextInv = null;
      if (subClient) {
        nextInv = renewClientSubscriptionAutomatically(subClient, inv);
      }

      saveDB();
      if (nextInv) {
        showToast(`✅ ${inv.numero} payée ! Abonnement renouvelé automatiquement (${nextInv.numero} prévue le ${fmtDateFr(nextInv.date)}).`);
      } else {
        showToast(`Facture ${inv.numero} marquée comme payée !`);
      }
    }

    function deleteDocument(docId) {
      if (!confirm('Supprimer ce document de l’historique ?')) return;
      db.documents = db.documents.filter(d => d.id !== docId);
      saveDB();
      showToast('Document supprimé.');
    }

    function generateMonthlySubscriptionInvoices() {
      const activeAbos = (db.clients || []).filter(c => c.status === 'actif' && (PACK_PRICES[c.pack] || 0) > 0);
      if (!activeAbos.length) {
        showToast('Aucun client abonné actif à facturer.');
        return;
      }
      const monthLabel = new Date().toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
      let created = 0;
      activeAbos.forEach(c => {
        const price = PACK_PRICES[c.pack];
        const num = getNextDocumentNumber('facture');
        db.documents.unshift({
          id: 'doc_' + Date.now() + '_' + created,
          type: 'facture',
          numero: num,
          date: new Date().toISOString().slice(0, 10),
          dueDate: addMonthStr(new Date().toISOString().slice(0, 10)),
          client: c.name,
          clientId: c.id,
          clientEmail: c.email || '',
          clientAddress: c.address || '',
          isSubscription: true,
          subscriptionPack: c.pack,
          renewedNextDocId: '',
          lines: [{ desc: `Forfait Maintenance ${c.pack} — ${monthLabel}`, qty: 1, price }],
          total: price,
          paid: false,
          paidDate: '',
          relance1Le: '',
          relance2Le: ''
        });
        c.echeance = addMonthStr(c.echeance);
        created++;
      });
      saveDB();
      showToast(`⚡ ${created} facture(s) d'abonnement générée(s) pour ${monthLabel} !`);
    }

    function sendInvoiceReminder(docId) {
      const inv = db.documents.find(d => d.id === docId);
      if (!inv) return;
      inv.relance1Le = new Date().toISOString().slice(0, 10);
      saveDB();
      const iban = (db.entreprise.iban || DEFAULT_IBAN).trim();
      const bic = (db.entreprise.bic || DEFAULT_BIC).trim();
      const subj = `Rappel de règlement — Facture ${inv.numero} (${db.entreprise.nom})`;
      const body = `Bonjour,\n\nSauf erreur ou omission de notre part, le règlement de la facture ${inv.numero} d'un montant de ${eur(inv.total)} (émise le ${fmtDateFr(inv.date)}) reste en attente.\n\nCoordonnées bancaires (RIB) pour le virement :\n• IBAN : ${iban}\n• BIC : ${bic}\n\nVous trouverez également la facture en pièce jointe.\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}\n${db.entreprise.tel}`;
      openEmailModal(inv.clientEmail || '', subj, body);
    }

    function sendSubscriptionReminder(clientId) {
      const c = db.clients.find(x => x.id === clientId);
      if (!c) return;
      const monthly = PACK_PRICES[c.pack] || 0;
      const iban = (db.entreprise.iban || DEFAULT_IBAN).trim();
      const bic = (db.entreprise.bic || DEFAULT_BIC).trim();
      const subj = `Renouvellement mensuel Pack ${c.pack} — ${db.entreprise.nom}`;
      const body = `Bonjour,\n\nVotre abonnement de maintenance web « Pack ${c.pack} » (${eur(monthly)} / mois) pour le site ${c.domain || c.name} arrive à échéance le ${fmtDateFr(c.echeance)}.\n\nCoordonnées bancaires (RIB) pour votre virement :\n• IBAN : ${iban}\n• BIC : ${bic}\n\nMerci pour votre confiance renouvelée.\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}`;
      openEmailModal(c.email || '', subj, body);
    }

    function saveCharge(e) {
      e.preventDefault();
      db.charges.push({ id: 'ch_' + Date.now(), label: document.getElementById('ch-label').value.trim(), amount: Number(document.getElementById('ch-amount').value) || 0 });
      saveDB(); closeModal('modal-charge'); e.target.reset();
    }
    function deleteCharge(id) { db.charges = db.charges.filter(c => c.id !== id); saveDB(); }

    function saveFiscalSettings() {
      db.fiscal.urssafRate = Number(document.getElementById('cfg-urssaf-rate').value) || 22.9;
      db.fiscal.monthlyGoal = Number(document.getElementById('cfg-monthly-goal').value) || 2000;
      saveDB();
      showToast('Paramètres fiscaux et URSSAF enregistrés !');
    }


    // =========================================================
    // 9. DOCUMENTS OFFICIELS (CHARTE FAC-2026 + RIB GARANTI)
    // =========================================================
    let currentDocLines = [{ desc: 'Création site web vitrine sur-mesure & SEO local', qty: 1, price: 490 }];

    function getNextDocumentNumber(type) {
      const year = new Date().getFullYear();
      const prefix = type === 'devis' ? `DEV-${year}-` : type === 'maintenance' ? `MNT-${year}-` : type === 'audit' ? `AUD-${year}-` : `FAC-${year}-`;
      const existing = (db.documents || []).filter(d => d.numero && d.numero.startsWith(prefix));
      const maxNum = existing.reduce((max, d) => {
        const n = parseInt(d.numero.replace(prefix, ''), 10);
        return !isNaN(n) && n > max ? n : max;
      }, type === 'facture' ? 8 : 0);
      return prefix + String(maxNum + 1).padStart(3, '0');
    }

    function openNewDocumentModal(type) {
      switchTab('documents');
      const typeEl = document.getElementById('doc-type');
      if (typeEl) typeEl.value = type;
      onDocTypeChange();
    }

    function onDocTypeChange() {
      const typeEl = document.getElementById('doc-type');
      const t = typeEl ? typeEl.value : 'facture';
      const lbl = document.getElementById('doc-next-number');
      if (lbl) lbl.textContent = `Prochain N° : ${getNextDocumentNumber(t)}`;
      const dueEl = document.getElementById('doc-due-date');
      if (dueEl && !dueEl.value) dueEl.value = addMonthStr(new Date().toISOString().slice(0, 10));
    }

    function populateDocEntitySelect() {
      const sel = document.getElementById('doc-entity-select');
      if (!sel) return;
      sel.innerHTML = '<option value="">-- Saisie manuelle libre --</option>' +
        (db.clients || []).map(c => `<option value="c:${c.id}">Client : ${c.name}</option>`).join('') +
        (db.prospects || []).map(p => `<option value="p:${p.id}">Prospect : ${p.name}</option>`).join('');
    }

    function applyDocEntity() {
      const val = document.getElementById('doc-entity-select').value;
      if (!val) return;
      const [kind, id] = val.split(':');
      if (kind === 'c') {
        const c = db.clients.find(x => x.id === id);
        if (c) {
          document.getElementById('doc-client-name').value = c.name;
          document.getElementById('doc-client-phone').value = c.phone || '';
          document.getElementById('doc-client-email').value = c.email || '';
          document.getElementById('doc-client-address').value = c.address || '';
        }
      } else {
        const p = db.prospects.find(x => x.id === id);
        if (p) {
          document.getElementById('doc-client-name').value = p.name;
          document.getElementById('doc-client-phone').value = p.phone || '';
          document.getElementById('doc-client-email').value = p.email || '';
          document.getElementById('doc-client-city').value = p.city || '';
          setDocLines([{ desc: `Refonte complète du site web ${p.name} & optimisation SEO`, qty: 1, price: p.budget || 790 }]);
        }
      }
    }

    function setDocLines(lines) { currentDocLines = lines; renderDocLines(); }
    function addDocLineRow() { currentDocLines.push({ desc: 'Option complémentaire', qty: 1, price: 90 }); renderDocLines(); }

    function renderDocLines() {
      const box = document.getElementById('doc-lines-container');
      if (!box) return;
      box.innerHTML = currentDocLines.map((l, idx) => `
        <div class="grid grid-cols-12 gap-2 items-center text-xs">
          <input type="text" value="${l.desc}" oninput="currentDocLines[${idx}].desc=this.value" placeholder="Désignation *" class="col-span-7 lym-input rounded-xl px-3 py-1.5" />
          <input type="number" min="1" value="${l.qty}" oninput="currentDocLines[${idx}].qty=Number(this.value)||1; updateDocTotal()" class="col-span-2 lym-input rounded-xl px-2 py-1.5 font-mono text-center" />
          <input type="number" step="0.01" value="${l.price}" oninput="currentDocLines[${idx}].price=Number(this.value)||0; updateDocTotal()" class="col-span-2 lym-input rounded-xl px-2 py-1.5 font-mono text-right" />
          <button type="button" onclick="currentDocLines.splice(${idx},1); renderDocLines()" class="col-span-1 text-muted hover:text-rose-500 text-center">✕</button>
        </div>
      `).join('');
      updateDocTotal();
    }

    function updateDocTotal() {
      const total = currentDocLines.reduce((s, l) => s + ((Number(l.qty) || 1) * (Number(l.price) || 0)), 0);
      const el = document.getElementById('doc-total-preview');
      if (el) el.textContent = eur(total);
      return total;
    }

    function saveAndDownloadDocument(downloadNow = true) {
      const typeEl = document.getElementById('doc-type');
      const type = typeEl ? typeEl.value : 'facture';
      const client = document.getElementById('doc-client-name').value.trim() || 'Client';
      const todayIso = new Date().toISOString().slice(0, 10);
      const dueDate = document.getElementById('doc-due-date')?.value || addMonthStr(todayIso);
      const total = updateDocTotal();
      const numero = getNextDocumentNumber(type);

      const matchingClient = (db.clients || []).find(c => c.name.trim().toLowerCase() === client.toLowerCase());
      const newDoc = {
        id: 'doc_' + Date.now(),
        type, numero, date: todayIso, dueDate, client,
        clientId: matchingClient ? matchingClient.id : '',
        clientRep: document.getElementById('doc-client-rep')?.value.trim() || '',
        clientSiret: document.getElementById('doc-client-siret')?.value.trim() || '',
        clientPhone: document.getElementById('doc-client-phone')?.value.trim() || '',
        clientEmail: document.getElementById('doc-client-email').value.trim(),
        clientAddress: document.getElementById('doc-client-address').value.trim(),
        clientCity: document.getElementById('doc-client-city')?.value.trim() || '',
        lines: structuredClone(currentDocLines),
        total, paid: false, paidDate: '', relance1Le: '', relance2Le: ''
      };
      if (type === 'facture' && detectSubscriptionClientForInvoice(newDoc)) {
        newDoc.isSubscription = true;
        newDoc.subscriptionPack = matchingClient.pack;
      }
      db.documents.unshift(newDoc);
      saveDB();
      if (downloadNow) downloadOfficialDocPDF(newDoc.id);
      showToast(`Document ${numero} enregistré !`);
    }

    function fmtSlashDate(iso) {
      if (!iso) return '';
      const parts = iso.split('-');
      return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : iso;
    }

    function downloadOfficialDocPDF(docId) {
      const d = db.documents.find(x => x.id === docId);
      if (!d || !window.jspdf) return;
      const { jsPDF } = window.jspdf;
      const pdf = new jsPDF({ unit: 'mm', format: 'a4' });
      const ent = db.entreprise;

      // Garantie RIB complet sur toutes les factures & documents
      const ibanVal = (ent.iban && ent.iban.trim()) ? ent.iban.trim() : DEFAULT_IBAN;
      const bicVal = (ent.bic && ent.bic.trim()) ? ent.bic.trim() : DEFAULT_BIC;

      const isFacture = d.type === 'facture';
      const docLabelUpper = d.type === 'devis' ? 'DEVIS' : d.type === 'maintenance' ? 'CONTRAT MAINTENANCE' : d.type === 'audit' ? 'AUDIT & DIAGNOSTIC' : 'FACTURE';
      const docLabelTitle = d.type === 'devis' ? 'Devis' : d.type === 'maintenance' ? 'Contrat de maintenance' : d.type === 'audit' ? 'Audit & Diagnostic' : 'Facture';
      const numHeaderLabel = d.type === 'devis' ? 'N° DE DEVIS' : d.type === 'maintenance' ? 'N° DE CONTRAT' : d.type === 'audit' ? 'N° D\'AUDIT' : 'N° DE FACTURE';
      const dateEmissionStr = fmtSlashDate(d.date);
      const dueIso = d.dueDate || addMonthStr(d.date);
      const dateEcheanceStr = fmtSlashDate(dueIso);

      pdf.setTextColor(15, 23, 42);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(22);
      pdf.text('Lymna', 16, 20);
      const lymW = pdf.getTextWidth('Lymna');
      pdf.setTextColor(2, 132, 199);
      pdf.text('.ai', 16 + lymW, 20);

      pdf.setTextColor(71, 85, 105);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(8.5);
      pdf.text('Sites web. Automatisations. Applications. IA', 16, 25.5);

      pdf.setFillColor(11, 19, 38);
      pdf.roundedRect(126, 11, 68, 22, 2, 2, 'F');
      pdf.setDrawColor(0, 242, 254);
      pdf.setLineWidth(0.5);
      pdf.roundedRect(126, 11, 68, 22, 2, 2, 'S');

      pdf.setTextColor(0, 242, 254);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(12);
      pdf.text(docLabelUpper, 160, 19.5, { align: 'center' });
      pdf.setTextColor(226, 232, 240);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(7.5);
      pdf.text('Sites. Automatisations. Applications', 160, 25.5, { align: 'center' });

      pdf.setTextColor(15, 23, 42);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(17);
      pdf.text(docLabelTitle, 16, 40);

      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(9);
      pdf.setTextColor(71, 85, 105);
      pdf.text(isFacture
        ? `Facture établie par ${ent.nom}, payable à 30 jours à compter de sa date d'émission.`
        : `Proposition commerciale établie par ${ent.nom}, valable 30 jours à compter de sa date d'émission.`, 16, 45.5);

      const metaY = 51;
      const boxW = 57;
      [
        { k: numHeaderLabel, v: d.numero },
        { k: 'DATE D\'ÉMISSION', v: dateEmissionStr },
        { k: isFacture ? 'ÉCHÉANCE DE PAIEMENT' : 'VALIDITÉ DE L\'OFFRE', v: dateEcheanceStr }
      ].forEach((mb, i) => {
        const bx = 16 + i * (boxW + 3.5);
        pdf.setFillColor(248, 250, 252);
        pdf.setDrawColor(203, 213, 225);
        pdf.roundedRect(bx, metaY, boxW, 14, 1.5, 1.5, 'FD');
        pdf.setTextColor(100, 116, 139);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(7.2);
        pdf.text(mb.k, bx + 3.5, metaY + 5);
        pdf.setTextColor(15, 23, 42);
        pdf.setFontSize(10);
        pdf.text(mb.v, bx + 3.5, metaY + 11);
      });

      let y = 71;
      pdf.setTextColor(2, 132, 199);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(9.5);
      pdf.text('Prestataire', 16, y);

      y += 2;
      pdf.setFillColor(248, 250, 252);
      pdf.setDrawColor(203, 213, 225);
      pdf.roundedRect(16, y, 178, 13.5, 1.5, 1.5, 'FD');
      pdf.setTextColor(15, 23, 42);
      pdf.setFontSize(8.5);
      pdf.text(`${ent.exploitant}, entrepreneur individuel (EI) - nom commercial ${ent.nom} • ${ent.adresse} - SIRET ${ent.siret}`, 19.5, y + 5.2);
      pdf.setFont('helvetica', 'normal');
      pdf.setTextColor(71, 85, 105);
      pdf.text(`${ent.email} - ${ent.tel} - ${ent.tva}.`, 19.5, y + 10.5);

      y += 20;
      pdf.setTextColor(2, 132, 199);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(9.5);
      pdf.text('Client', 16, y);

      y += 2;
      const clientBoxH = 38;
      pdf.setFillColor(255, 255, 255);
      pdf.setDrawColor(203, 213, 225);
      pdf.roundedRect(16, y, 178, clientBoxH, 1.5, 1.5, 'FD');
      pdf.line(16, y + 12.5, 194, y + 12.5);
      pdf.line(16, y + 25, 194, y + 25);
      pdf.line(105, y, 105, y + 25);
      pdf.line(75, y + 25, 75, y + clientBoxH);
      pdf.line(135, y + 25, 135, y + clientBoxH);

      const drawClientField = (label, val, x, fy, boldVal = false) => {
        pdf.setTextColor(100, 116, 139);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(6.8);
        pdf.text(label, x, fy);
        pdf.setTextColor(15, 23, 42);
        pdf.setFont('helvetica', boldVal ? 'bold' : 'normal');
        pdf.setFontSize(9);
        pdf.text(String(val || '—'), x, fy + 5.2);
      };

      drawClientField('RAISON SOCIALE / NOM', d.client, 19.5, y + 4.5, true);
      drawClientField('SIRET', d.clientSiret, 108.5, y + 4.5);
      drawClientField('REPRÉSENTÉ PAR (NOM, FONCTION)', d.clientRep, 19.5, y + 17);
      drawClientField('TÉLÉPHONE', d.clientPhone, 108.5, y + 17);
      drawClientField('ADRESSE', d.clientAddress, 19.5, y + 29.5);
      drawClientField('CODE POSTAL ET VILLE', d.clientCity, 78.5, y + 29.5);
      drawClientField('ADRESSE E-MAIL', d.clientEmail, 138.5, y + 29.5);

      y += clientBoxH + 7;
      pdf.setTextColor(2, 132, 199);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(9.5);
      pdf.text('Détail des prestations', 16, y);

      y += 2.5;
      pdf.setFillColor(11, 19, 38);
      pdf.rect(16, y, 178, 8.5, 'F');
      pdf.setTextColor(255, 255, 255);
      pdf.setFontSize(8.5);
      pdf.text('Désignation', 20, y + 5.7);
      pdf.text('Qté', 132, y + 5.7, { align: 'center' });
      pdf.text('Prix unitaire (€)', 162, y + 5.7, { align: 'right' });
      pdf.text('Total (€)', 190, y + 5.7, { align: 'right' });
      y += 8.5;

      (d.lines || []).forEach((l, idx) => {
        const descLines = pdf.splitTextToSize(l.desc || 'Prestation', 104);
        const rowH = Math.max(8.5, descLines.length * 4.8 + 4);
        pdf.setFillColor(idx % 2 === 0 ? 255 : 248, idx % 2 === 0 ? 255 : 250, idx % 2 === 0 ? 255 : 252);
        pdf.rect(16, y, 178, rowH, 'F');
        pdf.setDrawColor(203, 213, 225);
        pdf.rect(16, y, 178, rowH, 'S');
        pdf.setTextColor(15, 23, 42);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(9);
        pdf.text(descLines, 20, y + 5.5);
        pdf.text(String(l.qty || 1), 132, y + 5.5, { align: 'center' });
        pdf.text(`${Number(l.price || 0).toFixed(2).replace(/\.00$/, '')} €`, 162, y + 5.5, { align: 'right' });
        pdf.setFont('helvetica', 'bold');
        pdf.text(`${((l.qty || 1) * (l.price || 0)).toFixed(2).replace(/\.00$/, '')} €`, 190, y + 5.5, { align: 'right' });
        y += rowH;
      });

      pdf.setFillColor(241, 245, 249);
      pdf.rect(16, y, 178, 10, 'F');
      pdf.setDrawColor(203, 213, 225);
      pdf.rect(16, y, 178, 10, 'S');
      pdf.setTextColor(15, 23, 42);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(9);
      pdf.text('TOTAL À PAYER HT/TTC (TVA non applicable)', 162, y + 6.5, { align: 'right' });
      pdf.setTextColor(2, 132, 199);
      pdf.setFontSize(10.5);
      pdf.text(`${Number(d.total).toFixed(2).replace(/\.00$/, '')} €`, 190, y + 6.5, { align: 'right' });

      y += 14.5;
      pdf.setTextColor(71, 85, 105);
      pdf.setFont('helvetica', 'italic');
      pdf.setFontSize(8);
      pdf.text(`${ent.tva} : le total hors taxes est égal au total toutes taxes comprises.`, 16, y);

      y += 8;
      pdf.setTextColor(2, 132, 199);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(9.5);
      pdf.text('Conditions de règlement & Coordonnées bancaires (RIB)', 16, y);

      y += 2;
      pdf.setFillColor(248, 250, 252);
      pdf.setDrawColor(203, 213, 225);
      pdf.roundedRect(16, y, 178, 25, 1.5, 1.5, 'FD');
      pdf.setTextColor(51, 65, 85);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(7.8);
      const legalText = 'Facture payable à 30 jours à compter de sa date d\'émission, par virement bancaire. Tout retard entraîne de plein droit des pénalités calculées à trois fois le taux d\'intérêt légal, exigibles sans rappel, ainsi qu\'une indemnité forfaitaire de 40 € pour frais de recouvrement (art. L441-10 et D441-5 du Code de commerce).';
      pdf.text(pdf.splitTextToSize(legalText, 171), 19.5, y + 4.8);

      pdf.setTextColor(15, 23, 42);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(8.4);
      pdf.text(`Titulaire : ${ent.exploitant} (${ent.nom})  •  IBAN : ${ibanVal}  •  BIC : ${bicVal}`, 19.5, y + 21.5);

      pdf.setDrawColor(203, 213, 225);
      pdf.line(16, 276, 194, 276);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(7.8);
      pdf.setTextColor(71, 85, 105);
      pdf.text(`${ent.nom} - ${ent.exploitant}, entreprise individuelle (EI) - ${ent.adresse} - SIRET ${ent.siret}`, 16, 281);
      pdf.text(`${ent.email} • ${ent.tel} • ${ent.site} - ${ent.tva}`, 16, 285.5);
      pdf.text(`${ent.nom} • ${docLabelTitle} ${d.numero}  v. ${dateEmissionStr}`, 16, 290);
      pdf.text('Page 1/1', 194, 290, { align: 'right' });

      pdf.save(`Lymna-${docLabelTitle}-${d.numero}.pdf`);
    }

    function prepareDocumentEmail() {
      const client = document.getElementById('doc-client-name').value.trim() || 'Client';
      const email = document.getElementById('doc-client-email').value.trim();
      const type = document.getElementById('doc-type')?.value || 'facture';
      const total = updateDocTotal();
      const iban = (db.entreprise.iban || DEFAULT_IBAN).trim();
      const bic = (db.entreprise.bic || DEFAULT_BIC).trim();
      const ribBlock = type === 'facture' ? `\n\nCoordonnées bancaires (RIB) pour le règlement par virement :\n• IBAN : ${iban}\n• BIC : ${bic}` : '';
      openEmailModal(
        email,
        `${type === 'devis' ? 'Devis' : 'Facture'} ${db.entreprise.nom} — ${client}`,
        `Bonjour,\n\nVeuillez trouver ci-joint ${type === 'devis' ? 'votre devis' : 'votre facture'} d'un montant de ${eur(total)} concernant notre prestation pour ${client}.${ribBlock}\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}`
      );
    }

    function sendDocumentByEmail(docId) {
      const d = db.documents.find(x => x.id === docId);
      if (!d) return;
      const iban = (db.entreprise.iban || DEFAULT_IBAN).trim();
      const bic = (db.entreprise.bic || DEFAULT_BIC).trim();
      const ribBlock = d.type === 'facture' ? `\n\nCoordonnées bancaires (RIB) pour le règlement par virement :\n• IBAN : ${iban}\n• BIC : ${bic}` : '';
      openEmailModal(
        d.clientEmail || '',
        `${d.type === 'devis' ? 'Devis' : 'Facture'} ${d.numero} — ${db.entreprise.nom}`,
        `Bonjour,\n\nVeuillez trouver ci-joint le document ${d.numero} d'un montant de ${eur(d.total)}.${ribBlock}\n\nBien cordialement,\n${db.entreprise.exploitant} — ${db.entreprise.nom}`
      );
    }

    function generateMonthlyBilanPDF() {
      if (!window.jspdf) return;
      const { jsPDF } = window.jspdf;
      const pdf = new jsPDF({ unit: 'mm', format: 'a4' });
      const f = computeFinances();
      const monthStr = new Date().toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
      pdf.setFillColor(11, 19, 38);
      pdf.rect(0, 0, 210, 36, 'F');
      pdf.setTextColor(0, 242, 254);
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(20);
      pdf.text(`BILAN MENSUEL — ${db.entreprise.nom.toUpperCase()}`, 16, 17);
      pdf.setTextColor(255, 255, 255);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(10);
      pdf.text(`Période : ${monthStr} • Généré le ${new Date().toLocaleDateString('fr-FR')}`, 16, 26);

      const rows = [
        ['Ventes pures encaissées (Prestations)', eur(f.purePaidAmount)],
        ['Abonnements encaissés (Maintenance)', eur(f.aboPaidAmount)],
        ['Ventes Store (Applications)', eur(f.storeRev)],
        ['Chiffre d’affaires global encaissé', eur(f.caEncaisse)],
        ['Factures en attente de règlement', eur(f.unpaidAmount)],
        ['Provision cotisations URSSAF (22,9 %)', `-${eur(f.urssaf)}`],
        ['Charges fixes mensuelles', `-${eur(f.charges)}`],
        ['Bénéfice Net Disponible estimé', eur(f.net)]
      ];
      let y = 50;
      rows.forEach(([k, v], i) => {
        pdf.setFillColor(i % 2 === 0 ? 248 : 241, 250, 252);
        pdf.rect(16, y, 178, 10.5, 'F');
        pdf.setTextColor(15, 23, 42);
        pdf.setFont('helvetica', i === rows.length - 1 ? 'bold' : 'normal');
        pdf.setFontSize(10);
        pdf.text(k, 20, y + 7);
        pdf.text(v, 190, y + 7, { align: 'right' });
        y += 11.5;
      });
      pdf.save(`Bilan-Mensuel-Lymna-${new Date().toISOString().slice(0, 7)}.pdf`);
    }

    function renderDocuments() {
      onDocTypeChange();
      renderDocLines();
      const f = computeFinances();
      const bilanBox = document.getElementById('bilan-month-summary');
      if (bilanBox) {
        bilanBox.innerHTML = `
          <div class="flex justify-between p-2.5 rounded-xl lym-sub"><span>Encaissé global</span><strong class="font-mono text-emerald-500">${eur(f.caEncaisse)}</strong></div>
          <div class="flex justify-between p-2.5 rounded-xl lym-sub"><span>URSSAF (22,9 %)</span><strong class="font-mono text-rose-500">-${eur(f.urssaf)}</strong></div>
          <div class="flex justify-between p-2.5 rounded-xl lym-sub"><span>Charges fixes</span><strong class="font-mono text-muted">-${eur(f.charges)}</strong></div>
          <div class="flex justify-between p-2.5 rounded-xl bg-cyan-500/10 border border-cyan-400/30"><strong>Net disponible</strong><strong class="font-mono text-accent">${eur(f.net)}</strong></div>
        `;
      }
      const hist = document.getElementById('documents-history-list');
      if (hist) {
        hist.innerHTML = (db.documents || []).map(d => `
          <div class="p-3 rounded-xl lym-sub flex flex-wrap items-center justify-between gap-2 text-xs">
            <div><span class="font-mono font-bold text-accent">${d.numero}</span> • <strong>${d.client}</strong> <span class="text-muted ml-2">(${fmtDateFr(d.date)})</span></div>
            <div class="flex items-center gap-2">
              <strong class="font-mono">${eur(d.total)}</strong>
              <button onclick="downloadOfficialDocPDF('${d.id}')" class="px-2.5 py-1 rounded-lg lym-card font-semibold">PDF</button>
              <button onclick="sendDocumentByEmail('${d.id}')" class="px-2.5 py-1 rounded-lg lym-card font-semibold">E-mail</button>
              <button onclick="deleteDocument('${d.id}')" class="px-2 py-1 rounded-lg text-muted hover:text-rose-400">🗑️</button>
            </div>
          </div>
        `).join('');
      }
      const ent = db.entreprise;
      ['nom', 'exploitant', 'adresse', 'siret', 'tel', 'email', 'site', 'tva', 'iban', 'bic'].forEach(k => {
        const el = document.getElementById('ent-' + k);
        if (el) el.value = ent[k] || (k === 'iban' ? DEFAULT_IBAN : k === 'bic' ? DEFAULT_BIC : '');
      });
    }

    function saveEntrepriseInfo() {
      ['nom', 'exploitant', 'adresse', 'siret', 'tel', 'email', 'site', 'tva', 'iban', 'bic'].forEach(k => {
        const el = document.getElementById('ent-' + k);
        if (el) db.entreprise[k] = el.value.trim();
      });
      if (!db.entreprise.iban) db.entreprise.iban = DEFAULT_IBAN;
      if (!db.entreprise.bic) db.entreprise.bic = DEFAULT_BIC;
      saveDB();
      showToast('Vos informations entreprise et RIB ont été mis à jour !');
    }

    // =========================================================
    // 10. TÂCHES, CHRONO, SAUVEGARDE & FIREBASE
    // =========================================================
    function renderTasks() {
      const list = document.getElementById('tasks-list');
      if (list) {
        list.innerHTML = (db.taches || []).map(t => `
          <div class="p-3 rounded-xl lym-sub flex items-center justify-between text-xs">
            <label class="flex items-center gap-2.5 cursor-pointer">
              <input type="checkbox" ${t.done ? 'checked' : ''} onchange="toggleTask('${t.id}')" class="accent-cyan-500" />
              <span class="${t.done ? 'line-through text-muted' : ''}">${t.text}</span>
            </label>
            <button onclick="deleteTask('${t.id}')" class="text-muted hover:text-rose-500">✕</button>
          </div>
        `).join('');
      }
      if (document.getElementById('sc-availability')) document.getElementById('sc-availability').value = db.siteControl.availability || '';
      if (document.getElementById('sc-projets')) document.getElementById('sc-projets').value = (db.siteControl.projets ?? '') === null ? '' : (db.siteControl.projets ?? '');
      if (document.getElementById('site-firebase-input')) document.getElementById('site-firebase-input').value = db.siteControl.firebaseConfig || '';
      const originLbl = document.getElementById('current-app-origin');
      if (originLbl) originLbl.textContent = window.location.protocol === 'file:' ? 'Mode Fichier Local' : window.location.hostname;
    }

    function addTask(e) { e.preventDefault(); const inp = document.getElementById('task-input'); db.taches.unshift({ id: 't_' + Date.now(), text: inp.value.trim(), done: false }); inp.value = ''; saveDB(); }
    function toggleTask(id) { const t = db.taches.find(x => x.id === id); if (t) { t.done = !t.done; saveDB(); } }
    function deleteTask(id) { db.taches = db.taches.filter(t => t.id !== id); saveDB(); }

    function saveSiteAndFirebase() {
      db.siteControl.availability = document.getElementById('sc-availability').value.trim();
      db.siteControl.firebaseConfig = document.getElementById('site-firebase-input').value.trim();
      const p = document.getElementById('sc-projets').value.trim();
      db.siteControl.projets = /^\d{1,3}$/.test(p) ? parseInt(p, 10) : null;
      saveDB(); initFirebaseBridge(); publierVitrine();
    }

    // Publie « Projets en cours » et la disponibilité sur la page d'accueil (via moteur.php)
    function publierVitrine() {
      fetch('/admin-acces.php?api=vitrine', {
        method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ projets: db.siteControl.projets === null || db.siteControl.projets === undefined ? '' : String(db.siteControl.projets), dispo: db.siteControl.availability || '' })
      }).then(r => r.ok ? r.json() : null)
        .then(d => showToast(d && d.ok ? 'Paramètres enregistrés et publiés sur lymna.fr !' : 'Enregistré ici, mais la publication sur lymna.fr a échoué.'))
        .catch(() => showToast('Enregistré ici, mais la publication sur lymna.fr a échoué.'));
    }

    // Firebase : la base de données n'est lisible qu'une fois connecté avec le compte contact@lymna.fr (règles Firestore).
    let fbAuthBound = false, fbRdvUnsub = null, fbLoginAsked = false;
    function rdvFromDoc(doc) {
      const d = doc.data();
      return {
        id: doc.id, title: d.title || 'Visio Google Meet', date: d.date || new Date().toISOString().slice(0, 10),
        time: d.time || '14:00', type: d.type || 'visio', source: d.source || 'Formulaire lymna.fr',
        contact: d.contact || '', link: meetPermanent(d.link || db.siteControl.defaultMeetLink),
        fathomLink: d.fathomLink || '', notes: d.notes || ''
      };
    }
    function startRdvSync() {
      const badge = document.getElementById('agenda-sync-badge');
      if (fbRdvUnsub) fbRdvUnsub();
      fbRdvUnsub = firestoreDB.collection('lymna_rdv').onSnapshot(snap => {
        let addedCount = 0;
        snap.forEach(doc => {
          if (rdvEstSupprime(doc.id)) { effacerRdvFirebase(doc.id); return; }
          if (!db.rdvs.find(r => r.id === doc.id)) { db.rdvs.push(rdvFromDoc(doc)); addedCount++; }
        });
        if (badge) badge.textContent = `● Google Meet + Firebase (${snap.size} RDV)`;
        localStorage.setItem(STORAGE_KEY, JSON.stringify(db)); if (addedCount > 0) syncMarquer();
        renderAgenda(); renderDashboard(); renderGlobalAlerts();
        if (addedCount > 0) showToast(`📅 ${addedCount} nouveau(x) rendez-vous Google Meet synchronisé(s) !`);
      }, () => { if (badge) badge.textContent = '● Firebase : accès refusé (règles)'; });
    }
    function initFirebaseBridge() {
      let raw = db.siteControl.firebaseConfig;
      // Les anciens projets Firebase (lymna-ai, lymna-3f6c1) sont abandonnés : une ancienne sauvegarde passe automatiquement au nouveau projet.
      if (!raw || !raw.trim() || /"projectId"\s*:\s*"(lymna-ai|lymna-3f6c1)"/.test(raw)) { raw = DEFAULT_DB.siteControl.firebaseConfig; db.siteControl.firebaseConfig = raw; }
      const badge = document.getElementById('agenda-sync-badge');
      if (!raw || typeof firebase === 'undefined' || !firebase.auth) return;
      try {
        const cfg = JSON.parse(raw);
        if (!cfg.projectId) return;
        const app = firebase.apps.length ? firebase.app() : firebase.initializeApp(cfg);
        if (fbAuthBound) return;
        fbAuthBound = true;
        firebase.auth(app).onAuthStateChanged(user => {
          if (!user) {
            firestoreDB = null;
            if (fbRdvUnsub) { fbRdvUnsub(); fbRdvUnsub = null; }
            if (badge) badge.textContent = '● Firebase : connexion requise';
            if (!fbLoginAsked) { fbLoginAsked = true; showFirebaseLogin(); }
            return;
          }
          firestoreDB = firebase.firestore(app);
          startRdvSync();
        });
      } catch (e) {}
    }
    function showFirebaseLogin() {
      if (document.getElementById('fb-login')) return;
      const w = document.createElement('div');
      w.id = 'fb-login';
      w.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(2,6,16,.75);display:flex;align-items:center;justify-content:center;padding:20px';
      w.innerHTML = `<form style="width:100%;max-width:380px;background:#0a1224;border:1px solid #1b2a47;border-radius:18px;padding:24px;color:#e6f1ff;font:15px/1.5 system-ui,sans-serif">
        <div style="font-weight:700;font-size:17px;margin-bottom:6px">Connexion à la base Firebase</div>
        <div style="font-size:13px;color:#9fb3d1;margin-bottom:14px">Pour recevoir les rendez-vous et publier les actualités. À faire une seule fois sur cet appareil.</div>
        <label style="font-size:13px;color:#9fb3d1">E-mail</label>
        <input name="e" type="email" autocomplete="username" value="contact@lymna.fr" required style="width:100%;margin:4px 0 10px;padding:10px 12px;border-radius:10px;border:1px solid #23365c;background:#060c1a;color:#fff">
        <label style="font-size:13px;color:#9fb3d1">Mot de passe Firebase</label>
        <input name="p" type="password" autocomplete="current-password" required style="width:100%;margin:4px 0 6px;padding:10px 12px;border-radius:10px;border:1px solid #23365c;background:#060c1a;color:#fff">
        <div data-err style="color:#fda4af;font-size:13px;min-height:20px"></div>
        <div style="display:flex;gap:8px;margin-top:8px">
          <button type="button" data-later style="flex:1;padding:10px;border-radius:10px;border:1px solid #23365c;background:transparent;color:#cbd5e1;cursor:pointer">Plus tard</button>
          <button type="submit" style="flex:2;padding:10px;border-radius:10px;border:0;background:linear-gradient(90deg,#22d3ee,#34d399);color:#03121a;font-weight:700;cursor:pointer">Se connecter</button>
        </div></form>`;
      document.body.appendChild(w);
      const f = w.querySelector('form');
      w.querySelector('[data-later]').onclick = () => w.remove();
      f.onsubmit = async ev => {
        ev.preventDefault();
        const err = w.querySelector('[data-err]'); err.textContent = '';
        try {
          await firebase.auth().signInWithEmailAndPassword(f.e.value.trim(), f.p.value);
          w.remove(); showToast('✅ Firebase connecté');
        } catch (e) {
          err.textContent = /wrong-password|invalid-credential|user-not-found|invalid-login/.test(e.code || '') ? 'E-mail ou mot de passe incorrect.'
            : /too-many-requests/.test(e.code || '') ? 'Trop d’essais, patientez quelques minutes.'
            : /operation-not-allowed/.test(e.code || '') ? 'Activez « Adresse e-mail/Mot de passe » dans Firebase › Authentication.'
            : 'Connexion impossible (' + (e.code || 'erreur') + ').';
        }
      };
    }

    async function forceSyncRdvFromFirebase() {
      if (!firestoreDB) initFirebaseBridge();
      if (!firestoreDB) { showFirebaseLogin(); return; }
      try {
        const snap = await firestoreDB.collection('lymna_rdv').get();
        let added = 0;
        snap.forEach(doc => {
          if (rdvEstSupprime(doc.id)) { effacerRdvFirebase(doc.id); return; }
          if (!db.rdvs.some(r => r.id === doc.id)) { db.rdvs.push(rdvFromDoc(doc)); added++; }
        });
        saveDB();
        showToast(added > 0 ? `✅ ${added} rendez-vous récupéré(s) !` : `Agenda synchronisé (${snap.size} RDV).`);
      } catch (err) {
        showToast('Vérifiez les règles Firestore pour lymna_rdv.');
      }
    }

    function toggleChrono() {
      const btn = document.getElementById('chrono-toggle-btn');
      if (chronoRunning) { clearInterval(chronoInterval); chronoRunning = false; btn.textContent = '▶ Reprendre'; }
      else {
        chronoRunning = true; btn.textContent = '⏸ Pause';
        chronoInterval = setInterval(() => {
          chronoSeconds++;
          const h = String(Math.floor(chronoSeconds / 3600)).padStart(2, '0');
          const m = String(Math.floor((chronoSeconds % 3600) / 60)).padStart(2, '0');
          const s = String(chronoSeconds % 60).padStart(2, '0');
          document.getElementById('chrono-display').textContent = `${h}:${m}:${s}`;
        }, 1000);
      }
    }
    function saveChronoSession() { resetChrono(); showToast('Session Focus enregistrée !'); }
    function resetChrono() { clearInterval(chronoInterval); chronoRunning = false; chronoSeconds = 0; document.getElementById('chrono-display').textContent = '00:00:00'; document.getElementById('chrono-toggle-btn').textContent = '▶ Démarrer'; }

    let deferredInstallPrompt = null;
    // Le manifeste est maintenant un vrai fichier : /admin.webmanifest (nom « Centre de Commandement Lymna.fr », icône vague)
    function setupChromeWebAppManifest() {}

    window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferredInstallPrompt = e; });
    async function triggerChromeAppInstall() {
      if (deferredInstallPrompt) { deferredInstallPrompt.prompt(); await deferredInstallPrompt.userChoice; deferredInstallPrompt = null; return; }
      showToast('Dans Chrome : menu ⋮ → Caster, enregistrer et partager → Installer la page en tant qu’application.');
    }
    function downloadDesktopShortcut() {
      const targetUrl = window.location.href.startsWith('http') ? window.location.href : 'https://lymna.fr/admin.html';
      const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([`[InternetShortcut]\r\nURL=${targetUrl}\r\n`], { type: 'application/internet-shortcut' })); a.download = 'Lymna-Commandement.url'; a.click();
    }

    function exportBackupJSON() {
      const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(db, null, 2)], { type: 'application/json' })); a.download = `Sauvegarde-Lymna-${new Date().toISOString().slice(0, 10)}.json`; a.click();
    }
    function importBackupJSON(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = e => { try { db = JSON.parse(e.target.result); if (db && db.entreprise) rebrandEntreprise(db.entreprise); applyTheme(db.theme || 'dark'); saveDB(); showToast('Sauvegarde restaurée !'); } catch (err) {} };
      reader.readAsText(file);
    }
    function acknowledgeLiveSaleNotif() { db.unreadStoreSalesCount = 0; saveDB(); switchTab('store-sales'); }

    function refreshAllUI() {
      renderGlobalAlerts();
      renderDashboard();
      renderAgenda();
      renderProspects();
      renderClients();
      renderVeilleIA();
      renderSemaines();
      renderStoreSales();
      renderCompta();
      renderDocuments();
      renderTasks();
    }

    window.addEventListener('DOMContentLoaded', () => {
      setupChromeWebAppManifest();
      applyTheme(db.theme || 'dark');
      initFirebaseBridge();
      checkAndProcessDueSubscriptions();
      refreshAllUI();
      suggestDynamicHashtags();
      switchTab('dashboard');
      setInterval(renderGlobalAlerts, 60000);
      loadFrequentation(freqJours);   // pastille « visiteurs aujourd’hui » dans le menu
      setInterval(() => loadFrequentation(), 10 * 60000);
      syncDemarrer().then(() => { loadStoreServeur(); loadAuto(); });   // sauvegarde serveur & synchro, puis ventes Stripe et rétractations
      setInterval(() => { if (!document.hidden && sync.pret && !sync.dirty) loadStoreServeur(); }, 2 * 60000);
      setInterval(syncVerifier, 45000);
      document.addEventListener('visibilitychange', () => { if (!document.hidden) syncVerifier(); else if (sync.dirty && sync.pret) syncEnvoyer(); });
      loadMails();                     // pastille « nouveaux e-mails » dans l'en-tête
      setInterval(() => { if (!document.hidden) loadMails(); }, 2 * 60000);
      document.addEventListener('visibilitychange', () => { if (!document.hidden) loadMails(); });
    });
  </script>
</body>
</html>
LYMNA_ADMIN_HTML;
