/**
 * assets/js/admin.js — Skrypty panelu administracyjnego
 */

'use strict';

/* ======== SIDEBAR TOGGLE (mobile) ======== */
const AdminSidebar = (() => {
  const init = () => {
    const btn     = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    if (!btn || !sidebar) return;

    btn.addEventListener('click', () => {
      sidebar.classList.toggle('admin-sidebar--open');
    });

    // Zamknij po kliknięciu poza na mobile
    document.addEventListener('click', (e) => {
      if (window.innerWidth > 768) return;
      if (!sidebar.contains(e.target) && !btn.contains(e.target)) {
        sidebar.classList.remove('admin-sidebar--open');
      }
    });
  };
  return { init };
})();

/* ======== CONFIRM DELETE ======== */
const ConfirmDelete = (() => {
  const init = () => {
    // Już obsługiwane przez inline onsubmit w HTML,
    // ale można rozszerzyć o modal tutaj
  };
  return { init };
})();

/* ======== AUTO-SUBMIT select (status change) ======== */
// Już obsługiwane przez onchange="this.form.submit()" w HTML

/* ======== CHAR COUNTER dla textarea ======== */
const CharCounter = (() => {
  const init = () => {
    document.querySelectorAll('textarea[maxlength]').forEach(ta => {
      const max     = parseInt(ta.getAttribute('maxlength'), 10);
      const counter = document.createElement('small');
      counter.style.cssText = 'display:block;text-align:right;color:var(--text-muted);margin-top:.3em;';
      ta.parentElement.appendChild(counter);
      const update = () => { counter.textContent = `${ta.value.length}/${max}`; };
      ta.addEventListener('input', update);
      update();
    });
  };
  return { init };
})();

/* ======== TABLE ROW HIGHLIGHT ======== */
const TableHighlight = (() => {
  const init = () => {
    document.querySelectorAll('.admin-table tbody tr').forEach(row => {
      row.addEventListener('mouseenter', () => { row.style.background = 'rgba(255,255,255,.025)'; });
      row.addEventListener('mouseleave', () => { row.style.background = ''; });
    });
  };
  return { init };
})();

/* ======== INIT ======== */
document.addEventListener('DOMContentLoaded', () => {
  AdminSidebar.init();
  ConfirmDelete.init();
  CharCounter.init();
  TableHighlight.init();
});
