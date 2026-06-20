// Custom confirm dialog — works across wire:navigate page swaps
window._confirmCallback = null;

window.confirmAction = function (message, callback) {
    const dialog = document.getElementById('confirm-dialog');
    const msg    = document.getElementById('confirm-message');
    if (!dialog || !msg) return;
    msg.textContent = message;
    dialog.style.display = 'flex';
    window._confirmCallback = callback;
};

window._confirmCancel = function () {
    const dialog = document.getElementById('confirm-dialog');
    if (dialog) dialog.style.display = 'none';
    window._confirmCallback = null;
};

window._confirmOk = function () {
    const dialog = document.getElementById('confirm-dialog');
    if (dialog) dialog.style.display = 'none';
    if (window._confirmCallback) {
        window._confirmCallback();
        window._confirmCallback = null;
    }
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') window._confirmCancel();
});

// ── Global Search ─────────────────────────────────────────────────────────────
let searchTimeout = null;
let searchIndex   = -1;

window.openSearch = function () {
    const modal = document.getElementById('global-search-modal');
    const input = document.getElementById('global-search-input');
    if (!modal || !input) return;
    modal.style.display = 'flex';
    input.value = '';
    document.getElementById('search-results').innerHTML =
        '<div id="search-empty" class="px-4 py-8 text-center text-sm text-neutral-400">Type to search across riders, loans, fuel stations and more...</div>';
    searchIndex = -1;
    setTimeout(() => input.focus(), 50);
};

window.closeSearch = function () {
    const modal = document.getElementById('global-search-modal');
    if (modal) modal.style.display = 'none';
};

window.runSearch = function (query) {
    clearTimeout(searchTimeout);
    if (query.length < 2) {
        document.getElementById('search-results').innerHTML =
            '<div class="px-4 py-8 text-center text-sm text-neutral-400">Type at least 2 characters...</div>';
        return;
    }
    document.getElementById('search-results').innerHTML =
        '<div class="px-4 py-6 text-center text-sm text-neutral-400">Searching...</div>';

    searchTimeout = setTimeout(() => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        fetch('/search?q=' + encodeURIComponent(query), {
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            }
        })
        .then(r => r.json())
        .then(results => renderResults(results, query))
        .catch(() => {
            document.getElementById('search-results').innerHTML =
                '<div class="px-4 py-6 text-center text-sm text-red-500">Search failed. Please try again.</div>';
        });
    }, 250);
};

function renderResults(results, query) {
    const container = document.getElementById('search-results');
    if (!results.length) {
        container.innerHTML = '<div class="px-4 py-8 text-center text-sm text-neutral-400">No results for "' + query + '"</div>';
        return;
    }

    const icons = {
        'users': '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        'credit-card': '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>',
        'building-office-2': '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
        'truck': '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2 2h10l2-2z"/></svg>',
    };

    const typeColors = {
        'Rider': 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
        'Loan': 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
        'Station': 'bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
        'Bike': 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
    };

    container.innerHTML = results.map((r, i) => `
        <a href="${r.url}" onclick="closeSearch()"
            class="search-result flex items-center gap-3 px-4 py-2.5 hover:bg-neutral-50 dark:hover:bg-zinc-800 transition-colors cursor-pointer"
            data-index="${i}">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-neutral-100 dark:bg-zinc-800 text-neutral-500 dark:text-neutral-400">
                ${icons[r.icon] || ''}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-neutral-900 dark:text-white truncate">${r.label}</p>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 truncate">${r.sub}</p>
            </div>
            <span class="shrink-0 rounded-md px-2 py-0.5 text-xs font-medium ${typeColors[r.type] || 'bg-neutral-100 text-neutral-600'}">
                ${r.type}
            </span>
        </a>
    `).join('');

    searchIndex = -1;
}

// Keyboard navigation
document.addEventListener('keydown', function (e) {
    // Open with Ctrl+K or Cmd+K
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const modal = document.getElementById('global-search-modal');
        if (modal && modal.style.display === 'none') {
            window.openSearch();
        } else {
            window.closeSearch();
        }
        return;
    }

    const modal = document.getElementById('global-search-modal');
    if (!modal || modal.style.display === 'none') return;

    const items = document.querySelectorAll('.search-result');

    if (e.key === 'Escape') {
        window.closeSearch();
    } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        searchIndex = Math.min(searchIndex + 1, items.length - 1);
        items.forEach((el, i) => el.classList.toggle('bg-neutral-50', i === searchIndex));
        items[searchIndex]?.scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        searchIndex = Math.max(searchIndex - 1, 0);
        items.forEach((el, i) => el.classList.toggle('bg-neutral-50', i === searchIndex));
        items[searchIndex]?.scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && searchIndex >= 0) {
        items[searchIndex]?.click();
    }
});

// ── Toast Notifications ───────────────────────────────────────────────────────
window._showToast = function (message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const colors = {
        success: 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-700 text-emerald-800 dark:text-emerald-300',
        error:   'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-700 text-red-800 dark:text-red-300',
        info:    'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-700 text-blue-800 dark:text-blue-300',
    };

    const icons = {
        success: '<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
        error:   '<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
        info:    '<svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    };

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto flex items-center gap-3 rounded-xl border px-4 py-3 shadow-lg text-sm font-medium max-w-sm transition-all duration-300 translate-y-2 opacity-0 ${colors[type] || colors.info}`;
    toast.innerHTML = (icons[type] || icons.info) + `<span class="flex-1">${message}</span>
        <button onclick="this.parentElement.remove()" class="ml-2 opacity-60 hover:opacity-100 transition-opacity">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>`;

    container.appendChild(toast);

    // Animate in
    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    });

    // Auto-dismiss after 4 seconds
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
};
