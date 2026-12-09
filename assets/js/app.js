// Data no topo do site
var d = document.getElementById('data');
if (d) d.textContent = new Date().toLocaleDateString('pt-BR', {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});

// Botão "voltar ao topo": aparece depois de rolar um pouco a página
var tt = document.getElementById('totop');
if (tt) {
  var mostra = function () { tt.hidden = window.scrollY < 600; };
  window.addEventListener('scroll', mostra, {passive: true}); mostra();
  tt.addEventListener('click', function () { window.scrollTo({top: 0}); });
}

// Botão "Copiar link" da matéria
document.querySelectorAll('[data-copiar]').forEach(function (b) {
  b.addEventListener('click', function () {
    var isIcon = !!b.querySelector('svg');
    if (navigator.clipboard) {
      navigator.clipboard.writeText(location.href).then(function () {
        if (isIcon) {
          b.classList.add('copied');
          setTimeout(function () { b.classList.remove('copied'); }, 2000);
        } else {
          b.textContent = 'Link copiado!';
        }
      });
    } else {
      if (!isIcon) b.textContent = 'Copie pelo endereço';
    }
  });
});

// Time picker (autopost_slot.php)
(function () {
  function closeDrop() {
    document.querySelectorAll('.tp-drop').forEach(function (d) { d.remove(); });
  }

  function openDrop(el, values, sync) {
    closeDrop();
    var cur = el.textContent.trim();
    var drop = document.createElement('div');
    drop.className = 'tp-drop';
    values.forEach(function (v) {
      var item = document.createElement('div');
      item.className = 'tp-drop-item' + (v === cur ? ' sel' : '');
      item.textContent = v;
      item.addEventListener('mousedown', function (e) {
        e.preventDefault();
        el.textContent = v;
        sync();
        closeDrop();
      });
      drop.appendChild(item);
    });
    el.parentNode.style.position = 'relative';
    el.parentNode.appendChild(drop);
    var sel = drop.querySelector('.sel');
    if (sel) sel.scrollIntoView({ block: 'center' });
    setTimeout(function () {
      document.addEventListener('click', function fn(e) {
        if (!drop.contains(e.target) && e.target !== el) { closeDrop(); document.removeEventListener('click', fn); }
      });
    }, 0);
  }

  var hours = [], mins = [];
  for (var h = 0; h < 24; h++) hours.push(String(h).padStart(2, '0'));
  for (var m = 0; m < 60; m += 5) mins.push(String(m).padStart(2, '0'));

  document.querySelectorAll('.tp').forEach(function (tp) {
    var hEl = tp.querySelector('[data-tp-h]');
    var mEl = tp.querySelector('[data-tp-m]');
    var hid = tp.querySelector('input[type=hidden]');
    if (!hEl || !mEl || !hid) return;
    hEl.textContent = tp.dataset.h || '08';
    mEl.textContent = tp.dataset.m || '00';
    function sync() { hid.value = hEl.textContent + ':' + mEl.textContent + ':00'; }
    sync();

    // setas ▲▼
    tp.querySelectorAll('.tp-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var field = btn.dataset.tp, dir = parseInt(btn.dataset.dir, 10);
        if (field === 'h') {
          hEl.textContent = String((parseInt(hEl.textContent, 10) + dir + 24) % 24).padStart(2, '0');
        } else {
          var mv = parseInt(mEl.textContent, 10) + dir * 5;
          if (mv < 0) mv = 55; if (mv > 55) mv = 0;
          mEl.textContent = String(mv).padStart(2, '0');
        }
        sync();
      });
    });

    // clique no número abre lista
    hEl.addEventListener('click', function () { openDrop(hEl, hours, sync); });
    mEl.addEventListener('click', function () { openDrop(mEl, mins, sync); });
  });
})();

// Confirmação antes de excluir (formulários com data-confirmar)
document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.getAttribute('data-confirmar'))) ev.preventDefault();
  });
});

// Toolbar Markdown do editor de notícias
(function () {
  var bar = document.querySelector('.md-bar');
  if (!bar) return;
  var ta = document.querySelector('textarea[name="conteudo"]');
  if (!ta) return;
  bar.addEventListener('mousedown', function (ev) {
    if (ev.target.closest('button')) ev.preventDefault();
  });
  bar.addEventListener('click', function (ev) {
    var btn = ev.target.closest('button');
    if (!btn) return;
    var s = ta.selectionStart, e = ta.selectionEnd, val = ta.value;
    var fmt = btn.dataset.mdFmt, pfx = btn.dataset.mdPfx;
    if (fmt) {
      var pts = fmt.split('|'), a = pts[0], d = pts[1];
      var sel = val.substring(s, e) || 'texto';
      ta.value = val.substring(0, s) + a + sel + d + val.substring(e);
      ta.selectionStart = s + a.length; ta.selectionEnd = s + a.length + sel.length;
    } else if ('mdLink' in btn.dataset) {
      var url = prompt('URL do link:', 'https://');
      if (!url) { ta.focus(); return; }
      var sel2 = val.substring(s, e) || 'texto';
      ta.value = val.substring(0, s) + '[' + sel2 + '](' + url + ')' + val.substring(e);
    } else if ('mdCit' in btn.dataset) {
      var linhas = val.substring(s, e).split('\n').map(function (l) { return '> ' + l; }).join('\n');
      ta.value = val.substring(0, s) + linhas + val.substring(e);
    } else if (pfx !== undefined) {
      var ini = val.lastIndexOf('\n', s - 1) + 1;
      ta.value = val.substring(0, ini) + pfx + val.substring(ini);
      ta.selectionStart = ta.selectionEnd = s + pfx.length;
    }
    ta.focus();
  });
})();

