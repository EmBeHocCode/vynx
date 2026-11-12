(function () {
    'use strict';

    var script = document.currentScript;
    var stylesheet = script && script.getAttribute('data-selection-css');
    if (!window.CKEDITOR || !stylesheet) return;

    // Nội dung trong trình soạn thảo không tự kế thừa màu bôi chọn từ trang quản trị bên ngoài.
    window.CKEDITOR.on('instanceCreated', function (event) {
        event.editor.on('configLoaded', function () {
            var current = event.editor.config.contentsCss;
            var styles = Array.isArray(current) ? current.slice() : (current ? [current] : []);
            if (styles.indexOf(stylesheet) === -1) styles.push(stylesheet);
            event.editor.config.contentsCss = styles;
        });
    });
}());
