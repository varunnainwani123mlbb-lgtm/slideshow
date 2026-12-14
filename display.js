// Slideshow screen. Polls the API every 3 s; new uploads jump the queue,
// returning visitors' older photos follow, otherwise recent photos loop.
(function () {
  var SECS = parseInt(document.body.dataset.seconds, 10) || 10;
  var PREV_SECS = parseInt(document.body.dataset.prevSeconds, 10) || 6;
  var layers = [document.getElementById('l0'), document.getElementById('l1')];
  var captionEl = document.getElementById('caption');
  var tagEl = document.getElementById('tag');
  var whoEl = document.getElementById('who');
  var idleEl = document.getElementById('idle');
  var joinEl = document.getElementById('join');
  var offlineEl = document.getElementById('offline');
  var joinUrl = new URL('index.php', location.href).href.replace(/^https?:\/\//, '');
  document.getElementById('joinUrl').textContent = joinUrl;
  document.getElementById('joinUrl2').textContent = joinUrl;

  var active = 0, lastId = 0, queue = [], ambient = [], ambientIdx = 0, seen = {};
  var lastAmbientFetch = 0;

  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  // Wait for ms, but give up early if something new is queued and `interruptible`.
  async function wait(ms, interruptible) {
    var end = Date.now() + ms;
    while (Date.now() < end) {
      if (interruptible && queue.length) return;
      await sleep(250);
    }
  }

  function preload(url) {
    return new Promise(function (res) {
      var i = new Image();
      i.onload = function () { res(true); };
      i.onerror = function () { res(false); };
      i.src = url;
    });
  }

  async function show(item, tag, who, secs, interruptible) {
    if (!(await preload(item.url))) return;           // deleted or broken file: skip it
    var next = layers[1 - active], cur = layers[active];
    next.querySelector('img').src = item.url;
    next.querySelector('.blur').style.backgroundImage = 'url("' + item.url + '")';
    next.classList.remove('zoom-in', 'zoom-out', 'on');
    void next.offsetWidth;                            // restart the CSS animation
    next.style.setProperty('--d', (secs + 2) + 's');
    next.querySelector('img').style.animationDuration = (secs + 2) + 's';
    next.classList.add(Math.random() < 0.5 ? 'zoom-in' : 'zoom-out', 'on');
    cur.classList.remove('on');
    active = 1 - active;
    idleEl.hidden = true;
    joinEl.hidden = false;
    tagEl.textContent = tag;
    whoEl.textContent = who;
    captionEl.hidden = false;
    await wait(secs * 1000, interruptible);
  }

  async function poll() {
    try {
      var wantAmbient = Date.now() - lastAmbientFetch > 60000;
      var r = await fetch('api/slides.php?after=' + lastId + (wantAmbient ? '&ambient=1' : ''), { cache: 'no-store' });
      if (!r.ok) throw new Error('http ' + r.status);
      var j = await r.json();
      lastId = j.last_id;
      if (wantAmbient) { ambient = j.ambient || []; lastAmbientFetch = Date.now(); }
      (j.events || []).forEach(function (ev) { queue.push(ev); });
      offlineEl.hidden = true;
    } catch (e) {
      offlineEl.hidden = false;
    }
    setTimeout(poll, 3000);
  }

  async function run() {
    for (;;) {
      if (queue.length) {
        var ev = queue.shift();
        for (var i = 0; i < ev.items.length; i++) {
          if (seen[ev.items[i].id]) continue;
          seen[ev.items[i].id] = true;
          await show(ev.items[i], 'Just uploaded', ev.name, SECS, false);
        }
        for (var k = 0; k < ev.previous.length; k++) {
          await show(ev.previous[k], 'Welcome back, from earlier visits', ev.name, PREV_SECS, false);
        }
      } else if (ambient.length) {
        var a = ambient[ambientIdx++ % ambient.length];
        await show(a, 'Recently', a.name, SECS, true);
      } else {
        captionEl.hidden = true;
        joinEl.hidden = true;
        idleEl.hidden = false;
        await sleep(500);
      }
    }
  }

  poll();
  run();
})();
