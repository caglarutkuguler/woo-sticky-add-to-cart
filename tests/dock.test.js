// node dock.test.js — the pure geometry of dock.js (v2).
var assert = require('assert');
var solve = require('../assets/js/dock.js').solve;

function r(left, top, right, bottom) { return { left: left, top: top, right: right, bottom: bottom }; }
function run(width, height, rects, base, need) {
  var measure = function () { return { height: 61, need: need || 240 }; };
  var s = solve(rects, { left: 0, right: width, bottom: height }, base || 0, { height: height }, measure,
    { limit: 0.65, lift: 0.2, gap: 4 });
  return s && [s.offset, s.left, s.right];
}
var chat = r(314, 768, 370, 824); // 390x844, chat button 20 px from the corner
var bubble = r(110, 694, 370, 756); // its greeting above it
var call = r(16, 768, 72, 824);

assert.deepStrictEqual(run(390, 844, []), [0, 0, 0]);
assert.deepStrictEqual(run(390, 844, [chat]), [0, 0, 80]); // beside the button
assert.deepStrictEqual(run(390, 844, [chat, bubble]), [0, 0, 80]); // under its bubble
assert.deepStrictEqual(run(390, 844, [bubble, chat]), [0, 0, 80]); // in any order
assert.deepStrictEqual(run(390, 844, [chat, call], 0, 200), [0, 76, 80]); // both corners
assert.deepStrictEqual(run(390, 844, [chat, call], 0, 240), [80, 0, 0]); // no room between: a little up
assert.deepStrictEqual(run(390, 844, [r(0, 720, 390, 844)]), [128, 0, 0]); // stands on a notice
assert.deepStrictEqual(run(390, 844, [r(0, 720, 390, 844), r(314, 640, 370, 696)]), [128, 0, 80]); // on it, beside
assert.deepStrictEqual(run(1280, 800, [r(1204, 724, 1260, 780), r(1085, 732, 1260, 780)]), [0, 0, 199]);
assert.deepStrictEqual(run(390, 844, [r(0, 100, 390, 160)]), [0, 0, 0]); // far above
assert.deepStrictEqual(run(390, 844, [r(390, 700, 450, 844)]), [0, 0, 0]); // beside the screen
assert.strictEqual(run(390, 844, [r(0, 200, 390, 844)]), null); // a sheet: no room
assert.strictEqual(run(320, 640, [r(30, 300, 290, 640)]), null); // too tall to step over
assert.strictEqual(run(390, 844, [r(100, 640, 290, 844)]), null); // in the middle, higher than a fifth
assert.deepStrictEqual(run(390, 844, [r(100, 780, 290, 844)]), [68, 0, 0]); // in the middle, low
assert.deepStrictEqual(run(390, 844, [], 30), [30, 0, 0]); // part of the fixed box is off the screen
assert.deepStrictEqual(run(200, 844, [], 0, 240), [0, 0, 0]); // a screen smaller than the content
console.log('dock.js: 17 checks passed');
