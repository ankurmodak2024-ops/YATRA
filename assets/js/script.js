function updateThemeIcon() {
    const icon = document.getElementById("theme-toggle-icon");
    if (!icon) {
        return;
    }
    const isDark = document.documentElement.getAttribute("data-theme") === "dark";
    icon.className = isDark ? "bi bi-sun-fill" : "bi bi-moon-stars-fill";
}

function toggleTheme() {
    const root = document.documentElement;
    const isDark = root.getAttribute("data-theme") === "dark";
    const next = isDark ? "light" : "dark";

    if (next === "dark") {
        root.setAttribute("data-theme", "dark");
    } else {
        root.removeAttribute("data-theme");
    }

    try {
        localStorage.setItem("yatra_theme", next);
    } catch (_) {}

    updateThemeIcon();
}

document.addEventListener("DOMContentLoaded", updateThemeIcon);

function swapLocations(sourceId, destinationId) {
    const sourceInput = document.getElementById(sourceId);
    const destInput = document.getElementById(destinationId);

    if (!sourceInput || !destInput) {
        return;
    }

    const temp = sourceInput.value;
    sourceInput.value = destInput.value;
    destInput.value = temp;
}

function fillRoute(sourceId, destId, sourceVal, destVal) {
    const sourceInput = document.getElementById(sourceId);
    const destInput = document.getElementById(destId);

    if (!sourceInput || !destInput) {
        return;
    }

    sourceInput.value = sourceVal;
    destInput.value = destVal;
}

let stationSuggestTimer = null;

function suggestTrainStations(query, datalistId) {
    const cleaned = (query || "").trim();
    if (cleaned.length < 2 || cleaned.includes("(")) {
        return;
    }

    clearTimeout(stationSuggestTimer);
    stationSuggestTimer = setTimeout(async () => {
        const listEl = document.getElementById(datalistId);
        if (!listEl) {
            return;
        }

        try {
            const base = typeof window.YATRA_BASE === "string" ? window.YATRA_BASE : "/YATRA";
            const resp = await fetch(base + "/train/station_suggest.php?q=" + encodeURIComponent(cleaned));
            if (!resp.ok) {
                return;
            }
            const payload = await resp.json();
            if (!payload.ok || !Array.isArray(payload.stations) || payload.stations.length === 0) {
                return;
            }

            listEl.innerHTML = "";
            payload.stations.forEach(stn => {
                if (!stn.code) {
                    return;
                }
                const opt = document.createElement("option");
                opt.value = stn.name ? `${stn.name} (${stn.code})` : stn.code;
                listEl.appendChild(opt);
            });
        } catch (_) {
            // Silently keep fallback datalist options if offline
        }
    }, 280);
}
