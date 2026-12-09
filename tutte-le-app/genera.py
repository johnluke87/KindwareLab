# Genera index.html di "Tutte le app" dall'elenco qui sotto. Uso: py -3 genera.py
import html, os
IMG = "https://www.gianlucadario.com/apps/%s/og.png"
# (nome, categoria, descrizione, link, cartella immagine o None)
APP = [
 ("SpesaFox", "Casa e famiglia", "Lista della spesa condivisa e volantini: trova dove costa meno.", "https://spesafox.it/", "lista-spesa"),
 ("SpeseAuto", "Auto", "Quanto costa davvero la tua auto: carburante, scadenze, manutenzione.", "https://speseauto.it/", "my-transportation"),
 ("Costo del viaggio", "Auto", "Carburante, pedaggi e distributori più convenienti lungo il percorso.", "https://kindwarelab.it/costo-viaggio/", "costo-viaggio"),
 ("Bollette Chiare", "Soldi", "Carica la bolletta e scopri quanto paghi in più rispetto alle offerte ufficiali.", "https://kindwarelab.it/bollette-chiare/", "bollette-chiare"),
 ("Abbonamenti fantasma", "Soldi", "Trova gli abbonamenti dimenticati nell'estratto conto. I dati restano nel tuo browser.", "https://kindwarelab.it/abbonamenti-fantasma/", "abbonamenti-fantasma"),
 ("Busta paga giusta", "Lavoro", "Confronta la tua paga con i minimi del contratto: ferie, ore e mensilità.", "https://kindwarelab.it/busta-paga/", "busta-paga"),
 ("TrovaBonus", "Soldi", "Rispondi a poche domande e scopri quali bonus e agevolazioni ti spettano.", "https://kindwarelab.it/trovabonus/", "trovabonus"),
 ("Scadenze Italia", "Casa e famiglia", "Carta d'identità, patente, bollo, IMU: ti avvisa prima che scadano.", "https://kindwarelab.it/scadenze-italia/", "scadenze-italia"),
 ("Aperto Adesso", "Vicino a te", "Farmacie di turno, guardia medica, uffici e servizi aperti adesso, sulla mappa.", "https://kindwarelab.it/aperto-adesso/", "aperto-adesso"),
 ("FeNeChe", "Vicino a te", "Il radar della pioggia per sapere se prende o no.", "https://kindwarelab.it/feneche/", "radar"),
 ("Comunipedia", "Vicino a te", "L'atlante dei 7.896 Comuni italiani, con TARI, affitti e farmacie.", "https://comunipedia.it/", None),
 ("English Sprint", "Imparare", "Corso di inglese per il lavoro: 60 lezioni, gratis e senza registrazione.", "https://kindwarelab.it/english-sprint/", "english-sprint"),
 ("Gippix", "Tempo libero", "Il tuo giro in bici o a piedi rivisto in un volo 3D sulle montagne vere.", "https://gippix.it/", "gippix"),
 ("Volo Dolomiti", "Tempo libero", "Simulatore di volo e drone 3D sulle Dolomiti, nel browser.", "https://kindwarelab.it/volo-dolomiti/", "volo-dolomiti"),
 ("Costiera Turbo", "Tempo libero", "Corse in auto 3D sulle strade vere d'Italia, nel browser.", "https://kindwarelab.it/costiera-turbo/", "costiera-turbo"),
 ("Kerf", "Per artigiani", "Il falegname digitale: progetta e fai il preventivo.", "https://kerf3d.it/", "kerf"),
 ("Assistente Negozi", "Per artigiani", "Un bot Telegram per negozi e artigiani: promemoria e risposte ai clienti.", "https://kindwarelab.it/assistente-negozi/", "assistente-negozi"),
]
COL = ["#1c2e7a", "#0f766e", "#7a3b1c", "#3b2a6b", "#1e5b3a", "#8a1c4a"]
cards = []
for i, (n, cat, d, url, img) in enumerate(APP):
    if img:
        pic = '<img src="%s" alt="" width="1200" height="630" loading="lazy" decoding="async">' % (IMG % img)
    else:
        pic = '<span class="ph" style="background:%s" aria-hidden="true">%s</span>' % (COL[i % len(COL)], html.escape(n[0]))
    cards.append('<li><a class="card" href="%s">%s<span class="tx"><span class="cat">%s</span><span class="nome">%s</span><span class="desc">%s</span></span></a></li>'
                 % (url, pic, html.escape(cat), html.escape(n), html.escape(d)))
