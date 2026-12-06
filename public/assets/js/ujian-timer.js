(function () {
    if (window.UjianTimer) {
        return;
    }

    var active = null;
    var timerPopupOpen = false;
    var TIMEOUT_TEXT = 'Waktu ujian telah habis, tetapi Anda masih dapat mengerjakan soal sampai selesai. Silahkan mengisi semua jawaban dan pastikan jangan ada yang terlewat!';

    function pad(value) {
        return ('0' + value).slice(-2);
    }

    function formatRemaining(distance) {
        var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);

        return pad(hours) + ' : ' + pad(minutes) + ' : ' + pad(seconds);
    }

    function rootOf(scope) {
        if (!/^[a-z0-9-]+$/.test(scope)) {
            return null;
        }

        return document.querySelector('[data-ujian-timer="' + scope + '"]');
    }

    function paint(root, text) {
        if (!root) {
            return;
        }

        var nodes = root.querySelectorAll('.time');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].textContent = text;
        }
    }

    function closeTimerPopup() {
        if (!timerPopupOpen) {
            return;
        }

        timerPopupOpen = false;

        if (typeof Swal !== 'undefined' && typeof Swal.close === 'function') {
            Swal.close();
        }
    }

    function stop() {
        if (active && active.id !== null) {
            clearInterval(active.id);
            active.id = null;
        }

        active = null;
        closeTimerPopup();
    }

    function showTimeout(state) {
        if (state !== active || state.popupShown) {
            return;
        }

        if (!rootOf(state.scope)) {
            stop();
            return;
        }

        if (typeof Swal === 'undefined') {
            state.popupShown = true;
            return;
        }

        if (typeof Swal.isVisible === 'function' && Swal.isVisible()) {
            return;
        }

        state.popupShown = true;
        timerPopupOpen = true;

        Swal.fire({
            title: 'Waktu Habis',
            text: TIMEOUT_TEXT,
            icon: 'warning',
            allowOutsideClick: false,
        }).then(function () {
            timerPopupOpen = false;
        });
    }

    function tick(state) {
        if (state !== active) {
            return;
        }

        var root = rootOf(state.scope);
        if (!root) {
            stop();
            return;
        }

        var distance = state.endsAt - Date.now();
        if (distance < 0) {
            paint(root, 'Waktu Habis');
            showTimeout(state);

            if (state === active && state.popupShown && state.id !== null) {
                clearInterval(state.id);
                state.id = null;
            }

            return;
        }

        paint(root, formatRemaining(distance));
    }

    function start(options) {
        var scope = options && options.scope ? String(options.scope) : '';
        var endsAt = options ? Number(options.endsAt) : NaN;

        if (!/^[a-z0-9-]+$/.test(scope) || !Number.isFinite(endsAt) || endsAt <= 0) {
            return;
        }

        if (active && active.scope === scope && active.endsAt === endsAt) {
            return;
        }

        stop();

        var state = {
            scope: scope,
            endsAt: endsAt,
            id: null,
            popupShown: false,
        };

        active = state;
        state.id = setInterval(function () {
            tick(state);
        }, 1000);
        tick(state);
    }

    window.UjianTimer = {
        start: start,
        stop: stop,
    };

    document.addEventListener('livewire:navigating', function () {
        stop();
    });

    document.addEventListener('livewire:navigated', function () {
        if (active && !rootOf(active.scope)) {
            stop();
        }
    });

    try {
        localStorage.removeItem('popup');
    } catch (e) {}
})();
