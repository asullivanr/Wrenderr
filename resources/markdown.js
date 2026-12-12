import hljs from 'highlight.js/lib/common';

function enhance(root) {
    for (const code of root.querySelectorAll('.prose-body pre > code')) {
        const language = code.className.match(/language-([\w+#.-]+)/)?.[1];
        const source = code.textContent;
        if (language && hljs.getLanguage(language) && source.length < 65536) {
            code.innerHTML = hljs.highlight(source,{language}).value;
        }
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Copy code';
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(source);
                button.textContent = 'Copied';
            } catch {
                window.getSelection().selectAllChildren(code);
                button.textContent = 'Selected';
            }
        });
        code.parentElement.prepend(button);
    }
}
enhance(document);
document.addEventListener('preview-ready',()=>enhance(document.querySelector('#preview-wrap')));
