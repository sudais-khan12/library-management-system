document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    var toggleBtn = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // Dark mode toggle
    var themeToggle = document.getElementById('themeToggle');
    var themeIcon = document.getElementById('themeIcon');
    function syncThemeIcon() {
        if (!themeIcon) return;
        var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        themeIcon.classList.toggle('fa-moon', !isDark);
        themeIcon.classList.toggle('fa-sun', isDark);
    }
    syncThemeIcon();
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
            syncThemeIcon();
        });
    }

    // Confirm before any destructive action
    document.querySelectorAll('.confirm-action').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var msg = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Auto-init DataTables on any table with the .data-table class
    if (window.jQuery && jQuery.fn.dataTable) {
        jQuery('.data-table').DataTable({
            pageLength: 10,
            lengthChange: false,
            language: { search: '', searchPlaceholder: 'Search...' },
        });
    }

    // Notification dropdown - load on open
    var notifToggle = document.querySelector('[data-bs-toggle="dropdown"] .fa-bell');
    if (notifToggle) {
        var notifButton = notifToggle.closest('button');
        notifButton.addEventListener('click', loadNotifications, { once: true });
    }

});

function loadNotifications() {
    var list = document.getElementById('notifList');
    if (!list) return;
    fetch(window.BASE_URL + '/api/notifications.php')
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.length) {
                list.innerHTML = '<div class="text-muted small px-2 py-3 text-center">No notifications</div>';
                return;
            }
            list.innerHTML = data.map(function (n) {
                var cls = n.is_read == 0 ? 'fw-semibold' : '';
                return '<a class="dropdown-item small py-2 ' + cls + '" href="' + (n.link || '#') + '">' + n.message + '<div class="text-muted" style="font-size:0.72rem">' + n.created_at + '</div></a>';
            }).join('<hr class="dropdown-divider my-1">');
        })
        .catch(function () {
            list.innerHTML = '<div class="text-muted small px-2 py-3 text-center">Could not load notifications</div>';
        });
}
