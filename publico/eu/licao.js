/*
 * Lição da semana (publico/eu/licao.php): janela da Bíblia e perguntas do dia.
 * O texto bíblico vem da Nova Almeida Atualizada pela API pública bolls.life, como na plataforma
 * (openBible() em src/plataforma.src.html). JS simples, sem build.
 */
(function () {
  var LIVROS = 'Gênesis;Êxodo;Levítico;Números;Deuteronômio;Josué;Juízes;Rute;1 Samuel;2 Samuel;1 Reis;2 Reis;1 Crônicas;2 Crônicas;Esdras;Neemias;Ester;Jó;Salmo;Provérbios;Eclesiastes;Cântico dos Cânticos;Isaías;Jeremias;Lamentações;Ezequiel;Daniel;Oseias;Joel;Amós;Obadias;Jonas;Miqueias;Naum;Habacuque;Sofonias;Ageu;Zacarias;Malaquias;Mateus;Marcos;Lucas;João;Atos;Romanos;1 Coríntios;2 Coríntios;Gálatas;Efésios;Filipenses;Colossenses;1 Tessalonicenses;2 Tessalonicenses;1 Timóteo;2 Timóteo;Tito;Filemom;Hebreus;Tiago;1 Pedro;2 Pedro;1 João;2 João;3 João;Judas;Apocalipse'.split(';');
  var cache = {}, pedido = 0, origem = null;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; });
  }
  function rotulo(b, c, v) { return LIVROS[b - 1] + ' ' + c + (v ? ':' + v.replace(/,/g, ', ') : ''); }
  function versos(v) {
    if (!v) return null;
    var o = {};
    v.split(',').forEach(function (p) {
      var m = p.split(/[-–]/), a = +m[0], z = +(m[1] || m[0]);
      for (var i = a; i <= z; i++) o[i] = 1;
    });
    return o;
  }
  function limpar(t) {
    var titulos = [];
    t = String(t || '').replace(/<sup>[\s\S]*?<\/sup>/gi, '')
      .replace(/<b>([\s\S]*?)<\/b>/gi, function (x, y) { titulos.push(y.replace(/<[^>]*>/g, '').trim()); return ' '; })
      .replace(/<br\s*\/?>/gi, ' ').replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
    return {titulos: titulos.filter(Boolean), t: t};
  }

  var fundo = document.createElement('div');
  fundo.className = 'biblia-fundo';
  fundo.hidden = true;
  fundo.innerHTML = '<div class="biblia" role="dialog" aria-modal="true" aria-labelledby="biblia-ref"><p class="eyebrow">Nova Almeida Atualizada</p>'
    + '<h2 id="biblia-ref"></h2><div class="biblia-texto" tabindex="0"></div>'
    + '<div class="acoes"><button type="button" class="alt pequeno biblia-cap" hidden></button><button type="button" class="pequeno biblia-fechar">Fechar</button></div></div>';
  document.body.appendChild(fundo);
  var caixa = fundo.querySelector('.biblia-texto'), titulo = fundo.querySelector('#biblia-ref'), cap = fundo.querySelector('.biblia-cap');

  function fechar() {
    pedido++;
    fundo.hidden = true;
    document.documentElement.classList.remove('sem-rolagem');
    if (origem) origem.focus();
    origem = null;
  }
  function abrir(b, c, v) {
    var n = ++pedido, chave = b + '/' + c;
    if (fundo.hidden) origem = document.activeElement;
    titulo.textContent = rotulo(b, c, v);
    caixa.innerHTML = '<p class="muted">Carregando a passagem…</p>';
    cap.hidden = !v;
    cap.textContent = 'Ler o capítulo ' + c + ' inteiro';
    cap.onclick = function () { abrir(b, c, ''); };
    fundo.hidden = false;
    document.documentElement.classList.add('sem-rolagem');
    fundo.querySelector('.biblia-fechar').focus();
    function mostrar(lista) {
      if (n !== pedido) return;
      var quer = versos(v), html = '';
      lista.forEach(function (x) {
        if (quer && !quer[x.verse]) return;
        var r = limpar(x.text);
        r.titulos.forEach(function (h) { html += '<em class="bh">' + esc(h) + '</em>'; });
        html += '<sup>' + x.verse + '</sup>' + esc(r.t) + ' ';
      });
      caixa.innerHTML = html ? '<p>' + html + '</p>' : '<p class="muted">Não encontrei esses versos.</p>';
      caixa.scrollTop = 0;
    }
    function falhou() {
      if (n !== pedido) return;
      caixa.innerHTML = '<p class="muted">Não foi possível carregar a passagem. Confira a internet e tente de novo.</p>'
        + '<button type="button" class="alt pequeno biblia-de-novo">Tentar de novo</button>';
      caixa.querySelector('.biblia-de-novo').onclick = function () { abrir(b, c, v); };
    }
    if (cache[chave]) { mostrar(cache[chave]); return; }
    var x = new XMLHttpRequest();
    x.open('GET', 'https://bolls.life/get-text/NAA/' + b + '/' + c + '/');
    x.timeout = 15000;
    x.onload = function () {
      var d = null;
      try { d = JSON.parse(x.responseText); } catch (e) {}
      if (x.status === 200 && d && d.length) { cache[chave] = d; mostrar(d); } else falhou();
    };
    x.onerror = x.ontimeout = falhou;
    x.send();
  }

  fundo.addEventListener('click', function (e) { if (e.target === fundo) fechar(); });
  fundo.querySelector('.biblia-fechar').addEventListener('click', fechar);
  document.addEventListener('keydown', function (e) { if (!fundo.hidden && (e.keyCode === 27)) fechar(); });

  document.addEventListener('click', function (e) {
    var ref = e.target.closest ? e.target.closest('.bref') : null;
    if (ref) { abrir(+ref.getAttribute('data-b'), +ref.getAttribute('data-c'), ref.getAttribute('data-v') || ''); return; }
    // Perguntas do dia: mostra na hora se acertou e onde conferir
    var op = e.target.closest ? e.target.closest('.quiz .opt') : null;
    if (!op || op.disabled) return;
    var quiz = op.parentNode, certa = +quiz.getAttribute('data-certa'), ops = quiz.querySelectorAll('.opt');
    for (var i = 0; i < ops.length; i++) {
      ops[i].disabled = true;
      if (+ops[i].getAttribute('data-i') === certa) ops[i].className += ' ok';
    }
    if (+op.getAttribute('data-i') !== certa) op.className += ' bad';
    var r = quiz.querySelector('.quiz-r');
    if (r && r.innerHTML.trim()) r.hidden = false;
  });
})();

