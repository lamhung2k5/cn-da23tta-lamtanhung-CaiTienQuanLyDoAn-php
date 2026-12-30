// CSS owns positioning; observers provide anchor clearance and sticky elevation.
(() => {
  const navbar = document.querySelector('header.navsurface');
  if (!navbar) return;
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
