/* Relay help widget: <script src="https://your-relay/widget.js?key=..." async></script> */
(function () {
    var script = document.currentScript;
    var source = new URL(script.src);
    var key = source.searchParams.get('key');
    if (!key || !/^[A-Za-z0-9]+$/.test(key)) return;

    var frame = document.createElement('iframe');
    frame.src = source.origin + '/widget/' + key;
    frame.title = 'Help';
    frame.style.cssText = 'position:fixed;bottom:84px;right:20px;width:360px;max-width:calc(100vw - 40px);height:520px;max-height:calc(100vh - 120px);border:1px solid #ddd;border-radius:16px;box-shadow:0 12px 32px rgba(0,0,0,.18);background:#fff;z-index:2147483000;display:none';

    var button = document.createElement('button');
    button.type = 'button';
    button.textContent = '?';
    button.setAttribute('aria-label', 'Help');
    button.setAttribute('aria-expanded', 'false');
    button.style.cssText = 'position:fixed;bottom:20px;right:20px;width:52px;height:52px;border:0;border-radius:50%;background:#4f46e5;color:#fff;font:600 24px sans-serif;cursor:pointer;z-index:2147483000';
    button.addEventListener('click', function () {
        var open = frame.style.display === 'none';
        frame.style.display = open ? 'block' : 'none';
        button.setAttribute('aria-expanded', String(open));
    });

    function mount() {
        document.body.appendChild(frame);
        document.body.appendChild(button);
    }
    if (document.body) mount();
    else document.addEventListener('DOMContentLoaded', mount);
})();
