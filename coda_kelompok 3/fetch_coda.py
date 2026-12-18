import base64
import html
import json
import mimetypes
import os
import re
import time
from concurrent.futures import ThreadPoolExecutor, as_completed
from urllib.parse import urlparse

import requests

# ============================================================
# KONFIGURASI
# ============================================================
API_TOKEN = os.environ.get("CODA_API_TOKEN", "").strip()
BROWSER_URL = "https://docs.superhuman.com/d/Copy-of-KSDAS-S5-S6-S7_dY7uiMfIcFj/Overview-Project_suRqxBj7#_luL3dqAH"
OUTPUT_FILE = "index.html"
ALT_OUTPUT_FILE = "dokumen_coda_lengkap.html"
CACHE_FILE = "coda_raw_cache.json"

if not API_TOKEN:
    raise SystemExit("CODA_API_TOKEN environment variable belum diatur.")

HEADERS = {
    "Authorization": f"Bearer {API_TOKEN}",
    "Accept": "application/json",
    "Content-Type": "application/json",
}

SESSION = requests.Session()
SESSION.headers.update(HEADERS)


def resolve_doc_id(browser_url: str) -> str:
    for host in ["https://coda.io/apis/v1", "https://docs.superhuman.com/apis/v1"]:
        try:
            res = SESSION.get(f"{host}/resolveBrowserLink", params={"url": browser_url}, timeout=15)
            if res.status_code == 200:
                href = res.json()["resource"]["href"]
                return href.split("/docs/")[1].split("/pages")[0]
        except Exception:
            pass
    # Fallback manual
    seg = browser_url.split("/d/")[1].split("/")[0]
    if "_d" in seg:
        return seg.split("_d")[-1]
    return seg


def get_paginated(url: str) -> list:
    items = []
    next_url = url
    while next_url:
        res = SESSION.get(next_url, timeout=30)
        res.raise_for_status()
        data = res.json()
        items.extend(data.get("items", []))
        nt = data.get("nextPageToken")
        sep = "&" if "?" in url else "?"
        next_url = f"{url}{sep}pageToken={nt}" if nt else None
    return items


def export_page_html(base_url: str, page_id: str) -> str:
    export_url = f"{base_url}/pages/{page_id}/export"
    for attempt in range(4):
        res = SESSION.post(export_url, json={"outputFormat": "html"}, timeout=30)
        if res.status_code == 429:
            time.sleep(2 * (attempt + 1))
            continue
        res.raise_for_status()
        break
    req_id = res.json()["id"]
    status_url = f"{export_url}/{req_id}"
    for _ in range(60):
        sr = SESSION.get(status_url, timeout=30)
        if sr.status_code == 429:
            time.sleep(2)
            continue
        sr.raise_for_status()
        sd = sr.json()
        status = sd.get("status")
        if status in ("complete", "completed"):
            dl = sd.get("downloadLink") or sd.get("href")
            if not dl:
                return ""
            dl_res = requests.get(dl, timeout=60)
            dl_res.raise_for_status()
            return dl_res.text
        elif status == "failed":
            raise RuntimeError(f"Export failed for {page_id}: {sd}")
        time.sleep(1.2)
    raise TimeoutError(f"Export timed out for {page_id}")


def fetch_table_details(base_url: str, table: dict) -> dict:
    tid = table["id"]
    cols = []
    rows = []
    try:
        cols = get_paginated(f"{base_url}/tables/{tid}/columns")
        rows = get_paginated(f"{base_url}/tables/{tid}/rows?useColumnNames=true&valueFormat=simpleWithArrays")
    except Exception as e:
        print(f"  [WARN] Table {table.get('name')} ({tid}): {e}")
    return {
        "id": tid,
        "name": table.get("name", tid),
        "tableType": table.get("tableType", "table"),
        "parentId": (table.get("parent") or {}).get("id"),
        "browserLink": table.get("browserLink", ""),
        "rowCount": len(rows),
        "columns": [c.get("name", c.get("id")) for c in cols],
        "rows": [
            {str(k): v for k, v in (r.get("values") or {}).items()}
            for r in rows
        ],
    }


