(function () {
  let theme = 'light';
  try {
    const saved = localStorage.getItem('ivocab.theme.v1');
    theme = saved === 'dark' || saved === 'light'
      ? saved
      : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  } catch (_) {}

  document.documentElement.dataset.theme = theme;
  const color = document.querySelector('meta[name="theme-color"]');
  if (color) color.content = theme === 'dark' ? '#10111a' : '#f4f5fa';
})();
