// CSS owns positioning; observers provide anchor clearance and sticky elevation.
(() => {
  const navbar = document.querySelector('header.navsurface');
  if (!navbar) return;
  // Reserve the bold active-label width; keep normal labels and dropdown icons intact.
  navbar.querySelectorAll('#nav > a, #nav > button, #nav > details > summary').forEach(item => {
    [...item.childNodes].filter(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim()).forEach(node => {
      const label = document.createElement('span');
      label.className = 'header-nav-label';
      const text = document.createElement('span'), measure = document.createElement('span');
      text.textContent = node.textContent.trim();
      measure.textContent = text.textContent;
      measure.className = 'header-nav-measure';
      measure.setAttribute('aria-hidden', 'true');
      label.append(text, measure);
      node.replaceWith(label);
    });
  });

  const menus = [...navbar.querySelectorAll('#nav details')];
  const closeMenus = except => menus.forEach(menu => {
    if (menu !== except) menu.open = false;
  });
  menus.forEach(menu => {
    menu.name = 'public-navigation';
    menu.addEventListener('toggle', () => {
      if (menu.open) closeMenus(menu);
    });
  });
  document.addEventListener('click', event => {
    if (!event.target.closest('#nav details')) closeMenus();
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const opened = menus.find(menu => menu.open);
    if (opened) {
      closeMenus();
      opened.querySelector('summary').focus();
    }
  }, true);
  const topbar = navbar.previousElementSibling;
  const updateElevation = () => navbar.classList.toggle('is-sticky',
    !!topbar && topbar.getBoundingClientRect().bottom <= 0 &&
    navbar.getBoundingClientRect().top <= 0,
  );
  const measure = () => {
    document.documentElement.style.setProperty(
      '--navigation-height', `${navbar.getBoundingClientRect().height}px`,
    );
    updateElevation();
  };
  const resizeObserver = new ResizeObserver(measure);
  resizeObserver.observe(navbar);
  if (topbar) {
    resizeObserver.observe(topbar);
    new IntersectionObserver(updateElevation, { threshold: [0, 1] }).observe(topbar);
  }
  measure();
})();