// Galeria de imagens (admin/post.php)
(function () {
  var thumbs = document.getElementById('gal-thumbs');
  if (!thumbs) return;
  var inpFiles = document.getElementById('imagens-inp');
  var inpDest  = document.getElementById('destaque_img');
  var inpDestN = document.getElementById('destaque_nova_idx');
  var inpRem   = document.getElementById('remover_imgs');
  var remList  = [];
  var novaCount = 0;

  function badges() {
    var dFile = inpDest ? inpDest.value : '';
    var dIdx  = inpDestN ? parseInt(inpDestN.value) : -1;
    thumbs.querySelectorAll('.gal-item').forEach(function (el) {
      var capa = el.dataset.existing
        ? el.dataset.file === dFile
        : parseInt(el.dataset.nidx) === dIdx;
      el.classList.toggle('is-capa', capa);
      var b = el.querySelector('.gal-capa-badge');
      if (b) b.hidden = !capa;
    });
  }

  function setCapa(el) {
    if (!inpDest || !inpDestN) return;
    if (el.dataset.existing) { inpDest.value = el.dataset.file; inpDestN.value = '-1'; }
    else                     { inpDest.value = ''; inpDestN.value = el.dataset.nidx; }
    badges();
  }

  function delItem(el) {
    if (el.dataset.existing) {
      remList.push(el.dataset.file);
      if (inpRem) inpRem.value = JSON.stringify(remList);
      if (inpDest && inpDest.value === el.dataset.file) {
        inpDest.value = '';
        thumbs.querySelectorAll('.gal-item[data-existing]').forEach(function (o) {
          if (o !== el && inpDest && !inpDest.value) inpDest.value = o.dataset.file;
        });
      }
    } else {
      if (inpDestN && parseInt(inpDestN.value) === parseInt(el.dataset.nidx))
        inpDestN.value = '-1';
    }
    el.remove(); badges();
  }

  function mkItem(file, url, leg, existing, nidx) {
    var wrap = document.createElement('div');
    wrap.className = 'gal-item';
    wrap.dataset.file = file;
    if (existing) wrap.dataset.existing = '1'; else wrap.dataset.nidx = nidx;

    var imgWrap = document.createElement('div'); imgWrap.className = 'gal-img-wrap';
    var img = document.createElement('img'); img.src = url; img.alt = '';
    var badge = document.createElement('span');
    badge.className = 'gal-capa-badge'; badge.textContent = 'Capa'; badge.hidden = true;
    var starBtn = document.createElement('button'); starBtn.type = 'button';
    starBtn.className = 'gal-star-btn'; starBtn.title = 'Definir como capa';
    starBtn.dataset.galAction = 'capa'; starBtn.textContent = '★';
    imgWrap.appendChild(img); imgWrap.appendChild(badge); imgWrap.appendChild(starBtn);
    if (!existing) {
      var nb = document.createElement('span');
      nb.className = 'gal-new-badge'; nb.textContent = 'Nova';
      imgWrap.appendChild(nb);
    }

    var inp = document.createElement('input'); inp.type = 'text';
    inp.className = 'gal-legenda-inp'; inp.placeholder = 'Legenda da foto…';
    if (existing) { inp.name = 'legenda[' + file + ']'; inp.value = leg || ''; }
    else { inp.name = 'legenda_nova[' + nidx + ']'; }

    var delWrap = document.createElement('div'); delWrap.className = 'gal-del-wrap';
    var delBtn = document.createElement('button'); delBtn.type = 'button';
    delBtn.className = 'gal-del-btn'; delBtn.title = 'Remover';
    delBtn.dataset.galAction = 'del';
    delBtn.innerHTML = '<svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M1 1l8 8M9 1L1 9"/></svg>';
    delWrap.appendChild(delBtn);

    wrap.appendChild(imgWrap); wrap.appendChild(inp); wrap.appendChild(delWrap);
    return wrap;
  }

  // Popup de pré-visualização e edição de legenda
  var popup = document.createElement('div'); popup.id = 'gal-popup';
  popup.innerHTML = '<div class="gal-pop-inner"><img class="gal-pop-img" id="gal-pop-img" src="" alt=""><div class="gal-pop-foot"><input type="text" id="gal-pop-leg" placeholder="Legenda da foto…"><button type="button" class="gal-pop-close" id="gal-pop-close" aria-label="Fechar">&#x2715;</button></div></div>';
  document.body.appendChild(popup);
  var popImg  = document.getElementById('gal-pop-img');
  var popLeg  = document.getElementById('gal-pop-leg');
  var popClose= document.getElementById('gal-pop-close');
  var popItem = null;

  function openPop(item) {
    popItem = item;
    popImg.src = item.querySelector('img').src;
    popLeg.value = item.querySelector('.gal-legenda-inp').value;
    popup.classList.add('on');
    document.body.style.overflow = 'hidden';
    popLeg.focus();
  }
  function closePop() {
    if (popItem) {
      popItem.querySelector('.gal-legenda-inp').value = popLeg.value;
      popItem = null;
    }
    popup.classList.remove('on');
    document.body.style.overflow = '';
  }

  popClose.addEventListener('click', closePop);
  popup.addEventListener('click', function (e) { if (e.target === popup) closePop(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && popup.classList.contains('on')) closePop(); });

  // Delegação de eventos — funciona para itens PHP e JS
  thumbs.addEventListener('click', function (e) {
    if (e.target.tagName === 'IMG') {
      var item = e.target.closest('.gal-item');
      if (item) { openPop(item); return; }
    }
    var btn = e.target.closest('[data-gal-action]');
    if (!btn) return;
    var item = btn.closest('.gal-item');
    if (!item) return;
    if (btn.dataset.galAction === 'capa') setCapa(item);
    else if (btn.dataset.galAction === 'del') delItem(item);
  });

  if (inpFiles) {
    inpFiles.addEventListener('change', function () {
      Array.from(inpFiles.files).forEach(function (file, i) {
        var idx = novaCount++;
        var reader = new FileReader();
        reader.onload = function (ev) {
          var item = mkItem(file.name, ev.target.result, '', false, idx);
          thumbs.appendChild(item);
          if (inpDest && inpDestN && !inpDest.value && parseInt(inpDestN.value) < 0)
            setCapa(item);
          else badges();
        };
        reader.readAsDataURL(file);
      });
    });
  }

  badges();
})();

