try {
  document.documentElement.dataset.theme =
    localStorage.getItem("tvu-theme") || "light";
} catch (e) {}
