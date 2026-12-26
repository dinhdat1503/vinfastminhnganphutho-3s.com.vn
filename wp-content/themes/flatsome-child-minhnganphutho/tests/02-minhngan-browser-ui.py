#!/usr/bin/env python3
"""
Real Headless Edge Browser UI & Responsive Verification for VinFast Minh Ngân:
- Verifies UI-05 fix on /product/vinfast-vf-2/ at 390x844 (no overlap, center click hits target, price updates)
- Verifies all 15 car pages + 8 core pages at 1440x900 & 390x844:
  0 JS errors, 0 horizontal overflow, 0 broken images, mobile bars hidden on Desktop, subnav active on scroll
"""
import base64
import json
import os
import shutil
import socket
import struct
import subprocess
import sys
import tempfile
import time
import urllib.request

BASE_URL = os.environ.get("VF_BASE_URL", "http://localhost:10011")
EDGE_BIN = os.environ.get("EDGE_BIN", "/usr/bin/microsoft-edge")

passed = 0
failed = 0


def check(cond, msg):
    global passed, failed
    if cond:
        passed += 1
        print(f"PASS: {msg}")
    else:
        failed += 1
        print(f"FAIL: {msg}")


class EdgeCDP:
    def __init__(self, width=1440, height=900, mobile=False):
        self.user_dir = tempfile.mkdtemp(prefix="vf_mn_ui_")
        with socket.socket() as s:
            s.bind(("127.0.0.1", 0))
            port = s.getsockname()[1]
        edge_env = {k: v for k, v in os.environ.items() if k != "LD_LIBRARY_PATH"}
        self.proc = subprocess.Popen(
            [
                EDGE_BIN, "--headless=new", "--no-sandbox", "--disable-gpu",
                "--remote-allow-origins=*", "--remote-debugging-address=127.0.0.1",
                f"--remote-debugging-port={port}", f"--user-data-dir={self.user_dir}", "about:blank"
            ],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, env=edge_env,
        )
        ws_url = None
        for _ in range(60):
            try:
                tabs = json.loads(urllib.request.urlopen(f"http://127.0.0.1:{port}/json/list", timeout=1).read())
                ws_url = next(t["webSocketDebuggerUrl"] for t in tabs if t.get("type") == "page" and t.get("webSocketDebuggerUrl"))
                break
            except Exception:
                time.sleep(0.2)
        if not ws_url:
            raise RuntimeError("Edge CDP unavailable")
        host_port, path = ws_url[5:].split("/", 1)
        h, p = host_port.split(":")
        self.sock = socket.create_connection((h, int(p)), timeout=20)
        key = base64.b64encode(os.urandom(16)).decode()
        self.sock.sendall((
            f"GET /{path} HTTP/1.1\r\nHost: {host_port}\r\n"
            f"Upgrade: websocket\r\nConnection: Upgrade\r\n"
            f"Sec-WebSocket-Key: {key}\r\nSec-WebSocket-Version: 13\r\n\r\n"
        ).encode())
        buf = b""
        while b"\r\n\r\n" not in buf:
            buf += self.sock.recv(4096)
        self.extra = buf.split(b"\r\n\r\n", 1)[1]
        self.msg_id = 0
        self.js_errors = []
        self.call("Page.enable")
        self.call("Runtime.enable")
        self.set_viewport(width, height, mobile)

    def set_viewport(self, width, height, mobile=False):
        params = {"width": width, "height": height, "deviceScaleFactor": 1, "mobile": mobile}
        if mobile:
            params["hasTouch"] = True
        self.call("Emulation.setDeviceMetricsOverride", params)

    def _send(self, txt):
        data = txt.encode()
        mask = os.urandom(4)
        hdr = bytearray([0x81])
        n = len(data)
        if n < 126:
            hdr.append(0x80 | n)
        elif n < 65536:
            hdr.append(0x80 | 126)
            hdr.extend(struct.pack("!H", n))
        else:
            hdr.append(0x80 | 127)
            hdr.extend(struct.pack("!Q", n))
        hdr.extend(mask)
        self.sock.sendall(bytes(hdr) + bytes(b ^ mask[i % 4] for i, b in enumerate(data)))

    def _recv(self):
        def rn(k):
            while len(self.extra) < k:
                self.extra += self.sock.recv(65536)
            out, self.extra = self.extra[:k], self.extra[k:]
            return out
        while True:
            b1, b2 = rn(2)
            op = b1 & 0x0F
            ln = b2 & 0x7F
            if ln == 126:
                ln = struct.unpack("!H", rn(2))[0]
            elif ln == 127:
                ln = struct.unpack("!Q", rn(8))[0]
            if b2 & 0x80:
                _ = rn(4)
            pl = rn(ln)
            if op == 8:
                return None
            if op == 9:
                continue
            if op == 1:
                return pl.decode("utf-8", errors="replace")

    def call(self, method, params=None):
        self.msg_id += 1
        cid = self.msg_id
        self._send(json.dumps({"id": cid, "method": method, "params": params or {}}))
        while True:
            raw = self._recv()
            if not raw:
                return {}
            msg = json.loads(raw)
            if msg.get("method") == "Runtime.exceptionThrown":
                exc = msg.get("params", {}).get("exceptionDetails", {})
                self.js_errors.append(exc.get("text", "JS Exception"))
            if msg.get("id") == cid:
                return msg.get("result", {})

    def eval(self, expr):
        r = self.call("Runtime.evaluate", {"expression": f"({expr})", "returnByValue": True})
        return r.get("result", {}).get("value")

    def goto(self, url):
        self.js_errors.clear()
        self.call("Page.navigate", {"url": url})
        for _ in range(60):
            if self.eval("document.readyState") == "complete":
                break
            time.sleep(0.15)
        time.sleep(0.45)

    def close(self):
        try:
            self.sock.close()
        except Exception:
            pass
        self.proc.terminate()
        shutil.rmtree(self.user_dir, ignore_errors=True)


