
var themeMode='light';
function normalizeTheme(m){ return m==='system' ? 'auto' : ((m==='dark'||m==='light'||m==='auto') ? m : 'light'); }
function applyTheme(m){
  themeMode = normalizeTheme(m);
  var dark = themeMode==='dark' || (themeMode==='auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.setAttribute('data-theme', dark?'dark':'light');
  document.documentElement.setAttribute('data-theme-mode', themeMode);
  document.querySelectorAll('[data-theme-toggle]').forEach(function(b){ b.title = 'Theme: ' + (themeMode==='auto' ? 'Auto (follows system)' : (themeMode==='dark' ? 'Dark' : 'Light')); });
  try{localStorage.setItem('mizan8-theme', themeMode);}catch(e){}
}
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change',function(){ if(themeMode==='auto') applyTheme('auto'); });
(function(){ var m='light'; try{ m = localStorage.getItem('mizan8-theme') || 'light'; }catch(e){} applyTheme(m); })();


/* flash messages */
var FLASH_DATA={
  success:{t:"Saved successfully",m:"Your changes are live. This flash fades on its own.",icon:'<path d="M5 12.5l4.5 4.5L19 7.5"/>'},
  error:{t:"Something went wrong",m:"The invoice could not be posted. Check the VAT number and try again.",icon:'<path d="M6 6l12 12M18 6L6 18"/>'},
  warning:{t:"VAT check needed",m:"EXP-1042 is missing a supplier VAT number. Review it before posting.",icon:'<path d="M12 5v9M12 18.5h.01"/>'},
  info:{t:"For your information",m:"Q3 VAT return closes on the last day of this month.",icon:'<path d="M12 11v6M12 6.5h.01"/>'}
};
function showFlash(type,title,msg){
  var d=FLASH_DATA[type]||FLASH_DATA.info;
  var el=document.createElement('div');
  el.className='flash '+type;
  el.innerHTML='<span class="fi"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">'+d.icon+'</svg></span><span style="flex:1"><b>'+(title||d.t)+'</b><p>'+(msg||d.m)+'</p></span><button class="fx" aria-label="Dismiss">✕</button>';
  document.getElementById('flashStack').appendChild(el);
  var kill=function(){ el.classList.add('hide'); setTimeout(function(){ el.remove(); },320); };
  el.querySelector('.fx').addEventListener('click',kill);
  setTimeout(kill,4600);
}
document.querySelectorAll('[data-flash]').forEach(function(b){ b.addEventListener('click',function(){ showFlash(b.getAttribute('data-flash')); }); });

/* scroll reveal animations */
(function(){
  var SEL='.kpi,.card,.vatbox,.price,.feat,.step,.dc-kpi,.phead,.flash-inline,.cta,.mini,.co';
  var els=[].slice.call(document.querySelectorAll(SEL));
  els.forEach(function(el,i){ el.classList.add('rv'); el.style.transitionDelay=((i%4)*70)+'ms'; });
  var nis=[].slice.call(document.querySelectorAll('.ni'));
  nis.forEach(function(el,i){ el.classList.add('rv-l'); el.style.transitionDelay=(i*45)+'ms'; });
  function show(el){ el.classList.add('rv-in'); setTimeout(function(){ el.style.transitionDelay='0ms'; },900); }
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){ es.forEach(function(en){ if(en.isIntersecting){ show(en.target); io.unobserve(en.target); } }); },{threshold:.1});
    els.concat(nis).forEach(function(el){ io.observe(el); });
  } else { els.concat(nis).forEach(show); }
})();

