/**
 * Public website interactions (progressive enhancement: the site still works without JavaScript).
 *  - Header dropdowns (<details data-dropdown>): only one open at a time, close on outside click and Escape.
 *  - Header gets a shadow once the page is scrolled.
 *  - Content below the fold fades in when scrolled into view (skipped for prefers-reduced-motion).
 */

function initDropdowns() {
    const dropdowns = Array.from(document.querySelectorAll('details[data-dropdown]'));

    if (dropdowns.length === 0) {
        return;
    }

    const closeAll = (except = null) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown !== except && dropdown.open) {
                dropdown.open = false;
            }
        });
    };

    dropdowns.forEach((dropdown) => {
        dropdown.addEventListener('toggle', () => {
            if (dropdown.open) {
                closeAll(dropdown);
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (! event.target.closest('details[data-dropdown]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const open = dropdowns.find((dropdown) => dropdown.open);

        if (open) {
            open.open = false;
            open.querySelector('summary')?.focus();
        }
    });
}

function initHeaderShadow() {
    const header = document.querySelector('[data-site-header]');

    if (! header) {
        return;
    }

    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);

    update();
    window.addEventListener('scroll', update, { passive: true });
}

function initScrollReveal() {
    const content = document.querySelector('[data-reveal-root]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (! content || reducedMotion || ! ('IntersectionObserver' in window)) {
        return;
    }

    const targets = Array.from(content.querySelectorAll('h1, h2, .grid > *, .prose-site > *, [data-reveal]'))
        // Livewire forms re-render their own markup; leave them alone.
        .filter((element) => ! element.closest('[wire\\:id]'))
        // Elements already visible on load are not hidden, so nothing flashes.
        .filter((element) => element.getBoundingClientRect().top > window.innerHeight);

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });

    targets.forEach((element) => {
        const parent = element.parentElement;
        const staggered = parent && (parent.classList.contains('grid') || parent.hasAttribute('data-reveal-group'));
        const siblings = staggered ? Array.from(parent.children) : [];
        const delay = Math.min(Math.max(siblings.indexOf(element), 0) % 4, 3) * 80;

        element.style.setProperty('--reveal-delay', `${delay}ms`);
        element.classList.add('reveal');
        observer.observe(element);
    });
}

/**
 * Parallax for [data-parallax] sections: the [data-parallax-layer] inside is taller than the section
 * (CSS overscan) and is shifted vertically with the section's scroll progress, so it slides behind the
 * section's fixed frame. Only runs while the section is on screen; one rAF per scroll burst; the target
 * offset is eased (lerp) so wheel steps feel smooth. Disabled for prefers-reduced-motion.
 */
function initParallax() {
    const sections = Array.from(document.querySelectorAll('[data-parallax]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (sections.length === 0 || reducedMotion.matches) {
        return;
    }

    const items = sections
        .map((section) => ({ section, layer: section.querySelector('[data-parallax-layer]'), current: 0, target: 0, visible: true }))
        .filter((item) => item.layer);

    let frame = null;

    const measure = () => {
        const viewport = window.innerHeight;

        items.forEach((item) => {
            if (! item.visible) {
                return;
            }

            // A layer hidden by CSS (e.g. .fixed-bg on desktop, which uses background-attachment: fixed) is left alone.
            if (item.layer.offsetHeight === 0) {
                item.target = 0;
                return;
            }

            const rect = item.section.getBoundingClientRect();
            // -1 when the section is just below the viewport, 1 when it has just left at the top.
            const progress = Math.min(Math.max((viewport - rect.top) / (viewport + rect.height), 0), 1) * 2 - 1;
            // The layer may move up to its overscan (parallax-overscan of the section height) in each direction.
            const travel = (item.layer.offsetHeight - rect.height) / 2;

            item.target = progress * travel;
        });
    };

    const tick = () => {
        let settling = false;

        items.forEach((item) => {
            const delta = item.target - item.current;
            item.current = Math.abs(delta) < 0.1 ? item.target : item.current + delta * 0.18;
            settling ||= item.current !== item.target;
            item.layer.style.setProperty('--parallax-shift', `${item.current.toFixed(2)}px`);
        });

        frame = settling ? requestAnimationFrame(tick) : null;
    };

    const update = () => {
        measure();
        frame ??= requestAnimationFrame(tick);
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const item = items.find((candidate) => candidate.section === entry.target);
                if (item) {
                    item.visible = entry.isIntersecting;
                }
            });
        });
        items.forEach((item) => observer.observe(item.section));
    }

    // Start at the resting position without easing in from 0.
    measure();
    items.forEach((item) => {
        item.current = item.target;
        item.layer.style.setProperty('--parallax-shift', `${item.current.toFixed(2)}px`);
    });

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    reducedMotion.addEventListener?.('change', (event) => {
        if (event.matches) {
            window.removeEventListener('scroll', update);
            window.removeEventListener('resize', update);
            items.forEach((item) => item.layer.style.removeProperty('--parallax-shift'));
        }
    });
}

