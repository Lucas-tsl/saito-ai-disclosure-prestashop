/**
 * Saito AI Disclosure : page de configuration (ajout de mentions, aperçu des
 * icônes, champ URL de l'icône personnalisée, couleurs personnalisées).
 */
(function () {
    'use strict';

    function refreshIcon(row) {
        var select = row.querySelector('.saitoaid-icon-select');
        var url = row.querySelector('.saitoaid-icon-url');
        var preview = row.querySelector('.saitoaid-icon-preview');
        if (!select) {
            return;
        }
        var option = select.options[select.selectedIndex];
        var custom = select.value === 'custom';
        if (url) {
            url.hidden = !custom;
        }
        if (preview) {
            var src = custom ? (url ? url.value : '') : (option ? option.getAttribute('data-preview') : '');
            preview.hidden = !src;
            if (src) {
                preview.src = src;
            }
        }
    }

    function refreshColors(form) {
        var custom = false;
        form.querySelectorAll('.saitoaid-variant').forEach(function (select) {
            if (select.value === 'custom') {
                custom = true;
            }
        });
        var box = form.querySelector('.saitoaid-custom-colors');
        if (box) {
            box.hidden = !custom;
        }
    }

    function addRow(form) {
        var rows = form.querySelectorAll('.saitoaid-mention-row');
        var template = form.querySelector('.saitoaid-mention-new');
        if (!template) {
            return;
        }
        var index = rows.length;
        var row = template.cloneNode(true);
        row.querySelectorAll('[name]').forEach(function (field) {
            field.name = field.name.replace(/\[mentions\]\[\d+\]/, '[mentions][' + index + ']');
            if (field.tagName === 'SELECT') {
                field.selectedIndex = field.classList.contains('saitoaid-icon-select') ? 0 : field.selectedIndex;
            } else if (field.type !== 'number') {
                field.value = '';
            }
        });
        row.querySelectorAll('small').forEach(function (small) {
            small.parentNode.removeChild(small);
        });
        template.parentNode.appendChild(row);
        refreshIcon(row);
        var first = row.querySelector('input[type="text"]');
        if (first) {
            first.focus();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('.saitoaid-config');
        if (!form) {
            return;
        }
        form.querySelectorAll('.saitoaid-mention-row').forEach(refreshIcon);
        refreshColors(form);

        form.addEventListener('change', function (event) {
            var row = event.target.closest('.saitoaid-mention-row');
            if (row) {
                refreshIcon(row);
            }
            if (event.target.classList.contains('saitoaid-variant')) {
                refreshColors(form);
            }
        });
        form.addEventListener('click', function (event) {
            if (event.target.closest('.saitoaid-add-row')) {
                event.preventDefault();
                addRow(form);
            }
        });
    });
}());
