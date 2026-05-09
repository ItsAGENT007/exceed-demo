/* ============================================
   EXCEED ADMIN PANEL — admin.js
   ============================================ */

'use strict';

(function () {

  /* ============================================
     SIDEBAR (Mobile)
     ============================================ */
  function initSidebar() {
    const toggle  = document.getElementById('mobileMenuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!toggle || !sidebar || !overlay) return;

    function openSidebar() {
      sidebar.classList.add('open');
      overlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      sidebar.classList.remove('open');
      overlay.classList.remove('active');
      document.body.style.overflow = '';
    }

    toggle.addEventListener('click', () =>
      sidebar.classList.contains('open') ? closeSidebar() : openSidebar()
    );

    overlay.addEventListener('click', closeSidebar);

    // Close on nav link click (mobile)
    sidebar.querySelectorAll('.sidebar-link').forEach(link =>
      link.addEventListener('click', () => {
        if (window.innerWidth <= 768) closeSidebar();
      })
    );

    window.addEventListener('resize', () => {
      if (window.innerWidth > 768) closeSidebar();
    });
  }

  /* ============================================
     MODALS
     ============================================ */
  function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('active');
  }

  function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('active');
  }

  // Close modal on backdrop click
  function initModalBackdrop() {
    document.addEventListener('click', (e) => {
      if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
      }
    });
  }

  // Expose globally so PHP-rendered onclick handlers can use them
  window.openModal   = openModal;
  window.closeModal  = closeModal;

  window.openEditAchievementModal = function(ach) {
    document.getElementById('edit_ach_id').value          = ach.id          || '';
    document.getElementById('edit_ach_title').value       = ach.title       || '';
    document.getElementById('edit_ach_tournament').value  = ach.tournament  || '';
    document.getElementById('edit_ach_placement').value   = ach.placement   || '';
    document.getElementById('edit_ach_date').value        = ach.date        || '';
    document.getElementById('edit_ach_description').value = ach.description || '';
    openModal('editAchievementModal');
  };

  window.closeEditAchievementModal = () => closeModal('editAchievementModal');

  window.openEditTournamentModal = function(t) {
    document.getElementById('edit_tournament_id').value        = t.id    || '';
    document.getElementById('edit_tournament_title').value     = t.title || '';
    document.getElementById('edit_tournament_date').value      = t.date  || '';
    document.getElementById('edit_tournament_video_url').value = '';
    openModal('editTournamentModal');
  };

  window.closeEditTournamentModal = () => closeModal('editTournamentModal');

  window.openEditNewsModal = function(n) {
    document.getElementById('edit_news_id').value       = n.id       || '';
    document.getElementById('edit_news_title').value    = n.title    || '';
    document.getElementById('edit_news_category').value = n.category || 'UPDATE';
    document.getElementById('edit_news_date').value     = n.date     || '';
    document.getElementById('edit_news_content').value  = n.content  || '';
    openModal('editNewsModal');
  };

  window.closeEditNewsModal = () => closeModal('editNewsModal');

  window.openEditSponsorModal = function(s) {
    document.getElementById('edit_sponsor_id').value   = s.id   || '';
    document.getElementById('edit_sponsor_name').value = s.name || '';
    document.getElementById('edit_sponsor_url').value  = s.url  || '';
    openModal('editSponsorModal');
  };

  window.closeEditSponsorModal = () => closeModal('editSponsorModal');

  window.openResetPasswordModal = function(username) {
    document.getElementById('reset_username').value = username;
    openModal('resetPasswordModal');
  };

  window.closeResetPasswordModal = () => closeModal('resetPasswordModal');

  /* ============================================
     ROSTER — Edit & Add Player Modals
     ============================================ */
  window.openEditModal = function(p) {
    document.getElementById('edit_id').value          = p.id               || '';
    document.getElementById('edit_ign').value         = p.ign              || '';
    document.getElementById('edit_realname').value    = p.real_name        || '';
    document.getElementById('edit_job').value         = p.job              || 'player';
    document.getElementById('edit_division').value    = p.division         || 'warfare';
    document.getElementById('edit_country').value     = p.country          || '';
    document.getElementById('edit_instagram').value   = p.social_instagram || '';
    document.getElementById('edit_twitter').value     = p.social_twitter   || '';
    document.getElementById('edit_tiktok').value      = p.social_tiktok    || '';
    document.getElementById('edit_twitch').value      = p.social_twitch    || '';
    document.getElementById('edit_bio').value         = p.bio              || '';

    const achArr = Array.isArray(p.achievements) ? p.achievements : [];
    document.getElementById('edit_achievements').value =
      achArr.map(a => a.title + (a.year ? '|' + a.year : '')).join('\n');

    openModal('editModal');
  };

  window.closeEditModal     = () => closeModal('editModal');
  window.openAddPlayerModal = () => openModal('addPlayerModal');
  window.closeAddPlayerModal= () => closeModal('addPlayerModal');

  /* ============================================
     ROSTER TABLE — Client-Side Filtering,
     Search, Drag-and-Drop, Select, Mass Delete
     ============================================ */
  function initRosterTable() {
    const tbody = document.getElementById('rosterSortable');
    if (!tbody) return;

    // Collect all rows data from DOM on load
    let allRows = Array.from(tbody.querySelectorAll('.sortable-row'));
    let currentFilter = 'all';
    let currentSearch = '';

    /* ---- Search ---- */
    const searchInput   = document.getElementById('searchInput');
    const clearSearchBtn= document.getElementById('clearSearchBtn');

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        currentSearch = this.value.toLowerCase().trim();
        clearSearchBtn.style.display = currentSearch ? 'inline-block' : 'none';
        renderRows();
      });
    }

    if (clearSearchBtn) {
      clearSearchBtn.addEventListener('click', function () {
        searchInput.value = '';
        currentSearch = '';
        this.style.display = 'none';
        renderRows();
      });
    }

    /* ---- Filter ---- */
    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.addEventListener('click', function () {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentFilter = this.dataset.filter;
        renderRows();
      });
    });

    /* ---- Render ---- */
    function renderRows() {
      allRows.forEach(row => {
        const division = row.dataset.division || 'warfare';
        const job      = row.dataset.job || '';
        const ign      = row.dataset.ign || '';
        const realname = row.dataset.realname || '';

        const staffJobs = ['analyst', 'coach', 'manager'];
        const isStaff   = staffJobs.includes(job);

        const filterMatch =
          currentFilter === 'all' ||
          (currentFilter === 'staff' && isStaff) ||
          (!isStaff && division === currentFilter);

        const searchMatch =
          !currentSearch ||
          ign.includes(currentSearch) ||
          realname.includes(currentSearch);

        row.style.display = (filterMatch && searchMatch) ? '' : 'none';
      });
    }

    /* ---- Drag to reorder ---- */
    let draggedRow = null;

    function makeDraggable() {
      allRows = Array.from(tbody.querySelectorAll('.sortable-row'));
      allRows.forEach(row => {
        row.setAttribute('draggable', true);
        row.addEventListener('dragstart', function (e) {
          draggedRow = this;
          this.classList.add('dragging');
          e.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', function () {
          this.classList.remove('dragging');
          draggedRow = null;
          allRows = Array.from(tbody.querySelectorAll('.sortable-row'));
        });
        row.addEventListener('dragover', e => e.preventDefault());
        row.addEventListener('drop', function (e) {
          e.preventDefault();
          if (draggedRow && draggedRow !== this) {
            const children = Array.from(tbody.children);
            const di = children.indexOf(draggedRow);
            const ti = children.indexOf(this);
            if (di < ti) tbody.insertBefore(draggedRow, this.nextSibling);
            else         tbody.insertBefore(draggedRow, this);
          }
        });
      });
    }

    makeDraggable();

    /* ---- Save order ---- */
    document.getElementById('saveOrderBtn')?.addEventListener('click', function () {
      const rows  = Array.from(tbody.querySelectorAll('.sortable-row'));
      const order = rows.map(r => r.dataset.id);
      if (!order.length) { showNotification('No rows to save', 'error'); return; }

      fetch('index.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'update_order=1&roster_order_json=' + encodeURIComponent(JSON.stringify(order)),
      })
        .then(r => r.text())
        .then(text => {
          if (text.trim() === 'success') showNotification('Order saved!', 'success');
          else showNotification('Failed to save', 'error');
        })
        .catch(() => showNotification('Error saving order', 'error'));
    });

    /* ---- Select all / delete selected ---- */
    const selectAllCb  = document.getElementById('selectAllCheckbox');
    const selectAllBtn = document.getElementById('selectAllBtn');
    const deleteSelBtn = document.getElementById('deleteSelectedBtn');

    selectAllCb?.addEventListener('change', function () {
      tbody.querySelectorAll('.delete-checkbox').forEach(cb => cb.checked = this.checked);
    });

    selectAllBtn?.addEventListener('click', function () {
      const cbs = Array.from(tbody.querySelectorAll('.delete-checkbox'));
      const all = cbs.every(cb => cb.checked);
      cbs.forEach(cb => cb.checked = !all);
      if (selectAllCb) selectAllCb.checked = !all;
      this.textContent = all ? 'Select All' : 'Deselect All';
    });

    deleteSelBtn?.addEventListener('click', function () {
      const selected = Array.from(tbody.querySelectorAll('.delete-checkbox:checked'))
        .map(cb => cb.value);
      if (!selected.length) { showNotification('No players selected', 'error'); return; }
      if (!confirm(`Delete ${selected.length} player(s)?`)) return;

      fetch('index.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'mass_delete=1&delete_ids_json=' + encodeURIComponent(JSON.stringify(selected)),
      })
        .then(r => r.text())
        .then(text => {
          if (text.trim() === 'success') {
            selected.forEach(id => {
              const row = tbody.querySelector(`.sortable-row[data-id="${id}"]`);
              if (row) row.remove();
            });
            allRows = Array.from(tbody.querySelectorAll('.sortable-row'));
            showNotification('Deleted!', 'success');
          } else {
            showNotification('Failed to delete', 'error');
          }
        })
        .catch(() => showNotification('Error deleting', 'error'));
    });

    /* ---- Add player button ---- */
    document.getElementById('openAddPlayerModalBtn')?.addEventListener('click', openAddPlayerModal);

    renderRows();
  }

  /* ============================================
     NOTIFICATION TOAST
     ============================================ */
  function showNotification(msg, type) {
    const el = document.createElement('div');
    el.className = `notification ${type}`;
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 3000);
  }

  window.showNotification = showNotification;

  /* ============================================
     INIT
     ============================================ */
  function init() {
    initSidebar();
    initModalBackdrop();
    initRosterTable();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();