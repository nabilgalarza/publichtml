/**
 * Motor de cálculo — Calculadora Original PROVIND
 * Fuente: LOGICA-ORIGINAL.md + muestras/ + muestras 02/ (100–1000).
 * Sin lógica de demo/.
 */
(function (global) {
  'use strict';

  const EPS = 1e-12;

  function ceilF(a, f) {
    return Math.ceil(a * f - EPS);
  }

  function roundF(a, f) {
    return Math.round(a * f);
  }

  function exactMul(a, f) {
    return Math.round(a * f);
  }

  const LANA_FMT = { '35.70': 35.7, '18.85': 18.85 };
  /** Calibrado muestras 02 (100–1000); coincide 10–50 */
  const STUD_F = { 0.61: 0.552, 0.407: 0.828, 0.305: 1.104 };
  const TE_PARED = { 0.61: 4.5, 0.407: 6.0, 0.305: 9.0 };
  const TP_MUL = { 0.61: 40, 0.407: 52, 0.305: 64 };
  const F60_PERFIL = { 0.61: 0.45, 0.407: 0.675, 0.305: 0.9 };
  const F60_EMPALME = { 0.61: 0.18, 0.407: 0.28, 0.305: 0.36 };

  const PLACA = 0.345;
  const PLACA_DOBLE = 0.69;
  const PRINCIPAL = 0.225;
  const TRACK_PARED = 0.287;
  const TRACK_AQUA = 0.28;
  const CLAVO_TUMBADO = 1.1;
  const MASILLA = 0.022;
  const CINTA = 0.029;
  const BANDA = 0.0235;
  const MASILLA_DOBLE = 0.043;
  const CINTA_DOBLE = 0.058;
  const BARR_AGUA_M2 = 75; // rollo 1,5 × 50 MT

  function normalizeDist(d) {
    const n = Number(d);
    if (Math.abs(n - 0.61) < 0.001 || Math.abs(n - 0.610) < 0.001) return 0.61;
    if (Math.abs(n - 0.407) < 0.001) return 0.407;
    if (Math.abs(n - 0.305) < 0.001) return 0.305;
    return n;
  }

  function lanaQty(area, formato) {
    const fmt = typeof formato === 'number' ? formato : LANA_FMT[String(formato)] || Number(formato);
    if (!area || area <= 0 || !fmt) return 0;
    return Math.ceil(area / fmt - EPS);
  }

  /** Soporte Directo F60 = ceil(perfil × 4.1); reproduce tabla 10–50 y 100+ */
  function soporteF60(area, dist) {
    dist = normalizeDist(dist);
    const perfilF = F60_PERFIL[dist];
    if (!perfilF) return 0;
    const a = Number(area) || 0;
    if (a <= 0) return 0;
    const perfil = ceilF(a, perfilF);
    return Math.ceil(perfil * 4.1 - EPS);
  }

  function barrAguaAquapanel(area) {
    const a = Number(area) || 0;
    if (a <= 0) return 0;
    return Math.max(1, Math.ceil(a / BARR_AGUA_M2 - EPS));
  }

  function row(label, qty, group) {
    return { label: label, qty: qty, group: group || null };
  }

  function tumbadoGypsum(area, formatoLana) {
    const a = Number(area) || 0;
    if (a <= 0) return { items: [], note: '' };
    const placas = ceilF(a, PLACA);
    return {
      items: [
        row('Placas Knauf', placas),
        row('Angulo Provind', ceilF(a, 0.46)),
        row('Principal Provind', ceilF(a, PRINCIPAL)),
        row('Secundario Provind', ceilF(a, 0.45)),
        row('Clavo de Impacto', roundF(a, CLAVO_TUMBADO)),
        row('Clavo 2x20', roundF(a, 6.9)),
        row('Tornillo Estructura', exactMul(a, 4.5)),
        row('Tornillo de Plancha', placas * 40),
        row('Masilla/Junta Readymas 28kg', ceilF(a, MASILLA)),
        row('Cinta de Papel 250\' Knauf', ceilF(a, CINTA)),
        row('Lana de Vidrio', lanaQty(a, formatoLana)),
      ],
      note: 'ESTE CALCULO NO INCLUYE MATERIAL PARA CUELGAS O TIRANTES.',
    };
  }

  function tumbadoF47(area, formatoLana) {
    const a = Number(area) || 0;
    if (a <= 0) return { items: [], note: '' };
    const placas = ceilF(a, PLACA);
    const principal = ceilF(a, PRINCIPAL);
    const caballete = a <= 20 ? exactMul(a, 2) : ceilF(a, 1.84);
    return {
      items: [
        row('Placas Knauf', placas),
        row('Angulo Provind', ceilF(a, 0.46)),
        row('Principal F47 Provind', principal),
        row('Secundario F47 Provind', ceilF(a, 0.45)),
        row('Caballete Largo F47 Provind', caballete),
        row('Empalme F47 Provind', Math.max(4, Math.ceil(principal * 1.2 - EPS))),
        row('Clavo de Impacto', roundF(a, CLAVO_TUMBADO)),
        row('Clavo 2x20', roundF(a, 6.9)),
        row('Tornillo Estructura', exactMul(a, 0.5)),
        row('Tornillo de Plancha', placas * 40),
        row('Masilla/Junta Readymas 28kg', ceilF(a, MASILLA)),
        row('Cinta de Papel 250\' Knauf', ceilF(a, CINTA)),
        row('Lana de Vidrio', lanaQty(a, formatoLana)),
      ],
      note: 'ESTE CALCULO NO INCLUYE MATERIAL PARA CUELGAS O TIRANTES.',
    };
  }

  function tumbadoModular(area, medidaPlaca) {
    const a = Number(area) || 0;
    if (a <= 0) return { items: [], note: '' };
    const isB = medidaPlaca === '0.605x0.605' || medidaPlaca === '0,605x0,605';
    const placas = ceilF(a, isB ? 2.78 : 1.39);
    const t4 = ceilF(a, 1.346);
    return {
      items: [
        row('Placas Provind', placas),
        row('Angulo Provind', ceilF(a, 0.3)),
        row('T12 Provind', ceilF(a, 0.224)),
        row('T4 Provind', t4),
        row('T2 Provind', isB ? t4 : 0),
        row('Taco de Golpe 6x40', roundF(a, CLAVO_TUMBADO)),
        row('Clavo 2x20', roundF(a, 6.9)),
        row('Cuelgas Nivelables Provind', roundF(a, CLAVO_TUMBADO)),
      ],
      note: '',
    };
  }

  function paredBase(area, dist, formatoLana, opts) {
    const a = Number(area) || 0;
    dist = normalizeDist(dist);
    const doble = !!(opts && opts.doble);
    const aqua = !!(opts && opts.aqua);
    if (a <= 0) return { items: [], note: '' };

    const placas = ceilF(a, doble ? PLACA_DOBLE : PLACA);
    const stud = ceilF(a, STUD_F[dist]);
    const track = ceilF(a, aqua ? TRACK_AQUA : TRACK_PARED);
    const te = exactMul(a, TE_PARED[dist]);
    const tp = placas * TP_MUL[dist];
    const clavo = track * 4;
    const masilla = doble ? ceilF(a, MASILLA_DOBLE) : ceilF(a, MASILLA);
    const cinta = doble ? ceilF(a, CINTA_DOBLE) : ceilF(a, CINTA);
    const banda = ceilF(a, BANDA);

    if (aqua) {
      return {
        items: [
          row('Placas Aquapanel', placas),
          row('Barr. Agua Aquapanel 1,5x50MT', barrAguaAquapanel(a)),
          row('Tornillo de Plancha Aquapanel', tp),
          row('Masilla Basecoat Aquapanel 25Kg', ceilF(a, 0.13)),
          row('C. Malla Junta 104x35MT', ceilF(a, 0.065)),
          row('C. Malla Ref. Aquapanel 1x50MT', ceilF(a, 0.03)),
          row('Stud Exterior Provind', stud),
          row('Track Exterior Provind', track),
          row('Tornillo Estructura', te),
          row('Clavo de Impacto', clavo),
          row('Banda Acustica Knauf', banda),
          row('Lana de Vidrio', lanaQty(a, formatoLana)),
        ],
        note: '* FABRICAMOS STUD A MEDIDA EN PEDIDOS MINIMOS DE 400 UNDS.',
      };
    }

    return {
      items: [
        row('Placas Knauf', placas),
        row('Stud Provind', stud),
        row('Track Provind', track),
        row('Clavo de Impacto', clavo),
        row('Banda Acustica Knauf', banda),
        row('Tornillo Estructura', te),
        row('Tornillo de Plancha', tp),
        row('Masilla/Junta Readymas 28kg', masilla),
        row('Cinta de Papel 250\' Knauf', cinta),
        row('Lana de Vidrio', lanaQty(a, formatoLana)),
      ],
      note: '* FABRICAMOS STUD A MEDIDA EN PEDIDOS MINIMOS DE 400 UNDS.',
    };
  }

  function paredUnaCara(area, dist, formatoLana) {
    return paredBase(area, dist, formatoLana, { doble: false });
  }

  function paredDobleCara(area, dist, formatoLana) {
    return paredBase(area, dist, formatoLana, { doble: true });
  }

  function revoqueEnSeco(area) {
    const a = Number(area) || 0;
    if (a <= 0) return { items: [], note: '' };
    return {
      items: [
        row('Placas Knauf', ceilF(a, PLACA)),
        row('Pegamento Perlfix 25kg', ceilF(a, 0.1)),
        row('Masilla/Junta Readymas 28kg', ceilF(a, MASILLA)),
        row('Cinta de Papel 250\' Knauf', ceilF(a, CINTA)),
      ],
      note: '',
    };
  }

  function revestimientoF60(area, dist, formatoLana) {
    const a = Number(area) || 0;
    dist = normalizeDist(dist);
    if (a <= 0) return { items: [], note: '' };
    const placas = ceilF(a, PLACA);
    const perfil = ceilF(a, F60_PERFIL[dist]);
    const soporte = Math.ceil(perfil * 4.1 - EPS);
    return {
      items: [
        row('Placas Knauf', placas),
        row('Angulo Provind', ceilF(a, 0.46)),
        row('Perfil F60 Provind', perfil),
        row('Soporte Directo Provind', soporte),
        row('Empalme F60 Provind', ceilF(a, F60_EMPALME[dist])),
        row('Taco Golpe 6x40', soporte * 2),
        row('Clavo 2x20', roundF(a, 6.9)),
        row('Tornillo Estructura', perfil * 12),
        row('Tornillo de Plancha', placas * TP_MUL[dist]),
        row('Masilla/Junta Readymas 28kg', ceilF(a, MASILLA)),
        row('Cinta de Papel 250\' Knauf', ceilF(a, CINTA)),
        row('Lana de Vidrio', lanaQty(a, formatoLana)),
      ],
      note: '',
    };
  }

  function sistemaAquapanel(area, dist, formatoLana) {
    return paredBase(area, dist, formatoLana, { aqua: true });
  }

  function empasteYPintura(area) {
    const a = Number(area) || 0;
    if (a <= 0) return { items: [], note: '' };
    const lijas = Math.ceil(a / 20 - EPS);
    return {
      items: [
        row('Empaste Caneca Readyfinish 28kg', ceilF(a, MASILLA), 'Readyfinish'),
        row('Pintura Unacapa 1 gl', ceilF(a, CINTA), 'Readyfinish'),
        row('Lijas', lijas, 'Readyfinish'),
        row('Empaste Polvo 20 kg', ceilF(a, 0.05), 'Polvo'),
        row('Pintura 1 gl', ceilF(a, 0.04), 'Polvo'),
        row('Lijas', lijas, 'Polvo'),
      ],
      note: '',
    };
  }

  const MODULES = {
    'tumbado-gypsum': {
      id: 'tumbado-gypsum',
      title: 'Tumbado Gypsum',
      icon: 'fa-border-all',
      fields: ['area', 'lana'],
      calc: function (s) {
        return tumbadoGypsum(s.area, s.lana);
      },
    },
    'tumbado-f47': {
      id: 'tumbado-f47',
      title: 'Tumbado Gypsum F47',
      icon: 'fa-grip-lines',
      fields: ['area', 'lana'],
      calc: function (s) {
        return tumbadoF47(s.area, s.lana);
      },
    },
    'tumbado-modular': {
      id: 'tumbado-modular',
      title: 'Tumbado Modular',
      icon: 'fa-th-large',
      fields: ['area', 'placa'],
      calc: function (s) {
        return tumbadoModular(s.area, s.placa);
      },
    },
    'pared-una': {
      id: 'pared-una',
      title: 'Pared Una Cara',
      icon: 'fa-square',
      fields: ['area', 'studMedida', 'lana', 'dist'],
      calc: function (s) {
        return paredUnaCara(s.area, s.dist, s.lana);
      },
    },
    'pared-doble': {
      id: 'pared-doble',
      title: 'Pared Doble Cara',
      icon: 'fa-columns',
      fields: ['area', 'studMedida', 'lana', 'dist'],
      calc: function (s) {
        return paredDobleCara(s.area, s.dist, s.lana);
      },
    },
    revoque: {
      id: 'revoque',
      title: 'Revoque en Seco',
      icon: 'fa-th',
      fields: ['area'],
      calc: function (s) {
        return revoqueEnSeco(s.area);
      },
    },
    'revestimiento-f60': {
      id: 'revestimiento-f60',
      title: 'Revestimiento F60',
      icon: 'fa-layer-group',
      fields: ['area', 'dist', 'lana'],
      calc: function (s) {
        return revestimientoF60(s.area, s.dist, s.lana);
      },
    },
    aquapanel: {
      id: 'aquapanel',
      title: 'Sistema Aquapanel',
      icon: 'fa-bars',
      fields: ['area', 'studMedida', 'lana', 'dist'],
      calc: function (s) {
        return sistemaAquapanel(s.area, s.dist, s.lana);
      },
    },
    empaste: {
      id: 'empaste',
      title: 'Empaste y Pintura',
      icon: 'fa-paint-roller',
      fields: ['area'],
      calc: function (s) {
        return empasteYPintura(s.area);
      },
    },
  };

  function calculate(moduleId, state) {
    const mod = MODULES[moduleId];
    if (!mod) return { items: [], note: '' };
    return mod.calc(state || {});
  }

  global.ProvindCalc = {
    MODULES: MODULES,
    calculate: calculate,
    helpers: {
      ceilF: ceilF,
      roundF: roundF,
      lanaQty: lanaQty,
      soporteF60: soporteF60,
      barrAguaAquapanel: barrAguaAquapanel,
      normalizeDist: normalizeDist,
    },
  };
})(typeof globalThis !== 'undefined' ? globalThis : typeof window !== 'undefined' ? window : this);
