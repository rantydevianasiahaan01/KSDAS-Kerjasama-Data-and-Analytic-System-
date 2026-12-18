import html
import json
import os
import re
from urllib.parse import urlparse

CACHE_FILE = "coda_raw_cache.json"
OUTPUT_FILES = ["index.html", "dokumen_coda_lengkap.html"]


def build_link_map(pages: list) -> dict:
    """Map any Coda/Superhuman page URL or slug to its internal page ID."""
    lmap = {}
    for p in pages:
        pid = p["id"]
        bl = p.get("browserLink", "")
        if bl:
            lmap[bl] = pid
            # Also map without fragment or with coda.io host
            parsed = urlparse(bl)
            lmap[parsed.path] = pid
            # Last path segment (e.g., _suRqxBj7)
            seg = parsed.path.rstrip("/").split("/")[-1]
            if seg:
                lmap[seg] = pid
        lmap[pid] = pid
    return lmap


def rewrite_links(raw_html: str, link_map: dict) -> str:
    """Rewrite internal Coda/Superhuman links to offline viewer navigation & wrap tables."""
    if not raw_html:
        return ""

    anchor_re = re.compile(r'<a\b([^>]*?)href=["\']([^"\']+)["\']([^>]*)>', re.IGNORECASE)

    def _repl_a(m):
        pre, href, post = m.group(1), html.unescape(m.group(2)), m.group(3)
        target_pid = None
        if href in link_map:
            target_pid = link_map[href]
        else:
            parsed = urlparse(href)
            if parsed.netloc in ("docs.superhuman.com", "coda.io", ""):
                if parsed.path in link_map:
                    target_pid = link_map[parsed.path]
                else:
                    seg = parsed.path.rstrip("/").split("/")[-1]
                    if seg in link_map:
                        target_pid = link_map[seg]
                    elif "_" in seg:
                        # e.g. Overview-Project_suRqxBj7 -> _suRqxBj7
                        short_seg = "_" + seg.split("_")[-1]
                        if short_seg in link_map:
                            target_pid = link_map[short_seg]

        if target_pid:
            return f'<a{pre}href="#page-{target_pid}" data-page-id="{target_pid}" class="internal-page-link"{post}>'
        return f'<a{pre}href="{html.escape(href, quote=True)}" target="_blank" rel="noopener noreferrer"{post}>'

    out = anchor_re.sub(_repl_a, raw_html)
    # Wrap <table> in scroll container
    out = re.sub(r'(<table\b[^>]*>)', r'<div class="table-scroll-wrap">\1', out, flags=re.IGNORECASE)
    out = re.sub(r'(</table>)', r'\1</div>', out, flags=re.IGNORECASE)
    return out


def strip_html_text(raw_html: str) -> str:
    text = re.sub(r'<[^>]+>', ' ', raw_html or '')
    text = html.unescape(text)
    return re.sub(r'\s+', ' ', text).strip()


