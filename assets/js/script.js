// Mobile nav toggle
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('menuToggle');
    var nav = document.getElementById('topnav');
    if (btn && nav) {
        btn.addEventListener('click', function () {
            nav.classList.toggle('open');
        });
    }

    // Live countdown for any element with data-penalty-until="<unix-timestamp>"
    document.querySelectorAll('[data-penalty-until]').forEach(function (el) {
        var endTs = parseInt(el.getAttribute('data-penalty-until'), 10);
        if (!endTs) return;
        function tick() {
            var now = Math.floor(Date.now() / 1000);
            var diff = endTs - now;
            if (diff <= 0) {
                // Reload to lift penalty
                location.reload();
                return;
            }
            var m = Math.floor(diff / 60);
            var s = diff % 60;
            el.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        }
        tick();
        setInterval(tick, 1000);
    });

    // Quiz option selection visual
    document.querySelectorAll('.quiz-options input[type=radio]').forEach(function (r) {
        r.addEventListener('change', function () {
            this.closest('.quiz-options').querySelectorAll('.quiz-option').forEach(function (lab) {
                lab.classList.remove('selected');
            });
            if (this.checked) this.closest('.quiz-option').classList.add('selected');
        });
    });

    // Toggle parola
    document.querySelectorAll('.pwd-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var t = document.getElementById(this.dataset.target);
            if (!t) return;
            if (t.type === 'password' || t.dataset.hidden === '1') {
                if (t.tagName === 'INPUT') t.type = 'text';
                else { t.textContent = t.dataset.real || t.textContent; t.dataset.hidden = '0'; }
                this.textContent = 'Ascunde';
            } else {
                if (t.tagName === 'INPUT') t.type = 'password';
                else { t.dataset.real = t.textContent; t.textContent = '••••••'; t.dataset.hidden = '1'; }
                this.textContent = 'Afișează';
            }
        });
    });

    // Add member button (registration form)
    var addBtn = document.getElementById('addMemberBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            var container = document.getElementById('membersContainer');
            var blocks = container.querySelectorAll('.member-block');
            if (blocks.length >= 3) return;
            var idx = blocks.length + 1;
            var tpl = document.getElementById('memberTemplate').innerHTML
                .replaceAll('{{IDX}}', idx);
            container.insertAdjacentHTML('beforeend', tpl);
            updateAddBtn();
        });
    }
    function updateAddBtn() {
        if (!addBtn) return;
        var count = document.querySelectorAll('#membersContainer .member-block').length;
        addBtn.style.display = count >= 3 ? 'none' : '';
    }
    document.addEventListener('click', function (e) {
        if (e.target.classList && e.target.classList.contains('remove-member')) {
            var block = e.target.closest('.member-block');
            if (block && document.querySelectorAll('#membersContainer .member-block').length > 1) {
                block.remove();
                // Renumber
                document.querySelectorAll('#membersContainer .member-block').forEach(function (b, i) {
                    b.querySelector('.member-num').textContent = (i + 1);
                });
                updateAddBtn();
            }
        }
    });
});
