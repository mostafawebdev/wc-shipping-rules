/**
 * The rule builder: add, remove, reorder, and keep the little summaries honest.
 *
 * The server renders every rule it knows about, so the screen works with this
 * file failing to load; it only adds the editing conveniences.
 */
(function ($) {
    'use strict';

    var list = document.getElementById('wcsr-rules');
    var template = document.getElementById('wcsr-template');
    var addButton = document.getElementById('wcsr-add');
    var empty = document.getElementById('wcsr-empty');
    var counter = 0;

    if (!list || !template || !addButton) {
        return;
    }

    counter = list.querySelectorAll('.wcsr-rule').length;

    function pickerSummary(picker, anyText) {
        var summary = picker.querySelector('[data-role="summary"]');
        var labels = [];

        if (!summary) {
            return;
        }

        picker.querySelectorAll('input[type="checkbox"]:checked').forEach(function (box) {
            labels.push(box.parentNode.textContent.trim());
        });

        if (labels.length === 0) {
            summary.textContent = anyText;
        } else if (labels.length <= 2) {
            summary.textContent = labels.join(', ');
        } else {
            summary.textContent = labels.slice(0, 2).join(', ') + ' +' + (labels.length - 2) + ' more';
        }
    }

    function badgeFor(card) {
        var type = card.querySelector('[data-role="type"]');
        var amount = card.querySelector('[data-role="amount"]');
        var badge = card.querySelector('[data-role="badge"]');

        if (!type || !amount || !badge) {
            return;
        }

        var value = parseFloat(amount.value || '0');
        var text;

        if (type.value === 'free') {
            amount.disabled = true;
            text = 'Free';
        } else {
            amount.disabled = false;

            if (type.value === 'per_kg') {
                text = value + ' per kg';
            } else if (type.value === 'percent') {
                text = value + '% of the subtotal';
            } else {
                text = value + ' flat';
            }
        }

        badge.textContent = text;
    }

    function refresh(card) {
        var pickers = card.querySelectorAll('[data-role="picker"]');

        pickers.forEach(function (picker, index) {
            pickerSummary(picker, index === 0 ? 'Any zone' : 'Any category');
        });

        badgeFor(card);
    }

    function toggleEmpty() {
        if (!empty) {
            return;
        }

        empty.style.display = list.querySelectorAll('.wcsr-rule').length === 0 ? '' : 'none';
    }

    function bind(card) {
        card.addEventListener('change', function (event) {
            if (event.target.closest('[data-role="picker"]') || event.target.closest('.wcsr-charge')) {
                refresh(card);
            }
        });

        card.addEventListener('click', function (event) {
            if (event.target.classList.contains('wcsr-remove')) {
                card.remove();
                toggleEmpty();
            }
        });

        refresh(card);
    }

    addButton.addEventListener('click', function () {
        var html = template.innerHTML
            .replace(/__INDEX__/g, String(counter++))
            .replace(/__ID__/g, 'rule-' + Date.now().toString(36));
        var holder = document.createElement('div');

        holder.innerHTML = html.trim();

        var card = holder.firstElementChild;

        list.appendChild(card);
        bind(card);
        toggleEmpty();
        card.scrollIntoView({ block: 'nearest' });
    });

    list.querySelectorAll('.wcsr-rule').forEach(bind);

    if ($ && $.fn && $.fn.sortable) {
        $(list).sortable({
            items: '.wcsr-rule',
            handle: '.wcsr-handle',
            axis: 'y',
            tolerance: 'pointer',
            cursor: 'move'
        });
    }
})(window.jQuery);
