<div id="u38-media-modal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:9999;align-items:center;justify-content:center;padding:16px;">
  <div style="background:#fff;border-radius:10px;max-width:880px;width:100%;max-height:88vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 40px rgba(0,0,0,.2);">
    <div style="padding:14px 18px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
      <strong style="font-size:1.05rem;">Медиатека и загрузка изображений</strong>
      <button type="button" id="u38-mm-close" style="border:none;background:none;font-size:1.3rem;cursor:pointer;color:#64748b;">✕</button>
    </div>

    <!-- Загрузка нового файла -->
    <div style="padding:14px 18px;background:#f8fafc;border-bottom:1px solid #e2e8f0;display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
      <input type="file" id="u38-mm-file" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml" style="max-width:230px;">
      <input type="text" id="u38-mm-name" placeholder="Своё имя файла (необязательно)" style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;width:220px;">
      <label style="font-size:0.85rem;display:flex;align-items:center;gap:5px;cursor:pointer;margin:0;">
        <input type="checkbox" id="u38-mm-keep"> Оставить исходное имя
      </label>
      <button type="button" class="btn" id="u38-mm-upload-btn" style="padding:7px 14px;">Загрузить и вставить</button>
    </div>

    <div id="u38-mm-replace-bar" style="display:none;padding:8px 18px;background:#eff6ff;border-bottom:1px solid #bfdbfe;font-size:0.84rem;color:#1e40af;justify-content:space-between;align-items:center;"><span>♻ При загрузке нового файла будет удалён старый: <strong id="u38-mm-replace-name"></strong></span><button type="button" id="u38-mm-replace-cancel" style="border:none;background:none;color:#1e40af;text-decoration:underline;cursor:pointer;font-size:0.82rem;">Не удалять старый</button></div>

    <!-- Параметры размещения в тексте -->
    <div id="u38-mm-opts" style="padding:10px 18px;background:#fffbeb;border-bottom:1px solid #fde68a;display:flex;flex-wrap:wrap;gap:16px;align-items:center;font-size:0.88rem;">
      <label style="display:flex;align-items:center;gap:6px;margin:0;font-weight:600;color:#0f172a;">
        Выравнивание:
        <select id="u38-mm-align" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;font:inherit;">
          <option value="none">Обычное (без обтекания)</option>
          <option value="left">Слева (текст обтекает справа)</option>
          <option value="center">По центру</option>
          <option value="right">Справа (текст обтекает слева)</option>
        </select>
      </label>
      <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;font-weight:500;color:#0f172a;">
        <input type="checkbox" id="u38-mm-thumb"> Вставить как thumbnail (увеличение по щелчку)
      </label>
    </div>

    <!-- Папки -->
    <div id="u38-mm-folders" style="padding:8px 18px;background:#fff;border-bottom:1px solid #e2e8f0;display:flex;gap:6px;flex-wrap:wrap;align-items:center;"></div>

    <!-- Поиск -->
    <div style="padding:10px 18px;border-bottom:1px solid #e2e8f0;display:flex;gap:10px;align-items:center;">
      <input type="text" id="u38-mm-search" placeholder="Поиск по имени файла..." style="flex:1;padding:7px 11px;border:1px solid #cbd5e1;border-radius:6px;">
      <span id="u38-mm-count" style="font-size:0.82rem;color:#64748b;white-space:nowrap;"></span>
    </div>

    <!-- Сетка превью -->
    <div id="u38-mm-grid" style="padding:16px 18px;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));align-content:start;gap:12px;flex:1;min-height:260px;"></div>
  </div>
</div>