def download_as_data_uri(url: str, cache: dict) -> str:
    if not url or url.startswith("data:"):
        return url
    if url in cache:
        return cache[url]
    try:
        r = requests.get(url, timeout=20)
        if r.status_code == 200 and len(r.content) <= 2_500_000:
            ct = r.headers.get("Content-Type", "").split(";")[0].strip()
            if not ct or ct == "application/octet-stream":
                guess, _ = mimetypes.guess_type(urlparse(url).path)
                ct = guess or "image/png"
            b64 = base64.b64encode(r.content).decode("ascii")
            data_uri = f"data:{ct};base64,{b64}"
            cache[url] = data_uri
            return data_uri
    except Exception:
        pass
    cache[url] = url
    return url


def fetch_all_data():
    doc_id = resolve_doc_id(BROWSER_URL)
    print(f"Doc ID: {doc_id}")
    base_url = f"https://coda.io/apis/v1/docs/{doc_id}"

    doc_info = SESSION.get(base_url, timeout=30).json()
    print(f"Doc Name: {doc_info.get('name')} | Owner: {doc_info.get('ownerName')}")

    pages = get_paginated(f"{base_url}/pages")
    print(f"Pages found: {len(pages)}")

    tables_meta = get_paginated(f"{base_url}/tables")
    print(f"Tables found: {len(tables_meta)}")

    # Export all pages HTML in parallel (polite concurrency = 4)
    page_htmls = {}
    with ThreadPoolExecutor(max_workers=4) as ex:
        futs = {ex.submit(export_page_html, base_url, p["id"]): p for p in pages}
        for i, fut in enumerate(as_completed(futs), 1):
            p = futs[fut]
            try:
                page_htmls[p["id"]] = fut.result()
                print(f"  [{i}/{len(pages)}] Exported page: {p['name']}")
            except Exception as e:
                print(f"  [{i}/{len(pages)}] ERROR exporting {p['name']}: {e}")
                page_htmls[p["id"]] = f"<p><em>Gagal mengekspor halaman: {html.escape(str(e))}</em></p>"

    # Fetch all tables structured data
    tables_data = []
    with ThreadPoolExecutor(max_workers=5) as ex:
        futs = {ex.submit(fetch_table_details, base_url, t): t for t in tables_meta}
        for i, fut in enumerate(as_completed(futs), 1):
            res = fut.result()
            tables_data.append(res)
            print(f"  [{i}/{len(tables_meta)}] Table: {res['name']} ({res['rowCount']} rows)")

    # Collect all image URLs (doc icon, page icons, and <img> in HTML)
    img_urls = set()
    if (doc_info.get("icon") or {}).get("browserLink"):
        img_urls.add(doc_info["icon"]["browserLink"])
    for p in pages:
        if (p.get("icon") or {}).get("browserLink"):
            img_urls.add(p["icon"]["browserLink"])
    img_pattern = re.compile(r'<img\b[^>]*?\bsrc=["\']([^"\']+)["\']', re.IGNORECASE)
    for h_str in page_htmls.values():
        for m in img_pattern.finditer(h_str):
            img_urls.add(html.unescape(m.group(1)))

    print(f"Downloading & embedding {len(img_urls)} media/icon assets...")
    media_cache = {}
    with ThreadPoolExecutor(max_workers=8) as ex:
        futs = {ex.submit(download_as_data_uri, u, {}): u for u in img_urls}
        for fut in as_completed(futs):
            u = futs[fut]
            try:
                media_cache[u] = fut.result()
            except Exception:
                media_cache[u] = u

    # Replace image URLs in page HTMLs
    media_count = 0
    for pid, h_str in page_htmls.items():
        def _repl(m):
            nonlocal media_count
            media_count += 1
            orig = html.unescape(m.group(1))
            new_src = media_cache.get(orig, orig)
            return m.group(0).replace(m.group(1), new_src)
        page_htmls[pid] = img_pattern.sub(_repl, h_str)

    bundle = {
        "doc": doc_info,
        "docIcon": media_cache.get((doc_info.get("icon") or {}).get("browserLink", ""), ""),
        "pages": pages,
        "pageHtmls": page_htmls,
        "pageIcons": {
            p["id"]: media_cache.get((p.get("icon") or {}).get("browserLink", ""), "")
            for p in pages
        },
        "tables": tables_data,
        "mediaCount": media_count,
    }

    with open(CACHE_FILE, "w", encoding="utf-8") as f:
        json.dump(bundle, f, ensure_ascii=False)
    print(f"Saved raw bundle to {CACHE_FILE} (media embedded: {media_count})")
    return bundle


if __name__ == "__main__":
    fetch_all_data()
