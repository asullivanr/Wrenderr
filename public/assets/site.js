const scheme = document.querySelector('#scheme');
function applyScheme(value) {
    document.documentElement.dataset.scheme = value;
    scheme.value = value;
}
try {
    applyScheme(localStorage.getItem('wrenderr-public-scheme') || 'auto');
} catch {}
scheme.addEventListener('change', () => {
    applyScheme(scheme.value);
    try { localStorage.setItem('wrenderr-public-scheme', scheme.value); } catch {}
});

const launch = document.querySelector('.coming-soon time');
if (launch) {
    const target = Date.parse(launch.dateTime);
    const label = launch.textContent;
    function update() {
        const minutes = Math.ceil((target - Date.now()) / 60000);
        if (minutes <= 0) return launch.remove();
        launch.textContent = label + ' · ' + Math.floor(minutes / 1440) + 'd ' +
            Math.floor(minutes / 60) % 24 + 'h ' + minutes % 60 + 'm';
        setTimeout(update, 30000);
    }
    update();
}

