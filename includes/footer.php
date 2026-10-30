    </main>
    <footer class="footer">
        <div class="container footer__grid">
            <div class="footer__col">
                <div class="footer__brand" style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
                    <?php if (file_exists(__DIR__ . '/../imagens/logo.png')): ?>
                        <img src="<?= APP_URL ?>/imagens/logo.png" alt="Portal Puxirum" style="height:42px;width:auto;filter:brightness(0) invert(1)">
                    <?php endif; ?>
                    <span style="font-family:var(--font-title);font-weight:800;font-size:1.4rem">Portal Puxirum</span>
                </div>
                <p class="footer__desc">Tecnologia e inclusão digital para comunidades do Oeste do Pará. Um projeto de extensão da UFOPA.</p>
                <div class="footer__social">
                    <a href="mailto:puxirumdati@gmail.com" class="footer__social-link" aria-label="E-mail" style="display:flex;align-items:center;justify-content:center"><?= icon('mail', 20) ?></a>
                    <a href="https://www.instagram.com/puxirumdati/" target="_blank" rel="noopener noreferrer" class="footer__social-link" aria-label="Instagram (abre em nova janela)" style="display:flex;align-items:center;justify-content:center"><?= icon('instagram', 20) ?></a>
                    <a href="https://sigaa.ufopa.edu.br/sigaa/link/public/extensao/visualizacaoAcaoExtensao/1229" target="_blank" rel="noopener noreferrer" class="footer__social-link" aria-label="UFOPA (abre em nova janela)" style="display:flex;align-items:center;justify-content:center"><?= icon('globe', 20) ?></a>
                </div>
            </div>
            <div class="footer__col">
                <h4 class="footer__title">Navegação</h4>
                <ul class="footer__links">
                    <li><a href="<?= APP_URL ?>/">Início</a></li>
                    <li><a href="<?= APP_URL ?>/pages/sobre.php">Sobre</a></li>
                    <li><a href="<?= APP_URL ?>/pages/noticias.php">Notícias</a></li>
                    <li><a href="<?= APP_URL ?>/pages/cursos.php">Cursos</a></li>
                    <li><a href="<?= APP_URL ?>/pages/contato.php">Contato</a></li>
                    <li><a href="<?= APP_URL ?>/pages/privacidade.php">Privacidade</a></li>
                    <li data-no-translate><button class="footer__link-btn" aria-label="Traduzir para Wai Wai" data-translate-btn><?= icon('globe', 16) ?> <span data-translate-btn-text>Wai Wai</span></button></li>
                </ul>
            </div>
            <div class="footer__col">
                <h4 class="footer__title">Recursos</h4>
                <ul class="footer__links">
                    <li><a href="<?= APP_URL ?>/pages/materiais.php">Materiais</a></li>
                    <li><a href="<?= APP_URL ?>/pages/galeria.php">Galeria</a></li>
                </ul>
            </div>
            <div class="footer__col">
                <h4 class="footer__title">Contato</h4>
                <ul class="footer__contact" style="list-style:none">
                    <li style="display:flex;align-items:center;gap:8px"><?= icon('mail', 16) ?> <a href="mailto:puxirumdati@gmail.com" style="color:var(--gold)">puxirumdati@gmail.com</a></li>
                    <li style="display:flex;align-items:center;gap:8px"><?= icon('map-pin', 16) ?> UFOPA — Campus Oriximiná</li>
                    <li style="display:flex;align-items:center;gap:8px"><?= icon('globe', 16) ?> Oriximiná, Pará</li>
                    <li style="display:flex;align-items:center;gap:8px"><?= icon('instagram', 16) ?> <a href="https://www.instagram.com/puxirumdati/" target="_blank" rel="noopener noreferrer" style="color:var(--gold)">@puxirumdati (abre em nova janela)</a></li>
                    <li style="display:flex;align-items:center;gap:8px"><?= icon('external-link', 16) ?> <a href="https://sigaa.ufopa.edu.br/sigaa/link/public/extensao/visualizacaoAcaoExtensao/1229" target="_blank" rel="noopener noreferrer" style="color:var(--gold)">Ação de Extensão — UFOPA (abre em nova janela)</a></li>
                </ul>
            </div>
        </div>
        <div class="footer__bottom">
            <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px">
                <p style="margin:0">&copy; <?= date('Y') ?> Portal Puxirum da TI — UFOPA. Tecnologia e inclusão na Amazônia.</p>
                <a href="<?= APP_URL ?>/admin/" class="footer__admin-btn" style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; font-size:0.8rem; font-weight:600; color:rgba(255,255,255,0.85); background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.18); border-radius:20px; text-decoration:none; transition:all 0.2s ease;" onmouseover="this.style.background='rgba(255,255,255,0.18)';this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.08)';this.style.color='rgba(255,255,255,0.85)';">
                    <?= icon('lock', 14) ?> Acesso Administrativo
                </a>
            </div>
        </div>
    </footer>

    <!-- Cookie Consent Banner -->
    <div id="cookieBanner" class="cookie-banner" role="alert" aria-live="polite" style="display:none">
        <div class="cookie-banner__inner">
            <div class="cookie-banner__content">
                <?= icon('info', 20) ?>
                <p>Utilizamos cookies essenciais para o funcionamento da plataforma. Ao continuar navegando, você aceita nossa <a href="<?= APP_URL ?>/pages/privacidade.php">Política de Privacidade</a>.</p>
            </div>
            <button id="cookieAccept" class="btn btn--primary btn--sm" style="flex-shrink:0">Aceitar</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="<?= asset('js/main.js') ?>?v=3.0"></script>
    <script src="<?= asset('js/translator.js') ?>?v=1.0"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (document.querySelector('.news-swiper')) {
            new Swiper('.news-swiper', {
                slidesPerView: 1,
                spaceBetween: 24,
                autoplay: { delay: 4000, disableOnInteraction: false },
                loop: true,
                pagination: { el: '.swiper-pagination', clickable: true },
                navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
                breakpoints: {
                    480: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 3 }
                }
            });
        }

        if (document.querySelector('.testimonials-swiper')) {
            new Swiper('.testimonials-swiper', {
                slidesPerView: 1,
                spaceBetween: 24,
                autoplay: { delay: 4000, disableOnInteraction: false },
                loop: true,
                pagination: { el: '.swiper-pagination', clickable: true },
                breakpoints: {
                    480: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 3 }
                }
            });
        }

        if (document.querySelector('.team-swiper')) {
            new Swiper('.team-swiper', {
                slidesPerView: 1,
                spaceBetween: 24,
                autoplay: { delay: 4000, disableOnInteraction: false },
                pagination: { el: '.team-swiper-pagination', clickable: true },
                breakpoints: {
                    480: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 3 }
                }
            });
        }

        if (document.querySelector('.courses-swiper')) {
            new Swiper('.courses-swiper', {
                slidesPerView: 1,
                spaceBetween: 24,
                autoplay: { delay: 4000, disableOnInteraction: false },
                pagination: { el: '.courses-swiper-pagination', clickable: true },
                breakpoints: {
                    480: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 3 }
                }
            });
        }

        if (document.querySelector('.gallery-swiper')) {
            new Swiper('.gallery-swiper', {
                slidesPerView: 1,
                slidesPerGroup: 1,
                spaceBetween: 12,
                autoplay: { delay: 3000, disableOnInteraction: false },
                loop: true,
                pagination: { el: '.gallery-swiper-pagination', clickable: true },
                breakpoints: {
                    480: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 4 }
                }
            });
        }
    });
    </script>
    <!-- Global background floating leaves -->
    <div class="global-floating-leaf global-floating-leaf--left" aria-hidden="true">
        <svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" xmlns="http://www.w3.org/2000/svg">
            <path d="M2 22C2 22 8 20 12 16C16 12 22 2 22 2C22 2 12 8 8 12C4 16 2 22 2 22Z"></path>
            <path d="M2 22L14 10"></path>
            <path d="M12 16C12 16 11 11 8 8"></path>
            <path d="M16 12C16 12 11 11 8 8"></path>
        </svg>
    </div>
    <div class="global-floating-leaf global-floating-leaf--right" aria-hidden="true">
        <svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" xmlns="http://www.w3.org/2000/svg">
            <path d="M2 22C2 22 8 20 12 16C16 12 22 2 22 2C22 2 12 8 8 12C4 16 2 22 2 22Z"></path>
            <path d="M2 22L14 10"></path>
        </svg>
    </div>
</body>
</html>
