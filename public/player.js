const stage = document.querySelector('[data-player]');
const image = stage.querySelector(':scope > img');
const standby = stage.querySelector('.standby');
const status = standby.querySelector('p');
const count = document.querySelector('[data-player-count]');
const csrf = document.querySelector('[name="csrf-token"]').content;
const fullscreen = document.querySelector('[data-fullscreen]');
fullscreen.hidden = !document.fullscreenEnabled;
fullscreen.addEventListener('click', async () => {
    try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await document.documentElement.requestFullscreen();
    } catch {
        fullscreen.textContent = 'Полноэкранный режим недоступен';
    }
});
document.addEventListener('fullscreenchange', () => {
    fullscreen.textContent = document.fullscreenElement ? 'Выйти из полноэкранного режима' : 'На весь экран';
});

const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
function wait(message) {
    image.hidden = true;
    standby.hidden = false;
    status.textContent = message;
}
async function request(action, body) {
    const response = await fetch(stage.dataset.base + '/' + action, {
        method: body === undefined ? 'GET' : 'POST',
        headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
        body: body === undefined ? undefined : JSON.stringify(body),
        cache: 'no-store',
        signal: AbortSignal.timeout(6000),
    });
    if (!response.ok) throw new Error(String(response.status));
    return response.status === 204 ? null : response.json();
}

async function show(item) {
    image.alt = item.name;
    image.src = item.image;
    await Promise.race([image.decode(), delay(6000).then(() => { throw new Error('image timeout'); })]);
    if (document.hidden) return false;
    standby.hidden = true;
    image.hidden = false;
    let interrupted = false;
    const markHidden = () => { if (document.hidden) interrupted = true; };
    document.addEventListener('visibilitychange', markHidden);
    try {
        await delay(item.seconds * 1000);
        return !interrupted && !document.hidden;
    } finally {
        document.removeEventListener('visibilitychange', markHidden);
    }
}

async function play() {
    let next = 0;
    let shown = 0;
    while (true) {
        try {
            const heartbeat = await request('heartbeat', {});
            if (!heartbeat.online) {
                wait('Экран отключён. Ожидаем подключения…');
                await delay(4000);
                continue;
            }
            if (document.hidden) {
                wait('Воспроизведение приостановлено');
                await delay(4000);
                continue;
            }
            const queue = await request('queue');
            if (!queue.items.length) {
                wait(queue.online ? 'Сейчас нет активной рекламы' : 'Ожидаем подключения…');
                await delay(4000);
                continue;
            }
            const item = queue.items[next++ % queue.items.length];
            if (await show(item)) {
                try {
                    await request('impressions', {receipt: item.receipt});
                } catch (error) {
                    if (/^4\d\d$/.test(error.message)) throw error;
                    await request('impressions', {receipt: item.receipt});
                }
                count.textContent = 'Показов за сеанс: ' + ++shown;
            }
        } catch {
            wait('Не удалось получить или подтвердить показ. Повторяем запрос…');
            await delay(4000);
        }
    }
}
play();