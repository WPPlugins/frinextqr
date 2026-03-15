(function(){
    if(!window.frinextExpires) return;

    var end = window.frinextExpires;
    var el = document.getElementById('frinext-countdown');

    function tick(){
        var d = Math.max(0, end - Date.now());
        var m = Math.floor(d/60000);
        var s = Math.floor((d%60000)/1000);
        if(el){
            el.innerText = m + ':' + (s < 10 ? '0' : '') + s;
        }
    }

    tick();
    setInterval(tick, 1000);
})();

if(window.frinextRedirect){
    setTimeout(function(){
        window.location.href = window.frinextRedirect;
    },2500);
}

