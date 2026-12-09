/**
 * Nebula Forge Addons — 1.1.0 widgets (vanilla JS, no jQuery).
 * AI Chat Assistant and Animated Headline.
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ── Helpers ─────────────────────────────────────────────────────── */

    function parseJSON(value) {
        try {
            return JSON.parse(value || '{}');
        } catch (e) {
            return {};
        }
    }

    // Render plain text with clickable links. Builds DOM nodes, never HTML strings.
    function appendLinkified(el, text) {
        var urlRe = /(https?:\/\/[^\s<>"')\]]+)/g;
        var last = 0;
        var match;
        while ((match = urlRe.exec(text)) !== null) {
            if (match.index > last) {
                el.appendChild(document.createTextNode(text.slice(last, match.index)));
            }
            var url = match[1].replace(/[.,;:!?]+$/, '');
            var a = document.createElement('a');
            a.href = url;
            a.textContent = url;
            a.rel = 'noopener';
            if (url.indexOf(window.location.origin) !== 0) {
                a.target = '_blank';
            }
            el.appendChild(a);
            last = match.index + url.length;
            urlRe.lastIndex = last;
        }
        if (last < text.length) {
            el.appendChild(document.createTextNode(text.slice(last)));
        }
    }

    /* ── AI Chat Assistant ───────────────────────────────────────────── */

    function initAiChat(root) {
        if (!root || root.dataset.nfaReady) {
            return;
        }
        root.dataset.nfaReady = '1';

        var config = parseJSON(root.getAttribute('data-nfa-ai-chat'));
        var win = root.querySelector('.nfa-ai-chat__window');
        var log = root.querySelector('.nfa-ai-chat__log');
        var form = root.querySelector('.nfa-ai-chat__form');
        var input = form ? form.querySelector('input') : null;
        var sendBtn = form ? form.querySelector('button') : null;
        var launcher = root.querySelector('.nfa-ai-chat__launcher');
        var closeBtn = root.querySelector('.nfa-ai-chat__close');
        var chips = root.querySelector('.nfa-ai-chat__suggestions');
        var history = [];
        var busy = false;
        var isEditor = document.body.classList.contains('elementor-editor-active');

        function setOpen(open) {
            if (!win || !launcher) {
                return;
            }
            win.hidden = !open;
            launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && input && !input.disabled) {
                input.focus();
            }
        }

        if (launcher) {
            launcher.addEventListener('click', function () {
                setOpen(win.hidden);
            });
            // Show the window while editing so it can be styled.
            if (isEditor) {
                setOpen(true);
            }
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
                launcher && launcher.focus();
            });
        }
        root.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && launcher && !win.hidden) {
                setOpen(false);
                launcher.focus();
            }
        });

        function addMessage(role, text) {
            var msg = document.createElement('div');
            msg.className = 'nfa-ai-chat__msg nfa-ai-chat__msg--' + (role === 'user' ? 'user' : 'bot');
            appendLinkified(msg, text);
            log.appendChild(msg);
            log.scrollTop = log.scrollHeight;
            return msg;
        }

        function addTyping() {
            var msg = document.createElement('div');
            msg.className = 'nfa-ai-chat__msg nfa-ai-chat__msg--bot';
            msg.setAttribute('aria-label', config.thinking || '');
            var dots = document.createElement('span');
            dots.className = 'nfa-ai-chat__typing';
            dots.innerHTML = '<i></i><i></i><i></i>';
            msg.appendChild(dots);
            log.appendChild(msg);
            log.scrollTop = log.scrollHeight;
            return msg;
        }

        function setBusy(state) {
            busy = state;
            if (input) {
                input.disabled = state;
            }
            if (sendBtn) {
                sendBtn.disabled = state;
            }
        }

        function send(text) {
            text = (text || '').trim();
            if (!text || busy || !config.online) {
                return;
            }
            if (chips) {
                chips.remove();
                chips = null;
            }

            addMessage('user', text);
            var typing = addTyping();
            setBusy(true);

            fetch(config.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text, history: history.slice(-8) })
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function (result) {
                    typing.remove();
                    if (result.ok && result.data && result.data.reply) {
                        addMessage('bot', result.data.reply);
                        history.push({ role: 'user', text: text });
                        history.push({ role: 'assistant', text: result.data.reply });
                    } else {
                        addMessage('bot', (result.data && result.data.message) || config.error);
                    }
                })
                .catch(function () {
                    typing.remove();
                    addMessage('bot', config.error);
                })
                .then(function () {
                    setBusy(false);
                    input && input.focus();
                });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var value = input.value;
                input.value = '';
                send(value);
            });
        }

        if (chips) {
            chips.addEventListener('click', function (e) {
                var chip = e.target.closest('.nfa-ai-chat__chip');
                if (chip) {
                    send(chip.textContent);
                }
            });
        }
    }

    /* ── Animated Headline ───────────────────────────────────────────── */

    function initHeadline(el) {
        if (!el || el.dataset.nfaReady) {
            return;
        }
        el.dataset.nfaReady = '1';

        var cfg = parseJSON(el.getAttribute('data-nfa-headline'));
        var words = Array.isArray(cfg.words) ? cfg.words : [];
        var target = el.querySelector('.nfa-headline__dynamic');
        if (!target || words.length < 2 || reduceMotion) {
            return;
        }

        var delay = Math.max(1000, parseInt(cfg.delay, 10) || 2500);
        var index = 0;

        if (cfg.effect === 'typing') {
            var typeWord = function (word, done) {
                var i = 0;
                (function step() {
                    target.textContent = word.slice(0, i);
                    if (i++ < word.length) {
                        setTimeout(step, 60);
                    } else {
                        done();
                    }
                })();
            };
            var eraseWord = function (done) {
                (function step() {
                    var text = target.textContent;
                    if (text.length) {
                        target.textContent = text.slice(0, -1);
                        setTimeout(step, 35);
                    } else {
                        done();
                    }
                })();
            };
            var cycle = function () {
                if (!el.isConnected) {
                    return;
                }
                setTimeout(function () {
                    eraseWord(function () {
                        index = (index + 1) % words.length;
                        typeWord(words[index], cycle);
                    });
                }, delay);
            };
            cycle();
            return;
        }

        var timer = setInterval(function () {
            if (!el.isConnected) {
                clearInterval(timer);
                return;
            }
            target.classList.remove('is-in');
            target.classList.add('is-out');
            setTimeout(function () {
                index = (index + 1) % words.length;
                target.textContent = words[index];
                target.classList.remove('is-out');
                target.classList.add('is-in');
            }, 350);
        }, delay);
    }

    /* ── Boot ────────────────────────────────────────────────────────── */

    function scan(scope) {
        var root = scope && scope.querySelectorAll ? scope : document;
        root.querySelectorAll('[data-nfa-ai-chat]').forEach(initAiChat);
        root.querySelectorAll('[data-nfa-headline]').forEach(initHeadline);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            scan(document);
        });
    } else {
        scan(document);
    }

    // Elementor editor re-renders widgets: initialise them again.
    // Elementor fires this event through jQuery, so listen with jQuery when present.
    function onElementorInit(cb) {
        if (window.jQuery) {
            window.jQuery(window).on('elementor/frontend/init', cb);
        } else {
            window.addEventListener('elementor/frontend/init', cb);
        }
    }

    onElementorInit(function () {
        if (!window.elementorFrontend || !window.elementorFrontend.hooks) {
            return;
        }
        ['nfa-ai-chat', 'nfa-animated-headline'].forEach(function (name) {
            window.elementorFrontend.hooks.addAction('frontend/element_ready/' + name + '.default', function ($scope) {
                scan($scope && $scope[0] ? $scope[0] : document);
            });
        });
    });
})();
