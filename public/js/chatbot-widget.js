/* Minimal Chatbot Widget for Stable Shop (no deps, items-aware with thumbnails) */
(function () {
  var API   = '/api/v1/faq/chat';   // endpoint trong api.php
  var BRAND = 'Perfetto Assistant';

  // ====== PERSIST STATE (keep chat across pages) ======
  var STATE_KEY = 'cbt_state_v1';
  var USER_KEY  = 'cbt_user_v1';        // lưu user hiện tại để phát hiện đổi user
  var FORCE_KEY = 'cbt_force_reset';    // kênh trigger reset bằng localStorage

  // state = { open:bool, history:[{role:'q'|'a'|'items', text?, items?}], suggests:[] }
  var state = (function(){
    try {
      var raw = localStorage.getItem(STATE_KEY);
      if(!raw) return {open:false, history:[], suggests:[]};
      var obj = JSON.parse(raw);
      if(!obj || typeof obj!=='object') return {open:false, history:[], suggests:[]};
      obj.history = Array.isArray(obj.history) ? obj.history : [];
      obj.suggests = Array.isArray(obj.suggests) ? obj.suggests : [];
      obj.open = !!obj.open;
      return obj;
    } catch(e){ return {open:false, history:[], suggests:[]}; }
  })();
  function saveState(){
    try {
      // giữ tối đa 40 “bước” (mỗi bước có thể là q/a/items)
      if(state.history.length > 40){
        state.history = state.history.slice(state.history.length - 40);
      }
      localStorage.setItem(STATE_KEY, JSON.stringify(state));
    } catch(e){}
  }

  // ==== DETECT CURRENT USER (nếu có meta) ====
  function readCurrentUserId() {
    var m = document.querySelector('meta[name="cbt-user-id"]') || document.querySelector('meta[name="user-id"]');
    if (m && m.content) return String(m.content);
    // fallback: nếu site có set trên <body data-user-id="...">
    var b = document.body && document.body.getAttribute('data-user-id');
    if (b) return String(b);
    return 'guest';
  }
  var currentUserId = readCurrentUserId();
  var storedUserId = (function(){ try { return localStorage.getItem(USER_KEY) || ''; } catch(e){ return ''; } })();

  // Nếu user thay đổi -> reset toàn bộ
  if (storedUserId !== currentUserId) {
    try { localStorage.removeItem(STATE_KEY); } catch(e){}
    state = {open:false, history:[], suggests:[]};
    try { localStorage.setItem(USER_KEY, currentUserId); } catch(e){}
  }

  // ===== CSS (inline, không cần file .css riêng)
var css = '\
.cbt-btn{position:fixed;right:18px;bottom:18px;height:54px;width:54px;border-radius:50%;\
  background:#111;color:#fff;display:flex;align-items:center;justify-content:center;\
  box-shadow:0 10px 24px rgba(0,0,0,.18);cursor:pointer;z-index:99999}\
.cbt-badge{position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff; \
  font-size:11px;line-height:18px;height:18px;min-width:18px;border-radius:9999px; \
  padding:0 5px;text-align:center}\
.cbt-panel{position:fixed;right:18px;bottom:84px;width:360px;max-height:66vh;background:#fff; \
  border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;box-shadow:0 20px 40px rgba(0,0,0,.18); \
  display:none;flex-direction:column;z-index:99999}\
.cbt-header{padding:12px 14px;background:#111;color:#fff;font-weight:600; \
  display:flex;align-items:center;justify-content:space-between}\
.cbt-body{padding:10px;overflow:auto;max-height:52vh;background:#fafafa}\
.cbt-msg{display:flex;margin:8px 0;gap:8px}\
.cbt-msg .a{background:#0f172a;color:#fff;border-radius:12px 12px 12px 4px; \
  padding:10px 12px;max-width:85%}\
.cbt-msg .q{background:#fff;border:1px solid #e5e7eb;border-radius:12px 12px 4px 12px; \
  padding:10px 12px;margin-left:auto;max-width:85%}\
.cbt-input{display:flex;border-top:1px solid #e5e7eb}\
.cbt-input input{flex:1;border:0;padding:12px 14px;outline:none}\
.cbt-input button{border:0;background:#111;color:#fff;padding:0 16px}\
.cbt-input button[disabled]{opacity:.6;cursor:not-allowed}\
.cbt-sug{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}\
.cbt-tag{font-size:12px;border:1px solid #e5e7eb;background:#fff;border-radius:999px; \
  padding:4px 8px;cursor:pointer}\
/* ===== list item compact & clean ===== */\
.cbt-list{list-style:none;padding:0;margin:6px 0 0 0}\
.cbt-list li{margin:8px 0}\
.cbt-item{display:flex;align-items:center;gap:10px;background:#0b1220;color:#fff; \
  border-radius:12px;padding:10px;text-decoration:none;transition:transform .06s ease, background .2s}\
.cbt-item:hover{transform:translateY(-1px);background:#0e172a}\
.cbt-thumb{width:48px;height:48px;border-radius:8px;object-fit:cover;flex:0 0 48px; \
  background:#111;border:1px solid rgba(255,255,255,.08)}\
.cbt-info{flex:1;min-width:0}\
.cbt-title{font-weight:600;line-height:1.25;display:-webkit-box;-webkit-line-clamp:2; \
  -webkit-box-orient:vertical;overflow:hidden}\
.cbt-sub{opacity:.9;font-size:12px;margin-top:2px}\
.cbt-price{font-weight:700;margin-left:8px;white-space:nowrap}\
';

  var style = document.createElement('style'); style.innerHTML = css; document.head.appendChild(style);

  // ===== Nút mở chat
  var btn = document.createElement('div');
  btn.className = 'cbt-btn';
  btn.innerHTML = '\
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"><path d="M2 4.5A2.5 2.5 0 0 1 4.5 2h15A2.5 2.5 0 0 1 22 4.5v9A2.5 2.5 0 0 1 19.5 16H9l-5 5v-5H4.5A2.5 2.5 0 0 1 2 13.5v-9Z"/></svg>\
    <span class="cbt-badge" id="cbt-badge" style="display:none">1</span>';
  document.body.appendChild(btn);

  // ===== Panel
  var panel = document.createElement('div');
  panel.className = 'cbt-panel';
  panel.innerHTML = '\
    <div class="cbt-header">\
      <span>'+BRAND+'</span>\
      <button id="cbt-close" style="background:transparent;color:#fff;border:0;font-size:18px;line-height:1;cursor:pointer">×</button>\
    </div>\
    <div class="cbt-body" id="cbt-body">\
      <div class="cbt-msg"><div class="a">Xin chào! Mình có thể giúp gì? (ví dụ: "ship", "đổi trả", "bảo hành")</div></div>\
      <div class="cbt-sug" id="cbt-sug"></div>\
    </div>\
    <div class="cbt-input">\
      <input id="cbt-input" type="text" placeholder="Nhập câu hỏi…">\
      <button id="cbt-send">Gửi</button>\
    </div>';
  document.body.appendChild(panel);

  // ===== Gợi ý mặc định
  var defaultQuick = [
    {k:'ship', t:'Phí ship / thời gian?'},
    {k:'đổi trả', t:'Có đổi trả không?'},
    {k:'bảo hành', t:'Bảo hành thế nào?'},
    {k:'khuyến mãi', t:'Đang có khuyến mãi?'},
    {k:'liên hệ', t:'Liên hệ ở đâu?'}
  ];

  var body = panel.querySelector('#cbt-body');
  var input = panel.querySelector('#cbt-input');
  var sendBtn = panel.querySelector('#cbt-send');
  var badge = btn.querySelector('#cbt-badge');
  var sugBox = panel.querySelector('#cbt-sug');

  // ===== Helpers
  function scrollToEnd(){ requestAnimationFrame(function(){ body.scrollTop = body.scrollHeight; }); }
  function escapeHtml(s){ return (s||'').toString().replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]); }); }
  function escapeAttr(s){ return (s||'').toString().replace(/"/g,'&quot;').replace(/</g,'&lt;'); }

  // ===== RESET helpers
  function clearUI() {
    // xoá tất cả message, render lại câu chào
    var nodes = body.querySelectorAll('.cbt-msg');
    for (var i=0;i<nodes.length;i++) nodes[i].parentNode.removeChild(nodes[i]);
    body.insertAdjacentHTML('beforeend','<div class="cbt-msg"><div class="a">Xin chào! Mình có thể giúp gì? (ví dụ: "ship", "đổi trả", "bảo hành")</div></div>');
    updateSuggests([]);
    scrollToEnd();
  }
  function clearState() {
    state = {open:false, history:[], suggests:[]};
    try { localStorage.removeItem(STATE_KEY); } catch(e){}
  }
  function hardReset() {
    clearState();
    clearUI();
  }
  // Expose manual reset
  window.ChatbotReset = function(){ hardReset(); };

  // DOM-only render (không ghi vào state)
  function pushQDom(text){
    body.insertAdjacentHTML('beforeend','<div class="cbt-msg"><div class="q">'+escapeHtml(text)+'</div></div>');
    scrollToEnd();
  }
  function pushADom(text){
    body.insertAdjacentHTML('beforeend','<div class="cbt-msg"><div class="a">'+escapeHtml(text)+'</div></div>');
    scrollToEnd();
  }

  function pushQ(text){
    pushQDom(text);
    state.history.push({role:'q', text: text});
    saveState();
  }
  function pushA(text){
    pushADom(text);
    state.history.push({role:'a', text: text});
    saveState();
  }

  // === NEW: render items có thumbnail
  function pushItemsDom(items){
    if(!items || !items.length) return;

    var html = '<ul class="cbt-list">';
    for (var i=0;i<items.length;i++){
      var it  = items[i] || {};
      var href  = it.url || '';
      var name  = it.label || it.name || it.title || 'Xem chi tiết';
      var price = it.price || '';                 // ví dụ "$1,299"
      var sub   = it.sub || it.description || ''; // mô tả phụ
      var img   = it.thumb || '/customer/assets/img/placeholder.png';

    html += '<li>';
    html +=   (href ? '<a class="cbt-item" href="'+escapeAttr(href)+'" target="_blank" rel="noopener">' : '<span class="cbt-item">');
    html +=     '<img class="cbt-thumb" src="'+escapeAttr(img)+'" alt="">';
    html +=     '<div class="cbt-info">';
    html +=       '<div class="cbt-title">'+escapeHtml(name)+'</div>';
    if (sub) html += '<div class="cbt-sub">'+escapeHtml(sub)+'</div>';
    html +=     '</div>';
    if (price) html += '<div class="cbt-price">'+escapeHtml(price)+'</div>';
    html +=   (href ? '</a>' : '</span>');
    html += '</li>';
    }
    html += '</ul>';

    body.insertAdjacentHTML('beforeend','<div class="cbt-msg"><div class="a">'+html+'</div></div>');
    scrollToEnd();
  }

  function pushItems(items){
    pushItemsDom(items);
    state.history.push({role:'items', items: items});
    saveState();
  }

  function updateSuggests(arr){
    var list = [];
    if (arr && arr.length){
      for (var i=0;i<Math.min(arr.length,5);i++){
        var t = (arr[i]||'').toString();
        if(!t) continue;
        list.push('<span class="cbt-tag" data-k="'+escapeAttr(t)+'">'+escapeHtml(t.charAt(0).toUpperCase()+t.slice(1))+'</span>');
      }
    } else {
      for (var j=0;j<defaultQuick.length;j++){
        var q = defaultQuick[j];
        list.push('<span class="cbt-tag" data-k="'+escapeAttr(q.k)+'">'+escapeHtml(q.t)+'</span>');
      }
    }
    sugBox.innerHTML = list.join('');
  }

  // ===== Khôi phục lịch sử khi tải trang
  (function restoreUI(){
    // mở panel nếu lần trước đang mở
    if(state.open){ panel.style.display='flex'; badge.style.display='none'; }
    // render lịch sử
    if(state.history && state.history.length){
      for(var i=0;i<state.history.length;i++){
        var h = state.history[i];
        if(!h) continue;
        if(h.role==='q' && h.text)       pushQDom(h.text);
        else if(h.role==='a' && h.text)  pushADom(h.text);
        else if(h.role==='items' && h.items) pushItemsDom(h.items);
      }
    }
    // gợi ý
    updateSuggests(state.suggests && state.suggests.length ? state.suggests : []);
  })();

  // ===== Open/Close
  btn.addEventListener('click', function(){
    panel.style.display = (panel.style.display==='flex' ? 'none' : 'flex');
    var isOpen = (panel.style.display==='flex');
    state.open = isOpen;
    saveState();
    if(isOpen){ badge.style.display='none'; }
  });
  panel.querySelector('#cbt-close').addEventListener('click', function(){
    panel.style.display='none';
    state.open = false;
    saveState();
  });

  // ===== Send
  function ask(q){
    if(!q || !q.trim()) return;
    pushQ(q);
    input.value='';
    sendBtn.disabled = true;

    // thêm CSRF nếu route này đặt trong web.php
    var headers = { 'Content-Type':'application/json', 'X-Requested-With':'XMLHttpRequest' };
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content){ headers['X-CSRF-TOKEN'] = meta.content; }

    fetch(API, { method:'POST', headers: headers, body: JSON.stringify({ question: q }) })
      .then(function(r){ return r.json(); })
      .then(function(d){
        var a = (d && d.answer) ? d.answer : 'Xin lỗi, mình chưa có câu trả lời. Bạn vui lòng để lại thông tin liên hệ nhé!';
        pushA(a);

        // hiển thị danh sách items nếu có (best seller / search / coupon)
        if (d && d.items && d.items.length){
          pushItems(d.items);
        }

        // cập nhật gợi ý nhanh nếu backend có trả về
        if (d && d.suggests && d.suggests.length){
          state.suggests = d.suggests.slice(0,5);
          updateSuggests(state.suggests);
        } else {
          state.suggests = [];
          updateSuggests([]);
        }
        saveState();
      })
      .catch(function(){
        pushA('Hệ thống đang bận, vui lòng thử lại sau.');
      })
      .finally(function(){
        sendBtn.disabled = false;
      });
  }

  sendBtn.addEventListener('click', function(){ ask(input.value); });
  input.addEventListener('keydown', function(e){
    if(e.key === 'Enter'){ e.preventDefault(); ask(input.value); }
    if(e.key === 'Escape'){ panel.style.display='none'; state.open=false; saveState(); }
  });

  // click vào gợi ý
  sugBox.addEventListener('click', function(e){
    var el = e.target.closest('.cbt-tag');
    if(!el) return;
    ask(el.getAttribute('data-k') || '');
  });

  // badge chào mừng
  setTimeout(function(){
    if(panel.style.display!=='flex'){ badge.style.display='inline-block'; }
  }, 1200);

  // đảm bảo trạng thái luôn được lưu khi rời trang (phòng khi trình duyệt kill)
  window.addEventListener('beforeunload', saveState);

  // ====== AUTO RESET WHEN LOGOUT / USER CHANGE ======

  // 1) Bắt submit form logout (Laravel thường dùng POST /logout hoặc /admin/logout)
  document.addEventListener('submit', function(e){
    var f = e.target;
    try {
      if (f && f.tagName === 'FORM' && f.action && /\/logout(?:\b|\/|$)/i.test(f.action)) {
        // sau khi submit, xoá state để lần tải trang kế tiếp là trống
        try { localStorage.removeItem(STATE_KEY); } catch(err){}
        try { localStorage.removeItem(USER_KEY); } catch(err){}
      }
    } catch(_){}
  }, true);

  // 2) Bắt click link logout (nếu site dùng GET /logout)
  document.addEventListener('click', function(e){
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    try {
      if (/\/logout(?:\b|\/|$)/i.test(a.getAttribute('href')||'')) {
        try { localStorage.removeItem(STATE_KEY); } catch(err){}
        try { localStorage.removeItem(USER_KEY); } catch(err){}
      }
    } catch(_){}
  }, true);

  // 3) Cho phép trigger reset từ nơi khác (ví dụ sau khi login xong)
  window.addEventListener('storage', function(ev){
    if (ev && ev.key === FORCE_KEY) {
      hardReset();
      try { localStorage.removeItem(FORCE_KEY); } catch(e){}
    }
  });
})();
