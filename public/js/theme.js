(function () {
  const key = "victoria-theme";
  const root = document.documentElement;

  try {
    if (localStorage.getItem(key) === "dark") root.dataset.theme = "dark";
  } catch (error) {
    console.error("Could not read the saved theme preference.", error);
  }

  document.addEventListener("DOMContentLoaded", function () {
    const toggles = [...document.querySelectorAll("[data-theme-toggle]")];
    if (!toggles.length) return;

    const syncToggles = function () {
      toggles.forEach(toggle => {
        toggle.checked = root.dataset.theme === "dark";
      });
    };
    syncToggles();

    toggles.forEach(toggle => toggle.addEventListener("change", function () {
      const theme = toggle.checked ? "dark" : "light";
      if (theme === "dark") root.dataset.theme = "dark";
      else delete root.dataset.theme;

      try {
        localStorage.setItem(key, theme);
      } catch (error) {
        console.error("Could not save the theme preference.", error);
      }
      syncToggles();
    }));
  });
})();
