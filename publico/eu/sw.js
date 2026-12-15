/*
 * Service worker da área do juvenil (/eu/): deixa o "Passaporte do Céu" instalável e rápido.
 * As páginas (painel, loja) vêm sempre da rede e NÃO ficam guardadas no aparelho: são dados
 * pessoais, e o celular pode ser de outra pessoa. Sem internet, aparece a offline.html.
 * Guardados: o CSS, as fontes, os ícones e as imagens de avatar (atualizados em segundo plano).
 * Também mostra o lembrete diário de estudo (push sem conteúdo: o texto vem de lembrete.php?texto).
 * Ao mudar algum arquivo de PRECACHE, troque VERSAO para os aparelhos baixarem de novo.
 */
var VERSAO = 'eu-v3';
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

/* Lembrete diário: o push chega vazio; o texto (lição e dia de hoje) vem de lembrete.php com a sessão do aparelho. */
self.addEventListener('push', function (e) {
  var padrao = {titulo: 'Hora de estudar a lição!', corpo: 'Seu estudo de hoje está esperando no Passaporte do Céu.'};
  e.waitUntil(fetch('lembrete.php?texto=1', {credentials: 'include', cache: 'no-store'})
    .then(function (r) { return r.ok ? r.json() : padrao; })
    .catch(function () { return padrao; })
    .then(function (d) {
      return self.registration.showNotification(d.titulo || padrao.titulo, {
        body: d.corpo || padrao.corpo, icon: 'icones/icone-192.png', badge: 'icones/favicon-32.png',
        tag: 'licao-do-dia', data: {url: 'licao.php'}
      });
    }));
});

self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var alvo = new URL('licao.php', self.registration.scope).href;
  e.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then(function (lista) {
    for (var i = 0; i < lista.length; i++) {
      if (lista[i].url.indexOf(self.registration.scope) === 0 && 'focus' in lista[i]) {
        return lista[i].navigate(alvo).then(function (c) { return (c || lista[i]).focus(); });
      }
    }
    return self.clients.openWindow(alvo);
  }));
});
