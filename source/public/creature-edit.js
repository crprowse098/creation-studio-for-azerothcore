/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE. */
(()=>{
    const form=document.getElementById('ce-form');
    if(!form)return;
    const tabs=Array.from(form.querySelectorAll('[data-ce-tab]'));
    const panels=Array.from(form.querySelectorAll('.ce-tab-panel'));
    function activate(key,focus=false){
        for(const tab of tabs){
            const active=tab.dataset.ceTab===key;
            tab.classList.toggle('active',active);
            tab.setAttribute('aria-selected',String(active));
            tab.tabIndex=active?0:-1;
            if(active&&focus)tab.focus();
        }
        for(const panel of panels)panel.hidden=panel.id!=='ce-panel-'+key;
    }
    tabs.forEach((tab,i)=>{
        tab.addEventListener('click',()=>activate(tab.dataset.ceTab));
        tab.addEventListener('keydown',event=>{
            const next=event.key==='ArrowRight'?(i+1)%tabs.length:event.key==='ArrowLeft'?(i+tabs.length-1)%tabs.length:event.key==='Home'?0:event.key==='End'?tabs.length-1:null;
            if(next===null)return;event.preventDefault();activate(tabs[next].dataset.ceTab,true);
        });
    });
    // All tab fields participate in submission. Reveal the first invalid field
    // so native browser validation never targets a hidden, unfocusable control.
    let revealing=false;
    form.addEventListener('invalid',event=>{
        if(revealing)return;
        revealing=true;
        const panel=event.target.closest('.ce-tab-panel');
        if(panel)activate(panel.id.slice('ce-panel-'.length));
        setTimeout(()=>{revealing=false;},0);
    },true);
    activate('general');
})();
