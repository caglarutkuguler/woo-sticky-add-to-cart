/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * Common core v2 of the sticky bars (PrestaShop, WooCommerce, Magento). The same file in all of them:
 * nothing of a shop system belongs in here. Master copy and tests: sticky-ortak-dock.
 *
 * Keeps a bar that sits at the bottom of the screen clear of everything else that floats there, in
 * both directions: the bar's own button and texts stay free, and the bar lies on nothing that
 * somebody else paints or wants clicked. In this order:
 *   1. full width at the very bottom;
 *   2. at the very bottom, made narrower beside what sits in one or both corners;
 *   3. lifted a little (by at most a fifth of the screen), full width or narrower;
 *   4. away.
 * A band over (nearly) the whole width, such as a cookie notice, is simply stood upon; the three
 * first steps then start above it. Nothing that belongs to someone else is moved, hidden or changed.
 *
 *   var dock = MegStickyDock.create({own: '.my-bar, .my-spacer', parts: '.my-button, .my-price',
 *     need: function (bar) { return pixels the content needs; }});
 *   dock.subscribe(function () { ...; var offset = dock.place(bar); });   // null: keep the bar away
 *
 * The bar is position:fixed and box-sizing:border-box; place() sets its left, right and bottom.
 */
(function (global) {
  'use strict';

  var SKIP = { SCRIPT: 1, STYLE: 1, TEMPLATE: 1, NOSCRIPT: 1, LINK: 1, META: 1, BR: 1 };
  var REPLACED = { IFRAME: 1, IMG: 1, SVG: 1, VIDEO: 1, CANVAS: 1, INPUT: 1, SELECT: 1, TEXTAREA: 1, OBJECT: 1, EMBED: 1 };
  var CONTROL = 'a[href], button, input, select, textarea, label, summary, iframe, [onclick], [role="button"], [tabindex]:not([tabindex="-1"])';
  var SCAN_LIMIT = 20000; // elements looked at when the page is searched for floating ones
  var WALK_LIMIT = 4000; // elements measured inside the floating ones, per measurement
  var BIG = 0.9; // share of width and height from which a layer covers the screen
  // Scenery: see isScenery() below, the one place where it is defined.
  var LAYER = 0.25; // share of the screen
  var MOVING = 2500; // ms an element moved by script counts as moving after its last move
  var BAND = 0.83; // share of the width from which an element is a band to stand upon
  var SETTLE = 500; // ms a better place has to last before the bar moves there

  function meets(r, left, right, bottom, height) {
    return r.right > left + 0.5 && r.left < right - 0.5 && r.top < bottom - 0.5 && r.bottom > bottom - height + 0.5;
  }

  // Lowest distance from box.bottom at which a box of the given height, between box.left and
  // box.right, meets none of the rectangles; null when its top would pass "top" above "base".
  function raise(rects, box, base, height, top, gap) {
    var offset = base;
    // Every round that moves passes at least one rectangle, so this ends.
    for (var round = 0; round <= rects.length; round++) {
      var next = offset;
      for (var i = 0; i < rects.length; i++) {
        if (meets(rects[i], box.left, box.right, box.bottom - offset, height)) {
          next = Math.max(next, Math.ceil(box.bottom - rects[i].top) + gap);
        }
      }
      if (next - base + height > top) {
        return null;
      }
      if (next === offset) {
        return offset;
      }
      offset = next;
    }
    return null;
  }

  // The widest the bar can be with its lower edge at "offset": the strip it would take is looked at,
  // and everything in it is left beside the bar, on the side it is nearer to. Null when the content
  // would not fit, or something cannot be left aside.
  function beside(rects, box, offset, measure, gap) {
    var left = 0;
    var right = 0;
    var middle = (box.left + box.right) / 2;
    for (var pass = 0; pass <= rects.length; pass++) {
      var size = measure(left, right);
      var moved = false;
      for (var i = 0; i < rects.length; i++) {
        var r = rects[i];
        if (!meets(r, box.left + left, box.right - right, box.bottom - offset, size.height)) {
          continue;
        }
        if ((r.left + r.right) / 2 < middle) {
          left = Math.max(left, Math.ceil(r.right - box.left) + gap);
        } else {
          right = Math.max(right, Math.ceil(box.right - r.left) + gap);
        }
        moved = true;
      }
      // Without anything beside it the bar is as wide as it gets, whatever it says it needs.
      if ((left || right) && box.right - box.left - left - right < size.need) {
        return null;
      }
      if (!moved) {
        return { offset: offset, left: left, right: right, height: size.height };
      }
    }
    return null;
  }

  /**
   * Pure geometry, so that it can be tested without a browser.
   *
   * rects: {left, top, right, bottom} of everything to keep clear of. box: {left, right, bottom} of
   * the screen as far as fixed elements are concerned. base: how much of box.bottom is off the
   * screen. height: of the screen. measure(left, right): {height, need} of the bar with that much
   * taken off its sides, "need" being the width its content has to keep.
   * Returns {offset, left, right, height} or null.
   */
  function solve(rects, box, base, screen, measure, options) {
    var gap = options.gap;
    var top = screen.height * options.limit;
    var full = measure(0, 0);
    var bands = rects.filter(function (r) {
      return Math.min(r.right, box.right) - Math.max(r.left, box.left) >= (box.right - box.left) * BAND;
    });
    var floor = raise(bands, box, base, full.height, top, gap);
    if (floor === null) {
      return null;
    }
    // The places worth trying: on the floor, and just above each thing that floats.
    var offsets = [floor];
    for (var i = 0; i < rects.length; i++) {
      var above = Math.ceil(box.bottom - rects[i].top) + gap;
      if (above > floor && above - floor <= screen.height * options.lift && offsets.indexOf(above) < 0) {
        offsets.push(above);
      }
    }
    offsets.sort(function (a, b) { return a - b; });
    for (var k = 0; k < offsets.length; k++) {
      var spot = beside(rects, box, offsets[k], measure, gap);
      if (spot && spot.offset - base + spot.height <= top) {
        return spot;
      }
    }
    return null;
  }

  var moved = typeof WeakMap === 'function' ? new WeakMap() : null; // where scripts had put things

  // Whether an endless animation runs on the element itself.
  function endless(node, style) {
    if (node.getAnimations) {
      var all = node.getAnimations();
      for (var i = 0; i < all.length; i++) {
        if (all[i].playState === 'running' && all[i].effect && all[i].effect.getTiming().iterations === Infinity) {
          return true;
        }
      }
      return false;
    }
    return !!style.animationName && style.animationName !== 'none' && /infinite/.test(style.animationIterationCount || '');
  }

  // Moved by a script (style written over and over): seen at a new place at least twice, lately.
  function drifting(node, rect) {
    if (!moved) {
      return false;
    }
    var now = Date.now();
    var last = moved.get(node);
    if (!last) {
      moved.set(node, { left: rect.left, top: rect.top, moves: 0, at: 0 });
      return false;
    }
    if (Math.abs(rect.left - last.left) + Math.abs(rect.top - last.top) > 1) {
      last.moves = now - last.at < MOVING ? last.moves + 1 : 1;
      last.at = now;
      last.left = rect.left;
      last.top = rect.top;
    }
    return last.moves >= 2 && now - last.at < MOVING;
  }

  /**
   * Decoration that the bar may lie under or over (falling snow, confetti, a canvas over the page).
   * It lets clicks through AND is never at rest (an endless animation on it or on what holds it, or
   * moved again and again by a script), or is a click-through drawing surface or layer over more
   * than a quarter of the screen. Its size in pixels plays no part. What can be clicked, and what
   * stands still (a toast, a notice, a badge), is information and is kept clear of.
   * The test bench judges by this same function.
   */
  function isScenery(node, style, rect, width, height) {
    if (style.pointerEvents !== 'none') {
      return false;
    }
    if (rect.width * rect.height > width * height * LAYER || drifting(node, rect)) {
      return true;
    }
    for (var e = node; e && e.nodeType === 1; e = parentOf(e)) {
      var its = e === node ? style : window.getComputedStyle(e);
      if (its.pointerEvents !== 'none') {
        break;
      }
      if (endless(e, its)) {
        return true;
      }
    }
    return false;
  }

  function intersect(a, b, x, y) {
    return {
      left: x ? Math.max(a.left, b.left) : a.left,
      right: x ? Math.min(a.right, b.right) : a.right,
      top: y ? Math.max(a.top, b.top) : a.top,
      bottom: y ? Math.min(a.bottom, b.bottom) : a.bottom
    };
  }

  function alpha(color) {
    if (!color || color === 'transparent') {
      return 0;
    }
    var m = /^rgba?\(([^)]*)\)$/.exec(color);
    if (!m) {
      return 1;
    }
    var p = m[1].split(/[\s,\/]+/);
    return p.length > 3 ? parseFloat(p[3]) : 1;
  }

  // Whether the element itself puts something on the screen.
  function paints(node, style) {
    if (REPLACED[node.tagName.toUpperCase()] || alpha(style.backgroundColor) > 0.05 || style.backgroundImage !== 'none'
      || (style.boxShadow && style.boxShadow !== 'none')) {
      return true;
    }
    var sides = ['Top', 'Right', 'Bottom', 'Left'];
    for (var i = 0; i < 4; i++) {
      if (parseFloat(style['border' + sides[i] + 'Width']) > 0 && style['border' + sides[i] + 'Style'] !== 'none'
        && alpha(style['border' + sides[i] + 'Color']) > 0.05) {
        return true;
      }
    }
    // Icons drawn by a style sheet.
    var before = window.getComputedStyle(node, '::before').content;
    var after = window.getComputedStyle(node, '::after').content;
    return (!!before && before !== 'none' && before !== 'normal' && before !== '""')
      || (!!after && after !== 'none' && after !== 'normal' && after !== '""');
  }

  function clickable(node, style) {
    return style.cursor === 'pointer' || (node.matches && node.matches(CONTROL));
  }

  // Cut away altogether: the usual "for screen readers only" styles.
  function cutAway(style) {
    return /^rect\((0(px)?,? ?){4}\)$/.test(style.clip || '') || /^inset\((50|100)%/.test(style.clipPath || '');
  }

  function parentOf(node) {
    return node.assignedSlot || node.parentNode && (node.parentNode.host || node.parentNode);
  }

  function childrenOf(node) {
    if (node.shadowRoot) {
      return node.shadowRoot.children;
    }
    if (node.tagName === 'SLOT' && node.assignedElements) {
      var assigned = node.assignedElements({ flatten: true });
      return assigned.length ? assigned : node.children;
    }
    return node.children;
  }

  // What lies on a point, also inside open shadow roots.
  function hit(x, y) {
    var node = document.elementFromPoint(x, y);
    while (node && node.shadowRoot) {
      var inner = node.shadowRoot.elementFromPoint(x, y);
      if (!inner || inner === node) {
        break;
      }
      node = inner;
    }
    return node;
  }

  function contains(outer, node) {
    while (node) {
      if (node === outer) {
        return true;
      }
      node = parentOf(node);
    }
    return false;
  }

  /**
   * options.own     selector of everything that belongs to the bar (bar, spacer)
   * options.parts   selector, inside the bar, of what must stay free (button, name, price)
   * options.need    function(bar): width in pixels the content of the bar has to keep when it is narrowed
   * options.limit   share of the screen height the bar may reach up to when it stands on a band, default 0.65
   * options.lift    share of the screen height it may be lifted above the bottom (or the band), default 0.2
   * options.gap     pixels kept above a neighbour, default 4
   * options.blocked function: true while the bar has no business on the screen (dialog of the theme)
   * options.page    function: an element of the page itself; a floating wrapper around it is no obstacle
   */
  function create(options) {
    var own = options.own + ', [data-megdock]';
    var limit = options.limit || 0.65;
    var liftShare = options.lift === undefined ? 0.2 : options.lift;
    var need = options.need || function () { return 260; };
    var current = null; // where the bar is
    var pending = null;
    var pendingSince = 0;
    var placedAt = 0;
    var gap = options.gap === undefined ? 4 : options.gap;
    var listeners = [];
    var queued = false;
    var floating = null; // cached floating elements
    var measured = null; // cached rectangles of the fixed ones
    var scanTimer = 0;
    var scanCost = 0;
    var probe = null;
    var observer = null;
    var shadows = [];
    var history = [];
    var reversals = [];
    var holdUntil = 0;

    function mine(node) {
      while (node && node.nodeType === 1) {
        if (node.matches(own)) {
          return true;
        }
        node = parentOf(node);
      }
      return false;
    }

    // The box fixed elements are placed in, measured with an element of our own, and the part of it
    // that is on the screen. On a touch screen a page that is a little too wide has a box larger than
    // clientWidth/clientHeight. A page zoomed in by hand is left alone.
    function view() {
      if (!probe || probe.isConnected === false) {
        probe = document.createElement('div');
        probe.setAttribute('data-megdock', 'probe');
        probe.setAttribute('aria-hidden', 'true');
        probe.style.cssText = 'position:fixed!important;top:0!important;right:0!important;bottom:0!important;left:0!important;width:auto!important;height:auto!important;margin:0!important;padding:0!important;border:0!important;visibility:hidden!important;pointer-events:none!important;z-index:-1';
        document.body.appendChild(probe);
      }
      var full = probe.getBoundingClientRect();
      var seen = { left: full.left, top: full.top, right: full.right, bottom: full.bottom };
      var visual = window.visualViewport;
      if (visual && visual.scale < 1.01) {
        seen.left = Math.max(full.left, visual.offsetLeft);
        seen.top = Math.max(full.top, visual.offsetTop);
        seen.right = Math.min(full.right, visual.offsetLeft + visual.width);
        seen.bottom = Math.min(full.bottom, visual.offsetTop + visual.height);
      }
      seen.width = seen.right - seen.left;
      seen.height = seen.bottom - seen.top;
      seen.full = full;
      return seen;
    }

    function watchRoot(root) {
      if (observer) {
        observer.observe(root, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'style', 'hidden', 'open'] });
      }
    }

    // Every element that stays put while the page scrolls, also inside open shadow roots.
    function scan() {
      var started = Date.now();
      var found = [];
      var left = SCAN_LIMIT;
      (function collect(root) {
        var nodes = root.querySelectorAll('*');
        for (var i = 0; i < nodes.length && left > 0; i++, left--) {
          var node = nodes[i];
          if (node.shadowRoot) {
            if (shadows.indexOf(node.shadowRoot) < 0) {
              shadows.push(node.shadowRoot);
              watchRoot(node.shadowRoot);
              node.shadowRoot.addEventListener('transitionend', changed, true);
              node.shadowRoot.addEventListener('animationend', changed, true);
            }
            collect(node.shadowRoot);
          }
          var style = window.getComputedStyle(node);
          if ((style.position === 'fixed' || (style.position === 'sticky' && style.bottom !== 'auto')) && !mine(node)) {
            found.push({ node: node, sticky: style.position === 'sticky' });
          }
        }
      }(document.body));
      floating = found;
      scanCost = Date.now() - started;
    }

    // Visible painted or clickable rectangles of an element and of what it holds, wherever that is.
    function walk(root, start, out, budget, screen) {
      (function visit(node, flow, abs) {
        var tag = node.tagName ? node.tagName.toUpperCase() : '';
        if (!tag || SKIP[tag] || budget.left-- <= 0) {
          return;
        }
        var style = window.getComputedStyle(node);
        // A fixed descendant is in the list by itself.
        if (style.display === 'none' || (node !== root && style.position === 'fixed') || parseFloat(style.opacity) <= 0.05
          || cutAway(style) || node.matches(own)) {
          return;
        }
        var clip = style.position === 'absolute' ? abs : flow;
        var rect = node.getBoundingClientRect();
        var through = style.pointerEvents === 'none';
        var added = false;

        function add(r, painted) {
          var c = intersect(r, clip, true, true);
          if (c.right - c.left > 1 && c.bottom - c.top > 1) {
            out.push({ left: c.left, top: c.top, right: c.right, bottom: c.bottom, painted: painted, root: root });
            added = true;
          }
        }

        // Scenery paints nothing that counts; what it holds is looked at on its own.
        if (style.visibility !== 'hidden' && !isScenery(node, style, rect, screen.width, screen.height)) {
          var painted = paints(node, style);
          if (painted || (!through && clickable(node, style))) {
            add(rect, painted);
          } else {
            for (var t = node.firstChild; t; t = t.nextSibling) {
              if (t.nodeType === 3 && /\S/.test(t.nodeValue)) {
                var range = document.createRange();
                range.selectNodeContents(t);
                var lines = range.getClientRects();
                for (var l = 0; l < lines.length; l++) {
                  add(lines[l], true);
                }
              }
            }
          }
        }
        if (REPLACED[tag]) {
          return;
        }
        var positioned = style.position !== 'static' || style.transform !== 'none';
        var cutX = style.overflowX !== 'visible' && style.display !== 'inline' && style.display !== 'contents';
        var cutY = style.overflowY !== 'visible' && style.display !== 'inline' && style.display !== 'contents';
        var inner = cutX || cutY ? intersect(clip, rect, cutX, cutY) : clip;
        // Nothing can reach out of a painted box that clips both ways.
        if (cutX && cutY && positioned && added) {
          return;
        }
        var children = childrenOf(node);
        for (var i = 0; i < children.length; i++) {
          visit(children[i], inner, positioned ? inner : abs);
        }
      }(root, start, start));
    }

    function shownByAncestors(node) {
      for (var p = parentOf(node); p && p.nodeType === 1; p = parentOf(p)) {
        var style = window.getComputedStyle(p);
        if (style.display === 'none' || parseFloat(style.opacity) <= 0.05) {
          return false;
        }
      }
      return true;
    }

    function rectsOfList(list, screen, budget) {
      var out = [];
      var page = options.page ? options.page() : null;
      var everything = { left: -1e6, top: -1e6, right: 1e6, bottom: 1e6 };
      for (var i = 0; i < list.length; i++) {
        var node = list[i].node;
        if (node.isConnected === false || (page && node.contains(page)) || !shownByAncestors(node)) {
          continue;
        }
        var style = window.getComputedStyle(node);
        // Behind the page: scenery.
        if (parseInt(style.zIndex, 10) < 0) {
          continue;
        }
        if (list[i].sticky) {
          // Only while it is held at the lower edge; otherwise it is page content.
          var held = parseFloat(style.bottom);
          if (isNaN(held) || Math.abs(screen.full.bottom - held - node.getBoundingClientRect().bottom) > 2) {
            continue;
          }
        }
        walk(node, everything, out, budget, screen);
      }
      return out;
    }

    // A layer over the screen counts only if it is really on top of the page somewhere.
    function onTop(root, screen) {
      var xs = [screen.left + screen.width * 0.08, screen.right - screen.width * 0.08];
      var ys = [screen.top + screen.height * 0.08, screen.top + screen.height * 0.5];
      for (var i = 0; i < xs.length; i++) {
        for (var j = 0; j < ys.length; j++) {
          var node = hit(xs[i], ys[j]);
          if (node && !mine(node) && contains(root, node)) {
            return true;
          }
        }
      }
      return false;
    }

    /** What stands on the screen now: {rects, covered}. */
    function survey(screen) {
      if (!floating) {
        scan();
      }
      var budget = { left: WALK_LIMIT };
      if (!measured) {
        measured = rectsOfList(floating.filter(function (f) { return !f.sticky; }), screen, budget);
      }
      // Sticky elements move with the page: measured every time.
      var all = measured.concat(rectsOfList(floating.filter(function (f) { return f.sticky; }), screen, budget));
      var result = { rects: [], covered: false };
      for (var i = 0; i < all.length; i++) {
        var r = all[i];
        var width = Math.min(r.right, screen.right) - Math.max(r.left, screen.left);
        var height = Math.min(r.bottom, screen.bottom) - Math.max(r.top, screen.top);
        if (width <= 0.5 || height <= 0.5) {
          continue;
        }
        if (width >= screen.width * BIG && height >= screen.height * BIG) {
          // A dialog or an open menu; an unpainted catcher that lies under the bar harms nobody
          // (one that lies over it is found by the point test).
          if (r.painted && onTop(r.root, screen)) {
            result.covered = true;
          }
          continue;
        }
        result.rects.push(r);
      }
      return result;
    }

    // The first thing that lies on a part of the bar. "true" when a part is off the screen.
    function coverOf(bar) {
      var parts = bar.querySelectorAll(options.parts);
      for (var p = 0; p < parts.length; p++) {
        var r = parts[p].getBoundingClientRect();
        if (r.width < 4 || r.height < 4) {
          continue;
        }
        var points = [[r.left + r.width / 2, r.top + r.height / 2], [r.left + 2, r.top + 2], [r.right - 2, r.top + 2],
          [r.left + 2, r.bottom - 2], [r.right - 2, r.bottom - 2]];
        for (var i = 0; i < points.length; i++) {
          var top = hit(points[i][0], points[i][1]);
          if (!top) {
            return true;
          }
          if (!mine(top)) {
            return top;
          }
        }
      }
      return null;
    }

    function apply(bar, box, spot) {
      bar.style.left = Math.max(0, Math.round(box.left + spot.left - box.full.left)) + 'px';
      bar.style.right = Math.max(0, Math.round(box.full.right - (box.right - spot.right))) + 'px';
      bar.style.bottom = spot.offset + 'px';
    }

    function find(bar) {
      var blocked = options.blocked ? options.blocked() : document.body.classList.contains('modal-open');
      try {
        blocked = blocked || !!document.querySelector('dialog:modal');
      } catch (e) { /* older browser */ }
      if (blocked) {
        return null;
      }
      var screen = view();
      var found = survey(screen);
      if (found.covered) {
        return null;
      }
      var box = { left: screen.left, right: screen.right, bottom: screen.full.bottom, full: screen.full };
      var base = Math.max(0, Math.ceil(screen.full.bottom - screen.bottom));
      var measure = function (left, right) {
        apply(bar, box, { left: left, right: right, offset: base });
        return { height: bar.offsetHeight, need: need(bar) };
      };
      var rects = found.rects.slice();
      for (var round = 0; round < 5; round++) {
        var spot = solve(rects, box, base, screen, measure, { limit: limit, lift: liftShare, gap: gap });
        if (!spot) {
          return null;
        }
        apply(bar, box, spot);
        var cover = coverOf(bar);
        if (!cover) {
          return { spot: spot, box: box, rects: rects, base: base, height: screen.height };
        }
        if (cover === true) {
          return null;
        }
        // Something that does not float, or is not known, lies on the bar: keep clear of it too.
        var r = cover.getBoundingClientRect();
        rects.push({ left: r.left, right: r.right, top: r.top, bottom: r.bottom });
      }
      return null;
    }

    // Whether the place the bar has now is still good: nothing in it, not higher than allowed.
    function stillGood(bar, result) {
      var spot = { offset: current.offset, left: current.left, right: current.right };
      var box = result.box;
      apply(bar, box, spot);
      var height = bar.offsetHeight;
      var left = box.left + spot.left;
      var right = box.right - spot.right;
      if (spot.offset < result.base || spot.offset - result.base + height > result.height * limit
        || ((spot.left || spot.right) && right - left < need(bar))) {
        return false;
      }
      for (var i = 0; i < result.rects.length; i++) {
        if (meets(result.rects[i], left, right, box.bottom - spot.offset, height)) {
          return false;
        }
      }
      return !coverOf(bar);
    }

    function key(spot) {
      return spot === null ? '-' : spot.offset + '|' + spot.left + '|' + spot.right;
    }

    /**
     * Puts a visible bar in the best place where it is on the screen and meets nothing. Returns
     * the distance from the bottom of the fixed box, or null: then the bar has to stay away.
     * A place that has become bad is left at once; a better one is taken only when it has lasted,
     * so that widgets that come and go do not make the bar jump.
     */
    function place(bar) {
      var now = Date.now();
      if (now < holdUntil) {
        return null;
      }
      // The bar was not on the screen for a while: nothing to hold on to.
      if (now - placedAt > 1500) {
        current = null;
        pending = null;
      }
      placedAt = now;
      var result = find(bar);
      var spot = result ? result.spot : null;
      if (result && current && key(current) !== key(spot) && stillGood(bar, result)) {
        if (pending !== key(spot)) {
          pending = key(spot);
          pendingSince = now;
        }
        if (now - pendingSince < SETTLE) {
          window.setTimeout(refresh, SETTLE - (now - pendingSince) + 20);
          spot = current;
        } else {
          apply(bar, result.box, spot);
        }
      } else if (result) {
        apply(bar, result.box, spot);
      }
      if (!result || key(spot) === key(result.spot)) {
        pending = null;
      }
      current = spot;
      // A neighbour that keeps jumping out of the way of the bar would make both flicker for ever:
      // after a few turns back and forth the bar rests.
      var here = key(spot);
      if (history[1] !== here) {
        if (history[0] === here) {
          reversals.push(now);
        }
        history = [history[1], here];
      }
      while (reversals.length && now - reversals[0] > 3000) {
        reversals.shift();
      }
      if (reversals.length >= 6) {
        reversals = [];
        holdUntil = now + 8000;
        current = null;
        window.setTimeout(refresh, 8050);
        return null;
      }
      return spot ? spot.offset : null;
    }

    function run() {
      queued = false;
      for (var i = 0; i < listeners.length; i++) {
        listeners[i]();
      }
    }

    function refresh() {
      if (!queued) {
        queued = true;
        window.requestAnimationFrame(run);
      }
    }

    // Something changed: search and measure again, shortly, and not more often than the page can bear.
    function changed() {
      if (!scanTimer) {
        scanTimer = window.setTimeout(function () {
          scanTimer = 0;
          floating = null;
          measured = null;
          refresh();
        }, Math.max(100, scanCost * 20));
      }
    }

    function remeasure() {
      measured = null;
      refresh();
    }

    function onMutations(records) {
      for (var i = 0; i < records.length; i++) {
        var target = records[i].target;
        if (records[i].type === 'childList') {
          var nodes = [].slice.call(records[i].addedNodes).concat([].slice.call(records[i].removedNodes));
          for (var j = 0; j < nodes.length; j++) {
            if (nodes[j].nodeType === 1 && !(nodes[j].matches && nodes[j].matches(own)) && !(target.nodeType === 1 && mine(target))) {
              changed();
              return;
            }
          }
        } else if (!mine(target)) {
          changed();
          return;
        }
      }
    }

    function watch() {
      if (window.MutationObserver) {
        observer = new window.MutationObserver(onMutations);
        watchRoot(document.body);
      }
      changed();
    }

    window.addEventListener('scroll', refresh, { passive: true });
    window.addEventListener('resize', changed);
    window.addEventListener('load', changed);
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', changed);
      window.visualViewport.addEventListener('scroll', refresh);
    }
    document.addEventListener('transitionend', changed, true);
    document.addEventListener('animationend', changed, true);
    document.addEventListener('click', function () {
      window.setTimeout(changed, 350);
    }, true);
    // Widgets that arrive or move without a change of the page that can be seen.
    window.setInterval(remeasure, 1000);
    window.setTimeout(changed, 2500);
    window.setTimeout(changed, 6000);
    if (document.body) {
      watch();
    } else {
      document.addEventListener('DOMContentLoaded', watch);
    }

    return {
      place: place,
      refresh: refresh,
      survey: function () { return survey(view()); },
      subscribe: function (listener) {
        listeners.push(listener);
        refresh();
      }
    };
  }

  var api = { create: create, solve: solve, isScenery: isScenery, version: 2 };
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  } else {
    global.MegStickyDock = api;
  }
}(typeof window !== 'undefined' ? window : this));