/* KPI count-up animation */
(function(){
  var vals=[].slice.call(document.querySelectorAll('.kpi .val'));
  function anim(el){
    if(el.querySelector('small')) return;
    var txt=el.textContent, m=txt.match(/([\d,]+(?:\.\d+)?)/);
    if(!m) return;
    var target=parseFloat(m[1].replace(/,/g,'')), dec=(m[1].split('.')[1]||'').length;
    var pre=txt.slice(0,m.index), post=txt.slice(m.index+m[1].length), t0=null;
    function f(ts){ if(!t0)t0=ts; var pr=Math.min(1,(ts-t0)/1000), v=target*(1-Math.pow(1-pr,3));
      el.textContent=pre+v.toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec})+post;
      if(pr<1) requestAnimationFrame(f); }
    requestAnimationFrame(f);
  }
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){ es.forEach(function(en){ if(en.isIntersecting){ anim(en.target); io.unobserve(en.target); } }); },{threshold:.4});
    vals.forEach(function(v){ io.observe(v); });
  } else vals.forEach(anim);
})();

/* language switcher: English and Arabic with RTL */
var I18N_AR={
nav_features:"المميزات",nav_vat:"الضريبة",nav_pricing:"الأسعار",nav_accountants:"للمحاسبين",
signin:"تسجيل الدخول",trial:"ابدأ التجربة المجانية",go_dash:"الذهاب إلى لوحة التحكم",admin_panel:"لوحة الإدارة",
hero_chip:"● مصمم للشركات السعودية",
hero_h1:"دفاتر نظيفة. <span class=\"hl-o\">إقرار ضريبي</span> <u>جاهز دائماً.</u>",
hero_p:"سجّل الدخل والمصروفات في ثوانٍ، بالعربية أو الإنجليزية. يبني ميزان دفتراً مزدوج القيد بشكل صحيح في الخلفية، ويبقي إقرارك الضريبي لدى هيئة الزكاة جاهزاً من معاملاتك الحقيقية، لا من جدول بيانات في اليوم الأخير.",
cta_trial:"ابدأ تجربة مجانية لمدة 14 يوماً",cta_dash:"عرض لوحة التحكم المباشرة",
check1:"لا حاجة لبطاقة",check2:"العربية باتجاه RTL والإنجليزية",check3:"إلغاء في أي وقت",
stat1:"تقارير مالية",stat2:"ضريبة محسوبة بدقة",stat3:"وقت الإدخال اليومي",
dc_cash:"النقد البنكي",dc_recv:"الذمم المدينة",dc_pay:"الذمم الدائنة",dc_open:"6 مفتوحة",dc_due:"4 مستحقة",
dc_vat:"صافي الضريبة المستحقة · إقرار الربع الثالث",dc_review:"مراجعة الإقرار",
strip1:"<i>◆</i>محاسبة مزدوجة القيد",strip2:"<i>◆</i>إعداد الإقرار الضريبي",strip3:"<i>◆</i>العربية والإنجليزية",strip4:"<i>◆</i>شركات متعددة",strip5:"<i>◆</i>تصدير في أي وقت",
why_kick:"لماذا ميزان",why_h2:"بسيط من الخارج، دفتر كامل من الداخل.",
why_sub:"يرى صاحب العمل شاشة بسيطة واحدة للدخل والمصروفات. ويحصل المحاسب على دفتر اليومية والدفتر العام وميزان المراجعة، ويكون متوازناً فعلياً.",
f1t:"إدخال يومي في دقيقتين",f1p:"زران كبيران، إضافة دخل وإضافة مصروف. النموذج الموجّه يسأل الأسئلة الصحيحة، فلا يتحول الإيداع إلى إيراد بالخطأ أبداً.",
f2t:"الإقرار الضريبي جاهز دائماً",f2p:"تُتتبَّع ضريبة المخرجات والمدخلات على كل معاملة. وفي نهاية الربع يكون الإقرار مجرد مراجعة، لا مهمة إنقاذ.",
f3t:"التسوية البنكية",f3p:"استورد كشف حسابك البنكي وطابقه مع الفواتير. تبقى التحويلات والقروض منفصلة، ولا يُحتسب أي شيء مرتين أبداً.",
f4t:"تقارير تتسوى فعلياً",f4p:"الأرباح والخسائر والميزانية العمومية والدفتر العام والأعمار وتسوية الضريبة. كل رقم يمكن تتبعه نزولاً إلى قيده الأصلي.",
f5t:"مصمم للمحاسبين",f5p:"تسجيل دخول واحد وشركات عملاء كثيرة، فقط المخصصة لك. قوائم مراجعة وموافقات وسجل تدقيق كامل.",
f6t:"الخصوصية بالتصميم",f6p:"بيانات كل شركة معزولة، والملفات المرفوعة تبقى خاصة، وكل تغيير مالي مسجل: من قام به ومتى.",
how_kick:"كيف يعمل",how_h2:"من الإيصال إلى الإقرار المقدم، في 4 خطوات.",
s1t:"سجّل",s1p:"سجّل دخلاً أو مصروفاً، أرفق صورة الفاتورة، واختر معالجة الضريبة. ثلاثون ثانية.",
s2t:"راجع",s2p:"يتحقق محاسبك من قائمة المراجعة. أي قيد مشكوك فيه يُعلَّم قبل ترحيله.",
s3t:"سوِّ",s3p:"طابق بنود البنك مع السجلات. لا شيء مكرر ولا شيء مفقود.",
s4t:"قدّم",s4p:"يُعدّ الإقرار الضريبي خانة بخانة، جاهزاً للتقديم على بوابة هيئة الزكاة.",
pr_kick:"الأسعار",pr_h2:"أسعار واضحة بالريال السعودي.",
pl1:"الأساسية",p1a:"شركة واحدة، مستخدمان",p1b:"الفواتير والسندات والمصروفات",p1c:"إعداد الإقرار الضريبي",p1d:"التقارير الأساسية",
pl2:"الاحترافية",p2a:"3 شركات، 5 مستخدمين",p2b:"كل ما في الباقة الأساسية",p2c:"التسوية البنكية",p2d:"استيراد CSV وقيود متكررة",p2e:"حصة مسح الفواتير",
pl3:"المحاسب",p3a:"شركات عملاء غير محدودة",p3b:"كل ما في الباقة الاحترافية",p3c:"قوائم مراجعة العملاء",p3d:"أدوار الفريق وسجل التدقيق",
btn_trial:"ابدأ التجربة",btn_talk:"تحدث معنا",
foot_about:"محاسبة وإعداد ضريبة للشركات السعودية الصغيرة ومحاسبيهم. يعدّ ميزان الإقرار، ويبقى التقديم على بوابة هيئة الزكاة.",
foot_product:"المنتج",foot_company:"الشركة",foot_legal:"قانوني",
ft_vatguide:"دليل الضريبة",ft_about:"من نحن",ft_contact:"اتصل بنا",ft_support:"الدعم",
ft_privacy:"سياسة الخصوصية",ft_terms:"شروط الخدمة",ft_refund:"سياسة الاسترداد",ft_cookie:"سياسة ملفات تعريف الارتباط",
co_name:"شركة النور التجارية المحدودة",co_sub:"الرياض · مسجلة في الضريبة",
side_overview:"نظرة عامة",side_money:"الأموال",side_acct:"المحاسبة",
ni_dash:"لوحة التحكم",ni_sales:"المبيعات",ni_pur:"المشتريات",ni_exp:"المصروفات",ni_bank:"البنوك",ni_contacts:"جهات الاتصال",
ni_acct:"المحاسبة",ni_vat:"الضريبة",ni_reports:"التقارير",ni_settings:"الإعدادات",ni_site:"عرض الموقع",
mini_plan:"الباقة الاحترافية",mini_scans:"عمليات مسح الفواتير هذا الشهر",mini_of:"64 من 100 عملية مسح",
search_ph:"بحث الفواتير وجهات الاتصال",add_income:"+ إضافة دخل",add_expense:"+ إضافة مصروف",
flash_t:"تم ترحيل الفاتورة INV-2087 بنجاح",flash_p:"سُجلت ضريبة بقيمة 3,000 ريال في إقرار الربع الثالث.",
ph_h2:"صباح الخير، أحمد",ph_p:"شركة النور التجارية المحدودة · يُعرض النقد والاستحقاق دائماً بشكل منفصل.",
pill:"هذا الربع ▾",
k1:"النقد المستلم",k2:"الإيرادات، بالاستحقاق",k3:"الذمم المدينة المفتوحة",k4:"صافي الضريبة التقديري",
vs_last:"مقارنة بالربع الماضي",inv_open:"6 فواتير ·",overdue:"9,200 متأخرة",k4s:"المخرجات 3,000 · المدخلات 1,800",
cf_t:"التدفق النقدي",cf_n:"الأموال الداخلة بالأزرق · الخارجة بالأخضر",
vat_t:"الإقرار الضريبي · الربع الثالث",vat_big:"1,200 ريال مستحقة",
vat_p:"أُعدّ من 42 معاملة مرحّلة. قدّم وادفع على بوابة هيئة الزكاة بحلول آخر يوم من الشهر.",vat_btn:"مراجعة الإقرار",
rq_t:"قائمة المراجعة",rq_all:"عرض الكل 3",
th_doc:"المستند",th_cp:"الطرف المقابل",th_amt:"المبلغ",th_st:"الحالة",
st_vat:"فحص الضريبة",st_draft:"مسودة",st_ready:"جاهز للترحيل",
ag_t:"أعمار الذمم المدينة",ag1:"حالية",ag2:"من 1 إلى 30 يوماً",ag3:"من 31 إلى 60 يوماً",ag4:"أكثر من 60 يوماً",
unrec1:"بنود بنكية غير مسوّاة:",unrec2:"· آخر استيراد قبل ساعتين",
bb_home:"الرئيسية",bb_add:"إضافة",bb_menu:"القائمة",foot_copy:"© 2026 ميزان. جميع الحقوق محفوظة.",
fw_t:"مرحباً بعودتك، أحمد",fw_m:"3 مستندات بانتظارك في قائمة المراجعة.",
ainc_t:"تم إنشاء مسودة دخل",ainc_m:"أضف التفاصيل ثم رحّلها إلى الدفتر.",
aexp_t:"تم إنشاء مسودة مصروف",aexp_m:"أرفق الإيصال واختر معالجة الضريبة."
};
var FLASH_EN=FLASH_DATA;
var FLASH_AR={
  success:{t:"تم الحفظ بنجاح",m:"أصبحت تغييراتك مباشرة الآن.",icon:FLASH_EN.success.icon},
  error:{t:"حدث خطأ ما",m:"تعذر ترحيل الفاتورة. تحقق من الرقم الضريبي وحاول مرة أخرى.",icon:FLASH_EN.error.icon},
  warning:{t:"يلزم فحص الضريبة",m:"ينقص EXP-1042 الرقم الضريبي للمورد. راجعه قبل الترحيل.",icon:FLASH_EN.warning.icon},
  info:{t:"للعلم",m:"يُغلق إقرار الربع الثالث في آخر يوم من هذا الشهر.",icon:FLASH_EN.info.icon}
};
var curLang='en';
function setLang(l){
  curLang=l;
  document.documentElement.setAttribute('lang', l==='ar'?'ar':'en');
  document.documentElement.setAttribute('dir', l==='ar'?'rtl':'ltr');
  try{localStorage.setItem('mizan-lang',l);}catch(e){}
  document.querySelectorAll('[data-i18n]').forEach(function(el){
    var k=el.getAttribute('data-i18n');
    if(el.dataset.en===undefined) el.dataset.en=el.innerHTML;
    el.innerHTML=(l==='ar'&&I18N_AR[k])?I18N_AR[k]:el.dataset.en;
  });
  document.querySelectorAll('[data-lang]').forEach(function(b){ b.classList.toggle('on', b.getAttribute('data-lang')===l); });
  FLASH_DATA=(l==='ar')?FLASH_AR:FLASH_EN;
}
document.querySelectorAll('[data-lang]').forEach(function(b){ b.addEventListener('click',function(){ setLang(b.getAttribute('data-lang')); }); });
document.querySelectorAll('[data-theme-toggle]').forEach(function(b){ b.addEventListener('click',function(){ var order=['light','dark','auto']; applyTheme(order[(order.indexOf(themeMode)+1)%3]); }); });
var _showFlash=showFlash;
showFlash=function(type,title,msg){
  if(curLang==='ar'&&title==='Welcome back, Ahmed'){ title=I18N_AR.fw_t; msg=I18N_AR.fw_m; }
  return _showFlash(type,title,msg);
};
var savedLang='en'; try{ savedLang=localStorage.getItem('mizan-lang')||'en'; }catch(e){}
setLang(savedLang==='ar'?'ar':'en');

