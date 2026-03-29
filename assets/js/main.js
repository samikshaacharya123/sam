// Gharsahayogi UI helpers (small, framework-free)
(() => {
  // 1) Auto-dismiss Bootstrap alerts after a few seconds
  const alerts = document.querySelectorAll('.alert');
  if (alerts.length) {
    setTimeout(() => {
      alerts.forEach(a => {
        a.classList.add('fade');
        a.classList.add('show');
      });
    }, 4500);
  }

  // 2) Mark active navbar link based on current path
  const path = window.location.pathname.replace(/\/+$/, '');
  const navLinks = document.querySelectorAll('.navbar .nav-link[href]');
  navLinks.forEach(link => {
    try {
      const href = new URL(link.getAttribute('href'), window.location.origin).pathname.replace(/\/+$/, '');
      if (href && (href === path || (href !== '/gharsahayogi/index.php' && path.startsWith(href)))) {
        link.classList.add('active');
      }
    } catch (_) {}
  });

  // 3) Rating widget enhancement (optional)
  // If you add a rating UI using radio buttons inside .gh-rating-input,
  // this enables keyboard focus outline via Bootstrap focus ring.
  const ratingGroups = document.querySelectorAll('.gh-rating-input');
  ratingGroups.forEach(group => {
    group.addEventListener('keydown', (e) => {
      const keys = ['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'];
      if (!keys.includes(e.key)) return;
      const inputs = Array.from(group.querySelectorAll('input[type="radio"]'));
      const current = inputs.findIndex(i => i.checked);
      if (current === -1) return;
      e.preventDefault();
      const dir = (e.key === 'ArrowLeft' || e.key === 'ArrowDown') ? -1 : 1;
      const next = Math.max(0, Math.min(inputs.length - 1, current + dir));
      inputs[next].checked = true;
      inputs[next].dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
})();

