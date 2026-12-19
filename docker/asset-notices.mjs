import {appendFileSync, readFileSync} from 'node:fs';
import {join} from 'node:path';

// Keep the notices with the files that browsers receive.
const bundles = {
    'alpine.js': ['alpinejs', '@vue/reactivity', '@vue/shared'],
    'markdown.js': ['highlight.js'],
    'style.css': ['tailwindcss'],
};

for (const [file, packages] of Object.entries(bundles)) {
    const notices = new Map();
    for (const name of packages) {
        const dir = join('node_modules', name);
        const {version} = JSON.parse(readFileSync(join(dir, 'package.json'), 'utf8'));
        // Alpine omits LICENSE.md from npm. Use the matching alpinejs/alpine tag.
        const source = name === 'alpinejs'
            ? `docker/alpine-${version}.LICENSE` : join(dir, 'LICENSE');
        const notice = readFileSync(source, 'utf8').trim();
        if (!notice || notice.includes('*/')) throw Error(`Invalid notice for ${name}`);
        if (!notices.has(notice)) notices.set(notice, []);
        notices.get(notice).push(`${name} ${version}`);
    }
    for (const [notice, names] of notices) {
        appendFileSync(join(process.argv[2], file), `\n/*! ${names.join(', ')}\n${notice}\n*/\n`);
    }
}
