/* Native admin controls; no frontend framework or jQuery. */
(() => {
  const root = document.querySelector('.es-center');
  if (!root) return;
  root.querySelector('[data-es-settings-search]')?.addEventListener('input', (event) => {
    const query = event.target.value.trim().toLocaleLowerCase('fa');
    root.querySelectorAll('[data-es-setting]').forEach((row) => {
      row.hidden = !row.textContent.toLocaleLowerCase('fa').includes(query) && !row.querySelector('textarea')?.value.toLocaleLowerCase('fa').includes(query);
    });
  });
  root.addEventListener('click', (event) => {
    const move = event.target.closest('[data-move]');
    if (move) {
      const row = move.closest('li');
      const sibling = move.dataset.move === '-1' ? row.previousElementSibling : row.nextElementSibling;
      if (sibling) move.dataset.move === '-1' ? sibling.before(row) : sibling.after(row);
      move.focus();
    }
    const reset = event.target.closest('[data-es-default]');
    if (reset) {
      const input = document.getElementById(reset.dataset.esDefault);
      if (input) {
        const value = JSON.parse(reset.dataset.value);
        if (input.type === 'checkbox') input.checked = value;
        else input.value = value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        const list = reset.closest('[data-es-setting]').querySelector('[data-es-order]');
        JSON.parse(reset.dataset.value).forEach((key) => {
          const row = Array.from(list.children).find((item) => item.querySelector('input').value === key);
          if (row) list.append(row);
        });
      }
    }
    const media = event.target.closest('[data-es-setting-media]');
    if (media && window.wp?.media) {
      const frame = window.wp.media({ multiple: false });
      frame.on('select', () => {
        document.getElementById(media.dataset.esSettingMedia).value = frame.state().get('selection').first().toJSON().url;
      });
      frame.open();
    }
    if (event.target.closest('[data-es-confirm]') && !window.confirm('تنظیمات فعلی جایگزین می‌شود. ادامه می‌دهید؟')) event.preventDefault();
  });
})();
