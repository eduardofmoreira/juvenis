/*
 * Service worker da área do juvenil (/eu/): deixa o "Passaporte do Céu" instalável e rápido.
 * As páginas (painel, loja) vêm sempre da rede e NÃO ficam guardadas no aparelho: são dados
 * pessoais, e o celular pode ser de outra pessoa. Sem internet, aparece a offline.html.
 * Guardados: o CSS, as fontes, os ícones e as imagens de avatar (atualizados em segundo plano).
 * Ao mudar algum arquivo de PRECACHE, troque VERSAO para os aparelhos baixarem de novo.
 */
var VERSAO = 'eu-v1';
var PRECACHE = ['offline.html', '../estilo.css', 'icones/icone-192.png', 'icones/favicon-32.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSAO).then(function (c) { return c.addAll(PRECACHE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (nomes) {
    return Promise.all(nomes.filter(function (n) { return n !== VERSAO; }).map(function (n) { return caches.delete(n); }));
  }).then(function () { return self.clients.claim(); }));
});

/* Arquivos que podem ficar guardados: nada com dado pessoal (fotos não, só avatares desenhados). */
function guardavel(url) {
  if (url.origin === 'https://fonts.googleapis.com' || url.origin === 'https://fonts.gstatic.com') return true;
  if (url.origin !== self.location.origin) return false;
  return /\/estilo\.css$/.test(url.pathname) || /\/avatar\.php$/.test(url.pathname)
    || /\/logo\.php$/.test(url.pathname) || /\/eu\/icones\//.test(url.pathname);
}

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () { return caches.match('offline.html'); }));
    return;
  }
  var url = new URL(req.url);
  if (!guardavel(url)) return;
  // Mostra o que está guardado na hora e busca a versão nova para a próxima vez
  e.respondWith(caches.open(VERSAO).then(function (c) {
    return c.match(req).then(function (guardado) {
      var rede = fetch(req).then(function (r) {
        if (r && (r.ok || r.type === 'opaque')) c.put(req, r.clone());
        return r;
      }).catch(function () { return guardado; });
      return guardado || rede;
    });
  }));
});
