/**
 * Calculadora PROVIND offline — solo modo manual.
 * El despiece sale de motor.js (ProvindCalc). Sin lector de planos ni red.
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
  const WA_PHONE = '593991754887';
  const WA_MSG_MAX = 1700;
  const WA_ITEMS_MAX = 28;

  const state = {
    moduleId: 'tumbado-gypsum',
    areaManual: 10,
    lana: '35.70',
    dist: '0.61',
    placa: '1.21x0.605',
    studMedida: 3,
    adjustMode: false,
    orderQty: {},
  };

  const els = {
    btnMenu: document.getElementById('btn-menu'),
    btnRailClose: document.getElementById('btn-rail-close'),
    btnShare: document.getElementById('btn-share'),
    btnPdf: document.getElementById('btn-pdf'),
    btnAdjustToggle: document.getElementById('btn-adjust-toggle'),
    btnAdjustReset: document.getElementById('btn-adjust-reset'),
    scrim: document.getElementById('scrim'),
    drawer: document.getElementById('drawer'),
    menuList: document.getElementById('menu-list'),
    title: document.getElementById('screen-title'),
    inputsManual: document.getElementById('inputs-manual'),
    results: document.getElementById('results-list'),
    note: document.getElementById('results-note'),
    sourceBadge: document.getElementById('source-badge'),
    toast: document.getElementById('toast'),
    ctaText: document.getElementById('cta-text'),
  };

  const RECALC_ADJUST_MSG =
    'Si cambias el cálculo se borrarán las cantidades ajustadas para el pedido. ¿Continuar?';

  let toastTimer = null;

  function round2(n) {
    return Math.round(Number(n) * 100) / 100;
  }

  function activeArea() {
    return state.areaManual;
  }

  function updateHeaderTitle() {
    if (!els.title) return;
    const mod = window.ProvindCalc.MODULES[state.moduleId];
    els.title.textContent = mod ? mod.title : 'Calculadora';
  }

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
      '<i class="fa-solid fa-arrow-right-from-bracket"></i><span>Salir</span></button></li>';
    els.menuList.innerHTML = html;

    els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.getAttribute('data-module');
        if (id === state.moduleId) {
          closeMenu();
          return;
        }
        runAfterAdjustConfirm(function () {
          applySelectModule(id);
          closeMenu();
        });
      });
    });
    const salir = els.menuList.querySelector('[data-action="salir"]');
    if (salir) {
      salir.addEventListener('click', function () {
        window.close();
      });
    }
  }

  function applySelectModule(id) {
    if (!window.ProvindCalc.MODULES[id]) return;
    state.moduleId = id;
    els.menuList.querySelectorAll('button[data-module]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-module') === id);
    });
    updateHeaderTitle();
    renderInputs();
    renderResults();
  }

  function fieldNumberRow(opts) {
    const o = opts || {};
    const req = o.required ? ' is-required' : '';
    const extra = o.rowClass ? ' ' + o.rowClass : '';
    const step = o.stepLabel
      ? '<p class="calc-step-label">' + o.stepLabel + '</p>'
      : '';
    const hint = o.hint ? '<p class="calc-hint">' + o.hint + '</p>' : '';
    return (
      '<div class="calc-field calc-field--row' +
      req +
      extra +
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
    const hasArea = state.areaManual > 0;
    return fieldNumberRow({
      id: 'inp-area-manual',
      label: 'Área a instalar (m²)',
      value: hasArea ? state.areaManual : '',
      min: 0,
      step: '0.01',
      placeholder: 'ej. 10',
      stepLabel: 'Paso 1',
      rowClass:
        'calc-area-primary' + (hasArea ? '' : ' is-area-empty'),
    });
  }

  function optionsSplitHtml() {
    return (
      '<div class="calc-options-split" role="presentation">' +
      '<span>Opciones del sistema</span></div>'
    );
  }

  function syncAreaPrimaryClass(inp) {
    if (!inp) return;
    const row = inp.closest('.calc-area-primary');
    if (!row) return;
    const v = parseFloat(inp.value);
    row.classList.toggle('is-area-empty', !(v > 0));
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
      '<div class="calc-chip-group calc-chip-group--triple">' +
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

  function optionsFieldsHtml() {
    const mod = window.ProvindCalc.MODULES[state.moduleId];
    if (!mod) return '';
    const fields = mod.fields;
    let html = '';
    if (fields.indexOf('studMedida') >= 0) html += fieldStudMedida();
    if (fields.indexOf('lana') >= 0) html += fieldLana();
    if (fields.indexOf('dist') >= 0) html += fieldDist();
    if (fields.indexOf('placa') >= 0) html += fieldPlaca();
    return html;
  }

  function syncRadiosFromState(root) {
    if (!root) return;
    root.querySelectorAll('input[type="radio"]').forEach(function (r) {
      if (r.name === 'lana') r.checked = r.value === state.lana;
      if (r.name === 'dist') r.checked = r.value === state.dist;
      if (r.name === 'placa') r.checked = r.value === state.placa;
    });
  }

  function bindOptionInputs(root) {
    if (!root) return;
    const studInp = root.querySelector('#inp-stud');
    if (studInp) {
      studInp.addEventListener('input', function () {
        const next = parseFloat(studInp.value) || 3;
        if (next === state.studMedida) return;
        runAfterAdjustConfirm(
          function () {
            state.studMedida = next;
            renderResults();
          },
          function () {
            studInp.value = state.studMedida;
          }
        );
      });
    }
    root.querySelectorAll('input[type="radio"]').forEach(function (r) {
      r.addEventListener('change', function () {
        if (!r.checked) return;
        const prev = { lana: state.lana, dist: state.dist, placa: state.placa };
        runAfterAdjustConfirm(
          function () {
            if (r.name === 'lana') state.lana = r.value;
            if (r.name === 'dist') state.dist = r.value;
            if (r.name === 'placa') state.placa = r.value;
            renderResults();
          },
          function () {
            state.lana = prev.lana;
            state.dist = prev.dist;
            state.placa = prev.placa;
            syncRadiosFromState(root);
          }
        );
      });
    });
  }

  function renderInputs() {
    const mod = window.ProvindCalc.MODULES[state.moduleId];
    if (!els.inputsManual || !mod) return;
    let html = '';
    if (mod.fields.indexOf('area') >= 0) {
      html += fieldAreaManual();
      html += optionsSplitHtml();
    }
    html += optionsFieldsHtml();
    els.inputsManual.innerHTML = html || '<p class="calc-empty">Sin campos</p>';
    const areaM = document.getElementById('inp-area-manual');
    if (areaM) {
      syncAreaPrimaryClass(areaM);
      areaM.addEventListener('input', function () {
        syncAreaPrimaryClass(areaM);
        const next = parseFloat(areaM.value) || 0;
        if (next === state.areaManual) return;
        runAfterAdjustConfirm(
          function () {
            state.areaManual = next;
            syncAreaPrimaryClass(areaM);
            renderResults();
          },
          function () {
            areaM.value = state.areaManual > 0 ? state.areaManual : '';
            syncAreaPrimaryClass(areaM);
          }
        );
      });
    }
    bindOptionInputs(els.inputsManual);
  }

  function setPdfEnabled(on) {
    if (!els.btnPdf) return;
    els.btnPdf.disabled = !on;
    els.btnPdf.classList.toggle('is-disabled', !on);
    els.btnPdf.title = on
      ? 'Descargar proforma PDF'
      : state.adjustMode
        ? 'Confirma los ajustes de pedido antes de descargar'
        : 'Genera un despiece para descargar el PDF';
  }

  function setShareEnabled(on) {
    if (!els.btnShare) return;
    els.btnShare.disabled = !on;
    els.btnShare.classList.toggle('is-disabled', !on);
    els.btnShare.title = on
      ? 'Cotizar por WhatsApp'
      : state.adjustMode
        ? 'Confirma los ajustes de pedido antes de cotizar'
        : 'Cotizar por WhatsApp';
  }

  function setExportActionsEnabled(on) {
    setPdfEnabled(on);
    setShareEnabled(on);
  }

  function currentResult() {
    if (!state.moduleId) return { items: [], note: '' };
    return window.ProvindCalc.calculate(state.moduleId, {
      area: activeArea(),
      lana: state.lana,
      dist: state.dist,
      placa: state.placa,
      studMedida: state.studMedida,
    });
  }

  function itemKey(it) {
    return (it.group || '') + '\x1f' + it.label;
  }

  function clampOrderQty(val, qtyCalc) {
    let n = Math.floor(Number(val));
    if (isNaN(n) || n < 0) n = 0;
    const max = Math.floor(Number(qtyCalc));
    if (!isNaN(max) && n > max) n = max;
    return n;
  }

  function pruneOrderQty(items) {
    const keep = {};
    items.forEach(function (it) {
      keep[itemKey(it)] = true;
    });
    Object.keys(state.orderQty).forEach(function (k) {
      if (!keep[k]) delete state.orderQty[k];
    });
  }

  function mergedItems(result) {
    const items = (result && result.items) || [];
    return items.map(function (it) {
      const key = itemKey(it);
      const qtyCalc = Number(it.qty);
      let qtyOrder = Object.prototype.hasOwnProperty.call(state.orderQty, key)
        ? state.orderQty[key]
        : qtyCalc;
      qtyOrder = clampOrderQty(qtyOrder, qtyCalc);
      if (Object.prototype.hasOwnProperty.call(state.orderQty, key)) {
        state.orderQty[key] = qtyOrder;
      }
      return {
        label: it.label,
        group: it.group,
        key: key,
        qtyCalc: qtyCalc,
        qtyOrder: qtyOrder,
        adjusted: qtyOrder !== qtyCalc,
      };
    });
  }

  function hasAdjustments() {
    const result = currentResult();
    const rows = mergedItems(result);
    return rows.some(function (r) {
      return r.adjusted;
    });
  }

  function clearOrderQtyOnly() {
    state.orderQty = {};
    updateAdjustToolbar();
  }

  function clearAdjustmentsOnRecalc() {
    state.orderQty = {};
    state.adjustMode = false;
    updateAdjustToolbar();
  }

  function runAfterAdjustConfirm(fn, onCancel) {
    if (!hasAdjustments()) {
      fn();
      return;
    }
    if (window.confirm(RECALC_ADJUST_MSG)) {
      clearAdjustmentsOnRecalc();
      fn();
    } else if (typeof onCancel === 'function') {
      onCancel();
    }
  }

  function updateAdjustToolbar() {
    if (els.btnAdjustToggle) {
      if (state.adjustMode) {
        els.btnAdjustToggle.textContent = 'Confirmar';
        els.btnAdjustToggle.classList.remove('is-on');
        els.btnAdjustToggle.classList.add('is-confirm');
        els.btnAdjustToggle.setAttribute('aria-label', 'Confirmar cantidades a pedir');
      } else {
        els.btnAdjustToggle.textContent = 'Ajustar pedido';
        els.btnAdjustToggle.classList.remove('is-confirm', 'is-on');
        els.btnAdjustToggle.setAttribute('aria-label', 'Ajustar cantidades a pedir');
      }
      els.btnAdjustToggle.setAttribute('aria-pressed', 'false');
    }
    if (els.btnAdjustReset) {
      els.btnAdjustReset.hidden = state.adjustMode || !hasAdjustments();
    }
  }

  function commitAllOrderInputs() {
    if (!els.results) return;
    els.results.querySelectorAll('.calc-qty-order-inp').forEach(function (inp) {
      const key = decodeURIComponent(inp.getAttribute('data-item-key') || '');
      const max = parseInt(inp.getAttribute('max'), 10);
      const qtyOrder = clampOrderQty(inp.value, max);
      if (qtyOrder === max) {
        delete state.orderQty[key];
      } else {
        state.orderQty[key] = qtyOrder;
      }
    });
  }

  function bindResultAdjustInputs() {
    if (!els.results) return;
    els.results.querySelectorAll('.calc-qty-order-inp').forEach(function (inp) {
      const max = parseInt(inp.getAttribute('max'), 10);
      inp.addEventListener('blur', function () {
        inp.value = clampOrderQty(inp.value, max);
      });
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
    const bits = ['Modo manual', 'Área ' + activeArea() + ' m²'];
    const fields = (mod && mod.fields) || [];
    if (fields.indexOf('lana') >= 0) bits.push('Lana ' + state.lana + ' m²');
    if (fields.indexOf('dist') >= 0) bits.push('Dist. stud ' + state.dist + ' m');
    if (fields.indexOf('placa') >= 0) bits.push('Placa ' + state.placa);
    if (fields.indexOf('studMedida') >= 0) bits.push('Stud ' + state.studMedida + ' m');
    return bits.join('  ·  ');
  }

  function getBase64FromUrl(url) {
    return fetch(url)
      .then(function (r) {
        if (!r.ok) throw new Error('logo');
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
    if (state.adjustMode) {
      showToast('Confirma los ajustes antes de generar el PDF');
      return;
    }
    const mod = state.moduleId ? window.ProvindCalc.MODULES[state.moduleId] : null;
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

    const headerH = 16;
    doc.setFillColor(255, 255, 255);
    doc.rect(0, 0, pageW, headerH, 'F');

    try {
      const logo = await getBase64FromUrl('./logo.png');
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
    doc.text('Proforma técnica Provind', 14, y);
    y += 5;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8.5);
    doc.setTextColor(muted[0], muted[1], muted[2]);
    doc.text(mod.title + ' · PROVIND Calculadora', 14, y);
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

    const rows = mergedItems(result);
    const adjusted = rows.some(function (r) {
      return r.adjusted;
    });
    const tableBody = [];
    rows.forEach(function (row) {
      const label = row.group ? '[' + row.group + '] ' + row.label : row.label;
      if (adjusted) {
        tableBody.push([String(row.qtyCalc), String(row.qtyOrder), 'und', label]);
      } else {
        tableBody.push([String(row.qtyOrder), 'und', label]);
      }
    });

    if (typeof doc.autoTable === 'function') {
      const tableHead = adjusted
        ? [['Calc.', 'Pedir', 'Und.', 'Material']]
        : [['Cant.', 'Und.', 'Material']];
      const columnStyles = adjusted
        ? {
            0: { cellWidth: 18, halign: 'right' },
            1: { cellWidth: 18, halign: 'right' },
            2: { cellWidth: 16 },
            3: { cellWidth: 'auto' },
          }
        : {
            0: { cellWidth: 22, halign: 'right' },
            1: { cellWidth: 22 },
            2: { cellWidth: 'auto' },
          };
      doc.autoTable({
        startY: y,
        head: tableHead,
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
        columnStyles: columnStyles,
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
    let disclaimerText =
      'Disclaimer: Cálculos referenciales (calculadora PROVIND). Esta proforma no incluye precios ni stock. Cotización formal con un asesor Provind.';
    if (adjusted) {
      disclaimerText +=
        ' Cantidades «Pedir» pueden haber sido ajustadas por el usuario (material en obra). Las cantidades «Calc.» son el despiece técnico y no se modifican.';
    }
    const disclaimer = doc.splitTextToSize(disclaimerText, pageW - 36);
    doc.text(disclaimer, 17.5, y + 5);

    doc.setFillColor(navy[0], navy[1], navy[2]);
    doc.rect(0, doc.internal.pageSize.getHeight() - 8, pageW, 8, 'F');
    doc.setFontSize(6.5);
    doc.setTextColor(148, 163, 184);
    doc.text(
      'PROVIND  ·  Proforma técnica  ·  ' + id,
      pageW / 2,
      doc.internal.pageSize.getHeight() - 3.2,
      { align: 'center' }
    );

    doc.save('PROVIND_Proforma_' + id + '.pdf');
    showToast('PDF descargado');
  }

  function updateSourceBadge() {
    if (!els.sourceBadge) return;
    const a = activeArea();
    els.sourceBadge.classList.remove('is-plano', 'is-wait');
    els.sourceBadge.textContent = a > 0 ? 'Manual · ' + a + ' m²' : 'Manual · indica área';
    if (!(a > 0)) els.sourceBadge.classList.add('is-wait');
  }

  function renderResults() {
    updateSourceBadge();
    updateAdjustToolbar();
    const area = activeArea();
    if (!(area > 0)) {
      els.results.innerHTML = '<p class="calc-empty">Ingresa un área mayor a 0</p>';
      els.note.hidden = true;
      setExportActionsEnabled(false);
      if (els.ctaText) els.ctaText.textContent = 'Indica el área para generar el despiece.';
      return;
    }

    const result = currentResult();
    const items = result.items || [];
    if (!items.length) {
      els.results.innerHTML = '<p class="calc-empty">Sin materiales para este área</p>';
      els.note.hidden = true;
      setExportActionsEnabled(false);
      return;
    }

    pruneOrderQty(items);
    const rows = mergedItems(result);
    let html = '';
    let lastGroup = null;
    rows.forEach(function (row) {
      if (row.group && row.group !== lastGroup) {
        html += '<div class="calc-group-title">' + escapeHtml(row.group) + '</div>';
        lastGroup = row.group;
      }
      const rowCls = 'calc-result-row' + (row.adjusted ? ' is-adjusted' : '');
      const keyAttr = encodeURIComponent(row.key);
      let qtyHtml = '';
      if (state.adjustMode) {
        qtyHtml =
          '<div class="calc-result-qty">' +
          '<span class="qty-calc">Calc. ' +
          row.qtyCalc +
          '</span>' +
          '<input type="number" class="calc-qty-order-inp" data-item-key="' +
          keyAttr +
          '" min="0" max="' +
          row.qtyCalc +
          '" step="1" value="' +
          row.qtyOrder +
          '" inputmode="numeric" aria-label="Cantidad a pedir" />' +
          '</div>';
      } else {
        qtyHtml =
          '<div class="calc-result-qty">' +
          '<span class="qty-pedir">' +
          row.qtyOrder +
          '</span>' +
          (row.adjusted ? '<span class="qty-calc">Calc. ' + row.qtyCalc + '</span>' : '') +
          '</div>';
      }
      html +=
        '<div class="' +
        rowCls +
        '"><span class="label">' +
        escapeHtml(row.label) +
        '</span>' +
        qtyHtml +
        '</div>';
    });
    els.results.innerHTML = html;
    bindResultAdjustInputs();

    if (result.note) {
      els.note.textContent = result.note;
      els.note.hidden = false;
    } else {
      els.note.hidden = true;
    }

    setExportActionsEnabled(!state.adjustMode);
    if (els.ctaText) {
      const modTitle = window.ProvindCalc.MODULES[state.moduleId].title;
      let txt = rows.length + ' ítems · ' + area + ' m² · ' + modTitle;
      if (hasAdjustments()) txt += ' · pedido ajustado';
      els.ctaText.textContent = txt;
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
    const rows = mergedItems(result);
    const adjusted = rows.some(function (r) {
      return r.adjusted;
    });
    const lines = [
      'Hola Provind, solicito cotización formal (calculadora PROVIND).',
      '',
      'Sistema: ' + mod.title,
      optionsSummary(mod),
      '',
    ];

    if (adjusted) {
      lines.push(
        '_Nota: algunas cantidades fueron ajustadas respecto al cálculo técnico (material en obra)._'
      );
      lines.push('');
    }

    let lastGroup = null;
    let count = 0;
    rows.forEach(function (row) {
      if (count >= WA_ITEMS_MAX) return;
      if (row.group && row.group !== lastGroup) {
        lastGroup = row.group;
        if (lines[lines.length - 1] !== '') lines.push('');
        lines.push('*' + row.group + '*');
      }
      lines.push('• ' + row.qtyOrder + ' und. ' + row.label);
      count += 1;
    });

    if (rows.length > WA_ITEMS_MAX) {
      lines.push('');
      lines.push(
        '_Lista parcial (' +
          WA_ITEMS_MAX +
          ' de ' +
          rows.length +
          '). El resto en el PDF de la calculadora._'
      );
    }

    if (result.note) {
      lines.push('');
      lines.push(result.note);
    }

    lines.push('');
    lines.push('Quedo atento para precio y disponibilidad.');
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
    if (state.adjustMode) {
      showToast('Confirma los ajustes antes de cotizar');
      return;
    }
    const mod = state.moduleId ? window.ProvindCalc.MODULES[state.moduleId] : null;
    const result = currentResult();
    const items = result.items || [];
    if (!mod || !items.length) {
      showToast('Elige sistema y área para cotizar');
      return;
    }

    const text = buildWaMessage(mod, result);
    const url = 'https://wa.me/' + WA_PHONE + '?text=' + encodeURIComponent(text);

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).catch(function () {});
    }

    const win = window.open(url, '_blank', 'noopener,noreferrer');
    if (!win) {
      window.location.href = url;
      return;
    }
    showToast('Abriendo WhatsApp…');
  }

  function wireRailSwipeClose() {
    const panel = els.drawer;
    const handle = panel && panel.querySelector('.calc-rail-handle');
    if (!panel || !handle) return;
    let startY = 0;
    let dragging = false;
    handle.addEventListener(
      'touchstart',
      function (e) {
        if (isDesktop() || !panel.classList.contains('is-open')) return;
        dragging = true;
        startY = e.touches[0].clientY;
        panel.style.transition = 'none';
      },
      { passive: true }
    );
    handle.addEventListener(
      'touchmove',
      function (e) {
        if (!dragging) return;
        const dy = Math.max(0, e.touches[0].clientY - startY);
        panel.style.transform = 'translateY(' + dy + 'px)';
      },
      { passive: true }
    );
    handle.addEventListener('touchend', function (e) {
      if (!dragging) return;
      dragging = false;
      panel.style.transition = '';
      const dy = Math.max(0, (e.changedTouches[0] && e.changedTouches[0].clientY) - startY);
      panel.style.transform = '';
      if (dy > 80) closeMenu();
    });
  }

  if (els.btnMenu) els.btnMenu.addEventListener('click', openMenu);
  if (els.btnRailClose) els.btnRailClose.addEventListener('click', closeMenu);
  if (els.scrim) els.scrim.addEventListener('click', closeMenu);
  wireRailSwipeClose();
  if (els.btnShare) els.btnShare.addEventListener('click', openWhatsApp);
  if (els.btnPdf) {
    els.btnPdf.addEventListener('click', function () {
      downloadPdf().catch(function () {
        showToast('No se pudo generar el PDF');
      });
    });
  }
  if (els.btnAdjustToggle) {
    els.btnAdjustToggle.addEventListener('click', function () {
      if (state.adjustMode) {
        commitAllOrderInputs();
        state.adjustMode = false;
      } else {
        state.adjustMode = true;
      }
      updateAdjustToolbar();
      renderResults();
    });
  }
  if (els.btnAdjustReset) {
    els.btnAdjustReset.addEventListener('click', function () {
      clearOrderQtyOnly();
      renderResults();
    });
  }

  MQ_DESKTOP.addEventListener('change', function () {
    if (isDesktop()) closeMenu();
  });

  buildMenu();
  applySelectModule(state.moduleId);
  openMenu();
})();