<script>
window.u38OpenMediaPicker = (() => {
  const m = document.getElementById("u38-media-modal"),
        g = document.getElementById("u38-mm-grid"),
        fld = document.getElementById("u38-mm-folders"),
        s = document.getElementById("u38-mm-search"),
        cnt = document.getElementById("u38-mm-count"),
        f = document.getElementById("u38-mm-file"),
        n = document.getElementById("u38-mm-name"),
        k = document.getElementById("u38-mm-keep"),
        b = document.getElementById("u38-mm-upload-btn"),
        optsBar = document.getElementById("u38-mm-opts"),
        alignSel = document.getElementById("u38-mm-align"),
        thumbChk = document.getElementById("u38-mm-thumb");

  let all = [], filtered = [], shown = 0, curFolder = "__all__", cb = null, replaceUrl = "";
  const repBar = document.getElementById("u38-mm-replace-bar"), repName = document.getElementById("u38-mm-replace-name"), repCancel = document.getElementById("u38-mm-replace-cancel");
  if (repCancel) repCancel.onclick = () => { replaceUrl = ""; if (repBar) repBar.style.display = "none"; };
  const PAGE = 20;

  function getOpts() {
    return {
      align: alignSel ? alignSel.value : 'none',
      thumb: thumbChk ? thumbChk.checked : false
    };
  }

  document.getElementById("u38-mm-close").onclick = () => m.style.display = "none";
  m.onclick = e => { if (e.target === m) m.style.display = "none"; };

  function getFolder(url) {
    const rel = (url || "").replace(/^\/?uploads\/?/, "");
    const idx = rel.indexOf("/");
    return idx === -1 ? "__root__" : rel.slice(0, idx);
  }

  function buildFolders() {
    const counts = { __all__: all.length, __root__: 0 };
    all.forEach(x => {
      const fd = getFolder(x.url);
      if (fd !== "__root__") counts[fd] = (counts[fd] || 0) + 1;
      else counts.__root__++;
    });
    const sub = Object.keys(counts).filter(k => k !== "__all__" && k !== "__root__" && k !== "imported").sort((a, b) => b.localeCompare(a));
    const keys = ["__all__", "__root__", ...sub, ...(counts.imported ? ["imported"] : [])];
    fld.innerHTML = "";
    keys.forEach(key => {
      if (key === "__root__" && counts.__root__ === 0) return;
      const btn = document.createElement("button");
      btn.type = "button";
      const active = curFolder === key;
      btn.style.cssText = "padding:4px 11px;border-radius:99px;font-size:0.8rem;font-weight:600;cursor:pointer;border:1px solid " + (active ? "var(--accent,#2563eb)" : "#cbd5e1") + ";background:" + (active ? "var(--accent,#2563eb)" : "#f8fafc") + ";color:" + (active ? "#fff" : "#334155") + ";";
      const label = key === "__all__" ? "Все" : (key === "__root__" ? "📁 Корень" : "📁 " + key);
      btn.textContent = label + " (" + counts[key] + ")";
      btn.onclick = () => { curFolder = key; buildFolders(); applyFilter(); };
      fld.appendChild(btn);
    });
  }

  function appendBatch() {
    const oldMore = document.getElementById("u38-mm-more");
    if (oldMore) oldMore.remove();
    const slice = filtered.slice(shown, shown + PAGE);
    slice.forEach(x => {
      const c = document.createElement("div");
      c.style.cssText = "border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;cursor:pointer;background:#fff;display:flex;flex-direction:column;min-height:155px;";
      c.innerHTML = "<img src='" + x.thumb_url + "' loading='lazy' style='width:100%;height:105px;object-fit:contain;padding:4px;display:block;background:#f1f5f9;'>" +
                    "<div style='padding:6px 8px;font-size:0.75rem;word-break:break-all;'>" +
                    "<div style='font-weight:600;color:#0f172a;'>" + x.name + "</div>" +
                    "<div style='color:#64748b;margin-top:2px;'>" + x.width + "×" + x.height + "</div></div>";
      c.onclick = () => {
        if (cb) cb(x, getOpts());
        m.style.display = "none";
      };
      g.appendChild(c);
    });
    shown += slice.length;
    if (cnt) cnt.textContent = "Показано " + shown + " из " + filtered.length;
    if (shown < filtered.length) {
      const more = document.createElement("button");
      more.type = "button";
      more.id = "u38-mm-more";
      more.className = "btn btn-outline";
      more.style.cssText = "grid-column:1/-1;justify-self:center;padding:8px 20px;margin-top:6px;";
      more.textContent = "Показать ещё (" + (filtered.length - shown) + ")";
      more.onclick = appendBatch;
      g.appendChild(more);
    }
  }

  function applyFilter() {
    const q = s.value.toLowerCase().trim();
    filtered = all.filter(x => (curFolder === "__all__" || getFolder(x.url) === curFolder) && (!q || x.name.toLowerCase().includes(q)));
    shown = 0;
    g.innerHTML = "";
    if (!filtered.length) {
      if (cnt) cnt.textContent = "0 файлов";
      g.innerHTML = "<div style='color:#64748b;'>В этой папке файлов нет</div>";
      return;
    }
    appendBatch();
  }

  s.oninput = applyFilter;

  b.onclick = async () => {
    if (!f.files || !f.files[0]) { alert("Выберите файл"); return; }
    b.disabled = true; b.textContent = "Загрузка...";
    const fd = new FormData();
    fd.append("image", f.files[0]);
    fd.append("custom_name", n.value);
    if (k.checked) fd.append("keep_name", "1");
    if (replaceUrl) fd.append("replace_url", replaceUrl);
    const cs = document.querySelector("input[name='csrf'], input[name='csrf_token']");
    if (cs) fd.append("csrf", cs.value);

    try {
      const r = await fetch("/admin/upload/image", { method: "POST", body: fd }),
            d = await r.json();
      if (d.ok) {
        f.value = ""; n.value = "";
        if (cb) cb(d, getOpts());
        m.style.display = "none";
      } else alert(d.error || "Ошибка");
    } catch (e) {
      alert("Сбой: " + e.message);
    } finally {
      b.disabled = false; b.textContent = "Загрузить и вставить";
    }
  };

  return async function(fn, config = {}) {
    cb = fn;
    if (optsBar) optsBar.style.display = config.hideInsertOpts ? "none" : "flex";
    replaceUrl = (config.replaceUrl && config.replaceUrl.startsWith("/uploads/")) ? config.replaceUrl : "";
    if (repBar) {
      if (replaceUrl) { repBar.style.display = "flex"; if (repName) repName.textContent = replaceUrl.split("/").pop(); }
      else { repBar.style.display = "none"; }
    }
    m.style.display = "flex";
    s.value = "";
    curFolder = "__all__";
    fld.innerHTML = "";
    g.innerHTML = "<div style='color:#64748b;'>Загрузка...</div>";
    try {
      const r = await fetch("/admin/media/json"), d = await r.json();
      all = d.files || [];
      buildFolders();
      applyFilter();
    } catch (e) {
      g.innerHTML = "<div style='color:#dc2626;'>Ошибка загрузки списка</div>";
    }
  };
})();
</script>
