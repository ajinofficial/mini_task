document.addEventListener('DOMContentLoaded', () => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.project-cover img,.case-hero').forEach(img => img.addEventListener('error',()=>{
        if (!img.dataset.fallbackApplied) {img.dataset.fallbackApplied='true';img.src=new URL('images/project-placeholder.svg',document.querySelector('link[href$="assets/portfolio.css"]').href.replace('assets/portfolio.css','')).href;}
    }));
    if (window.AOS) AOS.init({duration:600,once:true,disable:reduced});
    document.querySelector('.menu-toggle')?.addEventListener('click', function () {
        const open = document.querySelector('#main-nav').classList.toggle('open'); this.setAttribute('aria-expanded',String(open));
    });
    document.querySelectorAll('#main-nav a').forEach(link => link.addEventListener('click', () => {
        document.querySelector('#main-nav').classList.remove('open'); document.querySelector('.menu-toggle')?.setAttribute('aria-expanded','false');
    }));
    document.querySelector('.admin-toggle')?.addEventListener('click', function () {
        const desktop=matchMedia('(min-width: 801px)').matches;
        const open = desktop ? !document.body.classList.toggle('sidebar-collapsed') : document.querySelector('.admin-sidebar').classList.toggle('open');
        this.setAttribute('aria-expanded',String(open));
    });
    document.querySelector('.admin-toggle')?.setAttribute('aria-expanded',String(matchMedia('(min-width: 801px)').matches));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') {
        document.querySelectorAll('#main-nav,.admin-sidebar').forEach(el => el.classList.remove('open'));
        document.querySelectorAll('.menu-toggle,.admin-toggle').forEach(el => el.setAttribute('aria-expanded','false'));
    }});
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', e => {if (!confirm(form.dataset.confirm)) e.preventDefault();}));
    document.querySelectorAll('input[data-preview]').forEach(input => input.addEventListener('change', () => {
        input.parentElement.querySelectorAll('.new-preview').forEach(el=>{URL.revokeObjectURL(el.src);el.remove();});
        [...input.files].forEach(file => {if (!['image/jpeg','image/png','image/webp'].includes(file.type)) return;
            const img=document.createElement('img');img.src=URL.createObjectURL(file);img.alt=file.name;img.className='upload-preview new-preview';input.after(img);
        });
    }));
    document.querySelectorAll('[data-rich-editor]').forEach(textarea => {
        const toolbar = document.createElement('div'); toolbar.className='editor-toolbar'; toolbar.setAttribute('role','toolbar'); toolbar.setAttribute('aria-label','Format '+textarea.name);
        [['Bold','strong'],['Italic','em'],['Paragraph','p'],['Heading','h3'],['List item','li']].forEach(([label,tag]) => {
            const button=document.createElement('button');button.type='button';button.textContent=label;
            button.addEventListener('click',()=>{const start=textarea.selectionStart,end=textarea.selectionEnd;const selected=textarea.value.slice(start,end);textarea.setRangeText(`<${tag}>${selected}</${tag}>`,start,end,'select');textarea.focus();});toolbar.append(button);
        });textarea.before(toolbar);
    });
    if (!reduced && 'IntersectionObserver' in window) {
        const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(!entry.isIntersecting)return;const el=entry.target,target=Number(el.dataset.counter),start=performance.now();
            const tick=now=>{const ratio=Math.min((now-start)/900,1);el.textContent=String(Math.round(target*ratio));if(ratio<1)requestAnimationFrame(tick);};requestAnimationFrame(tick);observer.unobserve(el);
        }),{threshold:.5});document.querySelectorAll('[data-counter]').forEach(el=>observer.observe(el));
    }
    const form=document.querySelector('[data-ajax-contact]');
    form?.addEventListener('submit',async e=>{
        e.preventDefault();const button=form.querySelector('button[type=submit]'),status=form.querySelector('[role=status]');button.disabled=true;button.textContent='Sending…';status.textContent='';
        form.querySelectorAll('[data-error]').forEach(el=>el.textContent='');
        try{const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});const data=await response.json();
            if(response.ok){status.textContent=data.message;form.reset();}
            else if(response.status===422){Object.entries(data.errors||{}).forEach(([key,errors])=>{const el=form.querySelector(`[data-error="${key}"]`);if(el)el.textContent=errors[0];});status.textContent='Please check the highlighted fields.';}
            else status.textContent=response.status===429?'Too many messages. Please wait a minute and try again.':'Unable to send your message. Please refresh and try again.';
        }catch{status.textContent='Connection interrupted. Please try again.';}finally{button.disabled=false;button.textContent='Send your message';}
    });
});