/* Sidebar groups: collapse and expand, remembered per browser */
(function(){
  try{
    var KEY='mizan-nav-closed';
    var closed=[]; try{ closed=JSON.parse(localStorage.getItem(KEY)||'[]'); }catch(e){}
    document.querySelectorAll('[data-group-wrap]').forEach(function(w){
      if(closed.indexOf(w.getAttribute('data-group-wrap'))>=0) w.classList.add('closed');
    });
    document.querySelectorAll('[data-group]').forEach(function(h){
      h.addEventListener('click',function(){
        var wrap=h.closest('[data-group-wrap]'); if(!wrap) return;
        wrap.classList.toggle('closed');
        var id=wrap.getAttribute('data-group-wrap');
        var i=closed.indexOf(id);
        if(wrap.classList.contains('closed')){ if(i<0) closed.push(id); } else if(i>=0){ closed.splice(i,1); }
        try{ localStorage.setItem(KEY, JSON.stringify(closed)); }catch(e){}
      });
    });
  }catch(e){}
})();

/* Sidebar scroll: the sidebar stays exactly where the user left it across
   refreshes and page changes. The saved position always wins; the active item
   is only brought into view on the very first visit, when nothing is saved. */
(function(){
  var body=document.querySelector('.side-body'); if(!body) return;
  var KEY='mizan-side-scroll';
  function save(){ try{ sessionStorage.setItem(KEY,String(body.scrollTop)); }catch(e){} }
  var saved=null;
  try{ saved=sessionStorage.getItem(KEY); }catch(e){}
  if(saved!==null){
    body.scrollTop=parseInt(saved,10)||0;
  } else {
    var on=body.querySelector('.ni.on');
    if(on){
      var br=body.getBoundingClientRect(), or=on.getBoundingClientRect();
      if(or.top<br.top+4){ body.scrollTop-= (br.top+4-or.top); }
      else if(or.bottom>br.bottom-4){ body.scrollTop+= (or.bottom-br.bottom+4); }
    }
    save();
  }
  var t=null;
  body.addEventListener('scroll',function(){ clearTimeout(t); t=setTimeout(save,80); },{passive:true});
  window.addEventListener('pagehide',save);
  body.querySelectorAll('a.ni').forEach(function(a){ a.addEventListener('click',save); });
})();