/**
 * Scroll-linked float for the children of [data-parallax-cards] (home "Keunggulan" cards).
 * Each card is shifted by its distance from the viewport centre × its own speed, so scrolling down
 * moves the cards up a little faster than the page and scrolling up moves them back down. Speeds differ
 * per column/row for depth. Positions are measured from the list (not the shifted cards) to avoid
 * feedback; the shift is eased and the loop stops as soon as it settles, so cards stop with the scroll.
 */
function initCardParallax() {
    const groups = Array.from(document.querySelectorAll('[data-parallax-cards]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (groups.length === 0 || reducedMotion.matches) {
        return;
    }

    const SPEEDS = [0.1, 0.16, 0.12, 0.18, 0.08];

    const items = groups.flatMap((group) => Array.from(group.children).map((card, index) => ({
        group,
        card,
        speed: SPEEDS[index % SPEEDS.length],
        current: 0,
        target: 0,
    })));

    const visible = new Set(groups);
    let frame = null;

    const measure = () => {
        const viewport = window.innerHeight;
        // Smaller travel on phones, where cards are stacked and closer to the reader.
        const limit = window.innerWidth < 768 ? 28 : 56;
        const rects = new Map(groups.map((group) => [group, group.getBoundingClientRect()]));

        items.forEach((item) => {
            if (! visible.has(item.group)) {
                return;
            }

            const centre = rects.get(item.group).top + item.card.offsetTop + item.card.offsetHeight / 2;
            const shift = (centre - viewport / 2) * item.speed;

            item.target = Math.max(-limit, Math.min(limit, shift));
        });
    };

    const tick = () => {
        let settling = false;

        items.forEach((item) => {
            const delta = item.target - item.current;
            item.current = Math.abs(delta) < 0.1 ? item.target : item.current + delta * 0.14;
            settling ||= item.current !== item.target;
            item.card.style.setProperty('--card-shift', `${item.current.toFixed(2)}px`);
        });

        frame = settling ? requestAnimationFrame(tick) : null;
    };

    const update = () => {
        measure();
        frame ??= requestAnimationFrame(tick);
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target);
            });
            update();
        }, { rootMargin: '25% 0px' });
        groups.forEach((group) => observer.observe(group));
    }

    measure();
    items.forEach((item) => {
        item.current = item.target;
        item.card.style.setProperty('--card-shift', `${item.current.toFixed(2)}px`);
    });

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    reducedMotion.addEventListener?.('change', (event) => {
        if (event.matches) {
            window.removeEventListener('scroll', update);
            window.removeEventListener('resize', update);
            items.forEach((item) => item.card.style.removeProperty('--card-shift'));
        }
    });
}

/**
 * Mouse-driven 3D tilt for [data-tilt] cards. While a mouse is over a card, the pointer position is written
 * as CSS variables (one rAF per frame): --tilt-x / --tilt-y in [-1, 1] and --glow-x / --glow-y in %.
 * app.css turns them into the card's rotateX/rotateY + slight scale, a glow that follows the pointer, and
 * a per-layer shift for children marked [data-tilt-depth] (back | mid | front). On leave the variables are
 * removed and the CSS transition eases the card back. Mouse only: touch and pen are ignored, so nothing
 * changes on phones; skipped while prefers-reduced-motion is on.
 */
function initCardTilt() {
    const cards = document.querySelectorAll('[data-tilt]');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    cards.forEach((card) => {
        let rect = null;
        let point = null;
        let frame = null;

        const apply = () => {
            frame = null;

            if (! rect || ! point) {
                return;
            }

            const x = Math.min(Math.max((point.x - rect.left) / rect.width, 0), 1);
            const y = Math.min(Math.max((point.y - rect.top) / rect.height, 0), 1);

            card.style.setProperty('--tilt-x', (x * 2 - 1).toFixed(3));
            card.style.setProperty('--tilt-y', (y * 2 - 1).toFixed(3));
            card.style.setProperty('--glow-x', `${(x * 100).toFixed(1)}%`);
            card.style.setProperty('--glow-y', `${(y * 100).toFixed(1)}%`);
        };

        const reset = () => {
            if (frame !== null) {
                cancelAnimationFrame(frame);
                frame = null;
            }
            rect = null;
            point = null;
            card.classList.remove('is-tilting');
            ['--tilt-x', '--tilt-y', '--glow-x', '--glow-y'].forEach((name) => card.style.removeProperty(name));
        };

        card.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'mouse' || ! finePointer.matches || reducedMotion.matches) {
                return;
            }
            // Measured once on enter, before the card is transformed, so the tilt cannot feed back into it.
            rect = card.getBoundingClientRect();
            card.classList.add('is-tilting');
        });

        card.addEventListener('pointermove', (event) => {
            if (! rect) {
                return;
            }
            point = { x: event.clientX, y: event.clientY };
            frame ??= requestAnimationFrame(apply);
        });

        card.addEventListener('pointerleave', reset);
        // The rect is stale once the page scrolls under a still mouse; settle back instead of tilting wrongly.
        window.addEventListener('scroll', () => rect && reset(), { passive: true });
    });
}

