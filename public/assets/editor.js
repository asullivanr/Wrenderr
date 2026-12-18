const writer = document.querySelector('#writer');
const source = document.querySelector('#markdown');
const preview = document.querySelector('#preview');
const state = document.querySelector('#preview-status');
const images = document.querySelector('#images');
let dirty = false;
writer.addEventListener('input',()=>{dirty=true;});
writer.addEventListener('submit',()=>{dirty=false;});
window.addEventListener('beforeunload',event=>{
    if(dirty) {
        event.preventDefault();
        event.returnValue=true;
    }
});
const headers = {'X-CSRF-TOKEN':writer.elements._token.value, Accept:'application/json'};
let timer, pending;
async function refresh() {
    const current = new AbortController();
    pending = current;
    try {
        const response = await fetch('/admin/writing/preview',{
            method:'POST', headers, signal:current.signal, body:new URLSearchParams({markdown:source.value})
        });
        if (!response.ok) throw Error();
        const data = await response.json();
        if (current.signal.aborted) return;
        preview.innerHTML = data.html;
        state.textContent = '';
        document.dispatchEvent(new Event('preview-ready'));
    } catch {
        if (!current.signal.aborted) state.textContent = 'Preview unavailable. Check sign-in and size.';
    }
}
source.addEventListener('input',()=>{
    pending?.abort();
    clearTimeout(timer);
    state.textContent = 'Updating…';
    timer = setTimeout(refresh,280);
});
preview.addEventListener('click',event=>{
    if (event.target.closest('a')) event.preventDefault();
});
refresh();
function insert(before,after='',fallback='') {
    const text = source.value.slice(source.selectionStart,source.selectionEnd) || fallback;
    source.setRangeText(before+(after ? text : '')+after,source.selectionStart,source.selectionEnd,'end');
    source.focus();
    source.dispatchEvent(new Event('input',{bubbles:true}));
}
const tools = {
    file:['{{file:','}}','share-code'],
    heading:['## ','\n','Heading'],bold:['**','**','bold'],italic:['*','*','italic'],
    link:['[','](https://example.org)','link'],code:['\n```\n','\n```\n','code']
};
for (const button of document.querySelectorAll('[data-tool]')) {
    button.addEventListener('click',()=>{
        if (button.dataset.tool==='media') {
            images.open=true;
            images.querySelector('select').focus();
        } else insert(...tools[button.dataset.tool]);
    });
}
function imageMarkdown(token,alt) {
    insert('!['+alt.replace(/[\\[\]\r\n]/g,' ')+'](media:'+token+')');
}
const library = document.querySelector('#library');
library.addEventListener('click',event=>{
    const button=event.target.closest('[data-token]');
    if(button) imageMarkdown(button.dataset.token,button.querySelector('img').alt);
});
document.querySelector('#insert').addEventListener('click',async event=>{
    const file = document.querySelector('#image-file');
    const alt = document.querySelector('#image-alt');
    const status = document.querySelector('#image-status');
    const button = event.currentTarget;
    if(!file.files.length || !alt.value.trim()) {
        status.textContent='Choose an image and describe it first.';
        return;
    }
    const body = new FormData();
    body.set('image',file.files[0]);
    body.set('alt',alt.value);
    button.disabled=true;
    try {
        const response = await fetch('/admin/media',{method:'POST',body,headers});
        if(response.status!==201) throw Error();
        const data = await response.json();
        writer.elements.cover.add(new Option(data.name,data.token));
        const item=document.createElement('button');
        item.type='button';
        item.className='text-sm wrap-anywhere';
        item.dataset.token=data.token;
        const img=new Image();
        img.src='/admin/media/'+data.token;
        img.alt=data.alt;
        img.className='w-full h-24 object-contain';
        item.append(img,data.name);
        library.prepend(item);
        imageMarkdown(data.token,data.alt);
        file.value=alt.value='';
        status.textContent='Image inserted.';
    } catch {
        status.textContent='Upload failed. Check the file format, size and sign-in.';
    } finally {button.disabled=false;}
});
function visibility(){
    document.querySelector('#password-field').hidden=writer.elements.status.value!=='password';
}
writer.elements.status.addEventListener('change',visibility);
visibility();
document.querySelector('#trash')?.addEventListener('submit',event=>{
    if (!confirm('Remove this entry from the site? Trash restoration is planned for 0.8.')) event.preventDefault();
});
