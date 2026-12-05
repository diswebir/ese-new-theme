/**
 * Project editor: media picker for the five gallery slots (MBX-03).
 *
 * Moved out of inline markup in ProjectMetaboxes so the admin page can be
 * served under a Content-Security-Policy and the script is cached once.
 */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    var box = document.querySelector('.es-project-metabox');
    if (!box) {
        return;
    }

    box.querySelectorAll('.es-select-img').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var key = this.dataset.key;
            var input = document.getElementById('input-' + key);
            var previewBox = document.getElementById('preview-box-' + key);
            var card = this.closest('.es-project-img-card');
            var remBtn = card ? card.querySelector('.es-remove-img') : null;

            if (typeof wp === 'undefined' || !wp.media) {
                return;
            }

            var frame = wp.media({
                title: 'انتخاب تصویر گالری',
                library: { type: 'image' },
                button: { text: 'انتخاب' },
                multiple: false
            });

            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                if (input) {
                    input.value = attachment.id || '';
                }
                if (previewBox && attachment.url) {
                    previewBox.innerHTML = '';
                    var img = document.createElement('img');
                    img.src = attachment.url;
                    img.alt = '';
                    img.style.cssText = 'width:100%; height:100%; object-fit:cover;';
                    previewBox.appendChild(img);
                }
                if (remBtn) {
                    remBtn.style.display = 'inline-block';
                }
            });

            frame.open();
        });
    });

    box.querySelectorAll('.es-remove-img').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var key = this.dataset.key;
            var input = document.getElementById('input-' + key);
            var previewBox = document.getElementById('preview-box-' + key);

            if (input) {
                input.value = '';
            }
            if (previewBox) {
                previewBox.innerHTML = '';
                var sp = document.createElement('span');
                sp.style.cssText = 'color:#94a3b8; font-size:12px;';
                sp.textContent = 'بدون تصویر';
                previewBox.appendChild(sp);
            }
            this.style.display = 'none';
        });
    });
});
