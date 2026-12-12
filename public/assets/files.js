document.querySelectorAll('[data-copy]').forEach(copy => copy.addEventListener('click', async () => {
    const link = document.getElementById(copy.dataset.copy);
    link.select();
    try {
        await navigator.clipboard.writeText(link.value);
        copy.textContent = 'Copied';
    } catch {
        copy.textContent = 'Selected';
    }
}));

document.querySelector('[data-trash]')?.addEventListener('click', event => {
    if (!confirm('Disable the selected links and move them to trash? Restoration is not available in this build.')) event.preventDefault();
});

const form = document.querySelector('#upload');
if (form) {
    const input = form.querySelector('input[type=file]');
    const drop = document.querySelector('#drop');
    const status = document.querySelector('#progress');
    function select(files) {
        if (!files.length) return;
        input.files = files;
        status.textContent = files.length + ' selected. Choose Upload to continue.';
    }
    drop.addEventListener('dragover', e => e.preventDefault());
    drop.addEventListener('drop', e => {
        e.preventDefault();
        select(e.dataTransfer.files);
    });
    document.addEventListener('paste', e => {
        if (e.clipboardData.files.length) {
            e.preventDefault();
            select(e.clipboardData.files);
        }
    });
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const queue = [...input.files];
        const count = queue.length;
        const failures = [];
        const data = new FormData(form);
        form.querySelector('button').disabled = true;
        let done = 0;
        async function send() {
            while (queue.length) {
                const file = queue.shift();
                const body = new FormData();
                for (const field of ['_token','folder','delivery']) body.set(field,data.get(field));
                body.set('files[]',file);
                try {
                    const response = await fetch(form.action,{method:'POST',body,headers:{Accept:'application/json'}});
                    if (response.status!==201) failures.push(file.name);
                } catch {
                    failures.push(file.name);
                }
                status.textContent = ++done + ' of ' + count + ' processed';
            }
        }
        status.textContent = 'Uploading…';
        await Promise.all([send(),send(),send()]);
        if (!failures.length) location.assign('/admin/files');
        else {
            status.textContent = 'Failed uploads: ' + failures.join(', ') + '. Check size, filename, folder and sign-in. Select only failed files before retrying.';
            input.value = '';
            form.querySelector('button').disabled = false;
        }
    });
}