/**
 * "Partner Kami" logo strip: [data-marquee] with a [data-marquee-track] list of logos.
 * The list is cloned (clones are aria-hidden) until it can loop seamlessly, then moved left at SPEED px/s.
 * Visitors can also drag it left/right with the mouse (hold left button) or a finger; auto-run pauses while
 * dragging and resumes shortly after. Runs only while on screen. With prefers-reduced-motion the strip
 * does not move by itself but can still be dragged.
 */
function initLogoMarquee() {
    const SPEED = 40;
    const RESUME_DELAY = 800;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-marquee]').forEach((root) => {
        const track = root.querySelector('[data-marquee-track]');
        const originals = track ? Array.from(track.children) : [];

        if (originals.length === 0) {
            return;
        }

        root.classList.add('is-running');

        let clones = [];
        let setWidth = 0;
        let offset = 0;
        let visible = true;
        let frame = null;
        let lastTime = null;
        let resumeAt = 0;
        let drag = null;

        // Keeps the offset within one set width (-setWidth, 0]; the strip looks identical at both ends.
        const wrap = (value) => (setWidth > 0 ? ((value % setWidth) - setWidth) % setWidth : 0);
        const apply = () => {
            track.style.transform = `translate3d(${offset.toFixed(2)}px, 0, 0)`;
        };

        const layout = () => {
            clones.forEach((clone) => clone.remove());
            clones = [];
            setWidth = track.getBoundingClientRect().width;

            if (setWidth === 0) {
                return;
            }

            const copies = Math.ceil(root.clientWidth / setWidth);
            for (let copy = 0; copy < copies; copy++) {
                originals.forEach((item) => {
                    const clone = item.cloneNode(true);
                    clone.setAttribute('aria-hidden', 'true');
                    clone.querySelectorAll('img').forEach((image) => image.setAttribute('alt', ''));
                    track.append(clone);
                    clones.push(clone);
                });
            }

            offset = wrap(offset);
            apply();
        };

        const tick = (now) => {
            const elapsed = lastTime === null ? 0 : Math.min(now - lastTime, 64) / 1000;
            lastTime = now;

            if (! drag && now >= resumeAt) {
                offset = wrap(offset - SPEED * elapsed);
                apply();
            }

            frame = visible ? requestAnimationFrame(tick) : null;
            if (frame === null) {
                lastTime = null;
            }
        };

        const start = () => {
            if (! reducedMotion && frame === null) {
                frame = requestAnimationFrame(tick);
            }
        };

        let layoutFrame = null;
        const scheduleLayout = () => {
            layoutFrame ??= requestAnimationFrame(() => {
                layoutFrame = null;
                layout();
            });
        };

        root.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            drag = { id: event.pointerId, startX: event.clientX, startOffset: offset };
            root.setPointerCapture(event.pointerId);
            root.classList.add('is-dragging');
        });

        root.addEventListener('pointermove', (event) => {
            if (drag && event.pointerId === drag.id) {
                offset = wrap(drag.startOffset + event.clientX - drag.startX);
                apply();
            }
        });

        const endDrag = (event) => {
            if (! drag || event.pointerId !== drag.id) {
                return;
            }

            drag = null;
            resumeAt = performance.now() + RESUME_DELAY;
            root.classList.remove('is-dragging');
        };

        root.addEventListener('pointerup', endDrag);
        root.addEventListener('pointercancel', endDrag);
        root.addEventListener('dragstart', (event) => event.preventDefault());

        // Logo widths are only final once the images have loaded.
        originals.forEach((item) => item.querySelectorAll('img').forEach((image) => {
            if (! image.complete) {
                image.addEventListener('load', scheduleLayout, { once: true });
            }
        }));

        if ('ResizeObserver' in window) {
            let lastWidth = root.clientWidth;
            new ResizeObserver(() => {
                if (root.clientWidth !== lastWidth) {
                    lastWidth = root.clientWidth;
                    scheduleLayout();
                }
            }).observe(root);
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => {
                visible = entries[entries.length - 1].isIntersecting;
                if (visible) {
                    start();
                }
            }).observe(root);
        }

        layout();
        start();
    });
}

/**
 * Home hero background video ([data-hero-video]). The file is large, so it is only loaded from
 * data-min-width (px) up, never with Save-Data or prefers-reduced-motion; otherwise the poster photo stays.
 * The video fades in once it actually plays and is paused while the hero is off screen.
 */
function initHeroVideo() {
    const video = document.querySelector('[data-hero-video]');

    if (! video || ! video.dataset.src) {
        return;
    }

    const minWidth = Number(video.dataset.minWidth || 0);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const saveData = navigator.connection?.saveData === true;

    if (reducedMotion || saveData || window.innerWidth < minWidth) {
        return;
    }

    const play = () => video.play().catch(() => {});

    video.addEventListener('playing', () => video.classList.add('is-playing'), { once: true });
    video.src = video.dataset.src;
    play();

    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            entries.forEach((entry) => (entry.isIntersecting ? play() : video.pause()));
        }).observe(video.closest('section') ?? video);
    }
}

export function initSiteUi() {
    initDropdowns();
    initHeaderShadow();
    initParallax();
    initHeroVideo();
    initCardParallax();
    initCardTilt();
    initLogoMarquee();
    initScrollReveal();
}