def build_html():
    with open(CACHE_FILE, "r", encoding="utf-8") as f:
        bundle = json.load(f)

    doc = bundle["doc"]
    pages = bundle["pages"]
    page_htmls = bundle["pageHtmls"]
    page_icons = bundle["pageIcons"]
    tables = bundle["tables"]
    media_count = bundle.get("mediaCount", 0)
    doc_icon = bundle.get("docIcon", "")

    link_map = build_link_map(pages)

    # Prepare clean page objects for frontend
    clean_pages = []
    for p in pages:
        pid = p["id"]
        processed_html = rewrite_links(page_htmls.get(pid, ""), link_map)
        plain_text = strip_html_text(processed_html)
        authors = [a.get("name") for a in (p.get("authors") or []) if a.get("name")]
        clean_pages.append({
            "id": pid,
            "name": p.get("name", "Untitled"),
            "subtitle": p.get("subtitle", ""),
            "parentId": (p.get("parent") or {}).get("id"),
            "childrenIds": [c["id"] for c in (p.get("children") or [])],
            "isHidden": bool(p.get("isHidden") or p.get("isEffectivelyHidden")),
            "icon": page_icons.get(pid, ""),
            "updatedAt": (p.get("updatedAt") or "")[:10],
            "updatedBy": (p.get("updatedBy") or {}).get("name", ""),
            "authors": authors,
            "html": processed_html,
            "plainText": plain_text,
        })

    total_rows = sum(t.get("rowCount", 0) for t in tables)

    payload = {
        "doc": {
            "id": doc.get("id", ""),
            "name": doc.get("name", "Coda Document"),
            "ownerName": doc.get("ownerName", ""),
            "updatedAt": (doc.get("updatedAt") or "")[:10],
            "icon": doc_icon,
        },
        "stats": {
            "pages": len(clean_pages),
            "tables": len(tables),
            "rows": total_rows,
            "media": media_count,
        },
        "pages": clean_pages,
        "tables": tables,
    }

    payload_json = json.dumps(payload, ensure_ascii=False).replace("</", "<\\/")
    doc_title_esc = html.escape(payload["doc"]["name"])

    html_doc = f"""<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{doc_title_esc} — Offline Interactive Viewer</title>
  <style>
    :root {{
      --bg: #ffffff;
      --bg-sidebar: #f8f9fb;
      --bg-card: #f3f5f8;
      --bg-hover: #eef1f6;
      --bg-active: #e6f0ff;
      --text: #181c25;
      --text-muted: #64748b;
      --border: #e5e7eb;
      --accent: #2563eb;
      --accent-soft: rgba(37, 99, 235, 0.12);
      --green: #16a34a;
      --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      --radius: 8px;
      --sidebar-w: 280px;
      --toc-w: 240px;
      --header-h: 52px;
    }}
    html.dark {{
      --bg: #0f172a;
      --bg-sidebar: #111827;
      --bg-card: #1e293b;
      --bg-hover: #1e293b;
      --bg-active: #1e3a8a;
      --text: #f1f5f9;
      --text-muted: #94a3b8;
      --border: #263144;
      --accent: #60a5fa;
      --accent-soft: rgba(96, 165, 250, 0.15);
      --green: #4ade80;
      --shadow: 0 4px 24px rgba(0, 0, 0, 0.4);
    }}
    * {{ box-sizing: border-box; }}
    html, body {{
      margin: 0; padding: 0; height: 100%;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: var(--bg); color: var(--text);
      font-size: 14.5px; line-height: 1.65;
    }}
    .app {{
      display: flex; height: 100vh; overflow: hidden;
    }}
    /* SIDEBAR */
    .sidebar {{
      width: var(--sidebar-w); min-width: var(--sidebar-w);
      background: var(--bg-sidebar); border-right: 1px solid var(--border);
      display: flex; flex-direction: column; height: 100%;
      transition: margin-left 0.2s ease;
    }}
    .sidebar.collapsed {{
      margin-left: calc(-1 * var(--sidebar-w));
    }}
    .doc-header {{
      padding: 14px 14px 10px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }}
    .doc-icon {{
      width: 32px; height: 32px; border-radius: 7px; object-fit: contain;
      background: var(--bg-card); padding: 3px; flex-shrink: 0;
    }}
    .doc-meta {{ min-width: 0; flex: 1; }}
    .doc-title {{
      font-weight: 700; font-size: 14px; white-space: nowrap;
      overflow: hidden; text-overflow: ellipsis;
    }}
    .doc-sub {{
      font-size: 11.5px; color: var(--text-muted); white-space: nowrap;
      overflow: hidden; text-overflow: ellipsis;
    }}
    .sidebar-search-btn {{
      margin: 10px 12px 6px; padding: 7px 10px; border-radius: 7px;
      border: 1px solid var(--border); background: var(--bg);
      color: var(--text-muted); font-size: 12.5px; cursor: pointer;
      display: flex; align-items: center; justify-content: space-between;
      transition: border-color 0.15s;
    }}
    .sidebar-search-btn:hover {{ border-color: var(--accent); color: var(--text); }}
    .kbd {{
      font-size: 10.5px; padding: 1px 5px; border-radius: 4px;
      background: var(--bg-card); border: 1px solid var(--border);
      color: var(--text-muted); font-family: monospace;
    }}
    .filter-row {{
      padding: 4px 12px 8px; display: flex; gap: 6px; align-items: center;
    }}
    .filter-input {{
      flex: 1; min-width: 0; padding: 5px 8px; border-radius: 6px;
      border: 1px solid var(--border); background: var(--bg); color: var(--text);
      font-size: 12px; outline: none;
    }}
    .filter-input:focus {{ border-color: var(--accent); }}
    .btn-mini {{
      padding: 5px 8px; border-radius: 6px; border: 1px solid var(--border);
      background: var(--bg); color: var(--text-muted); font-size: 11.5px;
      cursor: pointer; white-space: nowrap;
    }}
    .btn-mini:hover {{ background: var(--bg-hover); color: var(--text); }}
    .tree-scroll {{
      flex: 1; overflow-y: auto; padding: 4px 8px 14px;
    }}
    .tree-item {{
      display: flex; align-items: center; gap: 6px;
      padding: 5px 8px; border-radius: 6px; cursor: pointer;
      font-size: 13px; color: var(--text); user-select: none;
      margin-bottom: 1px;
    }}
    .tree-item:hover {{ background: var(--bg-hover); }}
    .tree-item.active {{
      background: var(--bg-active); color: var(--accent); font-weight: 600;
    }}
    .tree-toggle {{
      width: 16px; height: 16px; display: inline-flex; align-items: center;
      justify-content: center; font-size: 10px; color: var(--text-muted);
      border-radius: 4px; flex-shrink: 0;
    }}
    .tree-toggle:hover {{ background: var(--border); }}
    .tree-icon {{ width: 16px; height: 16px; object-fit: contain; flex-shrink: 0; }}
    .tree-label {{
      flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }}
    .tree-badge {{
      font-size: 10.5px; padding: 0 5px; border-radius: 99px;
      background: var(--bg-card); color: var(--text-muted);
    }}
    .sidebar-footer {{
      padding: 9px 12px; border-top: 1px solid var(--border);
      font-size: 11px; color: var(--text-muted);
      display: flex; align-items: center; justify-content: space-between;
    }}
    .offline-pill {{
      color: var(--green); font-weight: 600;
    }}

    /* MAIN AREA */
    .main-wrap {{
      flex: 1; min-width: 0; display: flex; flex-direction: column; height: 100%;
    }}
    .topbar {{
      height: var(--header-h); min-height: var(--header-h);
      border-bottom: 1px solid var(--border); padding: 0 16px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      background: var(--bg);
    }}
    .topbar-left {{
      display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;
    }}
    .breadcrumbs {{
      display: flex; align-items: center; gap: 6px; font-size: 13px;
      color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }}
    .crumb-link {{ cursor: pointer; }}
    .crumb-link:hover {{ color: var(--accent); text-decoration: underline; }}
    .crumb-current {{ color: var(--text); font-weight: 600; }}
    .topbar-actions {{
      display: flex; align-items: center; gap: 6px; flex-shrink: 0;
    }}
    .top-btn {{
      padding: 5px 10px; border-radius: 7px; border: 1px solid var(--border);
      background: var(--bg); color: var(--text); font-size: 12.5px;
      cursor: pointer; display: inline-flex; align-items: center; gap: 5px;
      transition: all 0.15s;
    }}
    .top-btn:hover {{ background: var(--bg-hover); }}
    .top-btn.active {{
      background: var(--bg-active); border-color: var(--accent); color: var(--accent); font-weight: 600;
    }}

    /* WORKSPACE BODY */
    .workspace {{
      flex: 1; min-height: 0; display: flex; overflow: hidden;
    }}
    .content-scroll {{
      flex: 1; min-width: 0; overflow-y: auto; padding: 32px 36px 80px;
      scroll-behavior: smooth;
    }}
    .content-container {{
      max-width: 860px; margin: 0 auto; transition: max-width 0.2s ease;
    }}
    .content-container.wide {{
      max-width: 100%;
    }}

    /* PAGE HEADER & CONTENT */
    .page-header {{ margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }}
    .page-title-row {{ display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }}
    .page-hero-icon {{ width: 38px; height: 38px; object-fit: contain; }}
    .page-title {{ margin: 0; font-size: 30px; font-weight: 800; line-height: 1.25; }}
    .page-subtitle {{ margin: 4px 0 10px; color: var(--text-muted); font-size: 15px; }}
    .page-meta {{
      display: flex; flex-wrap: wrap; gap: 10px; font-size: 12px; color: var(--text-muted);
    }}
    .meta-pill {{
      background: var(--bg-card); padding: 3px 9px; border-radius: 6px;
      border: 1px solid var(--border); display: inline-flex; align-items: center; gap: 5px;
    }}
    .subpages-grid {{
      display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
      gap: 10px; margin-bottom: 24px;
    }}
    .subpage-card {{
      padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border);
      background: var(--bg-sidebar); cursor: pointer; display: flex; align-items: center; gap: 9px;
      font-size: 13px; font-weight: 500; transition: border-color 0.15s, transform 0.1s;
    }}
    .subpage-card:hover {{ border-color: var(--accent); transform: translateY(-1px); }}

    /* CODA EXPORTED HTML STYLING */
    .coda-body {{ font-size: 15px; line-height: 1.7; word-wrap: break-word; }}
    .coda-body h1 {{ font-size: 24px; margin: 26px 0 12px; font-weight: 700; }}
    .coda-body h2 {{ font-size: 20px; margin: 22px 0 10px; font-weight: 700; }}
    .coda-body h3 {{ font-size: 17px; margin: 18px 0 8px; font-weight: 600; }}
    .coda-body a {{ color: var(--accent); text-decoration: none; }}
    .coda-body a:hover {{ text-decoration: underline; }}
    .coda-body blockquote {{
      margin: 14px 0; padding: 10px 16px; border-left: 4px solid var(--accent);
      background: var(--bg-card); border-radius: 0 6px 6px 0;
    }}
    .coda-body img {{
      max-width: 100%; height: auto; border-radius: 6px; margin: 8px 0;
      cursor: zoom-in; border: 1px solid var(--border);
    }}
    .coda-body pre, .coda-body code {{
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      background: var(--bg-card); border-radius: 4px;
    }}
    .coda-body code {{ padding: 2px 5px; font-size: 13px; }}
    .coda-body pre {{ padding: 12px 14px; overflow-x: auto; border: 1px solid var(--border); }}
    .table-scroll-wrap {{
      width: 100%; overflow-x: auto; margin: 16px 0;
      border: 1px solid var(--border); border-radius: 8px;
    }}
    .coda-body table, .data-table {{
      width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left;
    }}
    .coda-body th, .coda-body td, .data-table th, .data-table td {{
      padding: 8px 12px; border-bottom: 1px solid var(--border); border-right: 1px solid var(--border);
      vertical-align: top;
    }}
    .coda-body th:last-child, .coda-body td:last-child,
    .data-table th:last-child, .data-table td:last-child {{ border-right: none; }}
    .coda-body th, .data-table th {{
      background: var(--bg-card); font-weight: 600; white-space: nowrap;
    }}
    .coda-body tr:hover td, .data-table tbody tr:hover td {{
      background: var(--bg-hover);
    }}

    /* STRUCTURED API TABLES SECTION */
    .api-tables-section {{
      margin-top: 36px; padding-top: 20px; border-top: 2px dashed var(--border);
    }}
    .api-table-card {{
      border: 1px solid var(--border); border-radius: 8px; margin-bottom: 16px;
      background: var(--bg); overflow: hidden;
    }}
    .api-table-head {{
      padding: 10px 14px; background: var(--bg-sidebar); border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    }}
    .api-table-filter {{
      padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border);
      background: var(--bg); color: var(--text); font-size: 12px; width: 200px;
    }}

    /* ALL PAGES MODE DIVIDER */
    .all-page-section {{
      margin-bottom: 64px; padding-bottom: 40px; border-bottom: 3px solid var(--border);
    }}

    /* PAGE NAV FOOTER */
    .page-nav-footer {{
      display: flex; justify-content: space-between; gap: 14px; margin-top: 40px;
      padding-top: 20px; border-top: 1px solid var(--border);
    }}
    .nav-card-btn {{
      flex: 1; padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border);
      background: var(--bg-sidebar); cursor: pointer; text-align: left; color: var(--text);
    }}
    .nav-card-btn.next {{ text-align: right; }}
    .nav-card-btn:hover {{ border-color: var(--accent); }}
    .nav-card-dir {{ font-size: 11.5px; color: var(--text-muted); }}
    .nav-card-name {{ font-size: 14px; font-weight: 600; margin-top: 2px; }}

    /* RIGHT TOC SIDEBAR */
    .toc-sidebar {{
      width: var(--toc-w); min-width: var(--toc-w);
      border-left: 1px solid var(--border); background: var(--bg);
      padding: 20px 14px; overflow-y: auto;
    }}
    .toc-sidebar.hidden {{ display: none; }}
    .toc-title {{
      font-size: 11px; font-weight: 700; letter-spacing: 0.06em;
      color: var(--text-muted); margin-bottom: 10px; text-transform: uppercase;
    }}
    .toc-link {{
      display: block; padding: 4px 8px; font-size: 12.5px; color: var(--text-muted);
      text-decoration: none; border-radius: 5px; margin-bottom: 2px;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer;
    }}
    .toc-link:hover {{ background: var(--bg-hover); color: var(--text); }}
    .toc-link.active {{ color: var(--accent); font-weight: 600; background: var(--accent-soft); }}
    .toc-link.lvl-2 {{ padding-left: 18px; }}
    .toc-link.lvl-3 {{ padding-left: 28px; font-size: 12px; }}

    /* SEARCH MODAL */
    .modal-backdrop {{
      position: fixed; inset: 0; background: rgba(0,0,0,0.45);
      display: none; align-items: flex-start; justify-content: center;
      padding-top: 10vh; z-index: 1000;
    }}
    .modal-backdrop.open {{ display: flex; }}
    .modal-box {{
      width: min(680px, 92vw); max-height: 75vh; background: var(--bg);
      border: 1px solid var(--border); border-radius: 12px; box-shadow: var(--shadow);
      display: flex; flex-direction: column; overflow: hidden;
    }}
    .modal-input-row {{
      padding: 12px 16px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }}
    .modal-input {{
      flex: 1; border: none; background: transparent; color: var(--text);
      font-size: 15px; outline: none;
    }}
    .modal-results {{
      overflow-y: auto; padding: 8px; max-height: 58vh;
    }}
    .search-item {{
      padding: 10px 12px; border-radius: 8px; cursor: pointer; margin-bottom: 4px;
    }}
    .search-item:hover {{ background: var(--bg-hover); }}
    .search-item-title {{ font-weight: 600; font-size: 13.5px; display: flex; align-items: center; gap: 8px; }}
    .search-item-type {{
      font-size: 10.5px; padding: 1px 6px; border-radius: 4px;
      background: var(--accent-soft); color: var(--accent);
    }}
    .search-item-snippet {{ font-size: 12.5px; color: var(--text-muted); margin-top: 3px; }}
    mark {{ background: #fef08a; color: #111827; border-radius: 2px; padding: 0 2px; }}

    /* LIGHTBOX */
    .lightbox {{
      position: fixed; inset: 0; background: rgba(0,0,0,0.85);
      display: none; align-items: center; justify-content: center;
      z-index: 2000; cursor: zoom-out; padding: 24px;
    }}
    .lightbox.open {{ display: flex; }}
    .lightbox img {{ max-width: 95vw; max-height: 92vh; border-radius: 8px; }}

    @media (max-width: 960px) {{
      .toc-sidebar {{ display: none !important; }}
      .sidebar {{ position: fixed; z-index: 500; height: 100%; }}
      .content-scroll {{ padding: 20px 16px 60px; }}
    }}
  </style>
</head>
<body>
  <div class="app">
    <aside class="sidebar" id="sidebar">
      <div class="doc-header">
        <img id="docIconImg" class="doc-icon" alt="" />
        <div class="doc-meta">
          <div class="doc-title" id="docTitle"></div>
          <div class="doc-sub" id="docSub"></div>
        </div>
      </div>

      <button class="sidebar-search-btn" id="openSearchBtn">
        <span>🔍 Cari seluruh dokumen &amp; tabel...</span>
        <span class="kbd">Ctrl K</span>
      </button>

      <div class="filter-row">
        <input type="text" class="filter-input" id="pageFilterInput" placeholder="Filter halaman..." />
        <button class="btn-mini" id="toggleExpandAllBtn">Tutup Semua</button>
      </div>

      <div class="tree-scroll" id="pageTree"></div>

      <div class="sidebar-footer">
        <span id="footerStats"></span>
        <span class="offline-pill">Offline Ready ✓</span>
      </div>
    </aside>

    <div class="main-wrap">
      <header class="topbar">
        <div class="topbar-left">
          <button class="top-btn" id="toggleSidebarBtn" title="Tampilkan/Sembunyikan Sidebar">☰</button>
          <div class="breadcrumbs" id="breadcrumbs"></div>
        </div>
        <div class="topbar-actions">
          <button class="top-btn" id="topSearchBtn">🔍 Cari</button>
          <button class="top-btn" id="allPagesBtn">📄 Mode Semua Halaman</button>
          <button class="top-btn" id="wideBtn">↔ Lebar</button>
          <button class="top-btn active" id="tocBtn">📑 Daftar Isi</button>
          <button class="top-btn" id="darkBtn" title="Mode Gelap/Terang">🌙</button>
        </div>
      </header>

      <div class="workspace">
        <main class="content-scroll" id="contentScroll">
          <div class="content-container" id="contentContainer"></div>
        </main>
        <aside class="toc-sidebar" id="tocSidebar">
          <div class="toc-title">Daftar Isi Halaman</div>
          <div id="tocList"></div>
        </aside>
      </div>
    </div>
  </div>

  <div class="modal-backdrop" id="searchModal">
    <div class="modal-box">
      <div class="modal-input-row">
        <span>🔍</span>
        <input type="text" class="modal-input" id="globalSearchInput" placeholder="Ketik kata kunci (halaman, isi dokumen, atau isi tabel)..." />
        <span class="kbd">ESC</span>
      </div>
      <div class="modal-results" id="searchResults"></div>
    </div>
  </div>

  <div class="lightbox" id="lightbox">
    <img id="lightboxImg" src="" alt="Preview" />
  </div>

  <script id="coda-data" type="application/json">{payload_json}</script>
  <script>
    (function () {{
      const DATA = JSON.parse(document.getElementById('coda-data').textContent);
      const pageMap = new Map(DATA.pages.map(p => [p.id, p]));
      const tablesByPage = new Map();
      for (const t of DATA.tables) {{
        const pid = t.parentId || '__unassigned__';
        if (!tablesByPage.has(pid)) tablesByPage.set(pid, []);
        tablesByPage.get(pid).push(t);
      }}

      const state = {{
        activePageId: DATA.pages[0]?.id || '',
        allPagesMode: false,
        wideMode: false,
        tocVisible: true,
        sidebarCollapsed: false,
        expandedIds: new Set(DATA.pages.filter(p => p.childrenIds && p.childrenIds.length > 0).map(p => p.id)),
        filterText: '',
        allExpanded: true,
      }};

      // Init header & footer stats
      const docIconImg = document.getElementById('docIconImg');
      if (DATA.doc.icon) docIconImg.src = DATA.doc.icon;
      else docIconImg.style.display = 'none';
      document.getElementById('docTitle').textContent = DATA.doc.name;
      document.getElementById('docSub').textContent = `${{DATA.doc.ownerName || 'Coda'}} · ${{DATA.stats.pages}} Hal · ${{DATA.stats.rows.toLocaleString('id-ID')}} Baris`;
      document.getElementById('pageFilterInput').placeholder = `Filter ${{DATA.stats.pages}} halaman...`;
      document.getElementById('footerStats').textContent = `${{DATA.stats.pages}} Hal · ${{DATA.stats.tables}} Tabel · ${{DATA.stats.media}} Media`;

      // Dark mode persistence
      if (localStorage.getItem('coda_offline_dark') === '1') {{
        document.documentElement.classList.add('dark');
        document.getElementById('darkBtn').textContent = '☀️';
      }}

      function escapeHtml(str) {{
        return String(str ?? '').replace(/[&<>"']/g, s => ({{
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }}[s]));
      }}

      function getChildren(parentId) {{
        const p = pageMap.get(parentId);
        if (p && p.childrenIds && p.childrenIds.length) {{
          return p.childrenIds.map(id => pageMap.get(id)).filter(Boolean);
        }}
        return DATA.pages.filter(x => x.parentId === parentId);
      }}

      function getRootPages() {{
        return DATA.pages.filter(p => !p.parentId || !pageMap.has(p.parentId));
      }}

      function renderTree() {{
        const container = document.getElementById('pageTree');
        container.innerHTML = '';
        const q = state.filterText.trim().toLowerCase();

        function matchesFilter(page) {{
          if (!q) return true;
          if (page.name.toLowerCase().includes(q)) return true;
          return getChildren(page.id).some(matchesFilter);
        }}

        function buildNode(page, depth) {{
          if (!matchesFilter(page)) return;
          const children = getChildren(page.id);
          const hasChildren = children.length > 0;
          const isExpanded = q ? true : state.expandedIds.has(page.id);

          const row = document.createElement('div');
          row.className = 'tree-item' + (!state.allPagesMode && state.activePageId === page.id ? ' active' : '');
          row.style.paddingLeft = `${{8 + depth * 16}}px`;

          const toggle = document.createElement('span');
          toggle.className = 'tree-toggle';
          toggle.textContent = hasChildren ? (isExpanded ? '▾' : '▸') : '';
          toggle.onclick = (e) => {{
            e.stopPropagation();
            if (!hasChildren) return;
            if (state.expandedIds.has(page.id)) state.expandedIds.delete(page.id);
            else state.expandedIds.add(page.id);
            renderTree();
          }};
          row.appendChild(toggle);

          if (page.icon) {{
            const img = document.createElement('img');
            img.src = page.icon;
            img.className = 'tree-icon';
            img.alt = '';
            row.appendChild(img);
          }} else {{
            const ico = document.createElement('span');
            ico.textContent = '📄';
            ico.style.fontSize = '13px';
            row.appendChild(ico);
          }}

          const label = document.createElement('span');
          label.className = 'tree-label';
          label.textContent = page.name;
          row.appendChild(label);

          if (hasChildren) {{
            const badge = document.createElement('span');
            badge.className = 'tree-badge';
            badge.textContent = children.length;
            row.appendChild(badge);
          }}

          row.onclick = () => navigateTo(page.id);
          container.appendChild(row);

          if (hasChildren && isExpanded) {{
            for (const ch of children) buildNode(ch, depth + 1);
          }}
        }}

        for (const root of getRootPages()) buildNode(root, 0);
      }}

      function getBreadcrumbs(pageId) {{
        const chain = [];
        let cur = pageMap.get(pageId);
        const seen = new Set();
        while (cur && !seen.has(cur.id)) {{
          seen.add(cur.id);
          chain.unshift(cur);
          cur = cur.parentId ? pageMap.get(cur.parentId) : null;
        }}
        return chain;
      }}

      function renderBreadcrumbs() {{
        const el = document.getElementById('breadcrumbs');
        if (state.allPagesMode) {{
          el.innerHTML = `<span class="crumb-link" onclick="window.__nav('${{DATA.pages[0]?.id}}')">${{escapeHtml(DATA.doc.name)}}</span> <span>/</span> <span class="crumb-current">Semua Halaman (${{DATA.pages.length}})</span>`;
          return;
        }}
        const chain = getBreadcrumbs(state.activePageId);
        let htmlParts = [`<span class="crumb-link" onclick="window.__nav('${{DATA.pages[0]?.id}}')">${{escapeHtml(DATA.doc.name)}}</span>`];
        chain.forEach((p, idx) => {{
          htmlParts.push('<span>/</span>');
          if (idx === chain.length - 1) {{
            htmlParts.push(`<span class="crumb-current">${{escapeHtml(p.name)}}</span>`);
          }} else {{
            htmlParts.push(`<span class="crumb-link" onclick="window.__nav('${{p.id}}')">${{escapeHtml(p.name)}}</span>`);
          }}
        }});
        el.innerHTML = htmlParts.join('');
      }}

      function buildApiTableHtml(table) {{
        const cols = table.columns || [];
        const rows = table.rows || [];
        const tid = escapeHtml(table.id);
        let headCells = cols.map(c => `<th>${{escapeHtml(c)}}</th>`).join('');
        let bodyRows = rows.map(r => {{
          const tds = cols.map(c => {{
            let val = r[c];
            if (Array.isArray(val)) val = val.join(', ');
            else if (val && typeof val === 'object') val = JSON.stringify(val);
            return `<td>${{escapeHtml(val ?? '')}}</td>`;
          }}).join('');
          return `<tr>${{tds}}</tr>`;
        }}).join('');

        return `
          <div class="api-table-card" id="tbl-${{tid}}">
            <div class="api-table-head">
              <div>
                <strong>📊 ${{escapeHtml(table.name)}}</strong>
                <span class="tree-badge" style="margin-left:6px;">${{rows.length}} baris · ${{cols.length}} kolom</span>
              </div>
              <input type="text" class="api-table-filter" placeholder="Filter baris tabel..." oninput="window.__filterTable(this, 'tbody-${{tid}}')" />
            </div>
            <div class="table-scroll-wrap" style="margin:0;border:none;border-radius:0;">
              <table class="data-table">
                <thead><tr>${{headCells}}</tr></thead>
                <tbody id="tbody-${{tid}}">${{bodyRows}}</tbody>
              </table>
            </div>
          </div>
        `;
      }}

      function renderPageBlock(page) {{
        const children = getChildren(page.id);
        const pageTables = tablesByPage.get(page.id) || [];
        const iconHtml = page.icon
          ? `<img src="${{page.icon}}" class="page-hero-icon" alt="" />`
          : `<span style="font-size:32px;">📄</span>`;

        const subCardsHtml = children.length ? `
          <div class="subpages-grid">
            ${{children.map(ch => `
              <div class="subpage-card" onclick="window.__nav('${{ch.id}}')">
                ${{ch.icon ? `<img src="${{ch.icon}}" class="tree-icon" alt="" />` : '<span>📄</span>'}}
                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${{escapeHtml(ch.name)}}</span>
              </div>
            `).join('')}}
          </div>
        ` : '';

        const tablesHtml = pageTables.length ? `
          <div class="api-tables-section">
            <h3 style="margin-top:0;">Data Tabel Terstruktur (${{pageTables.length}})</h3>
            ${{pageTables.map(buildApiTableHtml).join('')}}
          </div>
        ` : '';

        return `
          <article class="page-article" id="sec-${{page.id}}">
            <div class="page-header">
              <div class="page-title-row">
                ${{iconHtml}}
                <h1 class="page-title">${{escapeHtml(page.name)}}</h1>
              </div>
              ${{page.subtitle ? `<p class="page-subtitle">${{escapeHtml(page.subtitle)}}</p>` : ''}}
              <div class="page-meta">
                ${{page.updatedAt ? `<span class="meta-pill">🕒 Diperbarui: ${{escapeHtml(page.updatedAt)}}</span>` : ''}}
                ${{children.length ? `<span class="meta-pill">📁 ${{children.length}} Sub-halaman</span>` : ''}}
                ${{pageTables.length ? `<span class="meta-pill">📊 ${{pageTables.length}} Tabel</span>` : ''}}
                ${{page.updatedBy ? `<span class="meta-pill">👤 ${{escapeHtml(page.updatedBy)}}</span>` : ''}}
              </div>
            </div>
            ${{subCardsHtml}}
            <div class="coda-body">${{page.html || '<p><em>Halaman ini tidak memiliki konten teks.</em></p>'}}</div>
            ${{tablesHtml}}
          </article>
        `;
      }}

      function buildToc() {{
        const tocList = document.getElementById('tocList');
        const container = document.getElementById('contentContainer');
        const headings = container.querySelectorAll('h1, h2, h3, h4');
        const items = [];
        let idx = 0;
        headings.forEach(h => {{
          if (h.classList.contains('page-title') && !state.allPagesMode) return;
          const text = h.textContent.trim();
          if (!text) return;
          const id = 'toc-h-' + (++idx);
          h.id = id;
          const tag = h.tagName.toLowerCase();
          const lvl = tag === 'h1' ? 1 : (tag === 'h2' ? 2 : 3);
          items.push({{ id, text, lvl }});
        }});

        if (!items.length) {{
          tocList.innerHTML = '<div style="font-size:12px;color:var(--text-muted);">Tidak ada sub-judul di halaman ini.</div>';
          return;
        }}
        tocList.innerHTML = items.map(it =>
          `<a class="toc-link lvl-${{it.lvl}}" data-target="${{it.id}}">${{escapeHtml(it.text)}}</a>`
        ).join('');
        tocList.querySelectorAll('.toc-link').forEach(a => {{
          a.onclick = () => {{
            const target = document.getElementById(a.dataset.target);
            if (target) target.scrollIntoView({{ behavior: 'smooth', block: 'start' }});
          }};
        }});
      }}

      function renderContent() {{
        const container = document.getElementById('contentContainer');
        const scrollEl = document.getElementById('contentScroll');

        if (state.allPagesMode) {{
          container.innerHTML = DATA.pages.map(p =>
            `<div class="all-page-section">${{renderPageBlock(p)}}</div>`
          ).join('');
        }} else {{
          const page = pageMap.get(state.activePageId) || DATA.pages[0];
          const idx = DATA.pages.findIndex(p => p.id === page.id);
          const prev = idx > 0 ? DATA.pages[idx - 1] : null;
          const next = idx < DATA.pages.length - 1 ? DATA.pages[idx + 1] : null;

          const footerNav = `
            <div class="page-nav-footer">
              ${{prev ? `<button class="nav-card-btn prev" onclick="window.__nav('${{prev.id}}')"><div class="nav-card-dir">← Sebelumnya</div><div class="nav-card-name">${{escapeHtml(prev.name)}}</div></button>` : '<div></div>'}}
              ${{next ? `<button class="nav-card-btn next" onclick="window.__nav('${{next.id}}')"><div class="nav-card-dir">Berikutnya →</div><div class="nav-card-name">${{escapeHtml(next.name)}}</div></button>` : '<div></div>'}}
            </div>
          `;
          container.innerHTML = renderPageBlock(page) + footerNav;
        }}

        // Attach internal link handlers & image lightbox
        container.querySelectorAll('a.internal-page-link').forEach(a => {{
          a.onclick = (e) => {{
            e.preventDefault();
            navigateTo(a.dataset.pageId);
          }};
        }});
        container.querySelectorAll('.coda-body img').forEach(img => {{
          img.onclick = () => {{
            document.getElementById('lightboxImg').src = img.src;
            document.getElementById('lightbox').classList.add('open');
          }};
        }});

        scrollEl.scrollTop = 0;
        renderBreadcrumbs();
        buildToc();
      }}

      function navigateTo(pageId, scrollToId) {{
        if (!pageMap.has(pageId)) return;
        state.allPagesMode = false;
        document.getElementById('allPagesBtn').classList.remove('active');
        state.activePageId = pageId;
        // Expand ancestors in tree
        let cur = pageMap.get(pageId);
        while (cur && cur.parentId) {{
          state.expandedIds.add(cur.parentId);
          cur = pageMap.get(cur.parentId);
        }}
        if (location.hash !== '#page-' + pageId) {{
          history.replaceState(null, '', '#page-' + pageId);
        }}
        renderTree();
        renderContent();
        if (scrollToId) {{
          setTimeout(() => {{
            const el = document.getElementById(scrollToId);
            if (el) el.scrollIntoView({{ behavior: 'smooth', block: 'start' }});
          }}, 50);
        }}
      }}

      window.__nav = navigateTo;
      window.__filterTable = function (input, tbodyId) {{
        const q = input.value.trim().toLowerCase();
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        for (const tr of tbody.rows) {{
          tr.style.display = !q || tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        }}
      }};

      // Global search
      const searchModal = document.getElementById('searchModal');
      const globalInput = document.getElementById('globalSearchInput');
      const searchResults = document.getElementById('searchResults');

      function openSearch() {{
        searchModal.classList.add('open');
        globalInput.focus();
        runGlobalSearch(globalInput.value);
      }}
      function closeSearch() {{
        searchModal.classList.remove('open');
      }}

      function highlightSnippet(text, q) {{
        const idx = text.toLowerCase().indexOf(q.toLowerCase());
        if (idx === -1) return escapeHtml(text.slice(0, 140));
        const start = Math.max(0, idx - 45);
        const end = Math.min(text.length, idx + q.length + 75);
        const slice = text.slice(start, end);
        const re = new RegExp('(' + q.replace(/[.*+?^${{}}()|[\\]\\\\]/g, '\\\\$&') + ')', 'ig');
        return (start > 0 ? '...' : '') + escapeHtml(slice).replace(re, '<mark>$1</mark>') + (end < text.length ? '...' : '');
      }}

      function runGlobalSearch(rawQ) {{
        const q = rawQ.trim();
        if (!q) {{
          searchResults.innerHTML = DATA.pages.slice(0, 10).map(p => `
            <div class="search-item" onclick="window.__pickSearch('${{p.id}}')">
              <div class="search-item-title"><span>📄 ${{escapeHtml(p.name)}}</span><span class="search-item-type">Halaman</span></div>
              <div class="search-item-snippet">${{escapeHtml(p.plainText.slice(0, 110))}}</div>
            </div>
          `).join('');
          return;
        }}
        const ql = q.toLowerCase();
        const hits = [];

        for (const p of DATA.pages) {{
          if (p.name.toLowerCase().includes(ql) || p.plainText.toLowerCase().includes(ql)) {{
            hits.push({{
              pageId: p.id,
              title: p.name,
              type: 'Halaman',
              snippet: highlightSnippet(p.plainText || p.name, q),
              score: p.name.toLowerCase().includes(ql) ? 2 : 1,
            }});
          }}
        }}

        for (const t of DATA.tables) {{
          const pid = t.parentId || DATA.pages[0]?.id;
          if (t.name.toLowerCase().includes(ql)) {{
            hits.push({{
              pageId: pid,
              scrollTo: 'tbl-' + t.id,
              title: t.name,
              type: `Tabel (${{t.rowCount}} baris)`,
              snippet: `Kolom: ${{escapeHtml((t.columns || []).join(', '))}}`,
              score: 2,
            }});
          }}
          let rowHits = 0;
          for (const r of (t.rows || [])) {{
            const rowStr = Object.values(r).map(v => Array.isArray(v) ? v.join(', ') : String(v ?? '')).join(' · ');
            if (rowStr.toLowerCase().includes(ql)) {{
              hits.push({{
                pageId: pid,
                scrollTo: 'tbl-' + t.id,
                title: `${{t.name}} — Baris cocok`,
                type: 'Baris Tabel',
                snippet: highlightSnippet(rowStr, q),
                score: 1,
              }});
              if (++rowHits >= 3) break;
            }}
          }}
        }}

        hits.sort((a, b) => b.score - a.score);
        if (!hits.length) {{
          searchResults.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-muted);">Tidak ada hasil ditemukan.</div>';
          return;
        }}
        searchResults.innerHTML = hits.slice(0, 40).map(h => `
          <div class="search-item" onclick="window.__pickSearch('${{h.pageId}}', '${{h.scrollTo || ''}}')">
            <div class="search-item-title">
              <span>${{escapeHtml(h.title)}}</span>
              <span class="search-item-type">${{escapeHtml(h.type)}}</span>
            </div>
            <div class="search-item-snippet">${{h.snippet}}</div>
          </div>
        `).join('');
      }}

      window.__pickSearch = function (pageId, scrollTo) {{
        closeSearch();
        navigateTo(pageId, scrollTo);
      }};

      // Event listeners
      document.getElementById('openSearchBtn').onclick = openSearch;
      document.getElementById('topSearchBtn').onclick = openSearch;
      searchModal.onclick = (e) => {{ if (e.target === searchModal) closeSearch(); }};
      globalInput.oninput = (e) => runGlobalSearch(e.target.value);

      document.getElementById('pageFilterInput').oninput = (e) => {{
        state.filterText = e.target.value;
        renderTree();
      }};

      document.getElementById('toggleExpandAllBtn').onclick = (e) => {{
        state.allExpanded = !state.allExpanded;
        if (state.allExpanded) {{
          DATA.pages.forEach(p => {{ if (p.childrenIds?.length) state.expandedIds.add(p.id); }});
          e.target.textContent = 'Tutup Semua';
        }} else {{
          state.expandedIds.clear();
          e.target.textContent = 'Buka Semua';
        }}
        renderTree();
      }};

      document.getElementById('toggleSidebarBtn').onclick = () => {{
        state.sidebarCollapsed = !state.sidebarCollapsed;
        document.getElementById('sidebar').classList.toggle('collapsed', state.sidebarCollapsed);
      }};

      document.getElementById('allPagesBtn').onclick = (e) => {{
        state.allPagesMode = !state.allPagesMode;
        e.currentTarget.classList.toggle('active', state.allPagesMode);
        renderTree();
        renderContent();
      }};

      document.getElementById('wideBtn').onclick = (e) => {{
        state.wideMode = !state.wideMode;
        e.currentTarget.classList.toggle('active', state.wideMode);
        document.getElementById('contentContainer').classList.toggle('wide', state.wideMode);
      }};

      document.getElementById('tocBtn').onclick = (e) => {{
        state.tocVisible = !state.tocVisible;
        e.currentTarget.classList.toggle('active', state.tocVisible);
        document.getElementById('tocSidebar').classList.toggle('hidden', !state.tocVisible);
      }};

      document.getElementById('darkBtn').onclick = (e) => {{
        const isDark = document.documentElement.classList.toggle('dark');
        e.currentTarget.textContent = isDark ? '☀️' : '🌙';
        localStorage.setItem('coda_offline_dark', isDark ? '1' : '0');
      }};

      document.getElementById('lightbox').onclick = () => {{
        document.getElementById('lightbox').classList.remove('open');
      }};

      document.addEventListener('keydown', (e) => {{
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {{
          e.preventDefault();
          openSearch();
        }} else if (e.key === 'Escape') {{
          closeSearch();
          document.getElementById('lightbox').classList.remove('open');
        }}
      }});

      // Initial route from hash
      const hashMatch = location.hash.match(/^#page-(.+)$/);
      if (hashMatch && pageMap.has(hashMatch[1])) {{
        state.activePageId = hashMatch[1];
      }}
      renderTree();
      renderContent();
    }})();
  </script>
</body>
</html>
"""

    for out_name in OUTPUT_FILES:
        with open(out_name, "w", encoding="utf-8") as f:
            f.write(html_doc)
        size_mb = round(os.path.getsize(out_name) / (1024 * 1024), 2)
        print(f"Generated {out_name} ({size_mb} MB)")


if __name__ == "__main__":
    build_html()