// Custom confirm dialog: any form with data-confirm asks here first,
// in the app's own theme, never the browser's native box.
(function () {
  var overlay = document.getElementById('confirmOverlay');
  if (!overlay) return;
  var msg = document.getElementById('confirmMsg');
  var ok = document.getElementById('confirmOk');
  var cancel = document.getElementById('confirmCancel');
  var pending = null;
  function close() { overlay.hidden = true; pending = null; }
  cancel.addEventListener('click', close);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.hidden) close(); });
  ok.addEventListener('click', function () {
    var form = pending;
    close();
    if (form) { form.dataset.confirmed = '1'; form.submit(); }
  });
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset && form.dataset.confirm && form.dataset.confirmed !== '1') {
      e.preventDefault();
      pending = form;
      msg.textContent = form.dataset.confirm;
      overlay.hidden = false;
      cancel.focus();
    }
  }, true);
})();

// Custom dropdowns: every native select is replaced by a themed
// control (the select stays in the form, hidden, and still submits).
(function () {
  var openPanel = null, openWrap = null, openBtn = null, openTime = 0;

  function closePanel() {
    if (openPanel) { openPanel.remove(); openPanel = null; }
    if (openWrap) { openWrap.classList.remove('open'); openWrap = null; openBtn = null; }
  }
  document.addEventListener('click', function (e) {
    if (openPanel && !openPanel.contains(e.target) && openBtn && !openBtn.contains(e.target)) closePanel();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePanel(); });
  window.addEventListener('resize', closePanel);
  document.addEventListener('scroll', function (e) {
    if (!openPanel) return;
    if (e.target === openPanel || openPanel.contains(e.target)) return;
    if (Date.now() - openTime < 350) return;
    positionOpenPanel();
  }, true);
  function positionOpenPanel() {
    if (!openPanel || !openBtn) return;
    var r = openBtn.getBoundingClientRect();
    if (r.bottom < 0 || r.top > window.innerHeight) { closePanel(); return; }
    openPanel.style.minWidth = r.width + 'px';
    openPanel.style.left = Math.max(6, Math.min(r.left, window.innerWidth - openPanel.offsetWidth - 6)) + 'px';
    var below = r.bottom + 6, panelH = openPanel.offsetHeight;
    if (below + panelH > window.innerHeight - 6 && r.top - panelH - 6 > 0) {
      openPanel.style.top = (r.top - panelH - 6) + 'px';
    } else {
      openPanel.style.top = below + 'px';
    }
  }

  function enhance(sel) {
    if (sel.dataset.csDone || sel.multiple || sel.closest('template')) return;
    sel.dataset.csDone = '1';
    var wrap = document.createElement('div');
    wrap.className = 'cs-wrap';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'cs-btn' + (sel.className ? ' ' + sel.className : '');
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.innerHTML = '<span class="cs-label"></span><svg class="cs-chev" width="11" height="7" viewBox="0 0 10 6" fill="none"><path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="2"/></svg>';
    var label = btn.querySelector('.cs-label');
    function sync() {
      var o = sel.options[sel.selectedIndex];
      label.textContent = o ? o.textContent : '';
    }
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(sel);
    wrap.appendChild(btn);
    sel.classList.add('cs-native');
    sync();
    sel.addEventListener('change', sync);

    function open() {
      closePanel();
      openWrap = wrap; openBtn = btn;
      wrap.classList.add('open');
      var panel = document.createElement('div');
      panel.className = 'cs-panel';
      panel.setAttribute('role', 'listbox');
      Array.prototype.forEach.call(sel.options, function (opt, idx) {
        var item = document.createElement('div');
        item.className = 'cs-opt' + (idx === sel.selectedIndex ? ' selected' : '');
        item.setAttribute('role', 'option');
        item.innerHTML = '<span></span>' + (idx === sel.selectedIndex ? '<svg class="cs-check" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>' : '');
        item.querySelector('span').textContent = opt.textContent;
        item.addEventListener('click', function () {
          sel.selectedIndex = idx;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          sync();
          closePanel();
          btn.focus();
        });
        panel.appendChild(item);
      });
      document.body.appendChild(panel);
      openPanel = panel;
      openTime = Date.now();
      positionOpenPanel();
      var selItem = panel.querySelector('.cs-opt.selected');
      if (selItem) selItem.scrollIntoView({ block: 'nearest' });
    }
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      if (openWrap === wrap) { closePanel(); } else { open(); }
    });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
        if (openWrap !== wrap) { e.preventDefault(); open(); }
      }
    });
  }

  function scan(root) {
    (root || document).querySelectorAll('select').forEach(enhance);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { scan(); });
  } else {
    scan();
  }
  new MutationObserver(function (muts) {
    muts.forEach(function (m) {
      m.addedNodes.forEach(function (n) {
        if (n.nodeType !== 1) return;
        if (n.tagName === 'SELECT') enhance(n);
        if (n.querySelectorAll) n.querySelectorAll('select').forEach(enhance);
      });
    });
  }).observe(document.documentElement, { childList: true, subtree: true });
})();

