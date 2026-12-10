/**
 * UI Calculadora DEMO CHAT — misma visual; Plano = lectura + chat de confirmación.
 * Sin tocar motor.js (única fuente de despiece).
 */
(function () {
  'use strict';

  const MENU_ORDER = [
    'tumbado-gypsum',
    'tumbado-f47',
    'tumbado-modular',
    'revoque',
    'empaste',
    'pared-una',
    'pared-doble',
    'aquapanel',
    'revestimiento-f60',
  ];

  const MQ_DESKTOP = window.matchMedia('(min-width: 900px)');
  /** Mismo número que header / demos IMPROGYP */
  const WA_PHONE = '593991754887';
  const WA_MSG_MAX = 1700;
  const WA_ITEMS_MAX = 28;

  const state = {
    moduleId: 'tumbado-gypsum',
    /** 'manual' | 'plano' */
    mode: 'manual',
    areaManual: 10,
    areaPlano: 0,
    /** Área leída del plano (superficie piso/tumbado) cuando no viene de ml×altura */
    areaLectura: 0,
    /** Cotas editables post-lectura */
    largoLectura: 0,
    anchoLectura: 0,
    areaGemini: 0,
    areaCorregida: false,
    mlGemini: 0,
    mlCorregida: false,
    mlDudosa: false,
    mlEstimado: false,
    tramosLectura: [],
    fachadaMl: 0,
    terrazaMl: 0,
    incluirTerraza: false,
    incluirFachada: false,
    perimetroEst: 0,
    /** true si el usuario editó cotas y aún no pulsó Aplicar */
    medidasDirty: false,
    lana: '35.70',
    dist: '0.61',
    placa: '1.21x0.605',
    studMedida: 3,
    mlInteriores: 0,
    /** Altura en pestaña Plano (antes o después de subir) */
    altura: 0,
    /** Lectura lista (cotas) */
    planoHasLectura: false,
    /** Usuario ya confirmó el popup de cotas/fachada */
    cotasAlertDone: false,
    /** Sistema elegido en Plano (uno solo) — null hasta que el usuario elige */
    planoModuleId: null,
    tipoPlano: null,
    moduloSugerido: null,
    /** Demo chat */
    chatId: null,
    chatBusy: false,
    chatTurnsLeft: 8,
    lastLectura: null,
    lastSugerencia: null,
    lastImageB64: null,
    lastImageMime: null,
  };

  const WALL_MODULES = {
    'pared-una': true,
    'pared-doble': true,
    aquapanel: true,
    'revestimiento-f60': true,
  };

  const PARED_PICK = ['pared-una', 'pared-doble', 'aquapanel', 'revestimiento-f60'];
  const TUMBADO_PICK = ['tumbado-gypsum', 'tumbado-f47', 'tumbado-modular', 'revoque', 'empaste'];

  function isWallModule(id) {
    return !!WALL_MODULES[id || activeModuleId()];
  }

  /** Antes de elegir sistema: si hay ml/tramos → pared; si solo área → tumbado. */
  function chatLikelyWall() {
    if (state.planoModuleId) return isWallModule(state.planoModuleId);
    if (state.mlInteriores > 0 || (state.tramosLectura && state.tramosLectura.length)) return true;
    if (state.areaLectura > 0 && !(state.mlInteriores > 0)) return false;
    return true;
  }

  function planoNeedsWallFields() {
    if (state.planoModuleId) return isWallModule(state.planoModuleId);
    return chatLikelyWall();
  }

  function planoNeedsFloorFields() {
    if (state.planoModuleId) return !isWallModule(state.planoModuleId);
    return !chatLikelyWall();
  }

  function lectorFocusMensaje() {
    if (state.planoModuleId && planoNeedsFloorFields()) {
      return (
        'El usuario eligió TUMBADO/cielorraso. Prioriza largo_m, ancho_m y area_m2 = largo×ancho. ' +
        'Deja tramos vacíos y total_ml_interiores null.'
      );
    }
    // Sin sistema aún o pared: lectura de planta / divisiones
    return (
      'Lee el plano de planta. ' +
      '1) largo_m y ancho_m de la caja exterior si están. ' +
      '2) Separa capas: total_ml_interiores = solo divisiones entre ambientes; ' +
      'terraza_ml = muros a terraza/patio solo si existen; fachada_ml = perímetro. ' +
      'PROHIBIDO meter fachada, vanos de ventana/puerta o espesores en total_ml_interiores. ' +
      'Estudio 5×7 tipico: divisiones ~7.9–8, fachada ~24. ' +
      (state.altura > 0 ? 'Altura libre del usuario: ' + state.altura + ' m.' : '')
    );
  }

  const LECTOR_PRESET_KEY = 'calcC3LectorPreset';
  const CREDITS_KEY = 'calcC3Credits';
  const CREDITS_PACK_KEY = 'calcC3ActivePack';
  const LECTOR_PRESETS_OK = {
    'gemini-lite': true,
    'gemini-pro': true,
  };
  const CREDITS_PACKS = {
    5: { price: 6, label: '5 lecturas' },
    15: { price: 15, label: '15 lecturas' },
    40: { price: 32, label: '40 lecturas' },
  };

  /** Preset desde el selector (Estándar por defecto). */
  function getLectorPreset() {
    const sel = document.getElementById('lector-preset');
    const v = sel ? String(sel.value || '') : '';
    if (LECTOR_PRESETS_OK[v]) return v;
    try {
      const saved = localStorage.getItem(LECTOR_PRESET_KEY) || '';
      if (LECTOR_PRESETS_OK[saved]) return saved;
    } catch (e) { /* ignore */ }
    return 'gemini-lite';
  }

  function getCreditsBalance() {
    try {
      const n = parseInt(localStorage.getItem(CREDITS_KEY) || '0', 10);
      return isNaN(n) || n < 0 ? 0 : n;
    } catch (e) {
      return 0;
    }
  }

  function getActivePack() {
    try {
      const n = parseInt(localStorage.getItem(CREDITS_PACK_KEY) || '0', 10);
      return CREDITS_PACKS[n] ? n : 0;
    } catch (e) {
      return 0;
    }
  }

  function setActivePack(n) {
    try {
      if (n && CREDITS_PACKS[n]) {
        localStorage.setItem(CREDITS_PACK_KEY, String(n));
      } else {
        localStorage.removeItem(CREDITS_PACK_KEY);
      }
    } catch (e) { /* ignore */ }
  }

  function setCreditsBalance(n) {
    const v = Math.max(0, Math.floor(Number(n) || 0));
    try {
      localStorage.setItem(CREDITS_KEY, String(v));
    } catch (e) { /* ignore */ }
    if (v <= 0) {
      setActivePack(0);
    }
    syncCreditsUi();
    return v;
  }

  /** Resta 1 crédito Avanzado tras lectura OK. */
  function consumeAvanzadoCredit() {
    const bal = getCreditsBalance();
    if (bal < 1) return false;
    setCreditsBalance(bal - 1);
    if (getCreditsBalance() <= 0) {
      clearBoughtPackUi();
    } else {
      const pack = getActivePack();
      if (pack > 0) markBoughtPack(pack, false);
    }
    return true;
  }

  function syncCreditsUi() {
    const bal = getCreditsBalance();
    const chip = document.getElementById('credits-chip');
    const modalBal = document.getElementById('credits-modal-balance');
    const opt = document.getElementById('opt-avanzado');
    const proTitle = document.getElementById('intel-opt-pro-title');
    const avancadoLabel = 'Avanzado · ' + bal + ' cr';
    if (chip) {
      chip.textContent = String(bal);
      chip.classList.toggle('is-empty', bal <= 0);
      chip.classList.toggle('has-credits', bal > 0);
    }
    if (modalBal) modalBal.textContent = String(bal);
    if (opt) opt.textContent = avancadoLabel;
    if (proTitle) proTitle.textContent = avancadoLabel;
    syncIntelTriggerLabel();
    syncModelBarVisibility();
  }

  /** Manual: oculta barra. Plano: créditos/reset solo si Avanzado. */
  function syncModelBarVisibility() {
    const sel = document.getElementById('lector-preset');
    const isAvanzado = !!(sel && sel.value === 'gemini-pro');
    document.body.classList.toggle('calc-intel-avanzado', isAvanzado);
  }

  function syncIntelTriggerLabel() {
    const sel = document.getElementById('lector-preset');
    const valueEl = document.getElementById('lector-preset-value');
    if (!sel || !valueEl) return;
    const id = sel.value;
    if (id === 'gemini-pro') {
      const compact = window.matchMedia('(max-width: 768px)').matches;
      valueEl.textContent = compact ? 'Avanzado' : ('Avanzado · ' + getCreditsBalance() + ' cr');
    } else {
      valueEl.textContent = 'Estándar';
    }
    const menu = document.getElementById('lector-preset-menu');
    if (menu) {
      menu.querySelectorAll('.calc-intel-option').forEach(function (opt) {
        const active = opt.getAttribute('data-value') === id;
        opt.classList.toggle('is-active', active);
        opt.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }
  }

  function setLectorPreset(id, opts) {
    const o = opts || {};
    if (!LECTOR_PRESETS_OK[id]) return;
    const sel = document.getElementById('lector-preset');
    if (sel) sel.value = id;
    try {
      localStorage.setItem(LECTOR_PRESET_KEY, id);
    } catch (e) { /* ignore */ }
    syncIntelTriggerLabel();
    syncModelBarVisibility();
    if (!o.silent) {
      if (id === 'gemini-pro' && getCreditsBalance() < 1) {
        showToast('Avanzado listo · 1 crédito al leer el plano');
      } else {
        const label =
          id === 'gemini-pro'
            ? 'Avanzado · ' + getCreditsBalance() + ' cr'
            : 'Estándar';
        showToast('Inteligencia: ' + label + ' · aplica en la próxima lectura');
      }
    }
  }

  function closeIntelMenu() {
    const wrap = document.getElementById('calc-intel');
    const trigger = document.getElementById('lector-preset-trigger');
    const menu = document.getElementById('lector-preset-menu');
    if (wrap) wrap.classList.remove('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
    if (menu) menu.hidden = true;
  }

  function openIntelMenu() {
    const wrap = document.getElementById('calc-intel');
    const trigger = document.getElementById('lector-preset-trigger');
    const menu = document.getElementById('lector-preset-menu');
    if (wrap) wrap.classList.add('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
    if (menu) menu.hidden = false;
    syncIntelTriggerLabel();
  }

  function openCreditsModal() {
    const modal = document.getElementById('credits-modal');
    if (!modal) return;
    syncCreditsUi();
    restoreActivePackUi();
    modal.hidden = false;
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeCreditsModal() {
    const modal = document.getElementById('credits-modal');
    if (!modal) return;
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
  }

  function clearBoughtPackUi() {
    const packs = document.getElementById('credits-packs');
    if (!packs) return;
    packs.querySelectorAll('.calc-credits-pack').forEach(function (el) {
      el.classList.remove('is-bought', 'is-pulse', 'is-locked');
      el.disabled = false;
      el.removeAttribute('aria-pressed');
      const badges = el.querySelectorAll('.calc-credits-pack-badge.is-bought');
      badges.forEach(function (b) {
        b.hidden = true;
      });
    });
    const fb = document.getElementById('credits-feedback');
    if (fb) {
      fb.hidden = true;
      fb.textContent = '';
    }
  }

  function restoreActivePackUi() {
    const pack = getActivePack();
    const bal = getCreditsBalance();
    if (pack > 0 && bal > 0) {
      markBoughtPack(pack, false);
    } else if (bal <= 0) {
      clearBoughtPackUi();
    }
  }

  function markBoughtPack(packSize, pulse) {
    const packs = document.getElementById('credits-packs');
    if (!packs) return;
    packs.querySelectorAll('.calc-credits-pack').forEach(function (el) {
      const n = parseInt(el.getAttribute('data-pack') || '0', 10);
      const bought = n === packSize;
      el.disabled = false;
      el.classList.remove('is-locked');
      el.classList.toggle('is-bought', bought);
      el.classList.toggle('is-pulse', !!(pulse && bought));
      el.setAttribute('aria-pressed', bought ? 'true' : 'false');
      const badge = el.querySelector('.calc-credits-pack-badge.is-bought');
      if (badge) badge.hidden = !bought;
    });
    const fb = document.getElementById('credits-feedback');
    if (fb) {
      fb.hidden = false;
      fb.innerHTML =
        '<i class="fa-solid fa-circle-check"></i> Pack activo: <b>' +
        packSize +
        '</b> créditos · saldo <b>' +
        getCreditsBalance() +
        '</b>. Puedes cambiar de pack cuando quieras.';
    }
    if (pulse) {
      const bal = document.getElementById('credits-modal-balance');
      const chip = document.getElementById('credits-chip');
      if (bal) {
        bal.classList.remove('is-flash');
        void bal.offsetWidth;
        bal.classList.add('is-flash');
      }
      if (chip) {
        chip.classList.remove('is-flash');
        void chip.offsetWidth;
        chip.classList.add('is-flash');
      }
    }
  }

  function purchasePack(packSize) {
    const pack = CREDITS_PACKS[packSize];
    if (!pack) return;
    // Reemplaza el saldo por el pack elegido (no acumula, no bloquea otros).
    setActivePack(packSize);
    const next = setCreditsBalance(packSize);
    markBoughtPack(packSize, true);
    showToast('Pack ' + packSize + ' · saldo ' + next);
  }

  function ensureAvanzadoCreditsOrBlock() {
    if (getLectorPreset() !== 'gemini-pro') return true;
    if (getCreditsBalance() >= 1) return true;
    showToast('Sin créditos Avanzado · elige un pack');
    openCreditsModal();
    return false;
  }

  function resetCreditsBalance() {
    setActivePack(0);
    setCreditsBalance(0);
    clearBoughtPackUi();
    showToast('Saldo reiniciado · 0 créditos');
  }

  function wireCreditsModal() {
    const btn = document.getElementById('btn-credits');
    const closeBtn = document.getElementById('credits-modal-close');
    const okBtn = document.getElementById('credits-modal-ok');
    const resetBtn = document.getElementById('credits-reset');
    const resetBar = document.getElementById('btn-credits-reset');
    const modal = document.getElementById('credits-modal');
    const packs = document.getElementById('credits-packs');

    syncCreditsUi();
    restoreActivePackUi();

    if (btn) {
      btn.addEventListener('click', function () {
        openCreditsModal();
      });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeCreditsModal);
    if (okBtn) okBtn.addEventListener('click', closeCreditsModal);
    if (resetBtn) {
      resetBtn.addEventListener('click', resetCreditsBalance);
    }
    if (resetBar) {
      resetBar.addEventListener('click', resetCreditsBalance);
    }
    if (packs) {
      packs.querySelectorAll('[data-pack]').forEach(function (el) {
        el.addEventListener('click', function () {
          const n = parseInt(el.getAttribute('data-pack') || '0', 10);
          if (!CREDITS_PACKS[n]) return;
          purchasePack(n);
        });
      });
    }
    if (modal) {
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeCreditsModal();
      });
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeCreditsModal();
    });
  }

  function wireLectorPresetSelect() {
    const sel = document.getElementById('lector-preset');
    const wrap = document.getElementById('calc-intel');
    const trigger = document.getElementById('lector-preset-trigger');
    const menu = document.getElementById('lector-preset-menu');
    if (!sel || !trigger || !menu) return;

    let initial = 'gemini-lite';
    try {
      const saved = localStorage.getItem(LECTOR_PRESET_KEY);
      if (saved && LECTOR_PRESETS_OK[saved]) initial = saved;
    } catch (e) { /* ignore */ }
    sel.value = initial;
    try {
      localStorage.setItem(LECTOR_PRESET_KEY, initial);
    } catch (e2) { /* ignore */ }
    syncCreditsUi();
    syncIntelTriggerLabel();

    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      if (wrap && wrap.classList.contains('is-open')) closeIntelMenu();
      else openIntelMenu();
    });

    menu.querySelectorAll('.calc-intel-option').forEach(function (opt) {
      opt.addEventListener('click', function (e) {
        e.stopPropagation();
        const id = opt.getAttribute('data-value') || 'gemini-lite';
        setLectorPreset(id);
        closeIntelMenu();
      });
    });

    document.addEventListener('click', function (e) {
      if (!wrap) return;
      if (wrap.contains(e.target)) return;
      closeIntelMenu();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeIntelMenu();
    });
  }

  /**
   * Parsea JSON de APIs; si Apache/FastCGI devolvió HTML (timeout), mensaje claro.
   * @param {Response} res
   * @returns {Promise<object>}
   */
  async function parseApiJson(res) {
    const text = await res.text();
    const trimmed = (text || '').trim();
    if (!trimmed) {
      throw new Error(
        'El servidor no respondió (posible timeout). Reinicia MAMP e inténtalo de nuevo.'
      );
    }
    try {
      return JSON.parse(trimmed);
    } catch (e) {
      const looksHtml = trimmed.charAt(0) === '<' || /<!DOCTYPE/i.test(trimmed);
      if (looksHtml || res.status === 500 || res.status === 502 || res.status === 504) {
        throw new Error(
          'Timeout del servidor (FastCGI). Reinicia MAMP tras subir idle-timeout, o reintenta.'
        );
      }
      throw new Error(
        'Respuesta inválida del servidor (no JSON). HTTP ' + (res.status || '?')
      );
    }
  }

  function activeModuleId() {
    if (state.mode === 'plano') return state.planoModuleId;
    return state.moduleId;
  }

  function round2(n) {
    return Math.round(Number(n) * 100) / 100;
  }

  function activeArea() {
    return state.mode === 'plano' ? state.areaPlano : state.areaManual;
  }

  function setActiveArea(v) {
    const n = round2(v) || 0;
    if (state.mode === 'plano') state.areaPlano = n;
    else state.areaManual = n;
  }

  function mlEfectivo() {
    let n = Number(state.mlInteriores) || 0;
    if (state.incluirTerraza) n += Number(state.terrazaMl) || 0;
    if (state.incluirFachada) n += Number(state.fachadaMl) || 0;
    return round2(n);
  }

  function applyAreaFromMl() {
    const ml = mlEfectivo();
    if (!(ml > 0 && state.altura > 0)) return false;
    state.areaPlano = round2(ml * state.altura);
    return true;
  }

  function syncAreaPlano() {
    const mid = state.planoModuleId;
    if (!mid) {
      state.areaPlano = 0;
      return;
    }
    if (isWallModule(mid) && mlEfectivo() > 0) {
      if (state.altura > 0) applyAreaFromMl();
      else state.areaPlano = 0;
      return;
    }
    if (state.areaLectura > 0) {
      state.areaPlano = state.areaLectura;
      return;
    }
    if (mlEfectivo() > 0 && state.altura > 0) {
      applyAreaFromMl();
    }
  }

  function uniqueIds(list) {
    const seen = {};
    const out = [];
    list.forEach(function (id) {
      if (!id || seen[id]) return;
      seen[id] = true;
      out.push(id);
    });
    return out;
  }

  /**
   * Planta / cotas mixtas → paredes + tumbados.
   * Solo ml / pared / corte → paredes.
   * Solo área / cielorraso → tumbados.
   */
  function recommendedPickList() {
    const tipo = String(state.tipoPlano || '').toLowerCase();
    const hasMl = state.mlInteriores > 0;
    const hasArea = state.areaLectura > 0;
    const isTumbadoTipo =
      tipo === 'tumbado' || tipo === 'cielorraso' || tipo === 'cielo';
    const isParedTipo =
      tipo === 'pared' || tipo === 'corte' || tipo === 'fachada';
    const isPlanta = tipo === 'planta' || tipo === 'planta_arquitectonica';

    if (isPlanta || (hasMl && hasArea)) {
      return uniqueIds(PARED_PICK.concat(TUMBADO_PICK));
    }
    if (isTumbadoTipo && !hasMl) {
      return TUMBADO_PICK.slice();
    }
    if (isParedTipo || (hasMl && !hasArea)) {
      return PARED_PICK.slice();
    }
    if (isTumbadoTipo || (hasArea && !hasMl)) {
      return TUMBADO_PICK.slice();
    }
    return uniqueIds(PARED_PICK.concat(TUMBADO_PICK));
  }

  function updateHeaderTitle() {
    if (!els.title) return;
    if (state.mode === 'plano') {
      const mid = state.planoModuleId;
      els.title.textContent = mid
        ? window.ProvindCalc.MODULES[mid].title
        : 'Desde plano';
      return;
    }
    const mod = window.ProvindCalc.MODULES[state.moduleId];
    els.title.textContent = mod ? mod.title : 'Calculadora';
  }

  const els = {
    btnMenu: document.getElementById('btn-menu'),
    btnRailClose: document.getElementById('btn-rail-close'),
    btnShare: document.getElementById('btn-share'),
    btnPdf: document.getElementById('btn-pdf'),
    scrim: document.getElementById('scrim'),
    drawer: document.getElementById('drawer'),
    menuList: document.getElementById('menu-list'),
    title: document.getElementById('screen-title'),
    panelManual: document.getElementById('panel-manual'),
    panelPlano: document.getElementById('panel-plano'),
    inputsManual: document.getElementById('inputs-manual'),
    inputsPlanoPre: document.getElementById('inputs-plano-pre'),
    inputsPlanoOpts: document.getElementById('inputs-plano-opts'),
    planoSistemas: document.getElementById('plano-sistemas'),
    planoConfirm: document.getElementById('plano-confirm'),
    results: document.getElementById('results-list'),
    note: document.getElementById('results-note'),
    sourceBadge: document.getElementById('source-badge'),
    tabManual: document.getElementById('tab-manual'),
    tabPlano: document.getElementById('tab-plano'),
    lector: document.getElementById('lector-dropzone'),
    lectorFile: document.getElementById('lector-file'),
    lectorBadge: document.getElementById('lector-badge'),
    lectorTitle: document.getElementById('lector-title'),
    lectorSub: document.getElementById('lector-sub'),
    lectorIcon: document.getElementById('lector-icon'),
    lectorBanner: document.getElementById('lector-banner'),
    planoChat: document.getElementById('plano-chat'),
    chatLog: document.getElementById('chat-log'),
    chatForm: document.getElementById('chat-form'),
    chatInput: document.getElementById('chat-input'),
    chatSend: document.getElementById('chat-send'),
    chatHint: document.getElementById('chat-hint'),
    chatSummary: document.getElementById('chat-summary'),
    chatSummaryLine: document.getElementById('chat-summary-line'),
    chatMlInput: document.getElementById('chat-ml-input'),
    chatAltInput: document.getElementById('chat-alt-input'),
    chatFachadaWrap: document.getElementById('chat-fachada-wrap'),
    chatFachadaChk: document.getElementById('chat-fachada-chk'),
    chatFachadaLabel: document.getElementById('chat-fachada-label'),
    chatTerrazaWrap: document.getElementById('chat-terraza-wrap'),
    chatTerrazaChk: document.getElementById('chat-terraza-chk'),
    chatTerrazaLabel: document.getElementById('chat-terraza-label'),
    btnChatAplicar: document.getElementById('btn-chat-aplicar'),
    planoApplyWrap: document.getElementById('plano-apply-wrap'),
    chatSummaryNext: document.getElementById('chat-summary-next'),
    resultsCard: document.getElementById('results-card'),
    toast: document.getElementById('toast'),
    ctaText: document.getElementById('cta-text'),
    calcIntro: document.getElementById('calc-intro'),
    calcLayout: document.getElementById('calc-layout'),
    btnBackIntro: document.getElementById('btn-back-intro'),
    cotasAlert: document.getElementById('cotas-alert'),
    cotasAlertLine: document.getElementById('cotas-alert-line'),
    cotasAlertConfirm: document.getElementById('cotas-alert-confirm'),
    alertMlWrap: document.getElementById('alert-ml-wrap'),
    alertMlInput: document.getElementById('alert-ml-input'),
    alertAltWrap: document.getElementById('alert-alt-wrap'),
    alertAltInput: document.getElementById('alert-alt-input'),
    alertFachadaWrap: document.getElementById('alert-fachada-wrap'),
    alertFachadaChk: document.getElementById('alert-fachada-chk'),
    alertFachadaLabel: document.getElementById('alert-fachada-label'),
    alertTerrazaWrap: document.getElementById('alert-terraza-wrap'),
    alertTerrazaChk: document.getElementById('alert-terraza-chk'),
    alertTerrazaLabel: document.getElementById('alert-terraza-label'),
  };

  let toastTimer = null;

  function showToast(msg) {
    if (!els.toast) return;
    const textEl = document.getElementById('toast-text') || els.toast;
    textEl.textContent = msg;
    els.toast.hidden = false;
    els.toast.classList.remove('is-out');
    els.toast.classList.remove('is-in');
    void els.toast.offsetWidth;
    els.toast.classList.add('is-in');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      els.toast.classList.add('is-out');
      setTimeout(function () {
        els.toast.hidden = true;
        els.toast.classList.remove('is-in', 'is-out');
      }, 280);
    }, 2800);
  }

  function isDesktop() {
    return MQ_DESKTOP.matches;
  }

  function openMenu() {
    if (isDesktop()) return;
    els.drawer.classList.add('is-open');
    els.scrim.classList.add('is-open');
    els.scrim.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeMenu() {
    els.drawer.classList.remove('is-open');
    els.scrim.classList.remove('is-open');
    els.scrim.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  function buildMenu() {
    const mods = window.ProvindCalc.MODULES;
    let html = '';
    MENU_ORDER.forEach(function (id) {
      const m = mods[id];
      html +=
        '<li><button type="button" data-module="' +
        id +
        '"' +
        (id === state.moduleId ? ' class="is-active"' : '') +
        '>' +
        '<i class="fa-solid ' +
        m.icon +
        '"></i><span>' +
        m.title +
        '</span></button></li>';
    });
    html +=
      '<li class="menu-exit"><button type="button" data-action="salir">' +
      '<i class="fa-solid fa-arrow-right-from-bracket"></i><span>Volver a IMPROGYP</span></button></li>';
    els.menuList.innerHTML = html;

    els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        selectModule(btn.getAttribute('data-module'));
        closeMenu();
      });
    });
    const salir = els.menuList.querySelector('[data-action="salir"]');
    if (salir) {
      salir.addEventListener('click', function () {
        window.location.href = '../index.php';
      });
    }
  }

  function selectModule(id) {
    if (state.mode === 'plano') {
      selectPlanoModule(id);
      return;
    }
    state.moduleId = id;
    els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-module') === id);
    });
    updateHeaderTitle();
    renderInputs();
    renderResults();
  }

  function selectPlanoModule(id) {
    if (!window.ProvindCalc.MODULES[id]) return;
    state.planoModuleId = id;
    // Cliente: no ofrecer terraza/patio en UI; flag siempre off (no cambia motor/lector).
    state.incluirTerraza = false;
    els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-module') === id);
    });
    syncStateFromChatSummaryInputs();
    syncAreaPlano();
    updateLectorIdleCopy();
    updateHeaderTitle();
    renderPlanoSistemas();
    renderInputs();
    updateChatSummary();
    updateApplyButton();

    if (!state.planoHasLectura) {
      showToast('Sistema listo · sube el plano arriba');
      renderResults();
      return;
    }

    // Sin yo-yo: si cotas listas → aplicar y bajar al despiece
    if (chatMedidasListas()) {
      aplicarMedidas({ silent: false, scrollResults: true });
      return;
    }

    if (planoNeedsWallFields() && !(state.mlInteriores > 0)) {
      showToast('Indica ml en el chat y vuelve a elegir sistema o aplica abajo');
    } else if (planoNeedsWallFields() && !(state.altura > 0)) {
      showToast('Indica la altura en el chat');
      if (els.chatAltInput) els.chatAltInput.focus();
    } else {
      showToast('Sistema: ' + window.ProvindCalc.MODULES[id].title);
    }
    renderResults();
  }

  function updateLectorIdleCopy() {
    if (!els.lectorSub || !els.lector || els.lector.classList.contains('has-file')) return;
    els.lectorSub.textContent = 'PDF o imagen · luego confirmas en el chat';
  }

  function fieldNumberRow(opts) {
    const o = opts || {};
    const req = o.required ? ' is-required' : '';
    const step =
      o.stepLabel
        ? '<p class="calc-step-label">' + o.stepLabel + '</p>'
        : '';
    const hint = o.hint ? '<p class="calc-hint">' + o.hint + '</p>' : '';
    return (
      '<div class="calc-field calc-field--row' +
      req +
      '">' +
      '<div class="calc-field-copy">' +
      step +
      '<label class="calc-field-box-label" for="' +
      o.id +
      '">' +
      o.label +
      '</label>' +
      hint +
      '</div>' +
      '<input type="number" class="calc-input-box" id="' +
      o.id +
      '" min="' +
      (o.min != null ? o.min : 0) +
      '" step="' +
      (o.step || '0.01') +
      '"' +
      (o.placeholder ? ' placeholder="' + o.placeholder + '"' : '') +
      ' value="' +
      (o.value != null && o.value !== '' ? o.value : '') +
      '" />' +
      '</div>'
    );
  }

  function fieldAreaManual() {
    return fieldNumberRow({
      id: 'inp-area-manual',
      label: 'Área a instalar (m²)',
      value: state.areaManual > 0 ? state.areaManual : '',
      min: 0,
      step: '0.01',
      placeholder: 'ej. 10',
    });
  }

  function fieldAreaPlano() {
    if (!(state.areaPlano > 0 || state.mlInteriores > 0)) return '';
    let hint = '';
    let label = 'Área para el despiece (m²)';
    if (state.mlInteriores > 0 && state.altura > 0 && isWallModule(state.planoModuleId)) {
      label = 'Área de pared (m²)';
      hint =
        'Pared: ' +
        state.mlInteriores +
        ' ml × ' +
        state.altura +
        ' m';
    } else if (state.areaLectura > 0) {
      label = 'Área de piso / tumbado (m²)';
      hint = 'Misma superficie; el despiece cambia por sistema';
    }
    return (
      fieldNumberRow({
        id: 'inp-area-plano',
        label: label,
        value: state.areaPlano > 0 ? state.areaPlano : '',
        min: 0,
        step: '0.01',
        hint: hint,
      }) +
      (state.mlInteriores > 0 && state.altura > 0 && isWallModule(state.planoModuleId)
        ? '<p class="calc-hint" id="area-from-ml-hint" hidden></p>'
        : '')
    );
  }

  function recomputeAreaFromLargoAncho() {
    if (state.largoLectura > 0 && state.anchoLectura > 0) {
      state.areaLectura = round2(state.largoLectura * state.anchoLectura);
    }
  }

  function aplicarMedidas(opts) {
    const o = opts || {};
    const largo = document.getElementById('inp-largo');
    const ancho = document.getElementById('inp-ancho');
    const areaL = document.getElementById('inp-area-lectura');
    const ml = document.getElementById('inp-ml');
    const alt = document.getElementById('inp-altura');

    syncStateFromChatSummaryInputs();

    if (largo) state.largoLectura = parseFloat(largo.value) || 0;
    if (ancho) state.anchoLectura = parseFloat(ancho.value) || 0;
    if (areaL) state.areaLectura = parseFloat(areaL.value) || 0;
    if (ml) state.mlInteriores = parseFloat(ml.value) || 0;
    if (alt) state.altura = parseFloat(alt.value) || 0;

    if (!state.planoModuleId) {
      if (!o.silent) {
        showToast('Elige el sistema (paso 3) antes de aplicar');
        renderPlanoSistemas();
        if (els.planoSistemas) {
          els.planoSistemas.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
      return;
    }

    if (planoNeedsWallFields() && !(state.altura > 0)) {
      if (!o.silent) {
        showToast('Indica la altura libre antes de aplicar');
        if (els.chatAltInput) {
          els.chatAltInput.focus();
          els.chatAltInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (alt) {
          alt.focus();
          alt.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
      return;
    }

    if (planoNeedsWallFields() && !(state.mlInteriores > 0)) {
      if (!o.silent) {
        showToast('Indica los ml de divisiones interiores');
        if (els.chatMlInput) els.chatMlInput.focus();
        else if (ml) ml.focus();
      }
      return;
    }

    if (state.largoLectura > 0 && state.anchoLectura > 0 && !(state.areaLectura > 0)) {
      recomputeAreaFromLargoAncho();
    }

    if (state.mlInteriores > 0) state.mlCorregida = false;
    if (state.mlInteriores > 0) state.mlDudosa = false;
    if (state.mlInteriores > 0) state.mlEstimado = false;
    state.areaCorregida = false;
    state.medidasDirty = false;

    syncAreaPlano();
    updateHeaderTitle();
    updateApplyButton();
    renderInputs();
    renderResults();

    if (!o.silent) {
      const mod = window.ProvindCalc.MODULES[state.planoModuleId];
      showToast(
        'Despiece' + (mod ? ': ' + mod.title : ' actualizado')
      );
    }
    if (o.scrollResults) {
      const target = els.resultsCard || document.getElementById('results-card');
      if (target) {
        setTimeout(function () {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 80);
      }
    }
  }

  function bindConfirmacionInputs() {
    const largo = document.getElementById('inp-largo');
    const ancho = document.getElementById('inp-ancho');
    const areaL = document.getElementById('inp-area-lectura');
    const ml = document.getElementById('inp-ml');
    const btn = document.getElementById('btn-aplicar-medidas');

    function markDirty() {
      state.medidasDirty = true;
      if (btn) {
        btn.textContent = 'Aplicar medidas';
        btn.classList.add('is-pending');
      }
      if (state.planoModuleId) renderResults();
    }

    if (largo) {
      largo.addEventListener('input', function () {
        state.largoLectura = parseFloat(largo.value) || 0;
        recomputeAreaFromLargoAncho();
        if (areaL && state.largoLectura > 0 && state.anchoLectura > 0) {
          areaL.value = String(state.areaLectura);
        }
        markDirty();
      });
    }
    if (ancho) {
      ancho.addEventListener('input', function () {
        state.anchoLectura = parseFloat(ancho.value) || 0;
        recomputeAreaFromLargoAncho();
        if (areaL && state.largoLectura > 0 && state.anchoLectura > 0) {
          areaL.value = String(state.areaLectura);
        }
        markDirty();
      });
    }
    if (areaL) {
      areaL.addEventListener('input', function () {
        state.areaLectura = parseFloat(areaL.value) || 0;
        markDirty();
      });
    }
    if (ml) {
      ml.addEventListener('input', function () {
        state.mlInteriores = parseFloat(ml.value) || 0;
        state.mlEstimado = false;
        markDirty();
      });
    }
    const chkF = document.getElementById('chk-incluir-fachada');
    if (chkF) {
      chkF.addEventListener('change', function () {
        state.incluirFachada = !!chkF.checked;
        markDirty();
        renderPlanoConfirm();
        syncAreaPlano();
        renderResults();
      });
    }
    const btnSuma = document.getElementById('btn-usar-suma-tramos');
    if (btnSuma) {
      btnSuma.addEventListener('click', function () {
        const suma = sumaTramosLectura();
        if (!(suma > 0)) return;
        state.mlInteriores = suma;
        state.mlCorregida = false;
        state.mlDudosa = true;
        if (ml) ml.value = String(suma);
        markDirty();
        showToast('Suma cargada: ' + suma + ' ml · revisa y pulsa Aplicar');
      });
    }
    if (btn) {
      btn.addEventListener('click', function () {
        aplicarMedidas();
      });
    }
  }

  function renderPlanoConfirm() {
    // Demo chat-first: no formulario clásico de confirmación
    if (!els.planoConfirm) return;
    els.planoConfirm.hidden = true;
    els.planoConfirm.innerHTML = '';
  }

  function fieldLana() {
    return (
      '<div class="calc-field">' +
      '<div class="calc-field-label"><span>Lana de vidrio · formato</span></div>' +
      '<div class="calc-chip-group">' +
      chip('lana', '35.70', '35,70 m²', state.lana === '35.70') +
      chip('lana', '18.85', '18,85 m²', state.lana === '18.85') +
      '</div></div>'
    );
  }

  function fieldDist() {
    return (
      '<div class="calc-field">' +
      '<div class="calc-field-label"><span>Distancia entre stud</span></div>' +
      '<div class="calc-chip-group">' +
      chip('dist', '0.61', '0,610 m', state.dist === '0.61') +
      chip('dist', '0.407', '0,407 m', state.dist === '0.407') +
      chip('dist', '0.305', '0,305 m', state.dist === '0.305') +
      '</div></div>'
    );
  }

  function fieldPlaca() {
    return (
      '<div class="calc-field">' +
      '<div class="calc-field-label"><span>Medida placa</span></div>' +
      '<div class="calc-chip-group">' +
      chip('placa', '1.21x0.605', '1,21 × 0,605', state.placa === '1.21x0.605') +
      chip('placa', '0.605x0.605', '0,605 × 0,605', state.placa === '0.605x0.605') +
      '</div></div>'
    );
  }

  function fieldStudMedida() {
    return fieldNumberRow({
      id: 'inp-stud',
      label: 'Largo del stud / perfil (m)',
      value: state.studMedida,
      min: 0.1,
      step: '0.1',
      hint: 'Pieza (suele ser 3 m) · no es la altura del cuarto',
    });
  }

  function sumaTramosLectura() {
    let s = 0;
    state.tramosLectura.forEach(function (t) {
      s += Number(t.ml) || 0;
    });
    return round2(s);
  }

  function fieldConfirmacionLectura() {
    if (!state.planoHasLectura || !state.planoModuleId) return '';

    let warn = '';
    if (planoNeedsWallFields() && state.mlCorregida) {
      const ia = state.mlGemini > 0 ? state.mlGemini : state.fachadaMl;
      const peri = state.perimetroEst > 0 ? state.perimetroEst : 0;
      if (state.mlEstimado && state.mlInteriores > 0) {
        warn =
          '<p class="calc-confirm-hint">' +
          'La IA propuso <b>' +
          ia +
          ' ml</b>' +
          (peri ? ' (parecía fachada ≈ ' + peri + ')' : '') +
          ' — <b>no se usó</b>. ' +
          'Estimamos <b>' +
          state.mlInteriores +
          ' ml</b> de divisiones (~1/3 del perímetro). Confirma o edita y pulsa <b>Aplicar medidas</b>.' +
          '</p>';
      } else {
        warn =
          '<p class="calc-confirm-hint">' +
          (ia
            ? 'La IA propuso <b>' + ia + ' ml</b> (parecía fachada) — no se usó. '
            : '') +
          'Escribe los <b>ml de divisiones interiores</b> (en plantas chicas suele ser 6–10 ml).</p>';
      }
    } else if (planoNeedsWallFields() && state.mlDudosa) {
      warn =
        '<p class="calc-confirm-hint">Revisa el total de ml y pulsa <b>Aplicar medidas</b> si lo ajustas.</p>';
    } else if (planoNeedsFloorFields() && state.areaCorregida) {
      warn =
        '<p class="calc-confirm-hint">Área tomada de largo × ancho. Confirma y pulsa <b>Aplicar medidas</b> si cambias algo.</p>';
    }

    warn +=
      '<p class="calc-confirm-disclaimer">Medidas extraídas del archivo (IA). Verifica en obra las longitudes reales antes de comprar.</p>';

    const hasHumedo = state.tramosLectura.some(function (t) {
      return !!t.humedo;
    });
    const labelsHumedo = state.tramosLectura
      .filter(function (t) {
        return t.humedo;
      })
      .map(function (t) {
        return ((t.desde || '') + ' ' + (t.hasta || '')).toLowerCase();
      })
      .join(' ');
    const mencionaHumedo =
      hasHumedo ||
      /baño|ss\.?\s*hh|cocina|lavander/i.test(labelsHumedo) ||
      state.tramosLectura.some(function (t) {
        const s = ((t.desde || '') + ' ' + (t.hasta || '')).toLowerCase();
        return /baño|cocina|lavander|sshh|ss\.hh/.test(s);
      });
    if (planoNeedsWallFields() && mencionaHumedo) {
      warn +=
        '<p class="calc-confirm-tip">Zonas húmedas detectadas: en baño/cocina conviene <b>placa Knauf RH (verde)</b> + impermeabilización si va cerámica.</p>';
    }
    if (planoNeedsWallFields() && state.incluirFachada && state.fachadaMl > 0) {
      warn +=
        '<p class="calc-confirm-tip calc-confirm-tip--warn">Fachada incluida: en exteriores usa <b>Aquapanel / placa cemento</b>, no yeso ST ni RH a la intemperie.</p>';
    }

    const sumaTramos = sumaTramosLectura();
    let tramosHtml = '';
    // Si los ml se invalidaron, no mostrar tramos (refuerzan sensación de error).
    if (planoNeedsWallFields() && state.tramosLectura.length && !state.mlCorregida) {
      tramosHtml = '<div class="calc-tramos-block">';
      tramosHtml += '<p class="calc-tramos-title">Tramos detectados</p>';
      tramosHtml += '<ul class="calc-tramos-list">';
      state.tramosLectura.forEach(function (t) {
        const label =
          t.desde || t.hasta
            ? escapeHtml((t.desde || '?') + ' → ' + (t.hasta || '?'))
            : 'Tramo';
        tramosHtml +=
          '<li><span>' +
          label +
          (t.humedo ? ' <em class="calc-tramo-humedo">RH</em>' : '') +
          '</span><b>' +
          t.ml +
          ' ml</b></li>';
      });
      tramosHtml += '</ul>';
      tramosHtml +=
        '<p class="calc-hint">Suma tramos: <b>' + sumaTramos + ' ml</b></p>';
      if (
        state.mlInteriores > 0 &&
        sumaTramos > 0 &&
        Math.abs(state.mlInteriores - sumaTramos) > 0.2
      ) {
        tramosHtml +=
          '<p class="calc-hint calc-hint--warn">El total editable (' +
          state.mlInteriores +
          ' ml) no coincide con la suma de tramos. Revisa antes de aplicar.</p>';
      }
      const sumaOk = sumaTramos >= 5.5 && sumaTramos <= 12;
      if (sumaTramos > 0 && (state.mlDudosa || !sumaOk || Math.abs((state.mlInteriores || 0) - sumaTramos) > 0.2)) {
        if (sumaOk) {
          tramosHtml +=
            '<button type="button" class="calc-btn-suma-tramos" id="btn-usar-suma-tramos">' +
            'Usar esta suma: ' +
            sumaTramos +
            ' ml</button>';
        } else {
          tramosHtml +=
            '<p class="calc-hint calc-hint--warn">Suma ' +
            sumaTramos +
            ' ml fuera de rango típico (≈6–12). Edita el total a mano.</p>';
        }
      }
      tramosHtml += '</div>';
    }

    let fields = '';
    if (planoNeedsFloorFields()) {
      fields =
        fieldNumberRow({
          id: 'inp-largo',
          label: 'Largo (m)',
          value: state.largoLectura > 0 ? state.largoLectura : '',
          placeholder: 'ej. 7',
        }) +
        fieldNumberRow({
          id: 'inp-ancho',
          label: 'Ancho (m)',
          value: state.anchoLectura > 0 ? state.anchoLectura : '',
          placeholder: 'ej. 5',
        }) +
        fieldNumberRow({
          id: 'inp-area-lectura',
          label: 'Área (m²)',
          value: state.areaLectura > 0 ? state.areaLectura : '',
          placeholder: 'ej. 35',
        });
    } else if (planoNeedsWallFields()) {
      const needMl = !(state.mlInteriores > 0);
      let mlHint = 'Solo divisiones entre ambientes';
      if (state.mlEstimado) {
        mlHint = 'Estimado (no leído de cotas) · confirma antes de aplicar';
      } else if (state.mlDudosa) {
        mlHint = 'Lectura a confirmar · fachada va aparte abajo';
      }
      fields = fieldNumberRow({
        id: 'inp-ml',
        label: 'Ml de divisiones interiores',
        value: state.mlInteriores > 0 ? state.mlInteriores : '',
        placeholder: state.mlEstimado && state.mlInteriores > 0 ? String(state.mlInteriores) : 'ej. 8',
        required: needMl,
        hint: mlHint,
      });

      if (state.fachadaMl > 0 || state.perimetroEst > 0) {
        fields += '<div class="calc-ml-capas">';
        if (state.fachadaMl > 0) {
          fields +=
            '<label class="calc-capa-check">' +
            '<input type="checkbox" id="chk-incluir-fachada"' +
            (state.incluirFachada ? ' checked' : '') +
            ' />' +
            '<span>Incluir fachada <b>' +
            state.fachadaMl +
            ' ml</b> <em>(solo si es en seco)</em></span></label>';
        } else if (state.perimetroEst > 0) {
          fields +=
            '<p class="calc-hint">Fachada/perímetro ref. ≈ ' +
            state.perimetroEst +
            ' ml (no incluida)</p>';
        }
        const ef = mlEfectivo();
        if (ef > 0 && state.incluirFachada) {
          fields +=
            '<p class="calc-hint calc-hint--result">Total para despiece: <b>' +
            ef +
            ' ml</b></p>';
        }
        fields += '</div>';
      }

      const ef = mlEfectivo();
      if (ef > 0 && state.altura > 0) {
        fields +=
          '<p class="calc-hint calc-hint--result">Área de pared: <b>' +
          round2(ef * state.altura) +
          ' m²</b> (' +
          ef +
          ' ml × ' +
          state.altura +
          ' m)</p>';
      } else if (!(state.altura > 0)) {
        fields +=
          '<p class="calc-hint calc-hint--warn">Falta la <b>altura libre</b> del paso 2 (piso a cielo) para calcular el área.</p>';
      }
    }

    const btnPending =
      state.medidasDirty ||
      (planoNeedsWallFields() &&
        (!(state.mlInteriores > 0) || !(state.altura > 0) || state.mlEstimado)) ||
      (planoNeedsFloorFields() && !(state.areaLectura > 0));
    return (
      '<div class="calc-confirm-head">' +
      '<h3 class="calc-confirm-title"><i class="fa-solid fa-ruler-combined"></i> 3 · Confirma medidas</h3>' +
      warn +
      '</div>' +
      tramosHtml +
      '<div class="calc-confirm-fields">' +
      fields +
      '</div>' +
      '<div class="calc-confirm-actions">' +
      '<button type="button" class="calc-btn-aplicar' +
      (btnPending ? ' is-pending' : '') +
      '" id="btn-aplicar-medidas">' +
      (btnPending ? 'Aplicar medidas' : '✓ Medidas aplicadas') +
      '</button>' +
      '</div>'
    );
  }

  function chip(name, value, label, checked) {
    return (
      '<label class="calc-chip">' +
      '<input type="radio" name="' +
      name +
      '" value="' +
      value +
      '"' +
      (checked ? ' checked' : '') +
      ' />' +
      '<span>' +
      label +
      '</span></label>'
    );
  }

  function optionsFieldsHtml() {
    const mid = activeModuleId();
    if (!mid) return '';
    const mod = window.ProvindCalc.MODULES[mid];
    if (!mod) return '';
    const fields = mod.fields;
    let html = '';
    if (fields.indexOf('studMedida') >= 0) html += fieldStudMedida();
    if (fields.indexOf('lana') >= 0) html += fieldLana();
    if (fields.indexOf('dist') >= 0) html += fieldDist();
    if (fields.indexOf('placa') >= 0) html += fieldPlaca();
    return html;
  }

  function bindOptionInputs(root) {
    if (!root) return;
    const studInp = root.querySelector('#inp-stud');
    if (studInp) {
      studInp.addEventListener('input', function () {
        state.studMedida = parseFloat(studInp.value) || 3;
        renderResults();
      });
    }
    root.querySelectorAll('input[type="radio"]').forEach(function (r) {
      r.addEventListener('change', function () {
        if (r.name === 'lana') state.lana = r.value;
        if (r.name === 'dist') state.dist = r.value;
        if (r.name === 'placa') state.placa = r.value;
        renderResults();
      });
    });
  }

  function sistemaBtnHtml(id, effectiveSug) {
    const mods = window.ProvindCalc.MODULES;
    const m = mods[id];
    if (!m) return '';
    const active = state.planoModuleId === id;
    const isSug = id === effectiveSug;
    return (
      '<button type="button" class="calc-sistema-btn' +
      (active ? ' is-active' : '') +
      (isSug && !active ? ' is-suggested' : '') +
      '" data-pick="' +
      id +
      '">' +
      '<i class="fa-solid ' +
      m.icon +
      '"></i><span>' +
      m.title +
      '</span>' +
      (isSug ? '<span class="calc-sistema-tag">sugerido</span>' : '') +
      '</button>'
    );
  }

  function renderPlanoSistemas() {
    if (!els.planoSistemas) return;
    // Tras lectura + confirmación del popup de cotas/fachada
    if (state.mode !== 'plano' || !state.planoHasLectura || !state.cotasAlertDone) {
      els.planoSistemas.hidden = true;
      els.planoSistemas.innerHTML = '';
      return;
    }
    const paredes = PARED_PICK.slice();
    const tumbados = TUMBADO_PICK.slice();

    let html = '<p class="calc-sistemas-label">3 · Elige el sistema</p>';
    html += '<p class="calc-sistemas-hint">Al elegir, se genera el despiece abajo</p>';
    html += '<p class="calc-sistemas-group">Tumbado / cielorraso</p>';
    html += '<div class="calc-sistemas-list">';
    tumbados.forEach(function (id) {
      html += sistemaBtnHtml(id, null);
    });
    html += '</div>';
    html += '<p class="calc-sistemas-group">Paredes</p>';
    html += '<div class="calc-sistemas-list">';
    paredes.forEach(function (id) {
      html += sistemaBtnHtml(id, null);
    });
    html += '</div>';

    els.planoSistemas.innerHTML = html;
    els.planoSistemas.hidden = false;
    els.planoSistemas.querySelectorAll('[data-pick]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        selectPlanoModule(btn.getAttribute('data-pick'));
      });
    });
  }

  function renderInputs() {
    const mid = state.mode === 'manual' ? state.moduleId : state.planoModuleId;
    const mod = mid ? window.ProvindCalc.MODULES[mid] : null;

    if (els.inputsManual) {
      if (state.mode === 'manual' && mod) {
        let html = '';
        if (mod.fields.indexOf('area') >= 0) html += fieldAreaManual();
        html += optionsFieldsHtml();
        els.inputsManual.innerHTML = html || '<p class="calc-empty">Sin campos</p>';
        const areaM = document.getElementById('inp-area-manual');
        if (areaM) {
          areaM.addEventListener('input', function () {
            state.areaManual = parseFloat(areaM.value) || 0;
            renderResults();
          });
        }
        bindOptionInputs(els.inputsManual);
      } else {
        els.inputsManual.innerHTML = '';
      }
    }

    if (els.inputsPlanoPre) {
      // Altura pre-plano eliminada; se pide en el chat / al elegir paredes.
      els.inputsPlanoPre.innerHTML = '';
      els.inputsPlanoPre.hidden = true;
      els.inputsPlanoPre.classList.remove('is-required');
    }

    renderPlanoConfirm();
    renderPlanoSistemas();

    if (els.inputsPlanoOpts) {
      if (state.mode === 'plano' && state.planoModuleId) {
        let html = fieldAreaPlano() + optionsFieldsHtml();
        els.inputsPlanoOpts.innerHTML = html || '';
        els.inputsPlanoOpts.hidden = !html;
        const areaP = document.getElementById('inp-area-plano');
        if (areaP) {
          areaP.addEventListener('input', function () {
            state.areaPlano = parseFloat(areaP.value) || 0;
            renderResults();
          });
        }
        bindOptionInputs(els.inputsPlanoOpts);
      } else {
        els.inputsPlanoOpts.innerHTML = '';
        els.inputsPlanoOpts.hidden = true;
      }
    }
  }

  function setMode(mode) {
    state.mode = mode === 'plano' ? 'plano' : 'manual';
    document.body.classList.toggle('calc-mode-plano', state.mode === 'plano');
    document.body.classList.toggle('calc-mode-manual', state.mode === 'manual');
    if (els.panelManual) els.panelManual.hidden = state.mode !== 'manual';
    if (els.panelPlano) els.panelPlano.hidden = state.mode !== 'plano';
    if (els.tabManual) els.tabManual.classList.toggle('is-active', state.mode === 'manual');
    if (els.tabPlano) els.tabPlano.classList.toggle('is-active', state.mode === 'plano');
    syncModelBarVisibility();

    if (state.mode === 'manual') {
      els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-module') === state.moduleId);
      });
    } else {
      closeMenu();
      els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
        btn.classList.toggle(
          'is-active',
          !!state.planoModuleId && btn.getAttribute('data-module') === state.planoModuleId
        );
      });
      if (els.lectorSub && els.lector && !els.lector.classList.contains('has-file')) {
        updateLectorIdleCopy();
      }
    }
    updateHeaderTitle();
    renderInputs();
    renderResults();
  }

  function enterApp(mode) {
    document.body.classList.remove('calc-entry-pending');
    if (els.calcIntro) els.calcIntro.hidden = true;
    if (els.calcLayout) els.calcLayout.hidden = false;
    setMode(mode);
    if (mode === 'manual') {
      if (!state.moduleId) selectModule('tumbado-gypsum');
      else selectModule(state.moduleId);
    }
  }

  function resetLectorDropzoneUi() {
    if (els.lector) els.lector.classList.remove('has-file', 'is-busy', 'is-dragover');
    if (els.lectorFile) els.lectorFile.value = '';
    if (els.lectorBadge) els.lectorBadge.textContent = 'IA';
    if (els.lectorTitle) els.lectorTitle.textContent = '1 · Sube el plano';
    if (els.lectorSub) {
      els.lectorSub.textContent = 'PDF o imagen · luego confirmas en el chat';
    }
    if (els.lectorBanner) {
      els.lectorBanner.hidden = true;
      els.lectorBanner.innerHTML = '';
      els.lectorBanner.classList.remove('is-warn');
    }
  }

  function resetPlanoSession() {
    state.areaPlano = 0;
    state.areaLectura = 0;
    state.areaGemini = 0;
    state.areaCorregida = false;
    state.mlInteriores = 0;
    state.mlGemini = 0;
    state.mlCorregida = false;
    state.mlDudosa = false;
    state.mlEstimado = false;
    state.fachadaMl = 0;
    state.terrazaMl = 0;
    state.incluirFachada = false;
    state.incluirTerraza = false;
    state.perimetroEst = 0;
    state.tramosLectura = [];
    state.largoLectura = 0;
    state.anchoLectura = 0;
    state.altura = 0;
    state.planoHasLectura = false;
    state.cotasAlertDone = false;
    state.planoModuleId = null;
    state.tipoPlano = null;
    state.moduloSugerido = null;
    state.medidasDirty = false;
    state.lastLectura = null;
    state.lastSugerencia = null;
    state.lastImageB64 = null;
    state.lastImageMime = null;
    resetChatUi();
    resetLectorDropzoneUi();
    if (els.planoSistemas) {
      els.planoSistemas.hidden = true;
      els.planoSistemas.innerHTML = '';
    }
    if (els.planoConfirm) {
      els.planoConfirm.hidden = true;
      els.planoConfirm.innerHTML = '';
    }
  }

  /** Flecha del header: vuelve al selector Manual / Plano (no a IMPROGYP) */
  function backToIntro() {
    closeMenu();
    closeCotasAlert();
    resetPlanoSession();
    document.body.classList.add('calc-entry-pending');
    document.body.classList.remove('calc-mode-plano', 'calc-mode-manual');
    if (els.calcIntro) els.calcIntro.hidden = false;
    if (els.calcLayout) els.calcLayout.hidden = true;
    state.mode = 'manual';
    updateHeaderTitle();
    renderResults();
  }

  function setPdfEnabled(on) {
    if (!els.btnPdf) return;
    els.btnPdf.disabled = !on;
    els.btnPdf.classList.toggle('is-disabled', !on);
    els.btnPdf.title = on
      ? 'Descargar proforma PDF'
      : 'Genera un despiece para descargar el PDF';
  }

  function currentResult() {
    const mid = activeModuleId();
    if (!mid) return { items: [], note: '' };
    return window.ProvindCalc.calculate(mid, {
      area: activeArea(),
      lana: state.lana,
      dist: state.dist,
      placa: state.placa,
      studMedida: state.studMedida,
    });
  }

  function makeProformaId() {
    const d = new Date();
    const pad = function (n) {
      return String(n).padStart(2, '0');
    };
    const stamp =
      d.getFullYear() +
      pad(d.getMonth() + 1) +
      pad(d.getDate()) +
      '-' +
      pad(d.getHours()) +
      pad(d.getMinutes());
    const rnd = Math.random().toString(36).slice(2, 6).toUpperCase();
    return 'PV-' + stamp + '-' + rnd;
  }

  function optionsSummary(mod) {
    const bits = ['Área ' + activeArea() + ' m²'];
    if (state.mode === 'plano') bits.unshift('Modo plano');
    else bits.unshift('Modo manual');
    const fields = (mod && mod.fields) || [];
    if (state.mode === 'plano' && state.mlInteriores > 0) bits.push('Ml int. ' + state.mlInteriores);
    if (state.mode === 'plano' && state.altura > 0) bits.push('Altura ' + state.altura + ' m');
    if (fields.indexOf('lana') >= 0) bits.push('Lana ' + state.lana + ' m²');
    if (fields.indexOf('dist') >= 0) bits.push('Dist. stud ' + state.dist + ' m');
    if (fields.indexOf('placa') >= 0) bits.push('Placa ' + state.placa);
    if (fields.indexOf('studMedida') >= 0) bits.push('Stud ' + state.studMedida + ' m');
    return bits.join('  ·  ');
  }

  function getBase64FromUrl(url) {
    return fetch(url)
      .then(function (r) {
        return r.blob();
      })
      .then(function (blob) {
        return new Promise(function (resolve, reject) {
          const reader = new FileReader();
          reader.onload = function () {
            resolve(reader.result);
          };
          reader.onerror = reject;
          reader.readAsDataURL(blob);
        });
      });
  }

  async function downloadPdf() {
    const mid = activeModuleId();
    const mod = mid ? window.ProvindCalc.MODULES[mid] : null;
    const result = currentResult();
    const items = result.items || [];
    if (!mod || !items.length) {
      showToast('Elige sistema y área para generar el PDF');
      return;
    }
    if (!window.jspdf || !window.jspdf.jsPDF) {
      showToast('No se cargó la librería PDF · recarga');
      return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const pageW = doc.internal.pageSize.getWidth();
    const navy = [27, 38, 59];
    const blue = [14, 117, 174];
    const muted = [100, 116, 139];
    const soft = [248, 250, 252];
    const line = [226, 232, 240];
    const id = makeProformaId();
    const fechaStr = new Date().toLocaleString('es-EC', {
      dateStyle: 'medium',
      timeStyle: 'short',
    });

    // Header mínimo premium · white (solo marca + ancla)
    const headerH = 16;
    doc.setFillColor(255, 255, 255);
    doc.rect(0, 0, pageW, headerH, 'F');

    try {
      const logo = await getBase64FromUrl('../logo-oscuro.png');
      const img = new Image();
      img.src = logo;
      await new Promise(function (r) {
        img.onload = r;
        img.onerror = r;
      });
      if (img.naturalWidth) {
        const w = 30;
        const h = Math.min(w * (img.naturalHeight / img.naturalWidth), 9);
        doc.addImage(logo, 'PNG', 14, (headerH - h) / 2, w, h);
      }
    } catch (e) {
      /* logo opcional */
    }

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    doc.setTextColor(muted[0], muted[1], muted[2]);
    doc.text(id, pageW - 14, 10.2, { align: 'right' });

    doc.setDrawColor(line[0], line[1], line[2]);
    doc.setLineWidth(0.35);
    doc.line(14, headerH, pageW - 14, headerH);
    doc.setFillColor(blue[0], blue[1], blue[2]);
    doc.rect(14, headerH, 18, 0.9, 'F');

    let y = headerH + 10;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(12);
    doc.setTextColor(navy[0], navy[1], navy[2]);
    doc.text('Proforma técnica IMPROGYP', 14, y);
    y += 5;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8.5);
    doc.setTextColor(muted[0], muted[1], muted[2]);
    doc.text(mod.title + ' · Calculadora PROVIND', 14, y);
    y += 7;

    const boxH = 16;
    const gap = 4;
    const boxW = (pageW - 28 - gap * 2) / 3;
    const boxes = [
      { label: 'ID PROFORMA', value: id },
      { label: 'FECHA', value: fechaStr },
      { label: 'ESTADO', value: 'Sin precios' },
    ];
    boxes.forEach(function (b, i) {
      const x = 14 + i * (boxW + gap);
      doc.setFillColor(soft[0], soft[1], soft[2]);
      doc.setDrawColor(line[0], line[1], line[2]);
      doc.setLineWidth(0.3);
      doc.roundedRect(x, y, boxW, boxH, 1.5, 1.5, 'FD');
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(6.5);
      doc.setTextColor(blue[0], blue[1], blue[2]);
      doc.text(b.label, x + 3.5, y + 5);
      doc.setFontSize(8);
      doc.setTextColor(navy[0], navy[1], navy[2]);
      const val = doc.splitTextToSize(String(b.value), boxW - 7);
      doc.text(val[0], x + 3.5, y + 11);
    });
    y += boxH + 6;

    const consulta = optionsSummary(mod);
    const cLines = doc.splitTextToSize(consulta, pageW - 36);
    const cH = Math.max(12, 8 + cLines.length * 4);
    doc.setFillColor(255, 255, 255);
    doc.setDrawColor(line[0], line[1], line[2]);
    doc.roundedRect(14, y, pageW - 28, cH, 1.5, 1.5, 'D');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(6.5);
    doc.setTextColor(blue[0], blue[1], blue[2]);
    doc.text('SISTEMA / DATOS', 17.5, y + 4.5);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(navy[0], navy[1], navy[2]);
    doc.text(cLines, 17.5, y + 9);
    y += cH + 8;

    doc.setDrawColor(blue[0], blue[1], blue[2]);
    doc.setLineWidth(0.6);
    doc.line(14, y, pageW - 14, y);
    y += 6;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8);
    doc.setTextColor(navy[0], navy[1], navy[2]);
    doc.text('LISTA DE MATERIALES', 14, y);
    y += 3;

    const tableBody = [];
    items.forEach(function (it) {
      const label = it.group ? '[' + it.group + '] ' + it.label : it.label;
      tableBody.push([String(it.qty), 'und', label]);
    });

    if (typeof doc.autoTable === 'function') {
      doc.autoTable({
        startY: y,
        head: [['Cant.', 'Und.', 'Material']],
        body: tableBody,
        styles: {
          fontSize: 9,
          cellPadding: 2.8,
          textColor: navy,
          lineColor: line,
          lineWidth: 0.2,
        },
        headStyles: {
          fillColor: navy,
          textColor: [255, 255, 255],
          fontStyle: 'bold',
          fontSize: 8,
        },
        alternateRowStyles: { fillColor: soft },
        columnStyles: {
          0: { cellWidth: 22, halign: 'right' },
          1: { cellWidth: 22 },
          2: { cellWidth: 'auto' },
        },
        margin: { left: 14, right: 14 },
      });
      y = doc.lastAutoTable.finalY + 10;
    } else {
      tableBody.forEach(function (row) {
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.text(row[0] + '  ' + row[1] + '  ' + row[2], 14, y);
        y += 5;
      });
      y += 6;
    }

    if (result.note) {
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(7.5);
      doc.setTextColor(navy[0], navy[1], navy[2]);
      const noteLines = doc.splitTextToSize(result.note, pageW - 28);
      doc.text(noteLines, 14, y);
      y += noteLines.length * 4 + 6;
    }

    doc.setFillColor(soft[0], soft[1], soft[2]);
    doc.roundedRect(14, y, pageW - 28, 18, 1.5, 1.5, 'F');
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    doc.setTextColor(muted[0], muted[1], muted[2]);
    const disclaimer = doc.splitTextToSize(
      'Disclaimer: Cálculos referenciales (calculadora PROVIND). Esta proforma no incluye precios ni stock. Cotización formal con un asesor IMPROGYP.',
      pageW - 36
    );
    doc.text(disclaimer, 17.5, y + 5);

    doc.setFillColor(navy[0], navy[1], navy[2]);
    doc.rect(0, doc.internal.pageSize.getHeight() - 8, pageW, 8, 'F');
    doc.setFontSize(6.5);
    doc.setTextColor(148, 163, 184);
    doc.text(
      'IMPROGYP  ·  Proforma técnica  ·  ' + id,
      pageW / 2,
      doc.internal.pageSize.getHeight() - 3.2,
      { align: 'center' }
    );

    doc.save('IMPROGYP_Proforma_' + id + '.pdf');
    showToast('PDF descargado');
  }

  function updateSourceBadge() {
    if (!els.sourceBadge) return;
    const a = activeArea();
    els.sourceBadge.classList.remove('is-plano', 'is-wait');
    if (state.mode === 'manual') {
      els.sourceBadge.textContent = a > 0 ? 'Manual · ' + a + ' m²' : 'Manual · indica área';
      if (!(a > 0)) els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (!state.planoHasLectura) {
      els.sourceBadge.textContent = 'Plano · sube archivo';
      els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (!state.planoModuleId) {
      els.sourceBadge.textContent = 'Plano · elige sistema';
      els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (state.mlInteriores > 0 && isWallModule(state.planoModuleId) && !(state.altura > 0)) {
      els.sourceBadge.textContent = 'Plano · falta altura';
      els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (isWallModule(state.planoModuleId) && !(state.mlInteriores > 0)) {
      els.sourceBadge.textContent = 'Plano · faltan ml';
      els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (state.medidasDirty) {
      els.sourceBadge.textContent = 'Plano · aplica medidas';
      els.sourceBadge.classList.add('is-wait');
      return;
    }
    if (a > 0) {
      els.sourceBadge.textContent = 'Plano · ' + a + ' m²';
      els.sourceBadge.classList.add('is-plano');
    } else {
      els.sourceBadge.textContent = 'Plano · sin área';
      els.sourceBadge.classList.add('is-wait');
    }
  }

  function renderResults() {
    updateSourceBadge();
    const mid = activeModuleId();
    const area = activeArea();

    if (state.mode === 'plano') {
      if (!state.planoHasLectura) {
        els.results.innerHTML =
          '<p class="calc-empty">1 · Sube el plano para leer cotas.</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Sube el plano y confirma en el chat.';
        return;
      }
      if (!mid) {
        els.results.innerHTML =
          '<p class="calc-empty">3 · Elige el sistema arriba · el despiece aparece aquí.</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Confirma cotas · elige sistema.';
        return;
      }
      if (state.medidasDirty) {
        els.results.innerHTML =
          '<p class="calc-empty">Pulsa <b>Aplicar al despiece</b> (bajo el sistema).</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Aplica las medidas para continuar.';
        return;
      }
      if (isWallModule(mid) && !(state.mlInteriores > 0)) {
        els.results.innerHTML =
          '<p class="calc-empty">Indica los <b>ml de paredes</b> en el chat y aplica.</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Faltan los ml de paredes.';
        return;
      }
      if (isWallModule(mid) && state.mlInteriores > 0 && !(state.altura > 0)) {
        els.results.innerHTML =
          '<p class="calc-empty">Indica la altura libre (m) en el chat.</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Falta la altura para calcular.';
        return;
      }
      if (!(area > 0)) {
        els.results.innerHTML =
          '<p class="calc-empty">Sin área usable. Confirma cotas y pulsa Aplicar.</p>';
        els.note.hidden = true;
        setPdfEnabled(false);
        if (els.ctaText) els.ctaText.textContent = 'Completa el área para el despiece.';
        return;
      }
    } else if (!(area > 0)) {
      els.results.innerHTML = '<p class="calc-empty">Ingresa un área mayor a 0</p>';
      els.note.hidden = true;
      setPdfEnabled(false);
      if (els.ctaText) els.ctaText.textContent = 'Indica el área para generar el despiece.';
      return;
    }

    const result = currentResult();
    const items = result.items || [];
    if (!items.length) {
      els.results.innerHTML = '<p class="calc-empty">Sin materiales para este área</p>';
      els.note.hidden = true;
      setPdfEnabled(false);
      return;
    }

    let html = '';
    let lastGroup = null;
    items.forEach(function (it) {
      if (it.group && it.group !== lastGroup) {
        html += '<div class="calc-group-title">' + it.group + '</div>';
        lastGroup = it.group;
      }
      html +=
        '<div class="calc-result-row"><span class="label">' +
        escapeHtml(it.label) +
        '</span><span class="qty">' +
        it.qty +
        '</span></div>';
    });
    els.results.innerHTML = html;

    if (result.note) {
      els.note.textContent = result.note;
      els.note.hidden = false;
    } else {
      els.note.hidden = true;
    }

    setPdfEnabled(true);
    if (els.ctaText) {
      const modTitle = window.ProvindCalc.MODULES[mid].title;
      els.ctaText.textContent =
        items.length + ' ítems · ' + area + ' m² · ' + modTitle;
    }
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function buildWaMessage(mod, result) {
    const items = result.items || [];
    const lines = [
      'Hola IMPROGYP, solicito cotización formal (calculadora PROVIND).',
      '',
      'Sistema: ' + mod.title,
      optionsSummary(mod),
      '',
    ];

    let lastGroup = null;
    let count = 0;
    items.forEach(function (it) {
      if (count >= WA_ITEMS_MAX) return;
      if (it.group && it.group !== lastGroup) {
        lastGroup = it.group;
        if (lines[lines.length - 1] !== '') lines.push('');
        lines.push('*' + it.group + '*');
      }
      lines.push('• ' + it.qty + ' und. ' + it.label);
      count += 1;
    });

    if (items.length > WA_ITEMS_MAX) {
      lines.push('');
      lines.push('_Lista parcial (' + WA_ITEMS_MAX + ' de ' + items.length + '). El resto en el PDF de la calculadora._');
    }

    if (result.note) {
      lines.push('');
      lines.push(result.note);
    }

    lines.push('');
    lines.push('Sin precios en web. Quedo atento para precio y disponibilidad.');
    lines.push('Ciudad / obra: ___');
    lines.push('(Si generé PDF, lo adjunto en este chat.)');

    let msg = lines.join('\n');
    if (msg.length > WA_MSG_MAX) {
      msg =
        msg.slice(0, WA_MSG_MAX - 40).replace(/\s+\S*$/, '') +
        '\n…\nLista truncada · envío el PDF.';
    }
    return msg;
  }

  function openWhatsApp() {
    const mid = activeModuleId();
    const mod = mid ? window.ProvindCalc.MODULES[mid] : null;
    const result = currentResult();
    const items = result.items || [];
    if (!mod || !items.length) {
      showToast('Elige sistema y área para cotizar');
      return;
    }

    const text = buildWaMessage(mod, result);
    const url =
      'https://wa.me/' + WA_PHONE + '?text=' + encodeURIComponent(text);

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).catch(function () {
        /* opcional */
      });
    }

    const win = window.open(url, '_blank', 'noopener,noreferrer');
    if (!win) {
      window.location.href = url;
      return;
    }
    showToast('Abriendo WhatsApp…');
  }

  function onLectorClick() {
    if (els.lector && els.lector.classList.contains('is-loading')) return;
    if (els.lectorFile) els.lectorFile.click();
  }

  function setLectorLoading(on, label) {
    if (!els.lector) return;
    els.lector.classList.toggle('is-loading', !!on);
    if (els.lectorIcon) {
      els.lectorIcon.className = on ? 'fa-solid fa-spinner' : 'fa-solid fa-file-arrow-up';
    }
    if (els.lectorTitle) {
      els.lectorTitle.textContent = on ? (label || 'Leyendo plano…') : '1 · Sube el plano';
    }
    if (els.lectorSub && !on) {
      updateLectorIdleCopy();
    }
    if (els.lectorBadge) {
      els.lectorBadge.textContent = on ? '…' : 'IA';
    }
  }

  function showLectorBanner(opts) {
    if (!els.lectorBanner) return;
    const o = opts || {};
    // Solo errores; el resumen vive en el chat
    if (!o.html || !o.warn) {
      els.lectorBanner.hidden = true;
      els.lectorBanner.innerHTML = '';
      return;
    }
    els.lectorBanner.hidden = false;
    els.lectorBanner.classList.add('is-warn');
    els.lectorBanner.innerHTML = o.html;
  }

  function resetChatUi() {
    state.chatId = null;
    state.chatBusy = false;
    state.chatTurnsLeft = 8;
    state.cotasAlertDone = false;
    closeCotasAlert();
    if (els.chatLog) els.chatLog.innerHTML = '';
    if (els.planoChat) els.planoChat.hidden = true;
    if (els.chatInput) els.chatInput.value = '';
    if (els.chatSummary) els.chatSummary.hidden = true;
    if (els.chatHint) {
      els.chatHint.textContent = 'Confirma cotas aquí · sistema y despiece abajo.';
    }
    if (els.planoApplyWrap) els.planoApplyWrap.hidden = true;
  }

  function chatMedidasListas() {
    if (!state.planoHasLectura) return false;
    if (planoNeedsFloorFields()) {
      return state.areaLectura > 0 || state.areaPlano > 0;
    }
    return state.mlInteriores > 0 && state.altura > 0;
  }

  function updateApplyButton() {
    if (!els.planoApplyWrap || !els.btnChatAplicar) return;
    const show = state.planoHasLectura && !!state.planoModuleId && state.cotasAlertDone;
    els.planoApplyWrap.hidden = !show;
    if (!show) return;
    const pending = chatMedidasListas() || state.medidasDirty;
    els.btnChatAplicar.classList.toggle('is-pending', pending);
    els.btnChatAplicar.classList.toggle('is-ready', pending);
    els.btnChatAplicar.textContent = state.medidasDirty
      ? 'Aplicar al despiece'
      : pending
        ? 'Ver despiece'
        : 'Completa ml / altura arriba';
  }

  /**
   * Si el chat no rellenó medidas, recupera lo de la lectura (lastSugerencia).
   * No pisa valores ya > 0 en state.
   */
  function hydrateCotasFromSugerencia() {
    const sug = state.lastSugerencia || {};
    const lec = state.lastLectura || {};

    if (!(state.areaLectura > 0)) {
      const areaPiso = Number(sug.area_piso_m2) || 0;
      const areaSug = Number(sug.area_m2) || Number(lec.area_m2) || 0;
      const largo = Number(sug.largo_m) || Number(lec.largo_m) || 0;
      const ancho = Number(sug.ancho_m) || Number(lec.ancho_m) || 0;
      if (areaPiso > 0) state.areaLectura = round2(areaPiso);
      else if (largo > 0 && ancho > 0) state.areaLectura = round2(largo * ancho);
      else if (areaSug > 0) state.areaLectura = round2(areaSug);
    }

    const mlSug = Number(sug.ml_interiores) || 0;
    const looksFloorOnly =
      (Number(sug.area_piso_m2) > 0 || sug.modo === 'area_directa') && !(mlSug > 0);

    if (!(state.mlInteriores > 0) && mlSug > 0 && !looksFloorOnly) {
      state.mlInteriores = round2(mlSug);
      state.mlEstimado = !!sug.ml_estimado;
      state.mlCorregida = !!sug.ml_corregida;
      state.mlDudosa = !!sug.ml_dudosa;
    }

    const fach = Number(sug.fachada_ml) || 0;
    if (!(state.fachadaMl > 0) && fach > 0) {
      state.fachadaMl = round2(fach);
    }

    const terr = Number(sug.terraza_ml) || 0;
    if (!(state.terrazaMl > 0) && terr > 0) {
      state.terrazaMl = round2(terr);
    }

    if (!(state.altura > 0)) {
      const alt = Number(sug.altura_m) || 0;
      if (alt > 0) state.altura = round2(alt);
    }

    if (!(state.mlGemini > 0) && Number(sug.ml_gemini) > 0) {
      state.mlGemini = round2(Number(sug.ml_gemini));
    }

    if (Array.isArray(sug.tramos) && sug.tramos.length && !(state.tramosLectura && state.tramosLectura.length)) {
      state.tramosLectura = sug.tramos
        .map(function (t) {
          return {
            desde: t.desde || '',
            hasta: t.hasta || '',
            ml: round2(Number(t.ml) || 0),
            humedo: !!t.humedo,
          };
        })
        .filter(function (t) {
          return t.ml > 0;
        });
    }
  }

  function cotasAlertHasUsefulData() {
    if (planoNeedsFloorFields()) {
      return state.areaLectura > 0 || state.areaPlano > 0;
    }
    return (
      state.mlInteriores > 0 ||
      state.fachadaMl > 0 ||
      state.terrazaMl > 0 ||
      state.altura > 0
    );
  }

  function fillCotasAlertFields() {
    const ml = mlEfectivo();
    const alt = state.altura > 0 ? state.altura : null;
    let line = '';
    if (planoNeedsFloorFields()) {
      line =
        'Área ' +
        (state.areaLectura > 0 ? state.areaLectura : state.areaPlano || '—') +
        ' m²';
    } else {
      line = 'Divisiones ' + (state.mlInteriores > 0 ? state.mlInteriores + ' ml' : '—');
      if (alt) line += ' · altura ' + alt + ' m';
      if (state.mlInteriores > 0 && alt) {
        line += ' → ' + round2(mlEfectivo() * alt) + ' m²';
      } else if (ml > 0 && alt) {
        line += ' → ' + round2(ml * alt) + ' m²';
      }
    }
    if (els.cotasAlertLine) els.cotasAlertLine.textContent = line;

    if (els.alertMlInput) {
      els.alertMlInput.value = state.mlInteriores > 0 ? String(state.mlInteriores) : '';
    }
    if (els.alertMlWrap) els.alertMlWrap.hidden = !planoNeedsWallFields();
    if (els.alertAltInput) {
      els.alertAltInput.value = state.altura > 0 ? String(state.altura) : '';
    }
    if (els.alertAltWrap) els.alertAltWrap.hidden = !planoNeedsWallFields();

    if (els.alertFachadaWrap) {
      const showF = state.fachadaMl > 0;
      els.alertFachadaWrap.hidden = !showF;
      if (els.alertFachadaChk) els.alertFachadaChk.checked = !!state.incluirFachada;
      if (els.alertFachadaLabel) {
        els.alertFachadaLabel.textContent =
          'Incluir fachada ' + state.fachadaMl + ' ml (solo si es en seco)';
      }
    }
    // Cliente: terraza/patio no se ofrece en UI.
    if (els.alertTerrazaWrap) els.alertTerrazaWrap.hidden = true;
    state.incluirTerraza = false;
  }

  function syncStateFromCotasAlert() {
    if (els.alertMlInput && planoNeedsWallFields()) {
      const v = parseFloat(els.alertMlInput.value);
      if (!isNaN(v) && v >= 0) {
        state.mlInteriores = round2(v);
        state.mlEstimado = false;
        state.mlCorregida = false;
      }
    }
    if (els.alertAltInput && planoNeedsWallFields()) {
      const a = parseFloat(els.alertAltInput.value);
      if (!isNaN(a) && a > 0) state.altura = round2(a);
    }
    if (els.alertFachadaChk && state.fachadaMl > 0) {
      state.incluirFachada = !!els.alertFachadaChk.checked;
    }
    if (planoNeedsWallFields() && state.mlInteriores > 0 && state.altura > 0) {
      applyAreaFromMl();
    }
    syncAreaPlano();
    state.medidasDirty = true;
  }

  function closeCotasAlert() {
    if (!els.cotasAlert) return;
    els.cotasAlert.hidden = true;
    els.cotasAlert.setAttribute('aria-hidden', 'true');
  }

  function openCotasAlert() {
    if (!els.cotasAlert || state.cotasAlertDone) return;
    if (state.mode !== 'plano' || !state.planoHasLectura) return;
    if (state.chatBusy) return;
    hydrateCotasFromSugerencia();
    if (!cotasAlertHasUsefulData()) return;
    fillCotasAlertFields();
    els.cotasAlert.hidden = false;
    els.cotasAlert.setAttribute('aria-hidden', 'false');
  }

  function maybeShowCotasAlert() {
    if (state.cotasAlertDone || state.chatBusy) return;
    if (state.mode !== 'plano' || !state.planoHasLectura) return;
    hydrateCotasFromSugerencia();
    if (!cotasAlertHasUsefulData()) {
      showToast('Sin cotas detectadas · revisa el chat o re-sube el plano');
      return;
    }
    openCotasAlert();
  }

  function confirmCotasAlert() {
    syncStateFromCotasAlert();
    state.cotasAlertDone = true;
    closeCotasAlert();
    updateChatSummary();
    renderPlanoSistemas();
    renderInputs();
    renderResults();
    showToast('Cotas confirmadas · elige el sistema');
    if (els.planoSistemas && !els.planoSistemas.hidden) {
      els.planoSistemas.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  function updateChatSummary() {
    if (!els.chatSummary) return;
    // Inline solo después del popup; durante "pensando" no mostrar
    els.chatSummary.hidden = !state.planoHasLectura || !state.cotasAlertDone;
    if (!state.planoHasLectura || !state.cotasAlertDone) {
      updateApplyButton();
      return;
    }

    const ml = mlEfectivo();
    const alt = state.altura > 0 ? state.altura : null;
    let line = '';
    if (planoNeedsFloorFields()) {
      line =
        'Área ' +
        (state.areaLectura > 0 ? state.areaLectura : state.areaPlano || '—') +
        ' m²';
    } else {
      line = 'Divisiones ' + (ml > 0 ? ml + ' ml' : '—');
      if (alt) line += ' · altura ' + alt + ' m';
      if (ml > 0 && alt) line += ' → ' + round2(ml * alt) + ' m²';
    }
    if (els.chatSummaryLine) els.chatSummaryLine.textContent = line;

    if (els.chatSummaryNext) {
      if (state.planoModuleId && chatMedidasListas()) {
        els.chatSummaryNext.textContent = 'Sistema elegido · despiece abajo.';
      } else if (chatMedidasListas()) {
        els.chatSummaryNext.textContent = 'Cotas listas · elige el sistema abajo (aplica solo).';
      } else {
        els.chatSummaryNext.textContent =
          'Ajusta ml/altura si hace falta · luego elige sistema abajo.';
      }
    }

    if (els.chatMlInput) {
      els.chatMlInput.value = state.mlInteriores > 0 ? String(state.mlInteriores) : '';
      const wrap = document.getElementById('chat-ml-wrap') || els.chatMlInput.closest('.calc-chat-ml');
      if (wrap) wrap.hidden = !planoNeedsWallFields();
    }
    if (els.chatAltInput) {
      els.chatAltInput.value = state.altura > 0 ? String(state.altura) : '';
      const wrap = document.getElementById('chat-alt-wrap') || els.chatAltInput.closest('.calc-chat-ml');
      if (wrap) wrap.hidden = !planoNeedsWallFields();
    }

    if (els.chatFachadaWrap) {
      const showF = state.fachadaMl > 0;
      els.chatFachadaWrap.hidden = !showF;
      if (els.chatFachadaChk) els.chatFachadaChk.checked = !!state.incluirFachada;
      if (els.chatFachadaLabel) {
        els.chatFachadaLabel.textContent =
          'Incluir fachada ' + state.fachadaMl + ' ml (solo si es en seco)';
      }
    }
    // Cliente: terraza/patio no se ofrece en UI.
    if (els.chatTerrazaWrap) els.chatTerrazaWrap.hidden = true;
    state.incluirTerraza = false;

    updateApplyButton();
  }

  function syncStateFromChatSummaryInputs() {
    if (els.chatMlInput && planoNeedsWallFields()) {
      const v = parseFloat(els.chatMlInput.value);
      if (!isNaN(v) && v >= 0) {
        state.mlInteriores = round2(v);
        state.mlEstimado = false;
        state.mlCorregida = false;
      }
    }
    if (els.chatAltInput && planoNeedsWallFields()) {
      const a = parseFloat(els.chatAltInput.value);
      if (!isNaN(a) && a > 0) state.altura = round2(a);
    }
    if (els.chatFachadaChk && state.fachadaMl > 0) {
      state.incluirFachada = !!els.chatFachadaChk.checked;
    }
    syncAreaPlano();
  }

  function appendChatBubble(role, text, meta) {
    if (!els.chatLog) return;
    const div = document.createElement('div');
    div.className = 'calc-chat-bubble calc-chat-bubble--' + (role === 'user' ? 'user' : 'bot');
    if (meta && meta.pending) {
      div.classList.add('calc-chat-bubble--pending');
      const body = document.createElement('div');
      body.className = 'calc-chat-bubble-text calc-chat-bubble-text--pending';
      const label = document.createElement('span');
      label.className = 'calc-chat-pending-label';
      label.textContent = text || 'Revisando…';
      const dots = document.createElement('span');
      dots.className = 'calc-chat-typing-dots';
      dots.setAttribute('aria-hidden', 'true');
      dots.innerHTML = '<i></i><i></i><i></i>';
      body.appendChild(label);
      body.appendChild(dots);
      div.appendChild(body);
      if (meta.hint) {
        const hint = document.createElement('div');
        hint.className = 'calc-chat-pending-hint';
        hint.textContent = meta.hint;
        div.appendChild(hint);
      }
    } else {
      const body = document.createElement('div');
      body.className = 'calc-chat-bubble-text';
      body.textContent = text || '';
      div.appendChild(body);
    }
    // No listar `preguntas`: van solo en mensaje (evita duplicado)
    els.chatLog.appendChild(div);
    els.chatLog.scrollTop = els.chatLog.scrollHeight;
    return div;
  }

  function clearPendingChatBubbles() {
    if (!els.chatLog) return;
    els.chatLog.querySelectorAll('.calc-chat-bubble--pending').forEach(function (el) {
      el.remove();
    });
  }

  function setChatBusy(on) {
    state.chatBusy = !!on;
    if (els.chatSend) els.chatSend.disabled = !!on;
    if (els.chatInput) els.chatInput.disabled = !!on;
    if (!on) clearPendingChatBubbles();
  }

  function applyChatMedidas(medidas) {
    if (!medidas || typeof medidas !== 'object') return;
    let changed = false;

    if (medidas.ml_interiores != null && Number(medidas.ml_interiores) > 0) {
      state.mlInteriores = round2(Number(medidas.ml_interiores));
      state.mlEstimado = false;
      state.mlCorregida = false;
      changed = true;
    }
    if (medidas.altura_m != null && Number(medidas.altura_m) > 0) {
      state.altura = round2(Number(medidas.altura_m));
      changed = true;
    } else if (state.altura > 0) {
      // conservar altura del paso previo
    }
    if (medidas.fachada_ml != null && Number(medidas.fachada_ml) > 0) {
      state.fachadaMl = round2(Number(medidas.fachada_ml));
      changed = true;
    }
    if (medidas.terraza_ml != null && Number(medidas.terraza_ml) > 0) {
      state.terrazaMl = round2(Number(medidas.terraza_ml));
      changed = true;
    }
    if (typeof medidas.incluir_fachada === 'boolean') {
      state.incluirFachada = medidas.incluir_fachada;
      changed = true;
    }
    // Cliente: no considerar terraza/patio en UI/cálculo visible.
    state.incluirTerraza = false;
    if (Array.isArray(medidas.tramos) && medidas.tramos.length) {
      state.tramosLectura = medidas.tramos
        .map(function (t) {
          return {
            desde: t.desde || '',
            hasta: t.hasta || '',
            ml: round2(Number(t.ml) || 0),
            humedo: !!t.humedo,
          };
        })
        .filter(function (t) {
          return t.ml > 0;
        });
      changed = true;
    }
    if (medidas.area_m2 != null && Number(medidas.area_m2) > 0 && planoNeedsFloorFields()) {
      state.areaLectura = round2(Number(medidas.area_m2));
      changed = true;
    }
    if (medidas.largo_m != null && Number(medidas.largo_m) > 0) {
      state.largoLectura = round2(Number(medidas.largo_m));
      changed = true;
    }
    if (medidas.ancho_m != null && Number(medidas.ancho_m) > 0) {
      state.anchoLectura = round2(Number(medidas.ancho_m));
      changed = true;
    }

    if (changed) {
      state.medidasDirty = true;
      syncAreaPlano();
      updateChatSummary();
      renderInputs();
      renderResults();
    }

    if (medidas.listo) {
      if (els.chatHint) {
        els.chatHint.textContent = 'Listo. Baja y elige el sistema para el despiece.';
      }
      showToast('Elige el sistema abajo');
      updateChatSummary();
      if (state.cotasAlertDone) {
        renderPlanoSistemas();
        if (els.planoSistemas && !els.planoSistemas.hidden) {
          els.planoSistemas.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      } else {
        maybeShowCotasAlert();
      }
    }
  }

  async function startConfirmChat(lectura, sugerencia, imageB64, imageMime) {
    if (!els.planoChat) return;
    resetChatUi();
    els.planoChat.hidden = false;
    // No mostrar resumen inline ni popup mientras "Revisando cotas…"
    updateChatSummary();
    appendChatBubble('bot', 'Revisando cotas', {
      pending: true,
      hint: 'Puede tardar ~30–90 s · no cierres la página',
    });
    setChatBusy(true);

    try {
      const token = await ensureCsrfToken(false);
      const payload = {
        action: 'start',
        csrf_token: token,
        lector_preset: getLectorPreset(),
        modulo: state.planoModuleId || '',
        altura_usuario: state.altura > 0 ? state.altura : null,
        lectura: lectura || {},
        sugerencia: sugerencia || {},
        imagen_base64: imageB64 || null,
        imagen_mime: imageMime || 'image/jpeg',
      };
      let res = await fetch('api_lector_chat.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      let data = await parseApiJson(res);
      if (res.status === 403 || (data && !data.ok && /Sesión inválida/i.test(String(data.error || '')))) {
        payload.csrf_token = await ensureCsrfToken(true);
        res = await fetch('api_lector_chat.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(payload),
        });
        data = await parseApiJson(res);
      }
      if (!data || !data.ok) {
        throw new Error((data && data.error) || 'No se pudo abrir el chat');
      }

      state.chatId = data.chat_id;
      state.chatTurnsLeft = typeof data.turns_left === 'number' ? data.turns_left : 7;
      if (els.chatLog) els.chatLog.innerHTML = '';
      const reply = data.reply || {};
      appendChatBubble('bot', reply.mensaje || 'Confirma las medidas.', {
        preguntas: reply.preguntas,
      });
      if (reply.medidas) applyChatMedidas(reply.medidas);
      else updateChatSummary();
      if (els.chatHint) {
        els.chatHint.textContent =
          'Turnos: ' + state.chatTurnsLeft + ' · corrige aquí o edita ml/altura abajo';
      }
    } catch (err) {
      if (els.chatLog) els.chatLog.innerHTML = '';
      appendChatBubble(
        'bot',
        'No pude abrir el chat (' +
          (err.message || String(err)) +
          '). Ajusta ml/altura en el resumen y aplica.'
      );
      updateChatSummary();
    } finally {
      setChatBusy(false);
      // Popup solo cuando terminó el paso de cotas (no durante el "pensando")
      maybeShowCotasAlert();
    }
  }

  async function sendChatMessage(text) {
    const msg = String(text || '').trim();
    if (!msg || state.chatBusy) return;
    if (!state.chatId) {
      showToast('Sube un plano primero');
      return;
    }
    if (state.chatTurnsLeft <= 0) {
      showToast('Sin turnos · edita el resumen y aplica');
      return;
    }

    appendChatBubble('user', msg);
    if (els.chatInput) els.chatInput.value = '';
    appendChatBubble('bot', 'Revisando tu respuesta', {
      pending: true,
      hint: 'Puede tardar unos segundos',
    });
    setChatBusy(true);

    try {
      const token = await ensureCsrfToken(false);
      const payload = {
        action: 'message',
        csrf_token: token,
        chat_id: state.chatId,
        mensaje: msg,
      };
      let res = await fetch('api_lector_chat.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      let data = await parseApiJson(res);
      if (res.status === 403 || (data && !data.ok && /Sesión inválida/i.test(String(data.error || '')))) {
        payload.csrf_token = await ensureCsrfToken(true);
        res = await fetch('api_lector_chat.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(payload),
        });
        data = await parseApiJson(res);
      }
      if (!data || !data.ok) {
        throw new Error((data && data.error) || 'Error en el chat');
      }

      if (typeof data.turns_left === 'number') state.chatTurnsLeft = data.turns_left;
      const reply = data.reply || {};
      clearPendingChatBubbles();
      appendChatBubble('bot', reply.mensaje || '…', { preguntas: reply.preguntas });
      if (reply.medidas) applyChatMedidas(reply.medidas);
      if (els.chatHint) {
        els.chatHint.textContent =
          'Turnos: ' + state.chatTurnsLeft + ' · corrige aquí o edita ml/altura abajo';
      }
    } catch (err) {
      appendChatBubble('bot', 'Error: ' + (err.message || String(err)));
    } finally {
      setChatBusy(false);
      if (els.chatInput) els.chatInput.focus();
    }
  }

  function aplicarDesdeChat() {
    syncStateFromChatSummaryInputs();
    updateChatSummary();
    if (!state.planoModuleId) {
      showToast('Elige el sistema arriba');
      renderPlanoSistemas();
      if (els.planoSistemas) {
        els.planoSistemas.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return;
    }
    aplicarMedidas({ scrollResults: true });
  }

  function wireChat() {
    if (els.chatForm) {
      els.chatForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!els.chatInput) return;
        sendChatMessage(els.chatInput.value);
      });
    }
    if (els.btnChatAplicar) {
      els.btnChatAplicar.addEventListener('click', function () {
        aplicarDesdeChat();
      });
    }
    if (els.chatMlInput) {
      els.chatMlInput.addEventListener('input', function () {
        syncStateFromChatSummaryInputs();
        updateChatSummary();
        state.medidasDirty = true;
      });
    }
    if (els.chatAltInput) {
      els.chatAltInput.addEventListener('input', function () {
        syncStateFromChatSummaryInputs();
        updateChatSummary();
        // sync altura field in step 2 if visible
        const alt = document.getElementById('inp-altura');
        if (alt && state.altura > 0) alt.value = String(state.altura);
        state.medidasDirty = true;
      });
    }
    if (els.chatFachadaChk) {
      els.chatFachadaChk.addEventListener('change', function () {
        syncStateFromChatSummaryInputs();
        updateChatSummary();
        state.medidasDirty = true;
      });
    }
  }

  function fileToBase64(file) {
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function () {
        const result = String(reader.result || '');
        const comma = result.indexOf(',');
        resolve(comma >= 0 ? result.slice(comma + 1) : result);
      };
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
  }

  function applySugerencia(sugerencia, lectura) {
    if (!sugerencia) return;

    state.planoHasLectura = true;
    // Conservar sistema ya elegido (flujo: sistema → plano)
    state.areaPlano = 0;
    state.medidasDirty = false;
    state.tipoPlano = (lectura && lectura.tipo_plano) || null;
    if (!state.planoModuleId) {
      state.moduloSugerido = sugerencia.modulo_sugerido || null;
    } else {
      state.moduloSugerido = state.planoModuleId;
    }

    const ml = Number(sugerencia.ml_interiores) || 0;
    state.mlInteriores = ml > 0 ? round2(ml) : 0;
    state.mlGemini = Number(sugerencia.ml_gemini) || 0;
    state.mlCorregida = !!sugerencia.ml_corregida;
    state.mlDudosa = !!sugerencia.ml_dudosa;
    state.mlEstimado = !!sugerencia.ml_estimado;
    state.fachadaMl = Number(sugerencia.fachada_ml) || 0;
    state.terrazaMl = Number(sugerencia.terraza_ml) || 0;
    state.incluirTerraza = false;
    state.incluirFachada = false;
    state.perimetroEst = Number(sugerencia.perimetro_estimado_m) || 0;
    state.tramosLectura = Array.isArray(sugerencia.tramos)
      ? sugerencia.tramos.map(function (t) {
          return {
            desde: t.desde || '',
            hasta: t.hasta || '',
            ml: round2(Number(t.ml) || 0),
            humedo: !!t.humedo,
          };
        }).filter(function (t) {
          return t.ml > 0;
        })
      : [];

    if (!(state.altura > 0) && sugerencia.altura_m) {
      state.altura = round2(sugerencia.altura_m);
    }

    const largo = Number(sugerencia.largo_m) || Number(lectura && lectura.largo_m) || 0;
    const ancho = Number(sugerencia.ancho_m) || Number(lectura && lectura.ancho_m) || 0;
    state.largoLectura = largo > 0 ? round2(largo) : 0;
    state.anchoLectura = ancho > 0 ? round2(ancho) : 0;
    state.areaGemini = Number(sugerencia.area_gemini_m2) || Number(lectura && lectura.area_m2) || 0;
    state.areaCorregida = !!sugerencia.area_corregida;

    const areaPiso = Number(sugerencia.area_piso_m2) || 0;
    const areaSug = Number(sugerencia.area_m2) || 0;

    // Área de piso/tumbado: preferir largo×ancho / area_piso; no usar ml×altura aquí
    if (areaPiso > 0) {
      state.areaLectura = round2(areaPiso);
    } else if (state.largoLectura > 0 && state.anchoLectura > 0) {
      state.areaLectura = round2(state.largoLectura * state.anchoLectura);
    } else if (sugerencia.modo === 'area_directa' && areaSug > 0) {
      state.areaLectura = round2(areaSug);
    } else if (areaSug > 0 && !(ml > 0)) {
      state.areaLectura = round2(areaSug);
    } else {
      state.areaLectura = 0;
    }

    // Si es tumbado, no arrastrar ml dudosos a la UI
    if (planoNeedsFloorFields()) {
      state.mlInteriores = 0;
      state.mlCorregida = false;
      state.mlDudosa = false;
      state.mlEstimado = false;
      state.tramosLectura = [];
    } else if (planoNeedsWallFields() && state.mlCorregida && !state.mlEstimado) {
      // Descarte sin estimado → vacío
      state.mlInteriores = 0;
      state.tramosLectura = [];
    }
    // ml_estimado: conservar mlInteriores de la sugerencia (~1/3 perímetro)
    if (planoNeedsWallFields() && state.mlEstimado && state.mlInteriores > 0) {
      state.medidasDirty = true; // exige Aplicar (no asumir despiece con estimado)
    }

    syncAreaPlano();
    updateHeaderTitle();
    renderInputs();
    renderResults();
  }

  function buildBannerHtml(data) {
    const parts = [];
    parts.push('<strong>Plano leído</strong>');
    if (planoNeedsFloorFields() && state.areaLectura > 0) {
      parts.push('<div>Área <b>' + state.areaLectura + ' m²</b> · confirma abajo si hace falta</div>');
    } else if (planoNeedsWallFields()) {
      if (state.mlEstimado && state.mlInteriores > 0) {
        const ia = state.mlGemini > 0 ? state.mlGemini : state.fachadaMl;
        parts.push(
          '<div>Estimado <b>' +
            state.mlInteriores +
            ' ml</b> de divisiones' +
            (ia ? ' · IA descartó ' + ia + ' (fachada)' : '') +
            ' · confirma abajo</div>'
        );
      } else if (state.mlInteriores > 0) {
        let extra = '';
        if (state.terrazaMl > 0) extra += ' · terraza ' + state.terrazaMl;
        if (state.fachadaMl > 0) extra += ' · fachada ' + state.fachadaMl;
        parts.push(
          '<div>Divisiones <b>' +
            state.mlInteriores +
            ' ml</b>' +
            extra +
            ' · confirma abajo</div>'
        );
      } else {
        const ia = state.mlGemini > 0 ? state.mlGemini : state.fachadaMl;
        parts.push(
          '<div>' +
            (ia
              ? 'IA propuso ' + ia + ' ml (fachada) — no usado. '
              : '') +
            'Escribe los ml de divisiones abajo</div>'
        );
      }
    } else if (state.areaLectura > 0) {
      parts.push('<div>Área <b>' + state.areaLectura + ' m²</b></div>');
    }
    return parts.join('');
  }

  let csrfToken = '';
  let csrfPromise = null;

  async function ensureCsrfToken(force) {
    if (!force && csrfToken) return csrfToken;
    if (!force && csrfPromise) return csrfPromise;
    csrfPromise = fetch('api_csrf.php', {
      method: 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    })
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (!data || !data.ok || !data.csrf_token) {
          throw new Error('No se pudo iniciar sesión de seguridad');
        }
        csrfToken = String(data.csrf_token);
        return csrfToken;
      })
      .finally(function () {
        csrfPromise = null;
      });
    return csrfPromise;
  }

  async function leerPlanoFile(file) {
    if (!file) return;
    if (state.mode !== 'plano') setMode('plano');

    const okType =
      /^image\//.test(file.type) ||
      file.type === 'application/pdf' ||
      /\.pdf$/i.test(file.name);
    if (!okType) {
      showToast('Usa PDF o imagen (JPG/PNG/WebP)');
      return;
    }
    if (file.size > 4.5 * 1024 * 1024) {
      showToast('Archivo muy grande (máx. 4.5 MB)');
      return;
    }

    const usedPreset = getLectorPreset();
    if (usedPreset === 'gemini-pro' && !ensureAvanzadoCreditsOrBlock()) {
      return;
    }

    const slowHint = 'Leyendo plano (puede tardar hasta ~2 min)…';
    setLectorLoading(true, slowHint);
    if (els.lectorSub) els.lectorSub.textContent = file.name;
    showLectorBanner(null);
    resetChatUi();

    const payloadBase = {
      imagen_base64: null,
      imagen_mime: file.type || 'image/jpeg',
      modulo: state.planoModuleId || '',
      mensaje: lectorFocusMensaje(),
      lector_preset: usedPreset,
    };

    try {
      const token = await ensureCsrfToken(false);
      const b64 = await fileToBase64(file);
      payloadBase.imagen_base64 = b64;
      state.lastImageB64 = b64;
      state.lastImageMime = file.type || 'image/jpeg';
      let res = await fetch('api_lector_plano.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(Object.assign({ csrf_token: token }, payloadBase)),
      });
      let data = await parseApiJson(res);

      // Token caducado / sesión nueva → renovar una vez
      if (res.status === 403 || (data && !data.ok && /Sesión inválida/i.test(String(data.error || '')))) {
        const token2 = await ensureCsrfToken(true);
        res = await fetch('api_lector_plano.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(Object.assign({ csrf_token: token2 }, payloadBase)),
        });
        data = await parseApiJson(res);
      }

      if (!data || !data.ok) {
        throw new Error((data && data.error) || 'No se pudo leer el plano');
      }

      if (usedPreset === 'gemini-pro') {
        if (consumeAvanzadoCredit()) {
          const left = getCreditsBalance();
          showToast(
            left > 0
              ? 'Avanzado · crédito usado · quedan ' + left
              : 'Avanzado · último crédito usado · elige pack de nuevo'
          );
        }
      }

      state.lastLectura = data.lectura || {};
      state.lastSugerencia = data.sugerencia || {};
      applySugerencia(data.sugerencia || {}, data.lectura);
      showLectorBanner(null);

      if (els.lector) els.lector.classList.add('has-file');
      if (els.lectorBadge) els.lectorBadge.textContent = 'OK';
      if (els.lectorTitle) els.lectorTitle.textContent = 'Plano cargado';
      if (els.lectorSub) {
        els.lectorSub.textContent = 'Confirma cotas en el chat (paso 2)';
      }
      if (usedPreset !== 'gemini-pro') {
        showToast('Plano leído · confirma en el chat');
      }

      // Chat-first: abrir confirmación
      startConfirmChat(
        state.lastLectura,
        state.lastSugerencia,
        state.lastImageB64,
        state.lastImageMime
      ).catch(function () {
        /* ya se muestra error en el panel chat */
      });
    } catch (err) {
      showLectorBanner({
        warn: true,
        html:
          '<strong>No se pudo leer</strong><div>' +
          escapeHtml(err.message || String(err)) +
          '</div>',
      });
      showToast('Error al leer el plano');
      if (els.lectorBadge) els.lectorBadge.textContent = 'IA';
      if (els.lectorTitle) els.lectorTitle.textContent = '1 · Sube el plano';
      resetChatUi();
    } finally {
      setLectorLoading(false);
      if (els.lectorFile) els.lectorFile.value = '';
    }
  }

  function wireLector() {
    if (!els.lector) return;

    els.lector.addEventListener('click', onLectorClick);
    els.lector.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        onLectorClick();
      }
    });

    if (els.lectorFile) {
      els.lectorFile.addEventListener('change', function () {
        const f = els.lectorFile.files && els.lectorFile.files[0];
        if (f) leerPlanoFile(f);
      });
    }

    ['dragenter', 'dragover'].forEach(function (ev) {
      els.lector.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        els.lector.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      els.lector.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        els.lector.classList.remove('is-dragover');
      });
    });
    els.lector.addEventListener('drop', function (e) {
      const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (f) leerPlanoFile(f);
    });
  }

  if (els.btnMenu) els.btnMenu.addEventListener('click', openMenu);
  if (els.btnRailClose) els.btnRailClose.addEventListener('click', closeMenu);
  els.scrim.addEventListener('click', closeMenu);

  (function wireRailSwipeClose() {
    const panel = els.drawer;
    const handle = panel && panel.querySelector('.calc-rail-handle');
    if (!panel || !handle) return;
    let startY = 0;
    let dragging = false;
    handle.addEventListener('touchstart', function (e) {
      if (isDesktop() || !panel.classList.contains('is-open')) return;
      dragging = true;
      startY = e.touches[0].clientY;
      panel.style.transition = 'none';
    }, { passive: true });
    handle.addEventListener('touchmove', function (e) {
      if (!dragging) return;
      const dy = Math.max(0, e.touches[0].clientY - startY);
      panel.style.transform = 'translateY(' + dy + 'px)';
    }, { passive: true });
    handle.addEventListener('touchend', function (e) {
      if (!dragging) return;
      dragging = false;
      panel.style.transition = '';
      const dy = Math.max(0, (e.changedTouches[0] && e.changedTouches[0].clientY) - startY);
      panel.style.transform = '';
      if (dy > 80) closeMenu();
    });
  })();
  els.btnShare.addEventListener('click', openWhatsApp);
  if (els.btnPdf) {
    els.btnPdf.addEventListener('click', function () {
      downloadPdf().catch(function () {
        showToast('No se pudo generar el PDF');
      });
    });
  }

  MQ_DESKTOP.addEventListener('change', function () {
    if (isDesktop()) closeMenu();
  });

  wireLectorPresetSelect();
  wireCreditsModal();
  wireLector();
  wireChat();

  if (els.cotasAlertConfirm) {
    els.cotasAlertConfirm.addEventListener('click', confirmCotasAlert);
  }
  if (els.btnBackIntro) {
    els.btnBackIntro.addEventListener('click', backToIntro);
  }
  document.querySelectorAll('[data-entry]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      enterApp(btn.getAttribute('data-entry'));
    });
  });

  // Prefetch CSRF (cookie de sesión + token) al cargar
  ensureCsrfToken(false).catch(function () {
    /* se reintenta al subir plano */
  });

  // Tabs internos ocultos (elige en intro); se mantienen por compatibilidad
  if (els.tabManual) {
    els.tabManual.addEventListener('click', function () {
      setMode('manual');
    });
  }
  if (els.tabPlano) {
    els.tabPlano.addEventListener('click', function () {
      setMode('plano');
    });
  }

  buildMenu();
  // No entrar a la app hasta el intro
  // selectModule / setMode se disparan en enterApp()
})();
