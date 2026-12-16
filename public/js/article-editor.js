/* Quill (BSD) article editor. No API key. Copies HTML back into the textarea. */
(function () {
    function syncOne(textarea) {
        var quill = textarea._ecospotQuill;
        if (!quill) {
            return;
        }
        var html = quill.root.innerHTML;
        if (html === '<p><br></p>') {
            html = '';
        }
        textarea.value = html;
    }

    window.syncArticleEditor = function () {
        document.querySelectorAll('textarea.article-content-editor').forEach(syncOne);
    };

    function mount(textarea) {
        if (textarea._ecospotQuill || typeof Quill === 'undefined') {
            return;
        }
        var holder = document.createElement('div');
        holder.className = 'article-quill';
        textarea.style.display = 'none';
        textarea.parentNode.insertBefore(holder, textarea.nextSibling);

        var quill = new Quill(holder, {
            theme: 'snow',
            modules: {
                toolbar: {
                    container: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ align: [] }],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['link', 'image'],
                        ['clean']
                    ],
                    handlers: {
                        image: function () {
                            var input = document.createElement('input');
                            input.type = 'file';
                            input.accept = 'image/png,image/jpeg,image/gif,image/webp';
                            input.click();
                            input.addEventListener('change', function () {
                                var file = input.files && input.files[0];
                                var uploadUrl = window.ECOSPOT_EDITOR_UPLOAD;
                                if (!file || !uploadUrl) {
                                    return;
                                }
                                var body = new FormData();
                                body.append('file', file);
                                fetch(uploadUrl, { method: 'POST', body: body, credentials: 'same-origin' })
                                    .then(function (res) { return res.json(); })
                                    .then(function (data) {
                                        var url = data.url || data.location;
                                        if (!url) {
                                            return;
                                        }
                                        var range = quill.getSelection(true);
                                        quill.insertEmbed(range ? range.index : 0, 'image', url, 'user');
                                    });
                            });
                        }
                    }
                }
            }
        });

        var initial = textarea.value || '';
        if (initial.trim() !== '') {
            if (initial.indexOf('<') === -1) {
                quill.setText(initial);
            } else {
                quill.clipboard.dangerouslyPasteHTML(initial);
            }
        }

        textarea._ecospotQuill = quill;
        quill.on('text-change', function () { syncOne(textarea); });
        syncOne(textarea);
    }

    function boot() {
        document.querySelectorAll('textarea.article-content-editor').forEach(mount);
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () { window.syncArticleEditor(); });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