/* ---- Custom date picker (Mizan): a raised calendar that drives the native date inputs ---- */
(function () {
  var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  var MON_S = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  var openPanel = null, openInput = null, openBtn = null, viewY = 0, viewM = 0;

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function toKey(y, m, d) { return y + '-' + pad(m + 1) + '-' + pad(d); }
  function parseVal(v) {
    if (!v) return null;
    var p = v.split('-');
    if (p.length !== 3) return null;
    return { y: +p[0], m: +p[1] - 1, d: +p[2] };
  }
  function fmtLabel(v) {
    var p = parseVal(v);
    if (!p) return null;
    return p.d + ' ' + MON_S[p.m] + ' ' + p.y;
  }
  function closePanel() {
    if (openPanel) { openPanel.remove(); openPanel = null; openInput = null; openBtn = null; }
  }
  function position() {
    if (!openPanel || !openBtn) return;
    var r = openBtn.getBoundingClientRect();
    openPanel.style.left = Math.max(6, Math.min(r.left, window.innerWidth - openPanel.offsetWidth - 6)) + 'px';
    var below = r.bottom + 6, h = openPanel.offsetHeight;
    if (below + h > window.innerHeight - 6 && r.top - h - 6 > 0) openPanel.style.top = (r.top - h - 6) + 'px';
    else openPanel.style.top = below + 'px';
  }
  function render() {
    var sel = parseVal(openInput.value);
    var today = new Date();
    var first = new Date(viewY, viewM, 1);
    var startDay = first.getDay();
    var daysInMonth = new Date(viewY, viewM + 1, 0).getDate();
    var daysInPrev = new Date(viewY, viewM, 0).getDate();
    var minP = parseVal(openInput.min), maxP = parseVal(openInput.max);
    var html = '<div class="dp-head"><button type="button" class="dp-nav" data-nav="-1" aria-label="Previous month"><svg width="9" height="14" viewBox="0 0 9 14" fill="none"><path d="M7.5 1L1.5 7l6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button>'
      + '<div class="dp-title">' + MONTHS[viewM] + ' ' + viewY + '</div>'
      + '<button type="button" class="dp-nav" data-nav="1" aria-label="Next month"><svg width="9" height="14" viewBox="0 0 9 14" fill="none"><path d="M1.5 1l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button></div>'
      + '<div class="dp-week"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div><div class="dp-grid">';
    var cells = [], i, d1, t;
    for (i = startDay - 1; i >= 0; i--) cells.push({ d: daysInPrev - i, off: -1 });
    for (d1 = 1; d1 <= daysInMonth; d1++) cells.push({ d: d1, off: 0 });
    var tail = 7 - (cells.length % 7); if (tail === 7) tail = 0;
    for (t = 1; t <= tail; t++) cells.push({ d: t, off: 1 });
    cells.forEach(function (c) {
      var dt = new Date(viewY, viewM + c.off, c.d);
      var key = toKey(dt.getFullYear(), dt.getMonth(), dt.getDate());
      var cls = 'dp-day' + (c.off !== 0 ? ' dim' : '');
      if (sel && key === toKey(sel.y, sel.m, sel.d)) cls += ' sel';
      if (key === toKey(today.getFullYear(), today.getMonth(), today.getDate())) cls += ' today';
      var dis = '';
      if ((minP && key < toKey(minP.y, minP.m, minP.d)) || (maxP && key > toKey(maxP.y, maxP.m, maxP.d))) dis = ' disabled';
      html += '<button type="button" class="' + cls + '" data-date="' + key + '"' + dis + '>' + c.d + '</button>';
    });
    html += '</div><div class="dp-foot"><button type="button" class="dp-today">Today</button><button type="button" class="dp-clear">Clear</button></div>';
    openPanel.innerHTML = html;
    openPanel.querySelectorAll('.dp-nav').forEach(function (b) {
      b.addEventListener('click', function () {
        viewM += +b.getAttribute('data-nav');
        if (viewM < 0) { viewM = 11; viewY--; }
        if (viewM > 11) { viewM = 0; viewY++; }
        render(); position();
      });
    });
    openPanel.querySelectorAll('.dp-day').forEach(function (b) {
      b.addEventListener('click', function () { pick(b.getAttribute('data-date')); });
    });
    openPanel.querySelector('.dp-today').addEventListener('click', function () {
      var t = new Date();
      pick(toKey(t.getFullYear(), t.getMonth(), t.getDate()));
    });
    openPanel.querySelector('.dp-clear').addEventListener('click', function () { pick(''); });
  }
  function pick(key) {
    if (!openInput) return;
    openInput.value = key;
    openInput.dispatchEvent(new Event('input', { bubbles: true }));
    openInput.dispatchEvent(new Event('change', { bubbles: true }));
    var btn = openBtn;
    closePanel();
    if (btn) btn.focus();
  }
  function open(input, btn) {
    if (openInput === input) { closePanel(); return; }
    closePanel();
    openInput = input; openBtn = btn;
    var base = parseVal(input.value);
    if (!base) { var t = new Date(); base = { y: t.getFullYear(), m: t.getMonth(), d: t.getDate() }; }
    viewY = base.y; viewM = base.m;
    openPanel = document.createElement('div');
    openPanel.className = 'dp-panel';
    document.body.appendChild(openPanel);
    render();
    position();
  }
  function enhance(input) {
    if (input.dataset.dpDone || input.closest('template')) return;
    input.dataset.dpDone = '1';
    var wrap = document.createElement('div');
    wrap.className = 'dp-wrap';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'dp-btn';
    btn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span class="dp-label"></span>';
    var label = btn.querySelector('.dp-label');
    function sync() {
      var f = fmtLabel(input.value);
      label.textContent = f || 'Select date';
      label.classList.toggle('empty', !f);
    }
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    wrap.appendChild(btn);
    input.classList.add('dp-native');
    sync();
    input.addEventListener('change', sync);
    btn.addEventListener('click', function (e) { e.preventDefault(); open(input, btn); });
  }
  function scan(root) {
    (root || document).querySelectorAll('input[type="date"]').forEach(enhance);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { scan(); });
  else scan();
  new MutationObserver(function (muts) {
    muts.forEach(function (m) {
      m.addedNodes.forEach(function (n) {
        if (n.nodeType !== 1) return;
        if (n.tagName === 'INPUT' && n.type === 'date') enhance(n);
        if (n.querySelectorAll) n.querySelectorAll('input[type="date"]').forEach(enhance);
      });
    });
  }).observe(document.documentElement, { childList: true, subtree: true });
  document.addEventListener('mousedown', function (e) {
    if (openPanel && !openPanel.contains(e.target) && openBtn && !openBtn.contains(e.target)) closePanel();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePanel(); });
  window.addEventListener('resize', closePanel);
})();


/* Generic tabs: [data-tabs] buttons switch [data-pane] sections nearby */
(function(){
  document.querySelectorAll('[data-tabs]').forEach(function(bar){
    var scope = bar.parentElement;
    if (!scope) return;
    bar.querySelectorAll('[data-tab]').forEach(function(btn){
      btn.addEventListener('click', function(){
        bar.querySelectorAll('[data-tab]').forEach(function(b){ b.classList.toggle('on', b === btn); });
        scope.querySelectorAll('[data-pane]').forEach(function(p){
          p.hidden = p.getAttribute('data-pane') !== btn.getAttribute('data-tab');
        });
      });
    });
  });
})();
