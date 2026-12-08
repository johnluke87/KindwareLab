/* Kindware Lab: menu, piè di pagina, collegamenti tra le app e passaggio dei dati dal vecchio indirizzo. Nessun cookie, nessun tracciamento. */
(function () {
  'use strict'
  var K = window.KWARE || {}
  var app = K.app || ''
  try { if (app && !/^(costiera-turbo|volo-dolomiti|milionario)$/.test(app)) document.documentElement.setAttribute('data-kw', app) } catch (e) {}
  var APPS = [
    ['trovabonus', 'TrovaBonus', '/trovabonus/'],
    ['bollette-chiare', 'Bollette Chiare', '/bollette-chiare/'],
    ['scadenze-italia', 'Scadenze Italia', '/scadenze-italia/'],
    ['abbonamenti-fantasma', 'Abbonamenti fantasma', '/abbonamenti-fantasma/'],
    ['busta-paga', 'Busta paga giusta', '/busta-paga/'],
    ['costo-viaggio', 'Costo del viaggio', '/costo-viaggio/'],
    ['aperto-adesso', 'Aperto Adesso', '/aperto-adesso/'],
    ['feneche', 'FeNeChe', '/feneche/'],
    ['english-sprint', 'English Sprint', '/english-sprint/'],
    ['spesafox', 'SpesaFox', 'https://spesafox.it/'],
    ['speseauto', 'SpeseAuto', 'https://speseauto.it/'],
    ['comunipedia', 'Comunipedia', 'https://comunipedia.it/'],
    ['gippix', 'Gippix', 'https://gippix.it/']
  ]
  // «Ti può servire anche»: collegamenti tra le app (solo link, niente dati che passano da un'app all'altra)
  var VICINI = {
    'bollette-chiare': [['scadenze-italia', 'Segna in Scadenze Italia quando finisce la tua offerta: ti avvisiamo prima'], ['comunipedia-tari', 'TARI giusta: controlla anche la tassa rifiuti del tuo Comune']],
    'scadenze-italia': [['speseauto', 'Bollo, revisione e assicurazione dell’auto: con SpeseAuto vedi anche quanto costa tenerla'], ['bollette-chiare', 'La scadenza dell’offerta luce o gas: confrontala con Bollette Chiare']],
    'trovabonus': [['busta-paga', 'Busta paga giusta: confronta la tua paga con i minimi del contratto'], ['bp-contratti', 'I minimi di 11 contratti (CCNL) per vedere se la tua paga è giusta'], ['scadenze-italia', 'Segna le scadenze dei bonus in Scadenze Italia']],
    'busta-paga': [['trovabonus', 'TrovaBonus: ISEE e bonus che dipendono da reddito e lavoro']],
    'aperto-adesso': [['comunipedia', 'La scheda del tuo Comune su Comunipedia: servizi, farmacie, ospedali'], ['feneche', 'FeNeChe: cosa fare oggi qui intorno']],
    'feneche': [['comunipedia', 'La scheda del tuo Comune su Comunipedia'], ['aperto-adesso', 'Aperto Adesso: farmacie e servizi aperti ora']],
    'costo-viaggio': [['speseauto', 'SpeseAuto: quanto costa davvero la tua auto in un anno']],
    'abbonamenti-fantasma': [['bollette-chiare', 'Bollette Chiare: anche luce e gas possono costare meno']],
    'english-sprint': [['busta-paga', 'Un lavoro migliore: controlla la tua busta paga']]
  }
  var EXTRA = { 'bp-contratti': ['Minimi dei contratti', '/busta-paga/contratti/'], 'bp-guida': ['Guide sulla busta paga', '/busta-paga/guida/'], 'comunipedia-tari': ['TARI giusta', 'https://comunipedia.it/tari/'] }
  function trova(id) {
    for (var i = 0; i < APPS.length; i++) if (APPS[i][0] === id) return APPS[i]
    return EXTRA[id] ? [id, EXTRA[id][0], EXTRA[id][1]] : null
  }
  function el(t) { return document.createElement(t) }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c] }) }

  var SENZA_TOP = { 'feneche': 1, 'aperto-adesso': 1, 'costiera-turbo': 1, 'volo-dolomiti': 1 }
  function monta() {
    if (document.getElementById('kware-foot')) return
    if (!SENZA_TOP[app] && document.body) {
      var top = el('nav'); top.setAttribute('aria-label', 'Kindware Lab')
      top.id = 'kware-top'
      top.innerHTML = '<a class="k-marca" href="/">Kindware <b>Lab</b></a><a href="/#app">Tutte le app</a><a class="k-ris" href="/risparmia/">Quanto puoi risparmiare?</a>'
      document.body.insertBefore(top, document.body.firstChild)
    }
    if (/^(costiera-turbo|volo-dolomiti)$/.test(app)) return
    var f = el('section'); f.setAttribute('aria-label', 'Kindware Lab')
    f.id = 'kware-foot'
    var vic = (VICINI[app] || []).map(function (v) {
      var t = trova(v[0]); return t ? '<p><a href="' + esc(t[2]) + '">' + esc(v[1]) + ' →</a></p>' : ''
    }).join('')
    var elenco = APPS.filter(function (a) { return a[0] !== app }).map(function (a) { return '<li><a href="' + esc(a[2]) + '">' + esc(a[1]) + '</a></li>' }).join('')
    f.innerHTML = '<div class="k-in">' +
      (vic ? '<div class="k-vicini"><h2>Ti può servire anche</h2>' + vic + '</div>' : '') +
      '<h2>Le altre app di Kindware Lab</h2><ul>' + elenco + '<li><a href="/risparmia/"><b>Quanto puoi risparmiare?</b></a></li></ul>' +
      '<p class="k-pie"><a href="/">Kindware Lab</a> · app gratuite, senza pubblicità · <a href="https://ko-fi.com/KindwareLab" target="_blank" rel="noopener">Offrici un caffè</a> · <a href="/mappa-del-sito/">Mappa del sito</a> · <a class="k-acc" href="/supporto/accessibilita.php?app=' + (app === 'feneche' ? 'radar' : app || 'kindwarelab') + '">Accessibilità</a></p></div>'
    document.body.appendChild(f)
    var acc = f.querySelector('.k-acc')
    if (acc) acc.addEventListener('click', function (e) { if (typeof window.gdLegal === 'function') { e.preventDefault(); window.gdLegal('accessibilita') } })
  }

  // I dati salvati nel browser sotto il vecchio indirizzo (www.gianlucadario.com) vengono copiati una volta sola qui.
  var ricarica = false
  function ponte() {
    try { if (localStorage.getItem('kw-ponte-fatto')) return } catch (e) { return }
    var fr = document.createElement('iframe')
    fr.src = 'https://www.gianlucadario.com/apps/supporto/ponte.html'
    fr.style.cssText = 'position:absolute;width:0;height:0;border:0;visibility:hidden'
    fr.setAttribute('aria-hidden', 'true'); fr.tabIndex = -1; fr.title = ''
    var chiuso = false
    function fine() {
      if (chiuso) return
      chiuso = true
      try { localStorage.setItem('kw-ponte-fatto', '1') } catch (e) {}
      if (fr.parentNode) fr.parentNode.removeChild(fr)
      if (ricarica) location.reload()
    }
    window.addEventListener('message', function (ev) {
      if (ev.origin !== 'https://www.gianlucadario.com' || !ev.data || ev.data.tipo !== 'kw-dati') return
      try {
        var d = ev.data.dati || {}
        Object.keys(d).forEach(function (k) {
          if (typeof d[k] === 'string' && localStorage.getItem(k) === null) { localStorage.setItem(k, d[k]); ricarica = true }
        })
      } catch (e) {}
      fine()
    })
    fr.onload = function () { try { fr.contentWindow.postMessage({ tipo: 'kw-chiedi' }, 'https://www.gianlucadario.com') } catch (e) { fine() } }
    document.body.appendChild(fr)
    setTimeout(fine, 4000)
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { monta(); ponte() })
  else { monta(); ponte() }
})()
