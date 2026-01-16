document.addEventListener('DOMContentLoaded', () => {
    let idleSeconds = 0;
    const idleThreshold = 60;

    // ⏳ Tip banner
    const tipBanner = document.createElement('div');
    tipBanner.id = 'learnohub-tip-banner';
    tipBanner.textContent = '⚠️ After clicking Submit, Save, or Ask Hint, do not switch tabs or minimize for at least 20 seconds!';
    Object.assign(tipBanner.style, {
        backgroundColor: '#2196f3',
        color: 'white',
        padding: '10px',
        position: 'fixed',
        top: '0',
        left: '0',
        width: '100%',
        zIndex: '9999',
        textAlign: 'center',
        fontWeight: 'bold',
        fontSize: '14px'
    });
    document.body.appendChild(tipBanner);
    document.body.style.paddingTop = '40px';

    // ✅ Log events to backend
    function logEvent(type, desc) {
        if (!window.M?.cfg?.wwwroot || !window.learnohub_sesskey) return;
        fetch(`${M.cfg.wwwroot}/local/learnohub/pages/log_event.php?sesskey=${window.learnohub_sesskey}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            credentials: 'same-origin',
            body: `eventtype=${encodeURIComponent(type)}&description=${encodeURIComponent(desc)}`
        });
    }

    // ✅ Warning banner
    function showWarningBanner(msg) {
        if (document.getElementById('learnohub-banner')) return;
        const banner = document.createElement('div');
        banner.id = 'learnohub-banner';
        banner.textContent = msg;
        Object.assign(banner.style, {
            backgroundColor: '#f44336',
            color: 'white',
            padding: '10px',
            position: 'fixed',
            top: '0',
            left: '0',
            width: '100%',
            zIndex: '9999',
            textAlign: 'center',
            fontWeight: 'bold'
        });
        document.body.appendChild(banner);
        setTimeout(() => banner.remove(), 5000);
    }

    // ✅ Protect element
    function protectElement(el, scope) {
        el.addEventListener('contextmenu', e => {
            e.preventDefault();
            logEvent('blocked_contextmenu', `Right-click in ${scope}`);
            showWarningBanner('⚠️ Right-click is disabled!');
        });
        el.addEventListener('copy', e => {
            e.preventDefault();
            logEvent('blocked_copy', `Copy in ${scope}`);
            showWarningBanner('⚠️ Copy is disabled!');
        });
        el.addEventListener('paste', e => {
            e.preventDefault();
            logEvent('blocked_paste', `Paste in ${scope}`);
            showWarningBanner('⚠️ Paste is disabled!');
        });
        el.addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && ['c', 'v'].includes(e.key.toLowerCase())) {
                e.preventDefault();
                logEvent('blocked_copy_paste', `Blocked key ${e.key} in ${scope}`);
                showWarningBanner('⚠️ Ctrl + C / V is blocked');
            }
        });
    }

    // ✅ Protect all inputs instantly
    function protectAllInputs() {
        document.querySelectorAll('textarea, input[type="text"], input[type="search"]').forEach(el => {
            if (!el.dataset.learnohubProtected) {
                protectElement(el, 'input');
                el.dataset.learnohubProtected = 'true';
            }
        });
    }

    // ✅ Whole page protection
    function protectWholePage() {
        document.addEventListener('copy', e => {
            e.preventDefault();
            logEvent('blocked_copy', 'Copy outside input');
            showWarningBanner('⚠️ Copy is disabled!');
        });
        document.addEventListener('contextmenu', e => {
            e.preventDefault();
            logEvent('blocked_contextmenu', 'Right-click outside input');
            showWarningBanner('⚠️ Right-click is disabled!');
        });
        document.addEventListener('paste', e => {
            e.preventDefault();
            logEvent('blocked_paste', 'Paste outside input');
            showWarningBanner('⚠️ Paste is disabled!');
        });
    }

    // ✅ Protect all iframes
    function protectAllIframes() {
        document.querySelectorAll('iframe').forEach(frame => {
            try {
                const doc = frame.contentDocument || frame.contentWindow.document;
                const el = doc.body;
                if (el && !doc.getElementById('learnohub-protection-marker')) {
                    const marker = doc.createElement('div');
                    marker.id = 'learnohub-protection-marker';
                    marker.style.display = 'none';
                    doc.body.appendChild(marker);
                    protectElement(el, 'iframe');
                }
            } catch (err) {
                console.warn('Iframe protection failed', err);
            }
        });
    }

    // ✅ Reset idle on any activity
    function resetIdle() {
        idleSeconds = 0;
    }
    ['mousemove', 'keydown', 'keypress', 'scroll', 'click'].forEach(evt => {
        document.addEventListener(evt, resetIdle, true);
    });
    document.querySelectorAll('textarea, input').forEach(el => {
        el.addEventListener('input', resetIdle);
    });

    // ✅ Idle Detection
    setInterval(() => {
        idleSeconds += 5;
        if (idleSeconds >= idleThreshold) {
            logEvent('idle', `Idle for ${idleSeconds} seconds`);
            idleSeconds = 0;
            showWarningBanner('⚠️ You were idle too long. Stay focused!');
        }
    }, 5000);

    // ✅ Safe Submit
    function isRecentSafeSubmit() {
        const expiry = parseInt(sessionStorage.getItem('learnohub_ignore_tab_switch_until'), 10);
        return !isNaN(expiry) && Date.now() < expiry;
    }

    document.addEventListener('mousedown', e => {
        let target = e.target;
        while (target && target !== document.body) {
            if (target.dataset?.learnohubSafe === "true") {
                const safeUntil = Date.now() + 20000;
                sessionStorage.setItem('learnohub_ignore_tab_switch_until', String(safeUntil));
                protectAllInputs(); // reapply immediately after click
                return;
            }
            target = target.parentElement;
        }
        const btnText = e.target.textContent?.toLowerCase() || '';
        if (['save', 'submit', 'ask', 'hint'].some(k => btnText.includes(k))) {
            const safeUntil = Date.now() + 20000;
            sessionStorage.setItem('learnohub_ignore_tab_switch_until', String(safeUntil));
            protectAllInputs(); // reapply immediately after click
        }
    });

    // ✅ Lockout
    function lockoutUser(message) {
        document.body.innerHTML = `<div style="background:#f44336;color:white;padding:40px;text-align:center;font-size:20px;">${message}</div>`;
    }

    // ✅ Tab Switch Detection
    let lastVisibilityChange = Date.now();
    document.addEventListener('visibilitychange', () => {
        const now = Date.now();
        if (isRecentSafeSubmit()) {
            lastVisibilityChange = now;
            return;
        }
        if (document.hidden) {
            sessionStorage.setItem('learnohub_tab_switched', 'true');
            logEvent('tab_switch', 'Tab switched');
            lastVisibilityChange = now;
        } else {
            const wasSwitched = sessionStorage.getItem('learnohub_tab_switched') === 'true';
            const gracePassed = (now - lastVisibilityChange) > 300;
            if (wasSwitched && gracePassed && !isRecentSafeSubmit()) {
                sessionStorage.removeItem('learnohub_tab_switched');
                lockoutUser('❌ You switched tabs or minimized.');
            }
        }
    });

    window.addEventListener('blur', () => {
        if (document.hidden) return;
        if (isRecentSafeSubmit()) return;
        sessionStorage.setItem('learnohub_tab_switched', 'true');
        logEvent('tab_switch', 'Lost focus (fallback)');
    });

    // ✅ MutationObserver for instant re-protection
    const observer = new MutationObserver(() => {
        protectAllInputs();
        protectAllIframes();
    });
    observer.observe(document.body, { childList: true, subtree: true });

    // ✅ Countdown timer
    if (window.learnohub_deadline && window.learnohub_now) {
        const total = window.learnohub_deadline - window.learnohub_now;
        const badge = document.createElement('div');
        badge.id = 'time-status-indicator';
        Object.assign(badge.style, {
            position: 'fixed',
            top: '80px',
            right: '20px',
            padding: '10px 16px',
            borderRadius: '8px',
            fontWeight: 'bold',
            color: 'white',
            zIndex: 1000
        });
        document.body.appendChild(badge);

        function updateTime() {
            const now = Math.floor(Date.now() / 1000);
            const remaining = window.learnohub_deadline - now;
            const percent = remaining / total;
            if (remaining <= 0) {
                badge.textContent = '⛔ Time Over';
                badge.style.backgroundColor = '#444';
                document.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => {
                    btn.disabled = true;
                    btn.textContent = '⛔ Deadline Passed';
                });
                return;
            }
            const mins = Math.floor(remaining / 60);
            const secs = remaining % 60;
            badge.textContent = `⏳ Time Left: ${mins}m ${secs < 10 ? '0' : ''}${secs}s`;
            badge.style.backgroundColor = percent > 0.5 ? 'green' : percent > 0.2 ? 'orange' : 'red';
        }

        updateTime();
        setInterval(updateTime, 1000);
    }

    // ✅ Final run
    protectWholePage();
    protectAllInputs();
    protectAllIframes();
});
