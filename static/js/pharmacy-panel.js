/**
 * GrandRX Pharmacy — admin panel.
 *
 * Design:  uses the host CRM's aax-* CSS classes and --color-* CSS variables
 *          exactly as the Platform Settings section does. No separate design system.
 * Layout:  single unified section matching the Platform Settings visual style.
 * Injection: hides the compiled .aax-settings-page-redesign, inserts this panel
 *            in its place as a sibling inside .aax-admin-app.
 *
 * v2 improvements:
 *  - Grid / List view toggle
 *  - Stock warnings (low / out-of-stock highlights)
 *  - Wider list column (360 px)
 *  - Bulk activate / deactivate with checkboxes
 *  - Sortable by name, price, stock
 *  - Inline-edit price & stock directly in the list
 */
(function () {
  'use strict';

  var PID  = 'rx-ph-panel';
  var STID = 'rx-ph-style';
  var API  = '/api/admin/pharmacy';
  var busy = false;
  var tries = 0;

  /* ── State ────────────────────────────────────────────────────────────── */
  var S = {
    tab:        'products',
    loading:    true,
    error:      null,
    products:   [],
    categories: [],
    discounts:  [],
    settings:   {},
    selProd:    null,
    addProd:    false,
    filterCat:  '',
    filterQ:    '',
    filterSt:   'all',
    selCat:     null,
    addCat:     false,
    selDisc:    null,
    addDisc:    false,
    /* v2 */
    viewMode:   'list',   // 'list' | 'grid'
    sortBy:     'name',   // 'name' | 'price' | 'stock'
    sortDir:    'asc',    // 'asc'  | 'desc'
    selected:   [],       // bulk-selected product IDs
    inlineEdit: null,     // { id, field } while inline-editing
  };

  /* ── Auth ─────────────────────────────────────────────────────────────── */
  function tok(){ return localStorage.getItem('chainiq_admin_token')||''; }
  function hdrs(){ var h={'Content-Type':'application/json'}; var t=tok(); if(t)h['Authorization']='Bearer '+t; return h; }
  function req(m,u,b){
    var o={method:m,headers:hdrs()};
    if(b!==undefined)o.body=JSON.stringify(b);
    return fetch(u,o).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error((d.error&&d.error.message)||'HTTP '+r.status);return d;});});
  }
  var GET =function(u){return req('GET',u);};
  var POST=function(u,b){return req('POST',u,b);};
  var PATCH=function(u,b){return req('PATCH',u,b);};
  var PUT =function(u,b){return req('PUT',u,b);};
  var DEL =function(u){return req('DELETE',u);};

  /* ── Utils ────────────────────────────────────────────────────────────── */
  function esc(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
  function sym(){return S.settings.currencySymbol||'£';}
  function fmt(p){return sym()+(Number(p||0)/100).toFixed(2);}
  function toP(v){return Math.round(parseFloat(v||0)*100);}

  var EMOJIS=['💊','🌿','📋','🧴','🩺','👶','💉','🍋','☀️','🐟','🦠','🧪','🩹','❤️','🧬','💆','🧘','⚖️','💪','🫀'];

  /* ── Stock helpers ────────────────────────────────────────────────────── */
  function stockClass(p){
    if(p.stock===0)return 'rx-stock-zero';
    if(p.stock>0&&p.stock<=10)return 'rx-stock-low';
    return 'rx-stock-ok';
  }
  function stockLabel(p){
    if(p.stock===0)return '⚠ Out';
    if(p.stock<=10)return '⚠ '+p.stock+' left';
    return p.stock+' in stock';
  }

  /* ── Toast ────────────────────────────────────────────────────────────── */
  var toastT=null;
  function toast(msg,type){
    var ex=document.querySelector('.rx-toast');if(ex)ex.remove();
    var el=document.createElement('div');el.className='rx-toast rx-toast-'+(type||'ok');el.textContent=msg;
    document.body.appendChild(el);
    clearTimeout(toastT);toastT=setTimeout(function(){if(el.parentNode)el.remove();},3000);
  }

  /* ── Data ─────────────────────────────────────────────────────────────── */
  function loadAll(){
    S.loading=true;S.error=null;render();
    return Promise.all([GET(API+'/products'),GET(API+'/categories'),GET(API+'/discounts'),GET(API+'/settings')])
      .then(function(rs){
        S.products=rs[0].products||[];S.categories=rs[1].categories||[];
        S.discounts=rs[2].discounts||[];S.settings=rs[3].settings||{};
        S.loading=false;render();
      }).catch(function(e){S.loading=false;S.error=e.message;render();});
  }
  function reloadP(){return GET(API+'/products').then(function(d){S.products=d.products||[];render();});}
  function reloadC(){return GET(API+'/categories').then(function(d){S.categories=d.categories||[];render();});}
  function reloadD(){return GET(API+'/discounts').then(function(d){S.discounts=d.discounts||[];render();});}

  /* ── Permanent global CSS — hides React settings host & card-brand ─────── */
  (function(){
    var sid='rx-card-hide';
    if(document.getElementById(sid))return;
    var s=document.createElement('style');s.id=sid;
    s.textContent=[
      /* Keep React settings hidden unless explicitly shown via class */
      '.aax-settings-page-redesign{display:none!important;}',
      '.aax-settings-page-redesign.rx-settings-show{display:block!important;margin-top:16px!important;}',

      /* ── Colour-scheme section: always-open two-column layout ── */
      /* Left=pickers (scrollable, same height as preview), right=preview (50% page width) */
      '.aax-settings-color-scheme-layout{display:grid!important;grid-template-columns:1fr 50%!important;gap:16px!important;align-items:start!important;}',
      '.aax-settings-color-scheme-pickers{display:block!important;background:var(--color-surface-0,#2a2e36)!important;border:1px solid var(--color-border-primary,#444a55)!important;border-radius:10px!important;padding:12px 10px!important;height:500px!important;overflow-y:auto!important;box-sizing:border-box!important;}',
      '.aax-settings-color-scheme-preview,.aax-settings-color-scheme-preview-sticky{height:500px!important;max-height:500px!important;overflow:hidden!important;position:static!important;}',
      /* Each colour row compact */
      '.aax-settings-color-row{display:flex!important;align-items:center!important;gap:7px!important;margin-bottom:7px!important;}',
      '.aax-settings-color-row label,.aax-settings-color-row .aax-settings-label{flex:1!important;min-width:0!important;font-size:11px!important;margin:0!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;}',
      '.aax-settings-color-row input[type="color"]{width:28px!important;height:24px!important;padding:2px!important;border-radius:4px!important;cursor:pointer!important;flex-shrink:0!important;}',
      '.aax-settings-color-row input[type="text"]{width:76px!important;flex-shrink:0!important;padding:3px 6px!important;font-size:11px!important;font-family:monospace!important;}',
      /* 2FA Enforcement: hide whichever grid item wraps it */
      '.aax-settings-grid>*:has(#2fa-enabled){display:none!important;}',
      /* Lead Fees entire card */
      '.aax-settings-card:has(#deposit-fee){display:none!important;}',
      /* Lead-Specific Fees entire card */
      '.aax-settings-card:has(#lead-select){display:none!important;}',
      /* Card-brand subsection */
      '.aax-settings-subsection:has(#card-brand-name){display:none!important;}',
      '#card-brand-name{display:none!important;}',
      '.aax-settings-subsection:has([class*="card-preview"]){display:none!important;}',
      '.aax-settings-subsection:has([class*="cardPreview"]){display:none!important;}',
    ].join('');
    document.head.appendChild(s);
  })();

  /* ── Styles ───────────────────────────────────────────────────────────── */
  function injectStyle(){
    if(document.getElementById(STID))return;
    var css=[
      /* Panel shell */
      '#'+PID+'{font-family:var(--font-family-base,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif);box-sizing:border-box;}',
      '#'+PID+' *{box-sizing:border-box;}',

      /* Tab bar */
      '.rx-tab-bar{display:flex;gap:4px;margin-bottom:20px;padding-bottom:2px;border-bottom:1px solid var(--color-border-primary,#444a55);}',
      '.rx-tab-bar-right{margin-left:auto;display:flex;align-items:center;gap:8px;padding-bottom:4px;}',

      /* Stats strip */
      '.rx-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-2xl,16px);margin-bottom:var(--space-2xl,16px);}',
      '.rx-stat{background:var(--color-surface-1,#363b44);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);padding:12px 16px;box-shadow:var(--shadow-sm);}',
      '.rx-stat-v{font-size:22px;font-weight:800;color:var(--color-text-primary,#eaecef);}',
      '.rx-stat-l{font-size:11px;color:var(--color-text-tertiary,#707a8a);text-transform:uppercase;letter-spacing:.05em;font-weight:600;margin-top:3px;}',

      /* Two-pane: list left (wider 360px) + edit right */
      '.rx-panes{display:grid;grid-template-columns:360px 1fr;gap:0;background:var(--color-surface-1,#363b44);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);overflow:hidden;min-height:520px;box-shadow:var(--shadow-md);}',
      /* Grid mode: full-width grid left, narrower edit right */
      '.rx-panes.rx-grid-mode{grid-template-columns:1fr 380px;}',
      /* Solo mode: no product selected — list takes full width */
      '.rx-panes.rx-solo{grid-template-columns:1fr;}',
      '.rx-panes.rx-solo .rx-list-col{border-right:none;}',

      /* Add-product modal */
      '.rx-modal-back{position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:9900;display:flex;align-items:center;justify-content:center;}',
      '.rx-modal{background:var(--color-surface-1,#363b44);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);width:500px;max-width:95vw;max-height:88vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.85);overflow:hidden;}',
      '.rx-modal .rx-edit-body{overflow-y:auto;}',

      '.rx-list-col{border-right:1px solid var(--color-border-primary,#444a55);display:flex;flex-direction:column;}',
      '.rx-list-toolbar{padding:10px;border-bottom:1px solid var(--color-border-primary,#444a55);display:flex;flex-direction:column;gap:7px;}',
      '.rx-srch{width:100%;background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);color:var(--color-text-primary,#eaecef);border-radius:var(--border-radius-md,6px);padding:7px 10px;font-size:13px;outline:none;transition:border-color .15s;}',
      '.rx-srch:focus{border-color:var(--color-accent-yellow,#f0b90b);box-shadow:0 0 0 2px rgba(240,185,11,.18);}',
      '.rx-srch::placeholder{color:var(--color-text-tertiary,#707a8a);}',
      '.rx-frow{display:flex;gap:6px;align-items:center;}',
      '.rx-fsel{flex:1;background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);color:var(--color-text-primary,#eaecef);border-radius:var(--border-radius-md,6px);padding:6px 8px;font-size:12px;outline:none;cursor:pointer;}',
      '.rx-fsel:focus{border-color:var(--color-accent-yellow,#f0b90b);}',
      '.rx-list{flex:1;overflow-y:auto;}',

      /* Sort buttons */
      '.rx-sort-btn{background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);color:var(--color-text-secondary,#848e9c);border-radius:var(--border-radius-md,6px);padding:5px 8px;font-size:11px;cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:3px;}',
      '.rx-sort-btn.on{border-color:var(--color-accent-yellow,#f0b90b);color:var(--color-accent-yellow,#f0b90b);background:rgba(240,185,11,.07);}',
      '.rx-sort-btn:hover:not(.on){background:rgba(255,255,255,.05);}',

      /* View toggle */
      '.rx-view-toggle{display:flex;border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-md,6px);overflow:hidden;}',
      '.rx-view-btn{background:var(--color-surface-0,#2a2e36);border:none;color:var(--color-text-tertiary,#707a8a);padding:5px 9px;font-size:14px;cursor:pointer;line-height:1;}',
      '.rx-view-btn.on{background:rgba(240,185,11,.12);color:var(--color-accent-yellow,#f0b90b);}',
      '.rx-view-btn:hover:not(.on){background:rgba(255,255,255,.05);}',

      /* Bulk bar */
      '.rx-bulk-bar{display:flex;align-items:center;gap:8px;padding:7px 10px;background:rgba(240,185,11,.06);border-bottom:1px solid rgba(240,185,11,.2);font-size:12px;color:var(--color-text-secondary,#848e9c);}',
      '.rx-bulk-count{font-weight:700;color:var(--color-accent-yellow,#f0b90b);}',
      '.rx-bulk-btn{background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);color:var(--color-text-primary,#eaecef);border-radius:var(--border-radius-md,6px);padding:4px 10px;font-size:11px;font-weight:600;cursor:pointer;}',
      '.rx-bulk-btn:hover{background:rgba(255,255,255,.07);}',
      '.rx-bulk-btn.danger{color:#f6465d;border-color:rgba(246,70,93,.3);}',
      '.rx-bulk-btn.danger:hover{background:rgba(246,70,93,.07);}',
      '.rx-bulk-clr{margin-left:auto;background:none;border:none;color:var(--color-text-tertiary,#707a8a);font-size:11px;cursor:pointer;padding:2px 4px;}',
      '.rx-bulk-clr:hover{color:var(--color-text-primary,#eaecef);}',

      /* List items */
      '.rx-item{display:flex;align-items:center;gap:9px;padding:9px 12px;cursor:pointer;border-left:3px solid transparent;transition:background .1s;}',
      '.rx-item:hover{background:rgba(255,255,255,.04);}',
      '.rx-item.on{background:rgba(240,185,11,.07);border-left-color:var(--color-accent-yellow,#f0b90b);}',
      '.rx-item.rx-stock-warn{border-left-color:#f0b90b80;}',
      '.rx-item.rx-stock-out{border-left-color:rgba(246,70,93,.5);}',
      '.rx-item-ico{font-size:18px;flex-shrink:0;width:26px;text-align:center;}',
      '.rx-item-body{flex:1;min-width:0;}',
      '.rx-item-name{font-size:13px;font-weight:600;color:var(--color-text-primary,#eaecef);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}',
      '.rx-item-meta{font-size:11px;color:var(--color-text-tertiary,#707a8a);margin-top:1px;display:flex;align-items:center;gap:5px;flex-wrap:wrap;}',
      '.rx-item-end{display:flex;flex-direction:column;align-items:flex-end;gap:3px;flex-shrink:0;}',
      '.rx-item-price{font-size:12px;font-weight:700;color:var(--color-accent-yellow,#f0b90b);cursor:pointer;padding:1px 3px;border-radius:3px;transition:background .1s;}',
      '.rx-item-price:hover{background:rgba(240,185,11,.12);}',

      /* Checkbox — force visibility; CRM global styles hide input[type=checkbox] */
      '.rx-chk{width:14px!important;height:14px!important;min-width:14px!important;accent-color:var(--color-accent-yellow,#f0b90b);cursor:pointer;flex-shrink:0;opacity:1!important;visibility:visible!important;position:static!important;-webkit-appearance:checkbox!important;appearance:checkbox!important;pointer-events:auto!important;display:inline-block!important;border:0;padding:0;margin:0;}',

      /* Stock badges */
      '.rx-stock-badge{font-size:10px;font-weight:700;padding:1px 5px;border-radius:10px;display:inline-block;}',
      '.rx-stock-badge.rx-stock-zero{background:rgba(246,70,93,.1);color:#f6465d;border:1px solid rgba(246,70,93,.25);}',
      '.rx-stock-badge.rx-stock-low{background:rgba(240,185,11,.1);color:#f0b90b;border:1px solid rgba(240,185,11,.25);}',
      '.rx-stock-badge.rx-stock-ok{background:rgba(14,203,129,.08);color:#0ecb81;border:1px solid rgba(14,203,129,.18);}',

      /* Inline edit input */
      '.rx-inline-inp{width:72px;background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-accent-yellow,#f0b90b);color:var(--color-text-primary,#eaecef);border-radius:4px;padding:2px 5px;font-size:12px;font-weight:700;outline:none;text-align:right;}',

      /* Grid card layout */
      '.rx-prod-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;padding:12px;overflow-y:auto;flex:1;}',
      '.rx-card{background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);padding:12px;cursor:pointer;transition:border-color .15s,background .15s;position:relative;}',
      '.rx-card:hover{border-color:rgba(240,185,11,.4);background:rgba(255,255,255,.03);}',
      '.rx-card.on{border-color:var(--color-accent-yellow,#f0b90b);background:rgba(240,185,11,.05);}',
      '.rx-card.rx-stock-zero-card{border-color:rgba(246,70,93,.35);}',
      '.rx-card.rx-stock-low-card{border-color:rgba(240,185,11,.3);}',
      '.rx-card-chk{position:absolute;top:8px;left:8px;}',
      '.rx-card-ico{font-size:28px;margin-bottom:6px;text-align:center;}',
      '.rx-card-name{font-size:12px;font-weight:700;color:var(--color-text-primary,#eaecef);margin-bottom:4px;line-height:1.3;word-break:break-word;}',
      '.rx-card-price{font-size:13px;font-weight:800;color:var(--color-accent-yellow,#f0b90b);margin-bottom:4px;}',
      '.rx-card-foot{display:flex;align-items:center;justify-content:space-between;margin-top:6px;gap:4px;flex-wrap:wrap;}',
      '.rx-card-inactive{position:absolute;top:6px;right:6px;width:7px;height:7px;border-radius:50%;background:var(--color-border-primary,#444a55);}',
      '.rx-card-active{position:absolute;top:6px;right:6px;width:7px;height:7px;border-radius:50%;background:#0ecb81;box-shadow:0 0 5px rgba(14,203,129,.4);}',

      /* Badges */
      '.rx-badge{display:inline-block;padding:1px 7px;border-radius:12px;font-size:10px;font-weight:700;}',
      '.rx-bon{background:rgba(14,203,129,.1);color:#0ecb81;border:1px solid rgba(14,203,129,.2);}',
      '.rx-boff{background:var(--color-surface-hover,#444a55);color:var(--color-text-tertiary,#707a8a);border:1px solid var(--color-border-primary,#444a55);}',
      '.rx-brx{background:rgba(240,185,11,.1);color:var(--color-accent-yellow,#f0b90b);border:1px solid rgba(240,185,11,.2);}',
      '.rx-berr{background:rgba(246,70,93,.08);color:#f6465d;border:1px solid rgba(246,70,93,.2);}',

      /* Edit pane */
      '.rx-edit-col{display:flex;flex-direction:column;}',
      '.rx-edit-head{padding:16px 20px 12px;border-bottom:1px solid var(--color-border-primary,#444a55);}',
      '.rx-edit-title{font-size:14px;font-weight:700;color:var(--color-text-primary,#eaecef);margin:0 0 2px;}',
      '.rx-edit-sub{font-size:12px;color:var(--color-text-secondary,#848e9c);}',
      '.rx-edit-body{flex:1;padding:18px 20px;overflow-y:auto;}',
      '.rx-edit-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;padding:40px;text-align:center;color:var(--color-text-tertiary,#707a8a);}',
      '.rx-edit-empty-ico{font-size:36px;margin-bottom:10px;opacity:.45;}',
      '.rx-edit-empty-ttl{font-size:13px;font-weight:600;color:var(--color-text-secondary,#848e9c);margin-bottom:14px;}',
      '.rx-edit-foot{padding:12px 20px;border-top:1px solid var(--color-border-primary,#444a55);display:flex;gap:8px;justify-content:flex-end;align-items:center;}',

      /* Form fields */
      '.rx-field{margin-bottom:13px;}',
      '.rx-lbl{display:block;font-size:10px;font-weight:700;color:var(--color-text-secondary,#848e9c);margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em;}',
      '.rx-inp{width:100%;background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);color:var(--color-text-primary,#eaecef);border-radius:var(--border-radius-md,6px);padding:8px 10px;font-size:13px;outline:none;transition:border-color .15s;}',
      '.rx-inp:focus{border-color:var(--color-accent-yellow,#f0b90b);box-shadow:0 0 0 2px rgba(240,185,11,.18);}',
      '.rx-inp::placeholder{color:var(--color-text-tertiary,#707a8a);}',
      'textarea.rx-inp{resize:vertical;min-height:60px;}',
      '.rx-r2{display:grid;grid-template-columns:1fr 1fr;gap:10px;}',
      '.rx-r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;}',

      /* Emoji picker — single scrollable row */
      '.rx-emojis{display:flex;flex-wrap:nowrap;gap:4px;margin-top:5px;overflow-x:auto;padding-bottom:3px;}',
      '.rx-emojis::-webkit-scrollbar{height:3px;}',
      '.rx-emojis::-webkit-scrollbar-track{background:transparent;}',
      '.rx-emojis::-webkit-scrollbar-thumb{background:var(--color-border-primary,#444a55);border-radius:2px;}',
      '.rx-em{width:28px;height:28px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:15px;border-radius:6px;border:2px solid transparent;background:var(--color-surface-0,#2a2e36);cursor:pointer;transition:border-color .12s;}',
      '.rx-em:hover,.rx-em.on{border-color:var(--color-accent-yellow,#f0b90b);background:rgba(240,185,11,.08);}',

      /* Section divider */
      '.rx-divider{height:1px;background:var(--color-border-primary,#444a55);margin:16px 0;}',
      '.rx-section-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-accent-yellow,#f0b90b);margin-bottom:10px;}',

      /* Danger button */
      '.rx-btn-danger{background:transparent!important;color:#f6465d!important;border-color:rgba(246,70,93,.3)!important;}',
      '.rx-btn-danger:hover{background:rgba(246,70,93,.08)!important;}',

      /* Settings tab preview */
      '.rx-settings-wrap{display:grid;grid-template-columns:1fr 300px;gap:20px;}',
      '.rx-preview{background:#070A12;border:1px solid #1a1f2e;border-radius:var(--border-radius-xl,12px);overflow:hidden;position:sticky;top:0;}',
      '.rx-preview-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--color-text-tertiary,#707a8a);padding:12px 14px 8px;border-bottom:1px solid #1a1f2e;}',
      '.rx-preview-announce{background:#3B82F6;color:#fff;text-align:center;padding:5px 10px;font-size:9px;font-weight:600;}',
      '.rx-preview-nav{background:#070A12;border-bottom:1px solid #1a1f2e;padding:9px 12px;display:flex;align-items:center;justify-content:space-between;}',
      '.rx-preview-logo{display:flex;align-items:center;gap:5px;}',
      '.rx-preview-logo-icon{width:20px;height:20px;background:#3B82F6;border-radius:5px;display:flex;align-items:center;justify-content:center;font-size:10px;color:#fff;font-weight:800;}',
      '.rx-preview-logo-text{font-size:12px;font-weight:800;color:#fff;}',
      '.rx-preview-logo-text span{color:#3B82F6;}',
      '.rx-preview-nav-links{display:flex;gap:8px;}',
      '.rx-preview-nav-link{font-size:9px;color:#94A3B8;}',
      '.rx-preview-reg{background:#3B82F6;color:#fff;font-size:9px;font-weight:700;padding:3px 8px;border-radius:4px;}',
      '.rx-preview-cats{display:flex;gap:0;border-bottom:1px solid #1a1f2e;padding:0 12px;overflow:hidden;}',
      '.rx-preview-cat{font-size:8px;color:#94A3B8;padding:6px 6px;white-space:nowrap;border-bottom:2px solid transparent;}',
      '.rx-preview-cat.first{color:#3B82F6;border-bottom-color:#3B82F6;}',
      '.rx-preview-hero{padding:18px 12px;background:linear-gradient(145deg,#070A12 0%,#0D1220 100%);}',
      '.rx-preview-pill{display:inline-flex;align-items:center;gap:4px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.25);color:#3B82F6;font-size:8px;font-weight:700;padding:2px 8px;border-radius:10px;margin-bottom:7px;}',
      '.rx-preview-h1{font-size:14px;font-weight:800;color:#fff;line-height:1.3;margin:0 0 4px;}',
      '.rx-preview-h1 span{color:#3B82F6;}',
      '.rx-preview-tagline{font-size:9px;color:#64748B;margin:0 0 10px;}',
      '.rx-preview-btns{display:flex;gap:6px;}',
      '.rx-preview-btn-main{background:#3B82F6;color:#fff;font-size:9px;font-weight:700;padding:5px 12px;border-radius:5px;}',
      '.rx-preview-btn-sec{background:transparent;border:1px solid #1E2D40;color:#94A3B8;font-size:9px;font-weight:600;padding:5px 10px;border-radius:5px;}',
      '.rx-preview-products{padding:10px 12px;background:#070A12;}',
      '.rx-preview-prod-ttl{font-size:8px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#475569;margin-bottom:7px;}',
      '.rx-preview-grid{display:grid;grid-template-columns:1fr 1fr;gap:5px;}',
      '.rx-preview-prod{background:#0D1220;border:1px solid #1a1f2e;border-radius:6px;padding:7px;}',
      '.rx-preview-prod-em{font-size:14px;margin-bottom:3px;}',
      '.rx-preview-prod-name{font-size:8px;font-weight:600;color:#CBD5E1;margin:0 0 2px;line-height:1.2;}',
      '.rx-preview-prod-price{font-size:9px;font-weight:800;color:#3B82F6;}',

      /* Toggle */
      '.rx-toggle{position:relative;display:inline-block;width:34px;height:18px;vertical-align:middle;}',
      '.rx-toggle input{opacity:0;width:0;height:0;}',
      '.rx-slider{position:absolute;inset:0;background:var(--color-border-primary,#444a55);border-radius:18px;cursor:pointer;transition:background .2s;}',
      '.rx-slider:before{content:"";position:absolute;height:12px;width:12px;left:3px;bottom:3px;background:var(--color-text-tertiary,#707a8a);border-radius:50%;transition:transform .2s,background .2s;}',
      '.rx-toggle input:checked+.rx-slider{background:rgba(240,185,11,.25);}',
      '.rx-toggle input:checked+.rx-slider:before{transform:translateX(16px);background:var(--color-accent-yellow,#f0b90b);}',

      /* Toast */
      '.rx-toast{position:fixed;bottom:24px;right:24px;padding:10px 16px;border-radius:8px;font-size:13px;font-weight:600;z-index:99999;box-shadow:0 4px 20px rgba(0,0,0,.6);}',
      '.rx-toast-ok{background:#0ecb81;color:#04200f;}',
      '.rx-toast-err{background:#f6465d;color:#fff;}',

      /* Empty / loader */
      '.rx-empty{text-align:center;color:var(--color-text-tertiary,#707a8a);padding:28px 16px;font-size:13px;}',
      '.rx-loader{padding:24px;text-align:center;color:var(--color-text-tertiary,#707a8a);font-size:13px;display:flex;align-items:center;justify-content:center;gap:8px;}',
      '.rx-spin{width:14px;height:14px;border:2px solid var(--color-border-primary,#444a55);border-top-color:var(--color-accent-yellow,#f0b90b);border-radius:50%;animation:rxsp .6s linear infinite;display:inline-block;}',
      '@keyframes rxsp{to{transform:rotate(360deg)}}',

      /* Tab-level toolbar (used in categories & discounts) */
      '.rx-tab-toolbar{display:flex;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid var(--color-border-primary,#444a55);background:var(--color-surface-1,#363b44);border-radius:var(--border-radius-xl,12px) var(--border-radius-xl,12px) 0 0;}',
      '.rx-tab-toolbar-count{flex:1;font-size:12px;color:var(--color-text-tertiary,#707a8a);}',

      /* Category card grid */
      '.rx-cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;padding:16px;}',
      '.rx-cat-card{background:var(--color-surface-0,#2a2e36);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);padding:20px 14px 14px;text-align:center;cursor:pointer;transition:border-color .15s,background .15s;}',
      '.rx-cat-card:hover{border-color:rgba(240,185,11,.45);background:rgba(255,255,255,.03);}',
      '.rx-cat-icon{font-size:30px;margin-bottom:8px;}',
      '.rx-cat-name{font-size:13px;font-weight:700;color:var(--color-text-primary,#eaecef);margin-bottom:4px;}',
      '.rx-cat-count{font-size:11px;color:var(--color-text-tertiary,#707a8a);}',

      /* Full-width panels for cats/discounts */
      '.rx-full-panel{background:var(--color-surface-1,#363b44);border:1px solid var(--color-border-primary,#444a55);border-radius:var(--border-radius-xl,12px);overflow:hidden;box-shadow:var(--shadow-md);}',

      /* Discount list full-width */
      '.rx-disc-item{display:flex;align-items:center;gap:10px;padding:11px 16px;border-bottom:1px solid var(--color-border-primary,#444a55);cursor:pointer;transition:background .1s;}',
      '.rx-disc-item:last-child{border-bottom:none;}',
      '.rx-disc-item:hover{background:rgba(255,255,255,.04);}',
      '.rx-disc-code{font-family:monospace;letter-spacing:.05em;font-size:13px;font-weight:700;color:var(--color-text-primary,#eaecef);min-width:110px;}',
      '.rx-disc-val{font-size:12px;font-weight:600;color:var(--color-accent-yellow,#f0b90b);min-width:80px;}',
      '.rx-disc-meta{flex:1;font-size:11px;color:var(--color-text-tertiary,#707a8a);}',

      /* Scrollbar */
      '.rx-list::-webkit-scrollbar{width:3px;}',
      '.rx-list::-webkit-scrollbar-track{background:transparent;}',
      '.rx-list::-webkit-scrollbar-thumb{background:var(--color-border-primary,#444a55);border-radius:2px;}',
      '.rx-prod-grid::-webkit-scrollbar{width:3px;}',
      '.rx-prod-grid::-webkit-scrollbar-track{background:transparent;}',
      '.rx-prod-grid::-webkit-scrollbar-thumb{background:var(--color-border-primary,#444a55);border-radius:2px;}',
    ].join('');
    var s=document.createElement('style');s.id=STID;s.textContent=css;document.head.appendChild(s);
  }

  /* ── Filtered + sorted products ───────────────────────────────────────── */
  function filteredProds(){
    var arr=S.products.filter(function(p){
      if(S.filterCat&&String(p.category_id)!==String(S.filterCat))return false;
      if(S.filterSt==='1'&&!p.active)return false;
      if(S.filterSt==='0'&&p.active)return false;
      if(S.filterQ){var q=S.filterQ.toLowerCase();if(p.name.toLowerCase().indexOf(q)<0)return false;}
      return true;
    });
    arr=arr.slice().sort(function(a,b){
      var av,bv;
      if(S.sortBy==='price'){av=a.price_pence;bv=b.price_pence;}
      else if(S.sortBy==='stock'){av=a.stock;bv=b.stock;}
      else{av=a.name.toLowerCase();bv=b.name.toLowerCase();}
      if(av<bv)return S.sortDir==='asc'?-1:1;
      if(av>bv)return S.sortDir==='asc'?1:-1;
      return 0;
    });
    return arr;
  }

  /* ── Toolbar (shared between list & grid) ─────────────────────────────── */
  function toolbarHTML(){
    var catOpts='<option value="">All categories</option>'+
      S.categories.map(function(c){return '<option value="'+c.id+'"'+(S.filterCat==c.id?' selected':'')+'>'+esc(c.icon+' '+c.name)+'</option>';}).join('');
    var allChecked=S.products.length>0&&filteredProds().every(function(p){return S.selected.indexOf(p.id)>=0;});
    var sortBtn=function(field,label){
      var active=S.sortBy===field;
      var arrow=active?(S.sortDir==='asc'?'↑':'↓'):'';
      return '<button class="rx-sort-btn'+(active?' on':'')+'" onclick="rxP.setSort(\''+field+'\')">'+label+(arrow?' '+arrow:'')+'</button>';
    };
    return '<div class="rx-list-toolbar">'+
      '<div class="rx-frow">'+
        '<input class="rx-chk" type="checkbox"'+(allChecked?' checked':'')+' title="Select all" onclick="rxP.toggleSelAll(this.checked)" style="margin-right:2px">'+
        '<input class="rx-srch" style="flex:1" placeholder="Search products…" value="'+esc(S.filterQ)+'" oninput="rxP.setQ(this.value)">'+
        '<div class="rx-view-toggle">'+
          '<button class="rx-view-btn'+(S.viewMode==='list'?' on':'')+'" title="List view" onclick="rxP.setView(\'list\')">☰</button>'+
          '<button class="rx-view-btn'+(S.viewMode==='grid'?' on':'')+'" title="Grid view" onclick="rxP.setView(\'grid\')">⊞</button>'+
        '</div>'+
        '<button class="aax-btn-binance-primary" style="white-space:nowrap;padding:6px 12px;font-size:12px" onclick="rxP.startAdd()">+ Product</button>'+
      '</div>'+
      '<div class="rx-frow">'+
        '<select class="rx-fsel" onchange="rxP.setCat(this.value)">'+catOpts+'</select>'+
        '<select class="rx-fsel" onchange="rxP.setSt(this.value)">'+
          '<option value="all"'+(S.filterSt==='all'?' selected':'')+'>All</option>'+
          '<option value="1"'+(S.filterSt==='1'?' selected':'')+'>Active</option>'+
          '<option value="0"'+(S.filterSt==='0'?' selected':'')+'>Inactive</option>'+
        '</select>'+
      '</div>'+
      '<div class="rx-frow" style="gap:4px;">'+
        sortBtn('name','Name')+sortBtn('price','Price')+sortBtn('stock','Stock')+
      '</div>'+
    '</div>';
  }

  /* ── Bulk bar ─────────────────────────────────────────────────────────── */
  function bulkBarHTML(){
    if(!S.selected.length)return '';
    return '<div class="rx-bulk-bar">'+
      '<span class="rx-bulk-count">'+S.selected.length+'</span> selected&nbsp;'+
      '<button class="rx-bulk-btn" onclick="rxP.bulkActivate()">✓ Activate</button>'+
      '<button class="rx-bulk-btn danger" onclick="rxP.bulkDeactivate()">✗ Deactivate</button>'+
      '<button class="rx-bulk-clr" onclick="rxP.clearSel()">✕ Clear</button>'+
    '</div>';
  }

  /* ── List view items ──────────────────────────────────────────────────── */
  function prodListHTML(){
    var prods=filteredProds();
    var rows=prods.length?prods.map(function(p){
      var sel=S.selProd===p.id;
      var checked=S.selected.indexOf(p.id)>=0;
      var sc=stockClass(p);
      var borderCls=sc==='rx-stock-zero'?' rx-stock-out':sc==='rx-stock-low'?' rx-stock-warn':'';

      /* Inline edit for price */
      var priceEl;
      if(S.inlineEdit&&S.inlineEdit.id===p.id&&S.inlineEdit.field==='price'){
        priceEl='<input class="rx-inline-inp" id="ile-price-'+p.id+'" type="number" step="0.01" min="0" '+
          'value="'+(p.price_pence/100).toFixed(2)+'" '+
          'onblur="rxP.saveInline('+p.id+',\'price\',this.value)" '+
          'onkeydown="if(event.key===\'Enter\')this.blur();if(event.key===\'Escape\'){rxP.cancelInline();}" '+
          'onclick="event.stopPropagation()">';
      } else {
        priceEl='<span class="rx-item-price" title="Click to edit price" '+
          'onclick="event.stopPropagation();rxP.startInline('+p.id+',\'price\')">'+fmt(p.price_pence)+'</span>';
      }

      /* Inline edit for stock */
      var stockEl;
      if(S.inlineEdit&&S.inlineEdit.id===p.id&&S.inlineEdit.field==='stock'){
        stockEl='<input class="rx-inline-inp" id="ile-stock-'+p.id+'" type="number" min="0" '+
          'value="'+p.stock+'" style="width:56px" '+
          'onblur="rxP.saveInline('+p.id+',\'stock\',this.value)" '+
          'onkeydown="if(event.key===\'Enter\')this.blur();if(event.key===\'Escape\'){rxP.cancelInline();}" '+
          'onclick="event.stopPropagation()">';
      } else {
        stockEl='<span class="rx-stock-badge '+sc+'" title="Click to edit stock" '+
          'onclick="event.stopPropagation();rxP.startInline('+p.id+',\'stock\')">'+esc(stockLabel(p))+'</span>';
      }

      return '<div class="rx-item'+(sel?' on':'')+borderCls+'" onclick="rxP.selProd('+p.id+')">'+
        '<input class="rx-chk" type="checkbox"'+(checked?' checked':'')+
          ' onclick="event.stopPropagation();rxP.toggleSel('+p.id+',this.checked)">'+
        '<div class="rx-item-ico">'+esc(p.image_emoji)+'</div>'+
        '<div class="rx-item-body">'+
          '<div class="rx-item-name">'+esc(p.name)+'</div>'+
          '<div class="rx-item-meta">'+
            esc(p.category_name||'—')+
            (p.requires_rx?' · <span class="rx-badge rx-brx">Rx</span>':'')+
            ' · '+stockEl+
          '</div>'+
        '</div>'+
        '<div class="rx-item-end">'+
          priceEl+
          '<span class="rx-badge '+(p.active?'rx-bon':'rx-boff')+'">'+(p.active?'Active':'Off')+'</span>'+
        '</div>'+
      '</div>';
    }).join(''):'<div class="rx-empty">No products match.</div>';

    return toolbarHTML()+bulkBarHTML()+'<div class="rx-list">'+rows+'</div>';
  }

  /* ── Grid view cards ──────────────────────────────────────────────────── */
  function prodGridHTML(){
    var prods=filteredProds();
    var cards=prods.length?prods.map(function(p){
      var sel=S.selProd===p.id;
      var checked=S.selected.indexOf(p.id)>=0;
      var sc=stockClass(p);
      var cardExtra=sc==='rx-stock-zero'?' rx-stock-zero-card':sc==='rx-stock-low'?' rx-stock-low-card':'';
      return '<div class="rx-card'+(sel?' on':'')+cardExtra+'" onclick="rxP.selProd('+p.id+')">'+
        '<input class="rx-chk rx-card-chk" type="checkbox"'+(checked?' checked':'')+
          ' onclick="event.stopPropagation();rxP.toggleSel('+p.id+',this.checked)">'+
        '<div class="'+(p.active?'rx-card-active':'rx-card-inactive')+'"></div>'+
        '<div class="rx-card-ico">'+esc(p.image_emoji)+'</div>'+
        '<div class="rx-card-name">'+esc(p.name)+'</div>'+
        '<div class="rx-card-price">'+fmt(p.price_pence)+'</div>'+
        '<div class="rx-card-foot">'+
          '<span class="rx-stock-badge '+sc+'" style="font-size:9px">'+esc(stockLabel(p))+'</span>'+
          (p.requires_rx?'<span class="rx-badge rx-brx" style="font-size:9px">Rx</span>':'')+
        '</div>'+
      '</div>';
    }).join(''):'<div class="rx-empty" style="grid-column:1/-1">No products match.</div>';
    return toolbarHTML()+bulkBarHTML()+'<div class="rx-prod-grid">'+cards+'</div>';
  }

  /* ── Generic modal helpers ──────────────────────────────────────────────── */
  function mountModal(id, html, onClose){
    removeModal(id);
    var back=document.createElement('div');
    back.id=id;
    back.className='rx-modal-back';
    back.addEventListener('click',function(e){if(e.target===back)onClose();});
    var box=document.createElement('div');
    box.className='rx-modal';
    box.innerHTML=html;
    back.appendChild(box);
    document.body.appendChild(back);
    back._esc=function(e){if(e.key==='Escape')onClose();};
    document.addEventListener('keydown',back._esc);
    var fi=box.querySelector('input:not([type=hidden]),select');
    if(fi)setTimeout(function(){fi.focus();},40);
  }
  function removeModal(id){
    var m=document.getElementById(id);
    if(m){if(m._esc)document.removeEventListener('keydown',m._esc);m.remove();}
  }
  function removeAllModals(){
    ['rx-prod-modal','rx-cat-modal','rx-disc-modal'].forEach(removeModal);
  }

  /* Mount helpers for each type */
  function mountAddModal(){mountModal('rx-prod-modal',prodFormHTML(null),function(){rxP.cancelAdd();});}
  function mountEditModal(p){mountModal('rx-prod-modal',prodFormHTML(p),function(){rxP.closeEditProd();});}
  function mountCatModal(c){mountModal('rx-cat-modal',catFormHTML(c),function(){rxP.closeCatModal();});}
  function mountDiscModal(d){mountModal('rx-disc-modal',discFormHTML(d),function(){rxP.closeDiscModal();});}
  function removeAddModal(){removeModal('rx-prod-modal');}

  function prodFormHTML(p){
    var isNew=!p;
    var catOpts=S.categories.map(function(c){
      return '<option value="'+c.id+'"'+(p&&p.category_id==c.id?' selected':'')+'>'+esc(c.icon+' '+c.name)+'</option>';
    }).join('');
    var emojis=EMOJIS.map(function(e){
      return '<div class="rx-em'+(p&&p.image_emoji===e?' on':(!p&&e==='💊'?' on':''))+'" onclick="rxP.pickEmoji(this,\''+e+'\')">'+e+'</div>';
    }).join('');
    return '<div class="rx-edit-head">'+
        '<div class="rx-edit-title">'+(isNew?'Add Product':esc(p.name))+'</div>'+
        '<div class="rx-edit-sub">'+(isNew?'Fill in product details':'Edit details then save')+'</div>'+
      '</div>'+
      '<div class="rx-edit-body">'+
        '<div class="rx-field"><label class="rx-lbl">Product Name *</label>'+
          '<input class="rx-inp" id="pf-name" value="'+esc(p?p.name:'')+'" placeholder="e.g. Paracetamol 500mg"></div>'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Category *</label>'+
            '<select class="rx-inp" id="pf-cat"><option value="">— Select —</option>'+catOpts+'</select></div>'+
          '<div class="rx-field"><label class="rx-lbl">Status</label>'+
            '<select class="rx-inp" id="pf-active">'+
              '<option value="1"'+((!p||p.active)?' selected':'')+'>Active</option>'+
              '<option value="0"'+(p&&!p.active?' selected':'')+'>Inactive</option>'+
            '</select></div>'+
        '</div>'+
        '<div class="rx-r3">'+
          '<div class="rx-field"><label class="rx-lbl">Price ('+sym()+') *</label>'+
            '<input class="rx-inp" type="number" step="0.01" min="0" id="pf-price" value="'+(p?(p.price_pence/100).toFixed(2):'0.00')+'"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Stock</label>'+
            '<input class="rx-inp" type="number" min="0" id="pf-stock" value="'+(p?p.stock:999)+'"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Prescription</label>'+
            '<select class="rx-inp" id="pf-rx">'+
              '<option value="0"'+((!p||!p.requires_rx)?' selected':'')+'>OTC</option>'+
              '<option value="1"'+(p&&p.requires_rx?' selected':'')+'>Rx Required</option>'+
            '</select></div>'+
        '</div>'+
        '<div class="rx-field"><label class="rx-lbl">Description</label>'+
          '<textarea class="rx-inp" id="pf-desc">'+esc(p?p.description:'')+'</textarea></div>'+
        '<div class="rx-field"><label class="rx-lbl">Icon Emoji</label>'+
          '<div class="rx-emojis" id="ef-row">'+emojis+'</div>'+
          '<input type="hidden" id="pf-emoji" value="'+esc(p?p.image_emoji:'💊')+'"></div>'+
      '</div>'+
      '<div class="rx-edit-foot">'+
        (isNew?
          '<button class="aax-btn-binance-secondary" onclick="rxP.cancelAdd()">Cancel</button>':
          '<button class="aax-btn-binance-secondary" onclick="rxP.closeEditProd()">Close</button>'+
          '<button class="aax-btn-binance-secondary rx-btn-danger" onclick="rxP.delProd('+p.id+')">Deactivate</button>')+
        '<button class="aax-btn-binance-primary" onclick="rxP.saveProd('+(isNew?'null':p.id)+')">'+
          (isNew?'Create Product':'Save Changes')+'</button>'+
      '</div>';
  }

  /* ── Categories — compact card grid + modal for add/edit ─────────────── */
  function catTabHTML(){
    var grid=S.categories.length?S.categories.map(function(c){
      return '<div class="rx-cat-card" onclick="rxP.selCat('+c.id+')">'+
        '<div class="rx-cat-icon">'+esc(c.icon)+'</div>'+
        '<div class="rx-cat-name">'+esc(c.name)+'</div>'+
        '<div class="rx-cat-count">'+c.product_count+' product'+(c.product_count!==1?'s':'')+'</div>'+
      '</div>';
    }).join(''):'<div class="rx-empty" style="grid-column:1/-1">No categories yet. Add one to get started.</div>';
    return '<div class="rx-full-panel">'+
      '<div class="rx-tab-toolbar">'+
        '<span class="rx-tab-toolbar-count">'+S.categories.length+' categor'+(S.categories.length!==1?'ies':'y')+'</span>'+
        '<button class="aax-btn-binance-primary" style="padding:6px 14px;font-size:12px" onclick="rxP.startAddCat()">+ Category</button>'+
      '</div>'+
      '<div class="rx-cat-grid">'+grid+'</div>'+
    '</div>';
  }

  function catFormHTML(c){
    var isNew=!c;
    var emojis=EMOJIS.map(function(e){
      return '<div class="rx-em'+(c&&c.icon===e?' on':(!c&&e==='💊'?' on':''))+'" onclick="rxP.pickEmoji(this,\''+e+'\')">'+e+'</div>';
    }).join('');
    return '<div class="rx-edit-head">'+
        '<div class="rx-edit-title">'+(isNew?'Add Category':esc(c.name))+'</div>'+
        '<div class="rx-edit-sub">'+(c?c.product_count+' products':'New category')+'</div>'+
      '</div>'+
      '<div class="rx-edit-body">'+
        '<div class="rx-field"><label class="rx-lbl">Name *</label>'+
          '<input class="rx-inp" id="cf-name" value="'+esc(c?c.name:'')+'" placeholder="e.g. Vitamins &amp; Supplements"></div>'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Slug (auto if blank)</label>'+
            '<input class="rx-inp" id="cf-slug" value="'+esc(c?c.slug:'')+'" placeholder="vitamins-supplements"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Sort Order</label>'+
            '<input class="rx-inp" type="number" id="cf-sort" value="'+(c?c.sort_order:0)+'"></div>'+
        '</div>'+
        '<div class="rx-field"><label class="rx-lbl">Icon Emoji</label>'+
          '<div class="rx-emojis" id="ef-row">'+emojis+'</div>'+
          '<input type="hidden" id="pf-emoji" value="'+esc(c?c.icon:'💊')+'"></div>'+
      '</div>'+
      '<div class="rx-edit-foot">'+
        '<button class="aax-btn-binance-secondary" onclick="rxP.closeCatModal()">Close</button>'+
        ((!isNew&&c.product_count===0)?
          '<button class="aax-btn-binance-secondary rx-btn-danger" onclick="rxP.delCat('+c.id+')">Delete</button>':
          (!isNew?'<span style="font-size:11px;color:var(--color-text-tertiary,#707a8a)">Move products before deleting</span>':''))+
        '<button class="aax-btn-binance-primary" onclick="rxP.saveCat('+(isNew?'null':c.id)+')">'+
          (isNew?'Create':'Save Changes')+'</button>'+
      '</div>';
  }

  /* ── Discounts — full-width list + modal for add/edit ────────────────── */
  function discTabHTML(){
    var rows=S.discounts.length?S.discounts.map(function(d){
      var valLabel=d.type==='percentage'?d.value+'% off':fmt(d.value)+' off';
      return '<div class="rx-disc-item" onclick="rxP.selDisc('+d.id+')">'+
        '<span class="rx-disc-code">'+esc(d.code)+'</span>'+
        '<span class="rx-disc-val">'+esc(valLabel)+'</span>'+
        '<span class="rx-disc-meta">'+(d.min_order_pence?'min '+fmt(d.min_order_pence)+' · ':'')+
          d.uses+(d.max_uses!=null?'/'+d.max_uses:'')+' uses'+
          (d.expires_at?' · exp '+d.expires_at.slice(0,10):'')+'</span>'+
        '<span class="rx-badge '+(d.active?'rx-bon':'rx-boff')+'">'+(d.active?'Active':'Off')+'</span>'+
      '</div>';
    }).join(''):'<div class="rx-empty">No discount codes yet.</div>';
    return '<div class="rx-full-panel">'+
      '<div class="rx-tab-toolbar">'+
        '<span class="rx-tab-toolbar-count">'+S.discounts.length+' code'+(S.discounts.length!==1?'s':'')+'</span>'+
        '<button class="aax-btn-binance-primary" style="padding:6px 14px;font-size:12px" onclick="rxP.startAddDisc()">+ Discount Code</button>'+
      '</div>'+
      rows+
    '</div>';
  }

  function discFormHTML(d){
    var isNew=!d;
    return '<div class="rx-edit-head">'+
        '<div class="rx-edit-title">'+(isNew?'Add Discount Code':esc(d.code))+'</div>'+
        '<div class="rx-edit-sub">'+(d?'Used '+d.uses+(d.max_uses!=null?' of '+d.max_uses:'')+ ' times':'Configure the discount')+'</div>'+
      '</div>'+
      '<div class="rx-edit-body">'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Code *</label>'+
            '<input class="rx-inp" id="df-code" value="'+esc(d?d.code:'')+'" placeholder="SAVE20" style="text-transform:uppercase;font-family:monospace;letter-spacing:.05em"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Status</label>'+
            '<select class="rx-inp" id="df-active">'+
              '<option value="1"'+((!d||d.active)?' selected':'')+'>Active</option>'+
              '<option value="0"'+(d&&!d.active?' selected':'')+'>Inactive</option>'+
            '</select></div>'+
        '</div>'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Type</label>'+
            '<select class="rx-inp" id="df-type" onchange="rxP.discTypeChg()">'+
              '<option value="percentage"'+((!d||d.type==='percentage')?' selected':'')+'>Percentage (%)</option>'+
              '<option value="fixed"'+(d&&d.type==='fixed'?' selected':'')+'>Fixed ('+sym()+')</option>'+
            '</select></div>'+
          '<div class="rx-field"><label class="rx-lbl" id="df-val-lbl">'+(d&&d.type==='fixed'?'Amount ('+sym()+')':'Value (%)')+'</label>'+
            '<input class="rx-inp" type="number" id="df-val" value="'+(d?(d.type==='fixed'?(d.value/100).toFixed(2):d.value):10)+'"></div>'+
        '</div>'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Min Order ('+sym()+')</label>'+
            '<input class="rx-inp" type="number" step="0.01" id="df-min" value="'+(d?(d.min_order_pence/100).toFixed(2):'0.00')+'"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Max Uses (blank = ∞)</label>'+
            '<input class="rx-inp" type="number" id="df-max" value="'+(d&&d.max_uses!=null?d.max_uses:'')+'" placeholder="Unlimited"></div>'+
        '</div>'+
        '<div class="rx-r2">'+
          '<div class="rx-field"><label class="rx-lbl">Expires</label>'+
            '<input class="rx-inp" type="date" id="df-exp" value="'+esc(d&&d.expires_at?d.expires_at.slice(0,10):'')+'"></div>'+
          '<div class="rx-field"><label class="rx-lbl">Note</label>'+
            '<input class="rx-inp" id="df-desc" value="'+esc(d?d.description:'')+'" placeholder="Optional note"></div>'+
        '</div>'+
      '</div>'+
      '<div class="rx-edit-foot">'+
        '<button class="aax-btn-binance-secondary" onclick="rxP.closeDiscModal()">Close</button>'+
        (!isNew?'<button class="aax-btn-binance-secondary rx-btn-danger" onclick="rxP.delDisc('+d.id+')">Delete</button>':'')+
        '<button class="aax-btn-binance-primary" onclick="rxP.saveDisc('+(isNew?'null':d.id)+')">'+
          (isNew?'Create Code':'Save Changes')+'</button>'+
      '</div>';
  }

  /* ── Settings tab ─────────────────────────────────────────────────────── */
  function settingsHTML(){
    var s=S.settings;
    var prods=S.products.filter(function(p){return p.active;}).slice(0,4);
    var prodCards=prods.length?prods.map(function(p){
      return '<div class="rx-preview-prod">'+
        '<div class="rx-preview-prod-em">'+esc(p.image_emoji)+'</div>'+
        '<div class="rx-preview-prod-name">'+esc(p.name.length>22?p.name.slice(0,20)+'…':p.name)+'</div>'+
        '<div class="rx-preview-prod-price">'+fmt(p.price_pence)+'</div>'+
      '</div>';
    }).join(''):['💊','🌿','🩺','📋'].map(function(e,i){
      var names=['Paracetamol','Vitamins D3','Blood Pressure','Rx Review'];
      return '<div class="rx-preview-prod"><div class="rx-preview-prod-em">'+e+'</div>'+
        '<div class="rx-preview-prod-name">'+names[i]+'</div>'+
        '<div class="rx-preview-prod-price">'+sym()+'4.99</div></div>';
    }).join('');

    var tagline=s.tagline||'Your health, delivered.';

    var preview='<div class="rx-preview">'+
      '<div class="rx-preview-label">🖥 Live Store Preview</div>'+
      '<div class="rx-preview-announce">🚚 Free delivery on orders over '+sym()+((s.freeDeliveryThresholdPence||2000)/100).toFixed(0)+' &nbsp;·&nbsp; ⚡ Same-day dispatch before '+((s.sameDispatchCutoffHour||14))+'pm</div>'+
      '<div class="rx-preview-nav">'+
        '<div class="rx-preview-logo">'+
          '<div class="rx-preview-logo-icon">Rx</div>'+
          '<div class="rx-preview-logo-text">Grand<span>RX</span></div>'+
        '</div>'+
        '<div class="rx-preview-nav-links">'+
          '<span class="rx-preview-nav-link">Login</span>'+
          '<span class="rx-preview-reg">Register</span>'+
        '</div>'+
      '</div>'+
      '<div class="rx-preview-cats">'+
        ['Over-the-Counter','Vitamins','Prescriptions','Personal Care','Devices'].map(function(c,i){
          return '<div class="rx-preview-cat'+(i===0?' first':'')+' ">'+c+'</div>';
        }).join('')+
      '</div>'+
      '<div class="rx-preview-hero">'+
        '<div class="rx-preview-pill">● GPhC Registered Pharmacy</div>'+
        '<div class="rx-preview-h1">'+esc(tagline.split(',')[0])+'<br><span>'+esc((tagline.split(',')[1]||'delivered.').trim())+'</span></div>'+
        '<div class="rx-preview-tagline">Trusted medicines &amp; prescription treatments.</div>'+
        '<div class="rx-preview-btns">'+
          '<div class="rx-preview-btn-main">Shop Now</div>'+
          '<div class="rx-preview-btn-sec">Learn More</div>'+
        '</div>'+
      '</div>'+
      '<div class="rx-preview-products">'+
        '<div class="rx-preview-prod-ttl">Featured Products</div>'+
        '<div class="rx-preview-grid">'+prodCards+'</div>'+
      '</div>'+
    '</div>';

    var form='<div>'+
      '<div class="aax-settings-card" style="margin-bottom:16px;">'+
        '<div class="aax-settings-card-header"><span>🏥 Store Identity</span></div>'+
        '<div class="aax-settings-grid-two" style="margin-top:12px;">'+
          '<div class="aax-settings-field">'+
            '<label>Store Name</label>'+
            '<input type="text" id="ss-name" value="'+esc(s.storeName||'GrandRX Pharmacy')+'" oninput="rxP.previewUpdate()"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Tagline</label>'+
            '<input type="text" id="ss-tagline" value="'+esc(tagline)+'" oninput="rxP.previewUpdate()"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Support Email</label>'+
            '<input type="email" id="ss-email" value="'+esc(s.storeEmail||'')+'"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Phone</label>'+
            '<input type="text" id="ss-phone" value="'+esc(s.storePhone||'')+'"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Address</label>'+
            '<input type="text" id="ss-addr" value="'+esc(s.storeAddress||'')+'"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Prescription Review Email</label>'+
            '<input type="email" id="ss-rxemail" value="'+esc(s.rxReviewEmail||'')+'"></div>'+
        '</div>'+
      '</div>'+
      '<div class="aax-settings-card" style="margin-bottom:16px;">'+
        '<div class="aax-settings-card-header"><span>🚚 Currency &amp; Delivery</span></div>'+
        '<div class="aax-settings-grid-three" style="margin-top:12px;">'+
          '<div class="aax-settings-field">'+
            '<label>Currency Code</label>'+
            '<input type="text" id="ss-code" value="'+esc(s.currencyCode||'GBP')+'"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Symbol</label>'+
            '<input type="text" id="ss-sym" value="'+esc(s.currencySymbol||'£')+'" oninput="rxP.previewUpdate()"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Dispatch Cutoff (hr)</label>'+
            '<input type="number" min="0" max="23" id="ss-cutoff" value="'+(s.sameDispatchCutoffHour!=null?s.sameDispatchCutoffHour:14)+'" oninput="rxP.previewUpdate()"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Delivery Fee (pence)</label>'+
            '<input type="number" id="ss-delivery" value="'+(s.deliveryFeePence||299)+'" placeholder="299 = £2.99"></div>'+
          '<div class="aax-settings-field">'+
            '<label>Free Delivery From (pence)</label>'+
            '<input type="number" id="ss-freedel" value="'+(s.freeDeliveryThresholdPence||2000)+'" placeholder="2000 = £20.00" oninput="rxP.previewUpdate()"></div>'+
        '</div>'+
      '</div>'+
      '<div class="aax-settings-actions">'+
        '<button class="aax-btn-binance-primary" onclick="rxP.saveSettings()">Save Settings</button>'+
      '</div>'+
    '</div>';

    return '<div class="rx-settings-wrap">'+form+preview+'</div>';
  }

  /* ── Stats ────────────────────────────────────────────────────────────── */
  function statsHTML(){
    var tot=S.products.length;
    var act=S.products.filter(function(p){return p.active;}).length;
    var rx=S.products.filter(function(p){return p.requires_rx;}).length;
    var lowStock=S.products.filter(function(p){return p.stock<=10;}).length;
    function st(v,l,warn){return '<div class="rx-stat"'+(warn?' style="border-color:rgba(246,70,93,.3)"':'')+'>'+
      '<div class="rx-stat-v" '+(warn?'style="color:#f6465d"':'')+'>'+v+'</div>'+
      '<div class="rx-stat-l">'+l+'</div></div>';}
    return '<div class="rx-stats">'+st(tot,'Products')+st(act,'Active')+st(rx,'Rx Only')+st(lowStock,'Low / Out Stock',lowStock>0)+'</div>';
  }

  /* ── Master render ────────────────────────────────────────────────────── */
  function rxHostShow(show){
    /* Never move the element — just toggle a CSS class controlled by !important */
    var h=document.querySelector('.aax-settings-page-redesign');
    if(!h)return;
    if(show){h.classList.add('rx-settings-show');}
    else{h.classList.remove('rx-settings-show');}
  }

  function render(){
    var el=document.getElementById(PID);if(!el)return;
    var bodyEl=document.getElementById(PID+'-body');

    if(S.loading){
      if(bodyEl)bodyEl.innerHTML='<div class="rx-loader"><div class="rx-spin"></div>Loading pharmacy settings…</div>';
      rxHostShow(false);
      return;
    }
    if(S.error){
      if(bodyEl)bodyEl.innerHTML='<div class="rx-empty">⚠️ '+esc(S.error)+'<br><button class="aax-btn-binance-secondary" style="margin-top:10px" onclick="rxP.reload()">Retry</button></div>';
      rxHostShow(false);
      return;
    }

    var tabDefs=[
      {id:'products',  label:'📦 Products'},
      {id:'categories',label:'🗂 Categories'},
      {id:'discounts', label:'🏷 Discounts'},
      {id:'settings',  label:'⚙️ Platform Settings'},
    ];

    var tabBar='<div class="rx-tab-bar">'+
      tabDefs.map(function(t){
        return '<button class="aax-tab-btn'+(S.tab===t.id?' aax-active':'')+'" onclick="rxP.tab(\''+t.id+'\')">'+t.label+'</button>';
      }).join('')+
    '</div>';

    /* Platform Settings tab: reveal React host in its original DOM position */
    if(S.tab==='settings'){
      if(bodyEl)bodyEl.innerHTML=tabBar;
      rxHostShow(true);
      /* Poll until the React colour-scheme section appears, and patch settings DOM */
      startCsPolling();
      startSettingsPatch();
      return;
    }

    rxHostShow(false);

    var addBtn='';
    if(S.tab==='products')  addBtn='<button class="aax-btn-binance-primary" onclick="rxP.startAdd()">+ Product</button>';
    if(S.tab==='categories')addBtn='<button class="aax-btn-binance-primary" onclick="rxP.startAddCat()">+ Category</button>';
    if(S.tab==='discounts') addBtn='<button class="aax-btn-binance-primary" onclick="rxP.startAddDisc()">+ Discount Code</button>';

    var header='<div class="aax-settings-page-header">'+
      '<div>'+
        '<h2>GrandRX Pharmacy</h2>'+
        '<p>Products, categories, discounts &amp; store settings</p>'+
      '</div>'+
      (addBtn?'<div style="display:flex;gap:8px;align-items:center">'+addBtn+'</div>':'')+
    '</div>';

    /* Products: always full width — edit opens as modal */
    var body='';
    if(S.tab==='products'){
      var isGrid=S.viewMode==='grid';
      body=statsHTML()+
        '<div class="rx-panes rx-solo">'+
          '<div class="rx-list-col">'+(isGrid?prodGridHTML():prodListHTML())+'</div>'+
        '</div>';
    } else if(S.tab==='categories'){
      body=catTabHTML();
    } else if(S.tab==='discounts'){
      body=discTabHTML();
    }

    if(bodyEl)bodyEl.innerHTML=tabBar+body;

    /* Auto-focus inline edit input after render */
    if(S.inlineEdit){
      var inp=document.getElementById('ile-'+S.inlineEdit.field+'-'+S.inlineEdit.id);
      if(inp){inp.focus();inp.select();}
    }
  }

  /* ── Public actions ───────────────────────────────────────────────────── */
  window.rxP={
    tab:function(t){S.tab=t;S.selProd=null;S.selCat=null;S.selDisc=null;S.addProd=false;S.addCat=false;S.addDisc=false;S.selected=[];S.inlineEdit=null;removeAllModals();render();},
    reload:function(){loadAll();},

    /* Products — edit & add both use modals */
    selProd:function(id){
      var p=S.products.find(function(x){return x.id===id;});
      if(!p)return;
      S.inlineEdit=null;
      mountEditModal(p);
    },
    closeEditProd:function(){removeModal('rx-prod-modal');},
    startAdd:function(){S.addProd=true;mountAddModal();},
    cancelAdd:function(){S.addProd=false;removeModal('rx-prod-modal');},
    setQ:function(v){S.filterQ=v;render();},
    setCat:function(v){S.filterCat=v;render();},
    setSt:function(v){S.filterSt=v;render();},

    /* View & sort */
    setView:function(v){S.viewMode=v;render();},
    setSort:function(field){
      if(S.sortBy===field){S.sortDir=S.sortDir==='asc'?'desc':'asc';}
      else{S.sortBy=field;S.sortDir='asc';}
      render();
    },

    /* Bulk selection */
    toggleSel:function(id,checked){
      if(checked){if(S.selected.indexOf(id)<0)S.selected.push(id);}
      else{S.selected=S.selected.filter(function(x){return x!==id;});}
      render();
    },
    toggleSelAll:function(checked){
      if(checked){S.selected=filteredProds().map(function(p){return p.id;});}
      else{S.selected=[];}
      render();
    },
    clearSel:function(){S.selected=[];render();},
    bulkActivate:function(){
      if(!S.selected.length)return;
      var ids=S.selected.slice();
      Promise.all(ids.map(function(id){return PATCH(API+'/products/'+id,{active:true});}))
        .then(function(){toast(ids.length+' product'+(ids.length!==1?'s':'')+' activated');S.selected=[];return reloadP();})
        .catch(function(e){toast(e.message,'err');});
    },
    bulkDeactivate:function(){
      if(!S.selected.length)return;
      var ids=S.selected.slice();
      if(!confirm('Deactivate '+ids.length+' product'+(ids.length!==1?'s':'')+' ?'))return;
      Promise.all(ids.map(function(id){return DEL(API+'/products/'+id);}))
        .then(function(){toast(ids.length+' product'+(ids.length!==1?'s':'')+' deactivated');S.selected=[];return reloadP();})
        .catch(function(e){toast(e.message,'err');});
    },

    /* Inline edit */
    startInline:function(id,field){S.inlineEdit={id:id,field:field};render();},
    cancelInline:function(){S.inlineEdit=null;render();},
    saveInline:function(id,field,rawVal){
      if(!S.inlineEdit)return;
      S.inlineEdit=null;
      var pl={};
      if(field==='price'){pl.price_pence=toP(rawVal);}
      else if(field==='stock'){pl.stock=Math.max(0,parseInt(rawVal)||0);}
      PATCH(API+'/products/'+id,pl)
        .then(function(){return reloadP();})
        .catch(function(e){toast(e.message,'err');render();});
    },

    /* Emoji */
    pickEmoji:function(el,e){
      var row=document.getElementById('ef-row');
      if(row)row.querySelectorAll('.rx-em').forEach(function(x){x.classList.remove('on');});
      el.classList.add('on');
      var inp=document.getElementById('pf-emoji');if(inp)inp.value=e;
    },

    /* Save product */
    saveProd:function(id){
      var g=function(i){return(document.getElementById(i)||{}).value||'';};
      var name=g('pf-name').trim();var cat=g('pf-cat');
      if(!name)return toast('Product name is required','err');
      if(!cat)return toast('Select a category','err');
      var pl={name:name,category_id:parseInt(cat),description:g('pf-desc'),
        price_pence:toP(g('pf-price')),stock:parseInt(g('pf-stock'))||0,
        requires_rx:g('pf-rx')==='1',image_emoji:g('pf-emoji')||'💊',active:g('pf-active')==='1'};
      (id?PATCH(API+'/products/'+id,pl):POST(API+'/products',pl))
        .then(function(d){toast(id?'Product saved':'Product created');S.addProd=false;removeModal('rx-prod-modal');return reloadP();})
        .catch(function(e){toast(e.message,'err');});
    },

    delProd:function(id){
      var p=S.products.find(function(x){return x.id===id;});
      if(!confirm('Deactivate "'+((p&&p.name)||'this product')+'"?'))return;
      DEL(API+'/products/'+id)
        .then(function(){toast('Product deactivated');removeModal('rx-prod-modal');return reloadP();})
        .catch(function(e){toast(e.message,'err');});
    },

    /* Categories — all via modal */
    selCat:function(id){
      var c=S.categories.find(function(x){return x.id===id;});
      if(!c)return;
      mountCatModal(c);
    },
    startAddCat:function(){mountCatModal(null);},
    closeCatModal:function(){removeModal('rx-cat-modal');},

    saveCat:function(id){
      var g=function(i){return(document.getElementById(i)||{}).value||'';};
      var name=g('cf-name').trim();
      if(!name)return toast('Category name is required','err');
      var pl={name:name,slug:g('cf-slug'),icon:g('pf-emoji')||'💊',sort_order:parseInt(g('cf-sort'))||0};
      (id?PATCH(API+'/categories/'+id,pl):POST(API+'/categories',pl))
        .then(function(){toast(id?'Category saved':'Category created');removeModal('rx-cat-modal');return Promise.all([reloadC(),reloadP()]);})
        .catch(function(e){toast(e.message,'err');});
    },

    delCat:function(id){
      var c=S.categories.find(function(x){return x.id===id;});
      if(!confirm('Delete "'+((c&&c.name)||'this category')+'"?'))return;
      DEL(API+'/categories/'+id)
        .then(function(){toast('Deleted');removeModal('rx-cat-modal');return reloadC();})
        .catch(function(e){toast(e.message,'err');});
    },

    /* Discounts — all via modal */
    selDisc:function(id){
      var d=S.discounts.find(function(x){return x.id===id;});
      if(!d)return;
      mountDiscModal(d);
    },
    startAddDisc:function(){mountDiscModal(null);},
    closeDiscModal:function(){removeModal('rx-disc-modal');},
    discTypeChg:function(){
      var sel=document.getElementById('df-type');var lbl=document.getElementById('df-val-lbl');
      if(sel&&lbl)lbl.textContent=sel.value==='percentage'?'Value (%)':'Amount ('+sym()+')';
    },

    saveDisc:function(id){
      var g=function(i){return(document.getElementById(i)||{}).value||'';};
      var code=g('df-code').trim().toUpperCase();
      if(!code)return toast('Code is required','err');
      var type=g('df-type');var rawVal=g('df-val');
      var value=type==='percentage'?parseInt(rawVal):toP(rawVal);
      var maxU=g('df-max');
      var pl={code:code,type:type,value:value,min_order_pence:toP(g('df-min')),
        max_uses:maxU?parseInt(maxU):null,expires_at:g('df-exp')||null,
        description:g('df-desc'),active:g('df-active')==='1'};
      (id?PATCH(API+'/discounts/'+id,pl):POST(API+'/discounts',pl))
        .then(function(){toast(id?'Discount saved':'Discount created');removeModal('rx-disc-modal');return reloadD();})
        .catch(function(e){toast(e.message,'err');});
    },

    delDisc:function(id){
      var d=S.discounts.find(function(x){return x.id===id;});
      if(!confirm('Delete code "'+((d&&d.code)||'this discount')+'"?'))return;
      DEL(API+'/discounts/'+id)
        .then(function(){toast('Deleted');removeModal('rx-disc-modal');return reloadD();})
        .catch(function(e){toast(e.message,'err');});
    },

    /* Settings */
    previewUpdate:function(){
      var pv=document.querySelector('.rx-preview-h1');
      var ann=document.querySelector('.rx-preview-announce');
      if(pv){
        var tag=(document.getElementById('ss-tagline')||{}).value||'Your health, delivered.';
        var parts=tag.split(',');
        pv.innerHTML=esc(parts[0])+'<br><span style="color:#3B82F6">'+esc((parts[1]||'delivered.').trim())+'</span>';
      }
      if(ann){
        var sym2=(document.getElementById('ss-sym')||{}).value||'£';
        var thresh=(document.getElementById('ss-freedel')||{}).value||2000;
        var cutoff=(document.getElementById('ss-cutoff')||{}).value||14;
        ann.textContent='🚚 Free delivery on orders over '+sym2+(thresh/100).toFixed(0)+' · ⚡ Same-day dispatch before '+cutoff+'pm';
      }
    },

    saveSettings:function(){
      var g=function(i){return(document.getElementById(i)||{}).value||'';};
      var pl={storeName:g('ss-name'),tagline:g('ss-tagline'),storeEmail:g('ss-email'),
        storePhone:g('ss-phone'),storeAddress:g('ss-addr'),rxReviewEmail:g('ss-rxemail'),
        currencyCode:g('ss-code').toUpperCase()||'GBP',currencySymbol:g('ss-sym')||'£',
        sameDispatchCutoffHour:parseInt(g('ss-cutoff'))||14,
        deliveryFeePence:parseInt(g('ss-delivery'))||299,
        freeDeliveryThresholdPence:parseInt(g('ss-freedel'))||2000};
      PUT(API+'/settings',pl)
        .then(function(d){S.settings=d.settings;toast('Settings saved');render();})
        .catch(function(e){toast(e.message,'err');});
    },

    /* ── Promo Codes (injected into Platform Settings) ─────────────────── */
    randomPromoCode:function(){
      var chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
      var code='';for(var i=0;i<8;i++)code+=chars[Math.floor(Math.random()*chars.length)];
      var el=document.getElementById('rx-ps-code');if(el)el.value=code;
    },

    loadPromoCodes:function(){
      var list=document.getElementById('rx-ps-list');if(!list)return;
      list.innerHTML='<div style="color:#707a8a;font-size:12px;">Loading…</div>';
      GET(API+'/discounts').then(function(d){
        var codes=d.discounts||[];
        if(!codes.length){list.innerHTML='<div style="color:#707a8a;font-size:12px;padding:8px 0;">No promo codes yet.</div>';return;}
        list.innerHTML='<table style="width:100%;border-collapse:collapse;font-size:12px;">'+
          '<thead><tr style="color:#707a8a;text-align:left;">'+
          '<th style="padding:4px 8px;">Code</th><th style="padding:4px 8px;">Discount</th>'+
          '<th style="padding:4px 8px;">Min Order</th><th style="padding:4px 8px;">Uses</th>'+
          '<th style="padding:4px 8px;">Expires</th><th style="padding:4px 8px;"></th>'+
          '</tr></thead><tbody>'+
          codes.map(function(c){
            return '<tr style="border-top:1px solid rgba(255,255,255,0.06);">'+
              '<td style="padding:5px 8px;font-weight:700;letter-spacing:.05em;color:#eaecef;">'+esc(c.code)+'</td>'+
              '<td style="padding:5px 8px;color:#0ecb81;">'+c.discount_percent+'%</td>'+
              '<td style="padding:5px 8px;color:#848e9c;">'+(c.min_order_pence?(sym()+(c.min_order_pence/100).toFixed(2)):'—')+'</td>'+
              '<td style="padding:5px 8px;color:#848e9c;">'+(c.use_count||0)+(c.max_uses?' / '+c.max_uses:'')+'</td>'+
              '<td style="padding:5px 8px;color:#848e9c;">'+(c.expires_at?c.expires_at.slice(0,10):'No expiry')+'</td>'+
              '<td style="padding:5px 8px;"><button onclick="rxP.deletePromo('+c.id+')" style="background:none;border:none;color:#f6465d;cursor:pointer;font-size:13px;" title="Delete">✕</button></td>'+
            '</tr>';
          }).join('')+
          '</tbody></table>';
      }).catch(function(){list.innerHTML='<div style="color:#f6465d;font-size:12px;">Failed to load codes.</div>';});
    },

    createPromoFromSettings:function(){
      var code=(document.getElementById('rx-ps-code')||{}).value||'';
      var pct=parseFloat((document.getElementById('rx-ps-pct')||{}).value||'0');
      var min=parseFloat((document.getElementById('rx-ps-min')||{}).value||'0');
      if(!code){toast('Enter a promo code','err');return;}
      if(!pct||pct<1||pct>100){toast('Enter a discount between 1–100%','err');return;}
      var pl={code:code.toUpperCase(),discountPercent:pct,minOrderPence:Math.round(min*100)};
      POST(API+'/discounts',pl)
        .then(function(){
          toast('Promo code created ✓');
          var el=document.getElementById('rx-ps-code');if(el)el.value='';
          var ep=document.getElementById('rx-ps-pct');if(ep)ep.value='';
          var em=document.getElementById('rx-ps-min');if(em)em.value='';
          rxP.loadPromoCodes();
        }).catch(function(e){toast(e.message||'Failed','err');});
    },

    deletePromo:function(id){
      if(!confirm('Delete this promo code?'))return;
      DEL(API+'/discounts/'+id)
        .then(function(){toast('Deleted');rxP.loadPromoCodes();})
        .catch(function(e){toast(e.message||'Failed','err');});
    },
  };

  /* ── Injection ────────────────────────────────────────────────────────── */
  function isSettingsPage(){return !!document.querySelector('.aax-settings-page-redesign');}

  function removePanel(){
    /* Restore React host visibility, then remove our wrapper */
    rxHostShow(false);
    var p=document.getElementById(PID);
    if(p)p.remove();
  }

  function inject(){
    if(!isSettingsPage())return;
    if(document.getElementById(PID))return;
    if(busy)return;
    var host=document.querySelector('.aax-settings-page-redesign');
    if(!host){tries++;if(tries<40)setTimeout(inject,150);return;}
    tries=0;busy=true;
    injectStyle();
    /* Insert our wrapper BEFORE the React host — never move the host itself */
    var wrap=document.createElement('div');
    wrap.id=PID;
    wrap.className='aax-admin-section';
    var bodyWrap=document.createElement('div');
    bodyWrap.id=PID+'-body';
    wrap.appendChild(bodyWrap);
    host.parentNode.insertBefore(wrap,host);
    /* Host stays in place; the permanent CSS rule hides it by default */
    loadAll();
    setTimeout(function(){busy=false;},300);
  }

  /* ── React settings DOM patching ─────────────────────────────────────── */

  /* Walk text nodes under root and do a find→replace */
  function walkAndReplaceText(root,find,replace){
    var walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,null);
    var node;
    while((node=walker.nextNode())){
      if(node.nodeValue.indexOf(find)!==-1)
        node.nodeValue=node.nodeValue.split(find).join(replace);
    }
  }

  /* Hide On-tile elements whose label text matches any entry in the labels array.
     On tiles are small read-only display items (label + value stacked).
     We find the leaf element with the label text and hide its grandparent (the tile). */
  function hideOnTilesByLabel(host,labels){
    var all=host.querySelectorAll('span,div,p');
    for(var i=0;i<all.length;i++){
      var el=all[i];
      if(el.dataset.rxHidden)continue;
      var txt=el.children.length===0?el.textContent.trim():'';
      if(txt&&labels.indexOf(txt)!==-1){
        /* walk up 2–3 levels to the tile wrapper */
        var tile=el.parentElement;
        if(tile&&tile.parentElement&&!tile.parentElement.dataset.rxHidden){
          var gp=tile.parentElement;
          /* if grandparent looks like a grid of tiles, hide the parent (the tile), not the grid */
          var gpStyle=gp.getAttribute&&gp.getAttribute('style')||'';
          var isGrid=gpStyle.indexOf('grid')!==-1||gpStyle.indexOf('auto-fit')!==-1;
          var toHide=isGrid?tile:gp;
          toHide.style.setProperty('display','none','important');
          toHide.dataset.rxHidden='1';
          el.dataset.rxHidden='1';
        }
      }
    }
  }

  /* Build and inject the Promo Codes card as a brand-new DOM node (not inside React's
     managed tree) inserted before the now-CSS-hidden Lead Fees card. */
  function injectPromosCard(host){
    /* Already injected and still connected → nothing to do */
    var existing=document.getElementById('rx-promo-card');
    if(existing&&existing.isConnected)return;
    if(existing)existing.remove();

    /* Find the anchor: the first card that contains #deposit-fee */
    var anchor=host.querySelector('#deposit-fee');
    if(!anchor)return;
    var anchorCard=anchor;
    for(var i=0;i<10&&anchorCard.parentElement&&anchorCard.parentElement!==host;i++){
      anchorCard=anchorCard.parentElement;
      if(typeof anchorCard.className==='string'&&anchorCard.className.indexOf('card')!==-1)break;
    }

    var card=document.createElement('div');
    card.id='rx-promo-card';
    /* Match the card's class so it picks up the same styling */
    card.className=typeof anchorCard.className==='string'?anchorCard.className:'aax-settings-card';
    card.innerHTML=
      '<div class="aax-settings-card-header"><span>🎟 Promo Codes</span></div>'+
      '<p style="font-size:12px;color:var(--color-text-tertiary,#707a8a);margin:6px 0 14px;">'+
        'Create discount codes for customers. Each code applies a percentage discount at checkout.</p>'+
      '<div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:16px;">'+
        '<div style="flex:1;min-width:130px;">'+
          '<label style="font-size:11px;font-weight:600;color:#707a8a;text-transform:uppercase;letter-spacing:.4px;display:block;margin-bottom:4px;">Promo Code</label>'+
          '<input id="rx-ps-code" type="text" placeholder="e.g. SUMMER20" '+
            'style="width:100%;background:var(--color-surface-0,#1e2329);border:1px solid #444a55;border-radius:6px;'+
            'color:#eaecef;font-size:13px;padding:7px 10px;outline:none;font-family:monospace;text-transform:uppercase;" '+
            'oninput="this.value=this.value.toUpperCase()">'+
        '</div>'+
        '<div style="width:110px;">'+
          '<label style="font-size:11px;font-weight:600;color:#707a8a;text-transform:uppercase;letter-spacing:.4px;display:block;margin-bottom:4px;">Discount %</label>'+
          '<input id="rx-ps-pct" type="number" min="1" max="100" step="1" placeholder="20" '+
            'style="width:100%;background:var(--color-surface-0,#1e2329);border:1px solid #444a55;border-radius:6px;'+
            'color:#eaecef;font-size:13px;padding:7px 10px;outline:none;">'+
        '</div>'+
        '<div style="width:130px;">'+
          '<label style="font-size:11px;font-weight:600;color:#707a8a;text-transform:uppercase;letter-spacing:.4px;display:block;margin-bottom:4px;">Min Order ('+sym()+')</label>'+
          '<input id="rx-ps-min" type="number" step="0.01" min="0" placeholder="0.00" '+
            'style="width:100%;background:var(--color-surface-0,#1e2329);border:1px solid #444a55;border-radius:6px;'+
            'color:#eaecef;font-size:13px;padding:7px 10px;outline:none;">'+
        '</div>'+
        '<button class="aax-btn-binance-primary" onclick="rxP.createPromoFromSettings()" '+
          'style="white-space:nowrap;margin-bottom:1px;">+ Create Code</button>'+
        '<button class="aax-btn-binance-secondary" onclick="rxP.randomPromoCode()" '+
          'style="white-space:nowrap;margin-bottom:1px;">🎲 Random</button>'+
      '</div>'+
      '<div id="rx-ps-list"></div>';

    anchorCard.parentNode.insertBefore(card,anchorCard);
    rxP.loadPromoCodes();
  }

  var rxSettingsPatchTimer=null;

  function patchReactSettings(){
    var host=document.querySelector('.aax-settings-page-redesign');
    if(!host)return;

    /* 1. Text replacements — safe to run on every call */
    walkAndReplaceText(host,'Available Deposit Assets','Available Payment Assets');
    walkAndReplaceText(host,'Revert to Default Design','Restore GrandRX Pharmacy Defaults');

    /* 2. Hide Platform Name / Abbreviation / Year On-tiles (Chain-IQ branding) */
    hideOnTilesByLabel(host,['Platform Name','Abbreviation','Year']);

    /* 3. Inject Promo Codes card as a fresh DOM node before the hidden Lead Fees card */
    injectPromosCard(host);
  }

  function startSettingsPatch(){
    var attempts=0;
    clearInterval(rxSettingsPatchTimer);
    rxSettingsPatchTimer=setInterval(function(){
      patchReactSettings();
      if(++attempts>=30)clearInterval(rxSettingsPatchTimer);
    },200);
  }

  /* ── Colour-scheme: no toggle, always open — CSS handles the layout ────── */
  var csEnhanceTimer=null;
  function enhanceColorScheme(){
    /* Remove any stale toggle buttons injected in previous sessions */
    document.querySelectorAll('.rx-cs-toggle').forEach(function(b){b.remove();});
  }

  function startCsPolling(){
    var attempts=0;
    clearInterval(csEnhanceTimer);
    csEnhanceTimer=setInterval(function(){
      enhanceColorScheme();
      if(++attempts>=20)clearInterval(csEnhanceTimer);
    },200);
  }

  var moBusy=false;
  var mo=new MutationObserver(function(){
    if(moBusy)return;moBusy=true;
    requestAnimationFrame(function(){
      moBusy=false;
      if(isSettingsPage()){if(!document.getElementById(PID)&&!busy){tries=0;inject();}}
      else{if(document.getElementById(PID))removePanel();}
      /* Enhance colour scheme and patch settings DOM whenever visible */
      enhanceColorScheme();
      patchReactSettings();
    });
  });
  mo.observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['class']});

  setTimeout(inject,600);
  setTimeout(inject,1400);
  setTimeout(inject,2600);
})();