/*
 * Lembrete diário (Web Push): pede a permissão, inscreve o aparelho e manda a inscrição
 * para lembrete.php com a hora escolhida. Quem envia é o banco/enviar-lembretes.php (cron).
 */
(function () {
  var box = document.getElementById('lembrete');
  if (!box) return;
  var msg = box.querySelector('.lembrete-msg'), hora = document.getElementById('lembrete-hora');
  var ligar = box.querySelector('.lembrete-ligar'), desligar = box.querySelector('.lembrete-desligar');
  var ctl = box.querySelector('.lembrete-ctl');
  var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
  var instalado = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  var CHAVE_HORA = 'eu-lembrete-hora';

  function texto(t, erro) { msg.textContent = t; msg.className = 'lembrete-msg ' + (erro ? 'erro-txt' : 'muted'); }
  function guardarHora(h) { try { localStorage.setItem(CHAVE_HORA, h); } catch (e) {} }
  function horaGuardada() { try { return localStorage.getItem(CHAVE_HORA); } catch (e) { return null; } }

  box.hidden = false;
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    ctl.hidden = true;
    texto(ios && !instalado
      ? 'No iPhone, o lembrete funciona com o Passaporte instalado: toque em Compartilhar e em "Adicionar à Tela de Início", e abra pelo ícone.'
      : 'Este navegador não recebe lembretes. Use o Chrome ou instale o Passaporte no celular.');
    return;
  }
  var h0 = horaGuardada();
  if (h0) hora.value = h0;

  function chaveBin(b64) {
    var s = atob((b64 + '==='.slice((b64.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
    var a = new Uint8Array(s.length);
    for (var i = 0; i < s.length; i++) a[i] = s.charCodeAt(i);
    return a;
  }
  function enviar(acao, sub, cb) {
    var x = new XMLHttpRequest();
    x.open('POST', 'lembrete.php');
    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    x.setRequestHeader('X-CSRF-Token', box.getAttribute('data-csrf'));
    x.onload = function () {
      var d = {};
      try { d = JSON.parse(x.responseText); } catch (e) {}
      cb(x.status === 200 && d.ok, d.erro);
    };
    x.onerror = function () { cb(false, 'Sem internet agora. Tente de novo.'); };
    x.send('acao=' + acao + '&hora=' + encodeURIComponent(hora.value) + '&endpoint=' + encodeURIComponent(sub.endpoint));
  }
  function mostrar(ligado) {
    ligar.textContent = ligado ? 'Mudar a hora' : 'Ligar lembrete';
    desligar.hidden = !ligado;
    if (ligado) texto('Lembrete ligado: todo dia às ' + hora.value + 'h, se você ainda não tiver estudado.');
  }
  function inscricao() {
    return navigator.serviceWorker.ready.then(function (r) { return r.pushManager.getSubscription().then(function (s) { return [r, s]; }); });
  }
  if (Notification.permission === 'denied') {
    texto('Os avisos estão bloqueados para este site. Libere as notificações nas configurações do navegador.', true);
  }
  inscricao().then(function (rs) { if (rs[1]) mostrar(true); });

  ligar.addEventListener('click', function () {
    ligar.disabled = true;
    // Navegadores antigos devolvem a resposta pelo callback; os novos, por Promise
    new Promise(function (ok) {
      if (Notification.permission === 'granted') return ok('granted');
      var p = Notification.requestPermission(ok);
      if (p && p.then) p.then(ok);
    }).then(function (p) {
      if (p !== 'granted') throw new Error('Sem permissão para avisos. Toque em "Permitir" quando o celular perguntar.');
      return inscricao();
    }).then(function (rs) {
      return rs[1] || rs[0].pushManager.subscribe({userVisibleOnly: true, applicationServerKey: chaveBin(box.getAttribute('data-chave'))});
    }).then(function (sub) {
      enviar('ligar', sub, function (ok, erro) {
        ligar.disabled = false;
        if (ok) { guardarHora(hora.value); mostrar(true); } else texto(erro || 'Não foi possível ligar o lembrete.', true);
      });
    }).catch(function (e) {
      ligar.disabled = false;
      texto(e && e.message && /permiss/i.test(e.message) ? e.message : 'Não foi possível ligar o lembrete neste celular.', true);
    });
  });

  desligar.addEventListener('click', function () {
    desligar.disabled = true;
    inscricao().then(function (rs) {
      if (!rs[1]) { mostrar(false); desligar.disabled = false; return; }
      enviar('desligar', rs[1], function () {
        rs[1].unsubscribe().then(function () {
          desligar.disabled = false;
          mostrar(false);
          texto('Lembrete desligado.');
        });
      });
    });
  });
})();
