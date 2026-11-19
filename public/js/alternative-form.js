/* Preview nilai kriteria pada form alternatif. Hanya dimuat di halaman admin. */
(function () {
    "use strict";

    var form = document.getElementById("alternative-form");
    if (!form) return;

    var url = form.getAttribute("data-preview-url");
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.getAttribute("content") : "";
    var status = document.getElementById("preview-status");
    var watched = [
        "price_category",
        "processor",
        "ram_gb",
        "storage_gb",
        "gpu",
        "screen",
    ];
    var timer = null;
    var controller = null;

    function payload() {
        var data = {};
        watched.forEach(function (name) {
            var el = form.elements[name];
            data[name] = el ? el.value : null;
        });
        return data;
    }

    function render(values) {
        values.forEach(function (item) {
            var cell = form.querySelector(
                '[data-preview-cell="' + item.id + '"]',
            );
            if (!cell) return;
            cell.textContent = "";
            if (item.value === null) {
                var badge = document.createElement("span");
                badge.className = "retro-badge retro-badge-danger";
                badge.textContent = "Belum terpetakan";
                cell.appendChild(badge);

                var mapsUrl = cell.getAttribute("data-maps-url");
                if (mapsUrl) {
                    var link = document.createElement("a");
                    link.href = mapsUrl;
                    link.target = "_blank";
                    link.rel = "noopener";
                    link.className = "small d-block";
                    link.textContent = "Tambah pemetaan";
                    cell.appendChild(link);
                }
            } else {
                cell.textContent = String(item.value);
            }
        });
    }

    function refresh() {
        if (controller) controller.abort();
        controller = new AbortController();

        fetch(url, {
            method: "POST",
            credentials: "same-origin",
            signal: controller.signal,
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": token,
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify(payload()),
        })
            .then(function (response) {
                if (!response.ok) throw new Error("HTTP " + response.status);
                return response.json();
            })
            .then(function (json) {
                render(json.values || []);
                if (status) status.textContent = "";
            })
            .catch(function (error) {
                if (error.name === "AbortError") return;
                if (status)
                    status.textContent =
                        "Preview gagal dimuat. Nilai tetap dihitung saat disimpan.";
            });
    }

    function schedule(event) {
        var name = event.target && event.target.name;
        if (watched.indexOf(name) === -1) return;
        clearTimeout(timer);
        timer = setTimeout(refresh, 350);
    }

    form.addEventListener("input", schedule);
    form.addEventListener("change", schedule);
    refresh();
})();