PAGE = """<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tutte le app | Kindware Lab</title>
<meta name="description" content="Tutte le app gratuite di Kindware Lab in un colpo d'occhio: spesa, auto, bollette, bonus, lavoro, giochi e altro. Senza pubblicità.">
<link rel="canonical" href="https://kindwarelab.it/tutte-le-app/">
<meta name="theme-color" content="#1c2e7a">
<link rel="icon" href="../icona.png">
<meta property="og:title" content="Tutte le app | Kindware Lab">
<meta property="og:description" content="Tutte le app gratuite di Kindware Lab, senza pubblicità.">
<meta property="og:image" content="https://kindwarelab.it/logo.png">
<style>
@font-face{font-family:"Bricolage";src:url(../fonts/bricolage.woff2) format("woff2");font-weight:200 800;font-display:swap}
:root{--ink:#1c2e7a;--paper:#f3f1ff;--gold:#ffb347}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:400 18px/1.55 system-ui,"Segoe UI",sans-serif}
a{color:inherit}
:focus-visible{outline:3px solid var(--ink);outline-offset:3px;border-radius:6px}
.wrap{max-width:1120px;margin:0 auto;padding:0 22px}
.bar{display:flex;align-items:center;justify-content:space-between;padding:20px 0;gap:12px;flex-wrap:wrap}
.mark{display:flex;align-items:center;gap:10px;text-decoration:none;font:800 22px "Bricolage",system-ui,sans-serif}
.mark img{width:34px;height:34px}
.kofi{background:var(--ink);color:#fff;text-decoration:none;font-weight:700;padding:8px 16px;border-radius:999px}
h1{font:800 clamp(38px,6vw,72px)/1 "Bricolage",system-ui,sans-serif;letter-spacing:-.02em;margin:24px 0 10px}
.sub{max-width:60ch;margin:0 0 30px}
ul.griglia{list-style:none;margin:0 0 60px;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px}
.card{display:flex;flex-direction:column;height:100%;background:#fff;border-radius:18px;overflow:hidden;text-decoration:none;box-shadow:0 2px 10px #1c2e7a22;transition:transform .15s,box-shadow .15s}
.card:hover{transform:translateY(-3px);box-shadow:0 8px 22px #1c2e7a33}
.card img,.card .ph{display:block;flex:none;width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;background:#dcd8f5}
.card .ph{display:flex;align-items:center;justify-content:center;color:#fff;font:800 64px "Bricolage",system-ui,sans-serif}
.tx{display:flex;flex-direction:column;gap:4px;padding:14px 16px 18px}
.cat{font-size:14px;font-weight:700;color:#4a4f7a;text-transform:uppercase;letter-spacing:.04em}
.nome{font:800 24px/1.1 "Bricolage",system-ui,sans-serif}
.desc{font-size:16px;color:#2c3157}
footer{background:var(--ink);color:#fff;padding:28px 0;font-size:16px}
footer a{color:#fff}
.vh{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
@media (prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<div class="wrap">
  <header class="bar">
    <a class="mark" href="../"><img src="../icona.png" alt="">Kindware Lab</a>
    <a class="kofi" href="https://ko-fi.com/KindwareLab" target="_blank" rel="noopener">Offrici un caffè <span class="vh">(si apre in una nuova scheda)</span></a>
  </header>
</div>
<main id="contenuto" class="wrap">
  <h1>Tutte le app</h1>
  <p class="sub">App gratuite, senza pubblicità, pensate per le cose di tutti i giorni. Scegli una carta per aprirla.</p>
  <ul class="griglia">
__CARTE__
  </ul>
</main>
<footer>
  <div class="wrap"><nav aria-label="Link del sito"><a href="../">Home</a> · <a href="../guide/">Guide</a> · <a href="../mappa-del-sito/">Mappa del sito</a> · <a href="/supporto/accessibilita.php?app=kindwarelab">Accessibilità</a></nav>
  <p>Kindware Lab. Questa pagina non usa cookie.</p></div>
</footer>
</body>
</html>
"""
out = os.path.join(os.path.dirname(os.path.abspath(__file__)), "index.html")
open(out, "w", encoding="utf-8").write(PAGE.replace("__CARTE__", "\n".join("    " + c for c in cards)))
print(len(cards), "app ->", out)
