/* SPDX-License-Identifier: GPL-3.0-or-later */
(function() {
    'use strict';
    window.M = window.M || {};
    M.local_badgecelebration = {
        // Moodle js_init_call always prepends the YUI instance to extraarguments.
        init: function(Y, config) {
            if (window.top !== window.self || this.started || !window.HTMLDialogElement) {
                return;
            }
            this.started = true;
            let active = false;
            let stopped = false;
            const request = async(action, id) => {
                const body = new URLSearchParams({action, sesskey: config.sesskey});
                if (id !== undefined) {
                    body.set('id', String(id));
                }
                const response = await fetch(config.url, {method: 'POST', credentials: 'same-origin', body});
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const data = await response.json();
                if (data.error || data.exception) {
                    throw new Error('Moodle request failed');
                }
                return data;
            };
            const show = award => new Promise(resolve => {
                const previous = document.activeElement;
                const dialog = document.createElement('dialog');
                dialog.className = 'local-badgecelebration';
                dialog.setAttribute('aria-labelledby', 'local-badgecelebration-title');
                dialog.setAttribute('aria-describedby', 'local-badgecelebration-label');
                // Static markup only. All server-provided text is inserted via textContent.
                dialog.innerHTML = '<div class="local-badgecelebration-spark" aria-hidden="true">✦</div>' +
                    '<h2 id="local-badgecelebration-title"></h2>' +
                    '<img class="local-badgecelebration-image" alt="">' +
                    '<p id="local-badgecelebration-label"></p>' +
                    '<p class="local-badgecelebration-name"></p>' +
                    '<p class="local-badgecelebration-error" role="alert"></p>' +
                    '<button type="button" class="local-badgecelebration-continue"></button>' +
                    '<button type="button" class="local-badgecelebration-later"></button>' +
                    '<a class="local-badgecelebration-link" target="_blank" rel="noopener"></a>';
                dialog.querySelector('h2').textContent = config.strings.congratulations;
                dialog.querySelector('#local-badgecelebration-label').textContent = config.strings.earned;
                dialog.querySelector('.local-badgecelebration-name').textContent = award.name;
                const image = dialog.querySelector('img');
                image.src = award.image;
                image.addEventListener('error', () => { image.hidden = true; });
                const link = dialog.querySelector('a');
                link.href = award.url;
                link.textContent = config.strings.viewbadge;
                const button = dialog.querySelector('button');
                button.textContent = config.strings.continue;
                let saving = false;
                const dismiss = async() => {
                    if (saving) {
                        return;
                    }
                    saving = true;
                    button.disabled = true;
                    try {
                        const data = await request('ack', award.id);
                        if (data.ok !== true) {
                            throw new Error('Not acknowledged');
                        }
                        dialog.close();
                        dialog.remove();
                        if (previous && previous.isConnected) {
                            previous.focus();
                        }
                        resolve(true);
                    } catch (error) {
                        dialog.querySelector('[role="alert"]').textContent = config.strings.retry;
                        button.disabled = false;
                        saving = false;
                    }
                };
                button.addEventListener('click', dismiss);
                const later = dialog.querySelector('.local-badgecelebration-later');
                later.textContent = config.strings.later;
                later.addEventListener('click', () => {
                    if (saving) {
                        return;
                    }
                    stopped = true;
                    dialog.close();
                    dialog.remove();
                    if (previous && previous.isConnected) {
                        previous.focus();
                    }
                    resolve(false);
                });
                dialog.addEventListener('cancel', event => {
                    event.preventDefault();
                    dismiss();
                });
                // A native dialog uses the browser top layer, above theme z-index values.
                document.body.appendChild(dialog);
                dialog.showModal();
                button.focus();
            });
            const run = async() => {
                // Fetch inside the cross-tab lock: a waiting tab must recheck server state.
                const data = await request('pending');
                for (const award of data.awards || []) {
                    if (document.hidden) {
                        break;
                    }
                    if (!await show(award)) {
                        break;
                    }
                }
            };
            const poll = async() => {
                if (active || stopped || document.hidden || document.fullscreenElement) {
                    return;
                }
                active = true;
                try {
                    if (navigator.locks) {
                        await navigator.locks.request(config.lockname, {ifAvailable: true}, async lock => {
                            if (lock) {
                                await run();
                            }
                        });
                    } else {
                        // Legacy browsers may display the same pending award in two tabs.
                        await run();
                    }
                } catch (error) {
                    // Never disrupt learning on logout, network failure, or maintenance.
                    // The next interval retries. Failed requests do not mark awards as seen.
                } finally {
                    active = false;
                }
            };
            let timer = window.setInterval(poll, 60000);
            let suspended = false;
            document.addEventListener('visibilitychange', poll);
            document.addEventListener('fullscreenchange', poll);
            window.addEventListener('pagehide', () => {
                suspended = true;
                window.clearInterval(timer);
            });
            window.addEventListener('pageshow', () => {
                if (suspended) {
                    suspended = false;
                    timer = window.setInterval(poll, 60000);
                    poll();
                }
            });
            window.setTimeout(poll, 1500);
        }
    };
}());
