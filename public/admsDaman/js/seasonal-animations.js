/*
 * ============================================================
 * ANIMAÇÕES SAZONAIS (área logada)
 * ============================================================
 *
 * Só desenha. Quem decide o que tocar (e quantas vezes por dia)
 * é o PHP: App\admsDaman\Helpers\SeasonalAnimation, que manda a
 * lista no atributo data-animations do #seasonalFx.
 *
 * Animações:
 *   sparkles  "Feliz Natal!" escrito letra por letra, com faíscas (5s)
 *   gift      presente que treme, abre e mostra "Feliz Natal, equipe!" (~5s)
 *   snow      neve caindo (10s)
 *   confetti  canhões de confete nos cantos de baixo (após aprovar compra)
 *
 * A camada não bloqueia cliques e o loop de desenho para sozinho
 * quando a animação termina. Com "reduzir movimento" ligado no
 * sistema operacional, só o texto aparece (sem partículas).
 */
(() => {
    const root = document.getElementById('seasonalFx');

    if (!root) {
        return;
    }

    let queue = [];

    try {
        queue = JSON.parse(root.dataset.animations || '[]');
    } catch (e) {
        return;
    }

    const textLayer = root.querySelector('.seasonal-fx__text');
    const canvas = root.querySelector('.seasonal-fx__canvas');
    const ctx = canvas.getContext('2d');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const GOLD = ['#ffd700', '#ffb347', '#fff3b0', '#e63946', '#ffffff'];
    const CONFETTI_COLORS = ['#e63946', '#2a9d8f', '#ffd700', '#3a86ff', '#ff7f50', '#8ac926'];
    const rand = Math.random;

    let width = 0;
    let height = 0;
    let particles = [];
    let tasks = [];
    let frame = null;

    function resize() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    }

    resize();
    window.addEventListener('resize', resize);


    /* ---------------- Motor de desenho ---------------- */

    function startLoop() {
        if (!frame) {
            frame = requestAnimationFrame(loop);
        }
    }

    function loop(now) {
        ctx.globalAlpha = 1;
        ctx.clearRect(0, 0, width, height);

        // Tarefas desenham objetos (o presente) e criam partículas (a neve).
        // Cada uma devolve false quando terminou.
        tasks = tasks.filter((task) => task(now));

        particles = particles.filter((p) => p.life > 0);

        for (const p of particles) {
            p.vy += p.gravity;
            p.vx *= 0.99; // resistência do ar
            p.x += p.vx + (p.kind === 'flake' ? Math.sin(now / 600 + p.phase) * 0.4 : 0);
            p.y += p.vy;
            p.life -= p.decay;

            if (p.y > height + 20) {
                p.life = 0;
            }

            ctx.globalAlpha = Math.max(0, Math.min(1, p.life));
            ctx.fillStyle = p.color;

            if (p.kind === 'paper') {
                p.rotation += p.spin;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rotation);
                ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                ctx.restore();
            } else {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        ctx.globalAlpha = 1;

        // Sem nada para desenhar, o loop para e não gasta processamento
        frame = (tasks.length || particles.length) ? requestAnimationFrame(loop) : null;
    }


    /* ---------------- Partículas ---------------- */

    function sparks(x, y, amount, strength = 4) {
        for (let i = 0; i < amount; i++) {
            const angle = rand() * Math.PI * 2;
            const speed = rand() * strength + 1;

            particles.push({
                kind: 'spark',
                x, y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 1,
                gravity: 0.08,
                decay: 0.015,
                life: 1,
                radius: rand() * 2 + 1,
                color: GOLD[(rand() * GOLD.length) | 0],
            });
        }

        startLoop();
    }

    // direction: 0 = explode para todos os lados; 1 = canhão para a direita; -1 = para a esquerda
    function confetti(x, y, amount, direction = 0) {
        for (let i = 0; i < amount; i++) {
            particles.push({
                kind: 'paper',
                x, y,
                vx: direction ? direction * (rand() * 8 + 4) : (rand() - 0.5) * 11,
                vy: direction ? -(rand() * 10 + 9) : -(rand() * 9 + 4),
                gravity: 0.25,
                decay: 0.005,
                life: 1.4,
                w: 7,
                h: 11,
                rotation: rand() * 6,
                spin: (rand() - 0.5) * 0.3,
                color: CONFETTI_COLORS[(rand() * CONFETTI_COLORS.length) | 0],
            });
        }

        startLoop();
    }


    /* ---------------- Texto ---------------- */

    function write(phrase, fontSize, background, onTop = false) {
        textLayer.style.background = background;
        textLayer.classList.toggle('is-top', onTop);
        textLayer.classList.add('is-visible');

        const el = document.createElement('div');
        el.className = 'seasonal-fx__phrase';
        el.style.fontSize = fontSize;
        textLayer.appendChild(el);

        [...phrase].forEach((letter, i) => {
            const span = document.createElement('span');
            span.textContent = letter === ' ' ? '\u00A0' : letter;
            span.style.animationDelay = (i * 0.12) + 's';
            el.appendChild(span);

            // Cada letra solta faíscas quando aparece
            if (!reduceMotion && letter !== ' ') {
                setTimeout(() => {
                    const r = span.getBoundingClientRect();
                    sparks(r.left + r.width / 2, r.top + r.height / 2, 18);
                }, i * 120 + 150);
            }
        });

        return el;
    }

    function hideText(afterMs) {
        setTimeout(() => textLayer.classList.remove('is-visible'), afterMs);
        setTimeout(() => {
            textLayer.innerHTML = '';
            textLayer.style.background = '';
        }, afterMs + 800);
    }


    /* ---------------- Animações ---------------- */

    const animations = {

        sparkles() {
            const phrase = 'Feliz Natal!';
            const el = write(
                phrase,
                'clamp(3rem, 10vw, 7rem)',
                'radial-gradient(ellipse at center, rgba(10, 15, 30, .55), transparent 70%)'
            );

            // Explosão final nas pontas e em cima da frase
            if (!reduceMotion) {
                setTimeout(() => {
                    const r = el.getBoundingClientRect();
                    sparks(r.left, r.top + r.height / 2, 40, 5);
                    sparks(r.right, r.top + r.height / 2, 40, 5);
                    sparks(r.left + r.width / 2, r.top, 50, 5);
                }, phrase.length * 120 + 400);
            }

            hideText(5000);
        },

        gift() {
            const phrase = 'Feliz Natal, equipe!';
            const fontSize = 'clamp(2.4rem, 7vw, 5rem)';
            const background = 'rgba(10, 15, 30, .4)';

            if (reduceMotion) {
                write(phrase, fontSize, background);
                hideText(4500);
                return;
            }

            textLayer.style.background = background;
            textLayer.classList.add('is-visible');

            const start = performance.now();
            let opened = false;

            tasks.push((now) => {
                const t = (now - start) / 1000;

                if (t > 3.4) {
                    return false;
                }

                const bx = width / 2;
                const by = height * 0.62;

                // Treme cada vez mais forte até abrir (1,2s)
                const shake = t < 1.2 ? Math.sin(t * 45) * 5 * (t / 1.2) : 0;

                // Caixa: some aos poucos no final
                ctx.globalAlpha = t > 2.6 ? Math.max(0, 1 - (t - 2.6) / 0.8) : 1;
                ctx.fillStyle = '#c0392b';
                ctx.fillRect(bx - 60 + shake, by - 45, 120, 96);
                ctx.fillStyle = '#f1c40f';
                ctx.fillRect(bx - 10 + shake, by - 45, 20, 96);

                // Tampa: depois de abrir, voa girando e some
                const lidTime = Math.max(0, t - 1.2);

                ctx.save();
                ctx.globalAlpha = Math.max(0, 1 - lidTime * 0.6);
                ctx.translate(bx + shake, by - 55 - lidTime * 360 + lidTime * lidTime * 135);
                ctx.rotate(lidTime * 1.8);
                ctx.fillStyle = '#e74c3c';
                ctx.fillRect(-69, -10, 138, 20);
                ctx.fillStyle = '#f1c40f';
                ctx.fillRect(-10, -10, 20, 20);
                ctx.beginPath();
                ctx.arc(-13, -18, 10, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.arc(13, -18, 10, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();

                ctx.globalAlpha = 1;

                if (!opened && t >= 1.2) {
                    opened = true;
                    sparks(bx, by - 45, 70, 6);
                    confetti(bx, by - 45, 80);
                    write(phrase, fontSize, background, true);
                }

                return true;
            });

            startLoop();
            hideText(5200);
        },

        snow() {
            if (reduceMotion) {
                return;
            }

            const start = performance.now();
            const DURATION = 10000;

            tasks.push((now) => {
                const elapsed = now - start;

                if (elapsed < DURATION - 1000) {
                    if (particles.length < 450) {
                        particles.push({
                            kind: 'flake',
                            x: rand() * width,
                            y: -5,
                            vx: (rand() - 0.5) * 0.3,
                            vy: rand() * 1.2 + 0.8,
                            gravity: 0,
                            decay: 0,
                            life: 1,
                            radius: rand() * 2.5 + 1,
                            phase: rand() * 6,
                            // Azul clarinho: floco branco some no fundo branco
                            color: rand() < 0.5 ? '#9cc7ea' : '#c9e2f5',
                        });
                    }

                    return true;
                }

                // Último segundo: os flocos que ainda estão na tela somem suavemente
                particles.forEach((p) => {
                    if (p.kind === 'flake') {
                        p.decay = 0.02;
                    }
                });

                return false;
            });

            startLoop();
        },

        confetti() {
            if (reduceMotion) {
                return;
            }

            // Dois canhões nos cantos de baixo, com uma segunda leva logo depois
            confetti(0, height, 110, 1);
            confetti(width, height, 110, -1);

            setTimeout(() => {
                confetti(0, height, 60, 1);
                confetti(width, height, 60, -1);
            }, 300);
        },
    };


    /* ---------------- Início ---------------- */

    function run() {
        queue.forEach((name) => {
            if (typeof animations[name] === 'function') {
                animations[name]();
            }
        });
    }

    // Espera a fonte cursiva carregar (no máximo 1,5s) para as
    // faíscas saírem do lugar certo de cada letra
    const fontsReady = document.fonts
        ? document.fonts.load("48px 'Great Vibes'").catch(() => null)
        : Promise.resolve();
    const timeout = new Promise((resolve) => setTimeout(resolve, 1500));

    Promise.race([fontsReady, timeout]).then(run);
})();
