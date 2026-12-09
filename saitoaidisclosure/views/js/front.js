/**
 * Saito AI Disclosure : étiquettes sur les images produit signalées.
 *
 * Le thème affiche les images comme il l'entend (fiche, listes, carrousels,
 * aperçu rapide) : plutôt que de modifier ses gabarits, on repère les images
 * produit par leur URL PrestaShop (/1234-large_default/nom.jpg) et on pose
 * l'étiquette dans leur conteneur. Suit les changements d'image (vignettes
 * de la fiche, chargement différé, déclinaisons) via MutationObserver.
 *
 * L'étiquette est en position absolue : elle ne décale pas la mise en page.
 */
(function () {
    'use strict';

    // Les données sont imprimées par displayBeforeBodyClosingTag, après le
    // JavaScript du thème : elles ne sont lues qu'une fois la page analysée,
    // dans start().
    var labels = {};
    var minWidth = 0;
    var LABEL_CLASS = 'saito-ai-disclosure-image-label';
    var BOX_CLASS = 'saito-ai-disclosure-has-label';

    var friendly = /\/(\d+)-[a-z0-9_]+\/[^/?#]+\.(?:jpe?g|png|webp|gif|avif)(?:[?#]|$)/i;
    var raw = /\/img\/p\/(?:\d\/)+(\d+)(?:-[a-z0-9_]+)?\.(?:jpe?g|png|webp|gif|avif)(?:[?#]|$)/i;

    function imageId(url) {
        if (!url) {
            return 0;
        }
        var m = friendly.exec(url) || raw.exec(url);
        return m ? parseInt(m[1], 10) : 0;
    }

    function idOf(img) {
        return imageId(img.currentSrc) ||
            imageId(img.getAttribute('src')) ||
            imageId(img.getAttribute('data-src')) ||
            imageId(img.getAttribute('data-full-size-image-url'));
    }

    function boxOf(img) {
        var box = img.parentElement;
        if (box && box.tagName === 'PICTURE') {
            box = box.parentElement;
        }
        return box;
    }

    function ownLabel(box) {
        for (var i = 0; i < box.children.length; i++) {
            if (box.children[i].classList && box.children[i].classList.contains(LABEL_CLASS)) {
                return box.children[i];
            }
        }
        return null;
    }

    function apply(img) {
        var box = boxOf(img);
        if (!box) {
            return;
        }
        var id = idOf(img);
        var current = ownLabel(box);

        if (!id || !labels[id]) {
            if (current) {
                current.parentNode.removeChild(current);
            }
            return;
        }
        var width = img.getBoundingClientRect().width;
        if (!width) {
            // Image masquée ou pas encore chargée : nouvel essai au chargement.
            if (!img.complete) {
                img.addEventListener('load', function () { apply(img); }, { once: true });
            }
            return;
        }
        if (minWidth && width < minWidth) {
            if (current) {
                current.parentNode.removeChild(current);
            }
            return;
        }
        if (current && current.getAttribute('data-saitoaid-image') === String(id)) {
            return;
        }
        if (current) {
            current.parentNode.removeChild(current);
        }
        var holder = document.createElement('div');
        holder.innerHTML = labels[id];
        var label = holder.firstElementChild;
        if (!label) {
            return;
        }
        label.setAttribute('data-saitoaid-image', String(id));
        box.classList.add(BOX_CLASS);
        // Certains thèmes forcent « position: static » sur ce conteneur avec un
        // sélecteur plus fort que le nôtre (carrousel mobile, par exemple) :
        // l'étiquette partirait alors se placer ailleurs dans la page.
        if (window.getComputedStyle(box).position === 'static') {
            box.style.position = 'relative';
        }
        box.appendChild(label);
    }

    function applyAll() {
        var images = document.getElementsByTagName('img');
        for (var i = 0; i < images.length; i++) {
            apply(images[i]);
        }
    }

    var pending = false;
    function schedule() {
        if (pending) {
            return;
        }
        pending = true;
        window.requestAnimationFrame(function () {
            pending = false;
            applyAll();
        });
    }

    function readData() {
        var source = document.getElementById('saito-ai-disclosure-images');
        if (!source) {
            return false;
        }
        var data;
        try {
            data = JSON.parse(source.textContent);
        } catch (e) {
            return false;
        }
        labels = (data && data.labels) || {};
        minWidth = (data && data.minWidth) || 0;
        return true;
    }

    function start() {
        if (!readData()) {
            return;
        }
        applyAll();
        if (window.MutationObserver) {
            new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var target = mutations[i].target;
                    // Nos propres étiquettes ne relancent pas l'analyse.
                    if (target.classList && target.classList.contains(LABEL_CLASS)) {
                        continue;
                    }
                    schedule();
                    return;
                }
            }).observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['src', 'srcset', 'data-src']
            });
        }
        window.addEventListener('resize', schedule);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