// Lightbox para galeria de fotos no artigo
(function () {
  var capaEl = document.querySelector('.art-capa-lbx');
  var items = (capaEl ? [capaEl] : []).concat(Array.from(document.querySelectorAll('.glr-item')));
  if (!items.length) return;
  var lbx  = document.getElementById('lbx');
  var limg  = document.getElementById('lbx-img');
  var lleg  = document.getElementById('lbx-leg');
  if (!lbx || !limg) return;
  var cur = 0;
  function show(i) {
    cur = (i + items.length) % items.length;
    limg.src = items[cur].dataset.src;
    lleg.textContent = items[cur].dataset.leg || '';
    lbx.classList.add('on'); document.body.style.overflow = 'hidden';
  }
  function hide() { lbx.classList.remove('on'); document.body.style.overflow = ''; }
  items.forEach(function (el, i) { el.addEventListener('click', function () { show(i); }); });
  document.getElementById('lbx-close').addEventListener('click', hide);
  document.getElementById('lbx-prev').addEventListener('click', function () { show(cur - 1); });
  document.getElementById('lbx-next').addEventListener('click', function () { show(cur + 1); });
  lbx.addEventListener('click', function (e) { if (e.target === lbx) hide(); });
  document.addEventListener('keydown', function (e) {
    if (!lbx.classList.contains('on')) return;
    if (e.key === 'Escape') hide();
    if (e.key === 'ArrowLeft') show(cur - 1);
    if (e.key === 'ArrowRight') show(cur + 1);
  });
})();

// Submenu do painel ADM: clique no item pai abre/fecha o grupo
document.querySelectorAll('.admgrp-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var sub = btn.closest('.admgrp').querySelector('.admsub');
    var aberto = btn.getAttribute('aria-expanded') === 'true';
    btn.setAttribute('aria-expanded', aberto ? 'false' : 'true');
    sub.hidden = aberto;
  });
});

// Painel no celular: o menu lateral vira uma fileira que rola para o lado; mostra o item da página aberta
var admOn = document.querySelector('.admside nav a.on');
if (admOn) {
  var nv = admOn.parentNode;
  nv.scrollLeft = admOn.offsetLeft - (nv.clientWidth - admOn.offsetWidth) / 2;
}

// Carrosséis (Banners no topo e Destaques abaixo de "Últimas notícias"): sem setas; troca sozinho a cada 10s
document.querySelectorAll('.bcar').forEach(function (c) {
  var sl = c.querySelectorAll('.bslide');
  if (sl.length < 2) return;
  var i = 0, t;
  function ir(n) {
    sl[i].classList.remove('on');
    i = (n + sl.length) % sl.length;
    sl[i].classList.add('on');
  }
  function play() { stop(); t = setInterval(function () { ir(i + 1); }, 7000); }
  function stop() { clearInterval(t); }
  c.addEventListener('mouseenter', stop); c.addEventListener('mouseleave', play);
  var x0 = null;
  c.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, {passive: true});
  c.addEventListener('touchend', function (e) {
    if (x0 !== null) { var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) ir(i + (dx < 0 ? 1 : -1)); }
    x0 = null; play();
  });
  play();
});
