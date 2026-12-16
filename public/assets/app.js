(function () {
  var button = document.querySelector('[data-theme-toggle]');
  var root = document.documentElement;
  function updateLabel() {
    if (!button) return;
    var light = root.getAttribute('data-theme') === 'light';
    button.innerHTML = (light ? '◐' : '☼') + ' <span>' + (light ? 'Mode gelap' : 'Mode terang') + '</span>';
  }
  updateLabel();
  if (button) {
    button.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      root.setAttribute('data-theme', next);
      localStorage.setItem('lisna-theme', next);
      updateLabel();
    });
  }
}());
