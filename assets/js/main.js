/**
 * Sankalp Visual Studio - Master Client Script
 * Global UI, Modal Controller, Notification Engine & Persona Switcher
 */

document.addEventListener('DOMContentLoaded', () => {
  // Mobile Sidebar Toggle
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('-translate-x-full');
    });
  }

  // Auto-dismiss alerts after 4s
  const alerts = document.querySelectorAll('.auto-dismiss');
  alerts.forEach(el => {
    setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 300);
    }, 4000);
  });

  // Global ESC key listener to close any open modal
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const openModals = document.querySelectorAll('[id$="Modal"]:not(.hidden), #studioModal:not(.hidden)');
      openModals.forEach(m => {
        closeModal(m.id);
      });
    }
  });
});

// GLOBAL MODAL CONTROLLERS
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
  } else {
    console.warn('Modal not found: ' + modalId);
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    
    // Auto-pause any video playing inside the closed modal
    const video = modal.querySelector('video');
    if (video) {
      video.pause();
    }
  }
}

// Global Task Details Quick View
function openTaskDetails(task) {
  if (!task) return;
  const modal = document.getElementById('taskDetailsModal');
  if (modal) {
    // Populate details modal if present
    const codeEl = modal.querySelector('.task-code');
    const titleEl = modal.querySelector('.task-title');
    const descEl = modal.querySelector('.task-desc');
    const editorEl = modal.querySelector('.task-editor');
    const deadlineEl = modal.querySelector('.task-deadline');
    const statusEl = modal.querySelector('.task-status');

    if (codeEl) codeEl.textContent = task.task_code || '';
    if (titleEl) titleEl.textContent = task.title || task.task_name || 'Task';
    if (descEl) descEl.textContent = task.description || 'No description provided.';
    if (editorEl) editorEl.textContent = task.editor_name || 'Unassigned';
    if (deadlineEl) deadlineEl.textContent = task.deadline || '';
    if (statusEl) statusEl.textContent = (task.status || '').replace(/_/g, ' ');

    openModal('taskDetailsModal');
  } else {
    // Redirect cleanly to task in tasks table
    window.location.href = 'tasks.php?search=' + encodeURIComponent(task.task_code || task.task_name || '');
  }
}

// Toast notification helper
function showStudioToast(message, type = 'success') {
  const container = document.getElementById('toastContainer') || (() => {
    const c = document.createElement('div');
    c.id = 'toastContainer';
    c.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none';
    document.body.appendChild(c);
    return c;
  })();

  const toast = document.createElement('div');
  const isError = type === 'error';
  toast.className = `pointer-events-auto px-4 py-3 rounded-xl border text-xs font-medium shadow-2xl flex items-center gap-3 transition-all duration-300 transform translate-y-3 opacity-0 ${
    isError 
      ? 'bg-red-950/90 border-red-500/40 text-red-200' 
      : 'bg-slate-900/95 border-blue-500/40 text-sky-200'
  }`;
  toast.innerHTML = `
    <span class="w-2 h-2 rounded-full ${isError ? 'bg-red-400' : 'bg-blue-400'} animate-ping"></span>
    <span>${message}</span>
  `;
  container.appendChild(toast);

  requestAnimationFrame(() => {
    toast.classList.remove('translate-y-3', 'opacity-0');
  });

  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-3');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

// Quick Persona Switcher (Demo evaluator tool)
function switchPersona(userId) {
  fetch('api.php?action=switch_user&user_id=' + userId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showStudioToast('Switched persona to: ' + data.user.name);
        setTimeout(() => window.location.reload(), 300);
      } else {
        showStudioToast('Failed to switch persona', 'error');
      }
    })
    .catch(() => {
      window.location.reload();
    });
}