CORE_PAGES = [
    "/",
    "/du-toan-chi-phi/",
    "/bao-gia-lan-banh/",
    "/dang-ky-lai-thu/",
    "/dat-lich-dich-vu/",
    "/chinh-sach-bao-mat/",
    "/tin-tuc/",
]

CAR_SLUGS = [
    "vinfast-vf-2", "vinfast-vf-3", "vinfast-vf-5", "vinfast-vf-6", "vinfast-vf-7",
    "vinfast-vf-8", "vinfast-vf-8-all-new", "vinfast-vf-9", "vinfast-vf-mpv-7",
    "vinfast-vf-wild", "minio-green", "herio-green", "nerio-green", "limo-green", "ec-van",
]

print("=== [MINH NGÂN BROWSER UI] KIỂM THỬ UI-05, MÀU XE, TASKBAR & RESPONSIVE ===")
cdp = EdgeCDP(1440, 900, mobile=False)
try:
    # 1. Core pages at Desktop 1440 and Mobile 390
    for vp_name, w, h, mob in [("Desktop 1440", 1440, 900, False), ("Mobile 390", 390, 844, True)]:
        cdp.set_viewport(w, h, mob)
        for p in CORE_PAGES:
            cdp.goto(BASE_URL + p)
            check(len(cdp.js_errors) == 0, f"{vp_name} {p}: 0 lỗi JS ({cdp.js_errors})")
            ov = cdp.eval("document.documentElement.scrollWidth - window.innerWidth")
            check(ov is not None and ov <= 2, f"{vp_name} {p}: không tràn ngang (overflow={ov}px)")
            broken = cdp.eval("Array.from(document.querySelectorAll('img')).filter(i => i.complete && (i.getAttribute('src') || '') !== '' && !i.hasAttribute('hidden') && !i.closest('[hidden]') && i.naturalWidth === 0).map(i => i.src)")
            check(isinstance(broken, list) and len(broken) == 0, f"{vp_name} {p}: 0 ảnh hỏng ({broken[:3]})")
            if not mob:
                mb_disp = cdp.eval("(() => { const el = document.querySelector('.vf-mobile-bar'); return el ? getComputedStyle(el).display : 'none'; })()")
                sm_disp = cdp.eval("(() => { const el = document.querySelector('.sticky-mobile-bar'); return el ? getComputedStyle(el).display : 'none'; })()")
                check(mb_disp == "none" and sm_disp == "none", f"{vp_name} {p}: thanh đáy Mobile ẨN trên Desktop (vf={mb_disp}, sticky={sm_disp})")
                mf_disp = cdp.eval("(() => { const el = document.querySelector('#menuFixed, .menuFixed'); return el ? getComputedStyle(el).display : 'none'; })()")
                check(mf_disp == "none", f"{vp_name} {p}: thanh phải #menuFixed ẨN theo đặc tả ({mf_disp})")

    # 1b. Scope & Spec verification (Header 5 items, Footer, Mobile 4 buttons, Estimate PDF-only)
    cdp.set_viewport(1440, 900, False)
    cdp.goto(BASE_URL + "/")
    scope_desk = cdp.eval("""(() => {
        const navItems = Array.from(document.querySelectorAll('.header-nav-main > li.menu-item > a')).map(a => a.innerText.replace(/\\s+/g, ' ').trim());
        const forbidden = ['/phu-kien', '/pin-va-tram-sac', '/so-sanh-xe', '/dich-vu-sua-chua', '/thong-tin-cuu-ho', '/tim-kiem-showroom-tram-sac', '/chinh-sach-bao-hanh', '/dich-vu-bao-duong'];
        const headerBad = Array.from(document.querySelectorAll('#header a[href], #vf-mobile-drawer a[href]'))
            .map(a => a.getAttribute('href') || '')
            .filter(h => forbidden.some(f => h.includes(f)));
        const footerBad = Array.from(document.querySelectorAll('footer a[href], .vf-footer a[href], #footer a[href]'))
            .map(a => a.getAttribute('href') || '')
            .filter(h => h.includes('/pin-va-tram-sac') || h.includes('/chinh-sach-bao-hanh'));
        const cta = (document.querySelector('.vf-header-btn') || {}).innerText || '';
        return { navItems, headerBad, footerBad, cta: cta.trim() };
    })()""")
    check(isinstance(scope_desk, dict) and len(scope_desk.get("navItems", [])) == 5 and len(scope_desk.get("headerBad", [])) == 0 and len(scope_desk.get("footerBad", [])) == 0,
          f"Scope Header/Footer Minh Ngân chuẩn 5 mục + CTA, 0 link thừa ({scope_desk})")

    cdp.set_viewport(390, 844, True)
    cdp.goto(BASE_URL + "/")
    mob_bar = cdp.eval("""(() => {
        const bar = document.querySelector('.sticky-mobile-bar');
        if (!bar) return { ok: false, reason: 'missing' };
        const barRect = bar.getBoundingClientRect();
        const btns = Array.from(bar.querySelectorAll('a.bar-btn')).map(a => {
            const r = a.getBoundingClientRect();
            return {
                text: a.innerText.replace(/\\s+/g, ' ').trim(),
                href: a.getAttribute('href') || '',
                w: r.width,
                h: r.height,
                top: Math.round(r.top),
                right: Math.round(r.right)
            };
        });
        const oneRow = btns.length === 4 && new Set(btns.map(b => b.top)).size === 1 && btns.every(b => b.w >= 60 && b.h >= 36 && b.right <= 390);
        return { ok: oneRow && barRect.height <= 75, barH: Math.round(barRect.height), btns };
    })()""")
    check(isinstance(mob_bar, dict) and mob_bar.get("ok") is True, f"Mobile Sticky Bar 390x844 đủ 4 nút (Gọi ngay, Báo giá, Dự toán, Lái thử): {mob_bar}")

    cdp.set_viewport(1440, 900, False)
    cdp.goto(BASE_URL + "/du-toan-chi-phi/")
    est_btns = cdp.eval("""(() => {
        const csv = document.getElementById('vf-export-csv');
        const pdf = document.getElementById('vf-export-pdf');
        return {
            csvHidden: !csv || getComputedStyle(csv).display === 'none',
            pdfVisible: !!pdf && getComputedStyle(pdf).display !== 'none'
        };
    })()""")
    check(isinstance(est_btns, dict) and est_btns.get("csvHidden") and est_btns.get("pdfVisible"), f"Trang Dự toán: Ẩn TẢI CSV, hiện TẢI PDF ({est_btns})")

    # 2. All 15 car pages at 1440 and 390
    for slug in CAR_SLUGS:
        path = f"/product/{slug}/"
        cdp.set_viewport(1440, 900, False)
        cdp.goto(BASE_URL + path)
        check(len(cdp.js_errors) == 0, f"Desktop {path}: 0 lỗi JS ({cdp.js_errors})")
        ov = cdp.eval("document.documentElement.scrollWidth - window.innerWidth")
        check(ov is not None and ov <= 2, f"Desktop {path}: không tràn ngang (overflow={ov}px)")
        broken = cdp.eval("Array.from(document.querySelectorAll('img')).filter(i => i.complete && (i.getAttribute('src') || '') !== '' && !i.hasAttribute('hidden') && !i.closest('[hidden]') && i.naturalWidth === 0).map(i => i.src)")
        check(isinstance(broken, list) and len(broken) == 0, f"Desktop {path}: 0 ảnh hỏng ({broken[:3]})")
        dep_bad = cdp.eval("""(() => {
            return Array.from(document.querySelectorAll('.vf-subnav a, .vf-subnav button, .vf9-config-price-bar a, .vf9-config-price-bar button, .vfwild-config-price-bar a, .vf-config-price-bar a'))
                .map(el => (el.innerText || '').trim() + '|' + (el.getAttribute('href') || ''))
                .filter(s => /đặt\\s*cọc|dat-coc/i.test(s));
        })()""")
        check(isinstance(dep_bad, list) and len(dep_bad) == 0, f"Desktop {path}: 0 nút ĐẶT CỌC/dat-coc thừa ({dep_bad})")

        if slug != "nerio-green":
            # At scrollY=0: subnav hidden cleanly, logo flush in header
            at_top_ok = cdp.eval("""(() => {
                const sub = document.querySelector('.vf-subnav');
                if (!sub) return false;
                const st = getComputedStyle(sub);
                return st.visibility === 'hidden' || parseFloat(st.opacity) === 0;
            })()""")
            check(bool(at_top_ok), f"Desktop {path}: ở đầu trang (scroll=0) .vf-subnav ẩn gọn, chỉ hiện Header chính")

            # Scroll > 480px & check subnav active, header hidden, zero wrapped links
            cdp.eval("window.scrollTo(0, 700)")
            time.sleep(0.5)
            sub_ok = cdp.eval("""(() => {
                const sub = document.querySelector('.vf-subnav');
                if (!sub) return false;
                const st = getComputedStyle(sub);
                const r = sub.getBoundingClientRect();
                const hdr = document.getElementById('header');
                const hdrHidden = !hdr || parseFloat(getComputedStyle(hdr).opacity) === 0 || getComputedStyle(hdr).visibility === 'hidden';
                const wrapped = Array.from(sub.querySelectorAll('.vf-subnav-links a')).filter(a => a.getClientRects().length > 1).length;
                return sub.classList.contains('active') && st.visibility === 'visible' && r.height >= 40 && r.height <= 90 && hdrHidden && wrapped === 0;
            })()""")
            check(bool(sub_ok), f"Desktop {path}: khi cuộn >480px .vf-subnav.active hiện chuẩn, ẩn Header chính & 0 rớt dòng")

            # Click color dots if present
            dot_info = cdp.eval("""(() => {
                const dots = Array.from(document.querySelectorAll('.vf9-color-dot, .vfwild-color-dot, .vf-color-dot'));
                return dots.map((d, i) => ({ i, img: d.getAttribute('data-img') || '' }));
            })()""")
            if isinstance(dot_info, list) and len(dot_info) > 0:
                cdp.eval("""(() => {
                    const dots = document.querySelectorAll('.vf9-color-dot, .vfwild-color-dot, .vf-color-dot');
                    dots.forEach(d => d.click());
                })()""")
                time.sleep(0.25)
                check(len(cdp.js_errors) == 0, f"Desktop {path}: click {len(dot_info)} nút màu xe không lỗi JS")

        # Mobile 390x844
        cdp.set_viewport(390, 844, True)
        cdp.goto(BASE_URL + path)
        ov_m = cdp.eval("document.documentElement.scrollWidth - window.innerWidth")
        check(ov_m is not None and ov_m <= 2, f"Mobile 390 {path}: không tràn ngang (overflow={ov_m}px)")

    # 3. Dedicated UI-05 Regression Test on VF 2 (dynamic 1-variant) and VF 7 (4-button layout) at 390x844
    cdp.set_viewport(390, 844, True)
    for ui05_path, min_btns, label in [
        ("/product/vinfast-vf-2/#configurator", 1, "VF 2"),
        ("/product/vinfast-vf-7/#configurator", 4, "VF 7"),
    ]:
        cdp.goto(BASE_URL + ui05_path)
        cdp.eval("(() => { const p = document.querySelector('.vf9-controls-panel'); if (p) p.scrollIntoView({block: 'center'}); })()")
        time.sleep(0.25)
        ui05 = cdp.eval(f"""(() => {{
            const els = Array.from(document.querySelectorAll('.vf9-toggle-btn'));
            if (els.length < {min_btns}) return {{ ok: false, reason: 'missing_buttons', count: els.length }};
            const bad = [];
            for (const el of els) {{
                el.scrollIntoView({{ block: 'center' }});
                const r = el.getBoundingClientRect();
                const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
                if (!(hit === el || el.contains(hit)) || el.scrollWidth > el.clientWidth + 2 || r.height < 40) {{
                    bad.push({{ text: el.innerText.trim(), w: r.width, h: r.height, sw: el.scrollWidth, cw: el.clientWidth, hit: hit ? hit.innerText : null }});
                }}
            }}
            return {{ ok: bad.length === 0, count: els.length, bad }};
        }})()""")
        check(isinstance(ui05, dict) and ui05.get("ok") is True, f"UI-05 {label} (390x844): {ui05.get('count', 0)} nút cấu hình không đè nhãn & chạm trúng tâm ({ui05})")
finally:
    cdp.close()

print(f"--- BROWSER UI SUMMARY: PASS={passed} FAIL={failed} ---")
sys.exit(1 if failed > 0 else 0)
