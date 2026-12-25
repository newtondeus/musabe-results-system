        </main>
    </div>
</div>

<!-- Toast Notification Container -->
<div id="toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 pointer-events-none no-print"></div>

<script>
    const BASE_URL = <?= json_encode(BASE_URL) ?>;
    const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('-translate-x-full');
        document.getElementById('sidebar-backdrop').classList.toggle('hidden');
    }

    function toggleSubmenu(id, btn) {
        const menu = document.getElementById(id);
        const chevron = btn.querySelector('.chevron');
        if (menu.style.maxHeight && menu.style.maxHeight !== '0px') {
            menu.style.maxHeight = '0px';
            chevron.style.transform = 'rotate(-90deg)';
        } else {
            menu.style.maxHeight = '240px';
            chevron.style.transform = 'rotate(0deg)';
        }
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        if (window.lucide) lucide.createIcons();
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        const bg = type === 'success' ? 'bg-slate-900 text-white' : 'bg-rose-600 text-white';
        const icon = type === 'success' ? 'check-circle-2' : 'alert-circle';
        const iconColor = type === 'success' ? 'text-emerald-400' : 'text-white';
        toast.className = `${bg} px-4 py-2.5 rounded-lg shadow-lg text-xs font-medium flex items-center gap-2 pointer-events-auto transition-all duration-300`;
        toast.innerHTML = `<i data-lucide="${icon}" class="w-4 h-4 ${iconColor}"></i><span></span>`;
        toast.querySelector('span').textContent = message;
        container.appendChild(toast);
        if (window.lucide) lucide.createIcons();
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
        <?php if ($flash): ?>
        showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
        <?php endif; ?>
    });
</script>
</body>
</html>
