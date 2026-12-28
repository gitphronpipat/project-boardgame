<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Hybrid Firebase Realtime Helper (application/views/player/components/firebase_realtime.php)
 * เชื่อมต่อ Firebase Realtime Database ผ่าน WebSocket (onValue) โดยตรงสำหรับอ่านสถานะแบบเรียลไทม์ (~50-120ms)
 * พร้อมระบบ Fallback Polling อัตโนมัติหาก WebSocket ถูกบล็อกหรือหลุดการเชื่อมต่อ
 */
$this->config->load('firebase');
$fb_url = rtrim((string)$this->config->item('firebase_database_url'), '/');
?>
<script src="https://www.gstatic.com/firebasejs/10.12.5/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.5/firebase-database-compat.js"></script>
<script>
(function(window) {
    if (window.BoardGameRealtime) return;

    var dbUrl = '<?= htmlspecialchars($fb_url, ENT_QUOTES, 'UTF-8') ?>';
    var db = null;

    try {
        if (typeof firebase !== 'undefined' && dbUrl) {
            if (!firebase.apps.length) {
                firebase.initializeApp({ databaseURL: dbUrl });
            }
            db = firebase.database();
        }
    } catch (e) {
        console.warn('Firebase JS SDK init fallback:', e);
        db = null;
    }

    window.BoardGameRealtime = {
        isReady: function() {
            return db !== null;
        },

        /**
         * ดักฟัง path ใน Firebase แบบ WebSocket
         * @returns {function|null} unsubscribe function
         */
        subscribe: function(path, onData, onError) {
            if (!db || !path) return null;
            var ref = db.ref(path);
            var handler = function(snapshot) {
                if (typeof onData === 'function') {
                    onData(snapshot.val());
                }
            };
            var errHandler = function(err) {
                if (typeof onError === 'function') {
                    onError(err);
                }
            };
            ref.on('value', handler, errHandler);
            return function() {
                ref.off('value', handler);
            };
        },

        /**
         * เฝ้าดูการเปลี่ยนแปลงของ path แล้วเรียก onUpdate() ทันทีแบบ Debounced
         * มี safety-net polling ระยะห่าง (fallbackMs) และสลับเป็น fastPollMs อัตโนมัติถ้า WebSocket มีปัญหา
         */
        watch: function(path, onUpdate, opts) {
            opts = opts || {};
            var fallbackMs  = opts.fallbackMs || 15000;
            var fastPollMs  = opts.fastPollMs || 1500;
            var debounceMs  = (opts.debounceMs !== undefined) ? opts.debounceMs : 50;
            var skipInitial = (opts.skipInitial !== undefined) ? opts.skipInitial : true;

            var stopped = false;
            var timer = null;
            var debounceTimer = null;
            var unsub = null;
            var firstSnap = true;

            function trigger() {
                if (stopped) return;
                if (debounceTimer) clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    if (!stopped && typeof onUpdate === 'function') {
                        onUpdate();
                    }
                }, debounceMs);
            }

            if (db && path) {
                unsub = this.subscribe(path, function() {
                    if (firstSnap) {
                        firstSnap = false;
                        if (skipInitial) return;
                    }
                    trigger();
                }, function() {
                    // หาก WebSocket ถูกบล็อก (เช่น Rules ปิด read) ให้สลับเป็น fast polling อัตโนมัติ
                    if (timer) clearInterval(timer);
                    if (!stopped) {
                        timer = setInterval(function() {
                            if (!stopped && typeof onUpdate === 'function') onUpdate();
                        }, fastPollMs);
                    }
                });

                // Safety-net polling ช้าๆ กัน connection หลับ
                timer = setInterval(function() {
                    if (!stopped && typeof onUpdate === 'function') onUpdate();
                }, fallbackMs);
            } else {
                timer = setInterval(function() {
                    if (!stopped && typeof onUpdate === 'function') onUpdate();
                }, fastPollMs);
            }

            return {
                stop: function() {
                    stopped = true;
                    if (debounceTimer) clearTimeout(debounceTimer);
                    if (timer) clearInterval(timer);
                    if (unsub) unsub();
                }
            };
        }
    };
})(window);
</script>
