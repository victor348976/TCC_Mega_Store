/* ═══════════════════════════════════════════════════════════
   MEGA STORE — Luxury E-Commerce
   JavaScript: Interactions & Animations
   ═══════════════════════════════════════════════════════════ */

(function () {
    'use strict';

    // ─── DOM References ───
    const nlForm       = document.getElementById('newsletter-form');
    const nlFeedback   = document.getElementById('newsletter-feedback');
    const reveals      = document.querySelectorAll('.reveal');

    /* ═════════════════════════════════════════════════════════
       2. REVEAL ON SCROLL (Intersection Observer)
       ═════════════════════════════════════════════════════════ */
    function initRevealObserver() {
        if (!('IntersectionObserver' in window)) {
            // Fallback: show everything immediately
            reveals.forEach(function (el) {
                el.classList.add('is-visible');
            });
            return;
        }

        const observerOptions = {
            root: null,
            rootMargin: '0px 0px -60px 0px',
            threshold: 0.15
        };

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target); // Only animate once
                }
            });
        }, observerOptions);

        reveals.forEach(function (el) {
            observer.observe(el);
        });
    }

    initRevealObserver();


    /* ═════════════════════════════════════════════════════════
       4. NEWSLETTER FORM
       ═════════════════════════════════════════════════════════ */
    if (nlForm) {
        nlForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const emailInput = document.getElementById('newsletter-email');
            const email = emailInput.value.trim();

            if (!email) return;

            // Simple feedback
            nlFeedback.textContent = 'Obrigado! Você receberá nossas novidades em breve.';
            nlFeedback.style.opacity = '1';
            emailInput.value = '';

            // Fade out feedback after 5 seconds
            setTimeout(function () {
                nlFeedback.style.opacity = '0';
                setTimeout(function () {
                    nlFeedback.textContent = '';
                }, 400);
            }, 5000);
        });
    }


    /* ═════════════════════════════════════════════════════════
       5. SMOOTH SCROLL FOR ANCHOR LINKS
       ═════════════════════════════════════════════════════════ */
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const target = document.querySelector(targetId);
            if (!target) return;

            e.preventDefault();

            const headerOffset = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--header-h')) || 72;

            const elementPosition = target.getBoundingClientRect().top + window.scrollY;
            const offsetPosition = elementPosition - headerOffset - 20;

            window.scrollTo({
                top: offsetPosition,
                behavior: 'smooth'
            });
        });
    });


    /* ═════════════════════════════════════════════════════════
       6. HERO PARALLAX-LIKE SUBTLE EFFECT
       ═════════════════════════════════════════════════════════ */
    const heroImage = document.getElementById('hero-image');

    if (heroImage) {
        let parallaxTicking = false;

        window.addEventListener('scroll', function () {
            if (!parallaxTicking) {
                window.requestAnimationFrame(function () {
                    const scrolled = window.scrollY;
                    const heroHeight = window.innerHeight;

                    if (scrolled < heroHeight) {
                        const translateY = scrolled * 0.3;
                        heroImage.style.transform = 'translateY(' + translateY + 'px) scale(1)';
                    }
                    parallaxTicking = false;
                });
                parallaxTicking = true;
            }
        }, { passive: true });
    }


    /* ═════════════════════════════════════════════════════════
       7. PRODUCT CARD IMAGE LAZY FADE-IN
       ═════════════════════════════════════════════════════════ */
    function initImageFadeIn() {
        const productImages = document.querySelectorAll('.product-card__image');

        productImages.forEach(function (img) {
            img.style.opacity = '0';
            img.style.transition = 'opacity 0.8s ease';

            if (img.complete) {
                img.style.opacity = '1';
            } else {
                img.addEventListener('load', function () {
                    img.style.opacity = '1';
                });
            }
        });
    }

    initImageFadeIn();

})();
const Carrinho = document.getElementById('perfil-btn');

if (Carrinho) {
    Carrinho.addEventListener('click', function() {
        window.location.href = '../carrinho.html';
    });
}




// POPUP DE FAVORITOS
const popupFavorito = document.getElementById('popupFavorito');
const popupFavoritoTitulo = document.getElementById('popupFavoritoTitulo');
const popupFavoritoMensagem = document.getElementById('popupFavoritoMensagem');
const popupFavoritoIcone = document.getElementById('popupFavoritoIcone');
const fecharPopupFavorito = document.getElementById('fecharPopupFavorito');

function mostrarPopupFavorito(titulo, mensagem, icone = '!') {
    popupFavoritoTitulo.textContent = titulo;
    popupFavoritoMensagem.textContent = mensagem;
    popupFavoritoIcone.textContent = icone;

    popupFavorito.classList.add('ativo');
    document.body.style.overflow = 'hidden';
}

function fecharModalFavorito() {
    popupFavorito.classList.remove('ativo');
    document.body.style.overflow = '';
}

fecharPopupFavorito.addEventListener('click', fecharModalFavorito);

popupFavorito.addEventListener('click', function(e) {
    if (e.target === popupFavorito) {
        fecharModalFavorito();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && popupFavorito.classList.contains('ativo')) {
        fecharModalFavorito();
    }
});

document.querySelectorAll('.salvar-produto').forEach(botao => {

    botao.addEventListener('click', async function(e) {

        e.preventDefault();
        e.stopPropagation();

        const idProduto = this.dataset.id;

        const dados = new FormData();
        dados.append('acao_salvar', '1');
        dados.append('id_produto', idProduto);

        try {

            const resposta = await fetch(window.location.href, {
                method: 'POST',
                body: dados
            });

            const resultado = await resposta.json();

            if (!resultado.sucesso) {

                if (resultado.login === false) {
                    mostrarPopupFavorito(
                        'Entre na sua conta',
                        'Para adicionar produtos aos favoritos, você precisa estar logado na Mega Store.'
                    );
                    return;
                }

                mostrarPopupFavorito(
                    'Não foi possível',
                    resultado.mensagem || 'Não foi possível salvar o produto.'
                );
                return;
            }

            this.dataset.salvo = resultado.salvo ? '1' : '0';

            this.setAttribute(
                'aria-label',
                resultado.salvo ? 'Remover dos salvos' : 'Salvar produto'
            );

            mostrarPopupFavorito(
                resultado.salvo ? 'Produto salvo!' : 'Produto removido',
                resultado.salvo
                    ? 'O produto foi adicionado à sua lista de favoritos.'
                    : 'O produto foi removido da sua lista de favoritos.',
                resultado.salvo ? '♥' : '✓'
            );

        } catch (erro) {
            console.error(erro);

            mostrarPopupFavorito(
                'Ops! Algo deu errado',
                'Ocorreu um erro ao tentar atualizar seus favoritos.'
            );
        }

    });

});

