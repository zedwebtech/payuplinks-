<?php
declare(strict_types=1);

/* Payment "processing" panel: a calm, static card shown while a payment is submitted - purely visual,
 * never touches the payment. The normal success / decline page or message follows.
 * API: window.plBusy(on, msg) shows / hides the overlay, window.plBusyOutcome('ok'|'fail', cb) marks the
 * outcome then runs cb (cb always runs), window.plProcMark() remembers that a card form was submitted. */

function pay_anim_icon(string $niche): string {
    return '<span class="pa-ic pa-ic-run">' . pl_icon('lock') . '</span><span class="pa-ic pa-ic-ok">' . pl_icon('check-circle') . '</span><span class="pa-ic pa-ic-fail">' . pl_icon('x-circle') . '</span>';
}

function pay_anim_overlay(string $niche, string $token): string {
    $niche = in_array($niche, ['ticket', 'car'], true) ? $niche : 'digital';
    return '<div id="pl-busy" class="pa pa-n-' . $niche . '" data-testid="payment-busy-overlay" data-niche="' . $niche . '" data-state="" role="status" aria-live="polite" style="display:none">
  <div class="pa-card"><div class="pa-icon" data-testid="payment-anim-icon">' . pay_anim_icon($niche) . '</div>
  <p class="pa-title">Processing your payment</p>
  <span class="pa-sub" id="pl-busy-text">Processing your payment, please do not close or refresh this page.</span></div>
</div>
<style>
.pa{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px}
.pa.pa-cover{background:rgba(15,23,42,.85)}
.pa.pa-out{display:none!important}
.pa-card{width:min(92vw,360px);background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px 24px;text-align:center;box-shadow:0 24px 60px -24px rgba(15,23,42,.45)}
.pa-icon{width:56px;height:56px;margin:0 auto 14px;border-radius:14px;background:#eef2fa;color:#1e3a8a;display:grid;place-items:center}
.pa-icon .pl-i{width:26px;height:26px}
.pa-ic{display:none}.pa[data-state=run] .pa-ic-run,.pa[data-state=""] .pa-ic-run{display:grid}
.pa[data-state=ok] .pa-ic-ok{display:grid}.pa[data-state=fail] .pa-ic-fail{display:grid}
.pa[data-state=ok] .pa-icon{background:#ecfdf5;color:#047857}.pa[data-state=fail] .pa-icon{background:#fff1f2;color:#be123c}
.pa-title{font-family:Outfit,"Plus Jakarta Sans",sans-serif;font-weight:600;font-size:17px;color:#0f172a;margin:0}
.pa-sub{display:block;margin-top:6px;font-size:13px;line-height:1.5;color:#475569}
html.dark .pa-card{background:#16203a;border-color:#2b3a5c}html.dark .pa-title{color:#e3e9f6}html.dark .pa-sub{color:#a9b6d3}
</style>
<script>(function(){
  var o=document.getElementById("pl-busy"), K="pl_proc_' . h($token) . '";
  window.plBusy=function(on,msg){ if(!o) return; if(msg){ var t=document.getElementById("pl-busy-text"); if(t) t.innerHTML=msg; }
    if(on){ o.classList.remove("pa-out"); o.setAttribute("data-state","run"); o.style.display="flex"; }
    else { o.style.display="none"; o.setAttribute("data-state",""); o.classList.remove("pa-cover"); } };
  window.plBusyOutcome=function(kind,cb){ var done=false, go=function(){ if(done) return; done=true; try{ if(cb) cb(); }catch(e){} };
    try{ if(!o){ go(); return; } o.classList.remove("pa-out"); o.style.display="flex"; o.setAttribute("data-state",kind==="ok"?"ok":"fail"); }catch(e){}
    setTimeout(go, 250); };
  window.plProcMark=function(){ try{ sessionStorage.setItem(K,String(Date.now())); }catch(e){} };
  window.plProcTake=function(){ try{ var v=+sessionStorage.getItem(K)||0; sessionStorage.removeItem(K); return v>0 && Date.now()-v<15*60*1000; }catch(e){ return false; } };
  window.addEventListener("pageshow",function(ev){ if(ev.persisted && o){ o.style.display="none"; o.setAttribute("data-state",""); } });
})();</script>';
}

/* Result page (success / declined): the overlay is only needed for its API; the message shows straight away. */
function pay_anim_result(string $niche, string $token, bool $ok): string {
    return pay_anim_overlay($niche, $token) . '<script>if(window.plProcTake) window.plProcTake();</script>';
}
