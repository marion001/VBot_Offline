(function () {
    'use strict';

    var config = window.webuiUpdateConfig || {};

    function requestJson(url) {
        return vbotFetchWithTimeout(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {'Accept': 'application/json'}
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        });
    }

    function readLocalVersion(url) {
        return requestJson(url).then(function (response) {
            return response && response.data ? response.data : null;
        });
    }

    function readGithubVersion(url) {
        return requestJson(url).then(function (response) {
            if (!response || !response.content) {
                return null;
            }
            var decoded = window.atob(String(response.content).replace(/\s/g, ''));
            return JSON.parse(new TextDecoder('utf-8').decode(Uint8Array.from(decoded, c => c.charCodeAt(0))));
        });
    }

	function renderVersions(message, updates) {
        message.replaceChildren();
        for (const row of updates) {
            const line = document.createElement('span');
            line.className = 'd-block';
            line.textContent = row.label + ' ' + row.version;
            message.append(line);
        }
    }

    function addUpdateNotification(updates) {
		var notificationList = document.getElementById('notification');
		if (!notificationList) {
			return;
		}
		if (document.getElementById('vbot-release-notice')) return;
        var listItem = document.createElement('li');
        listItem.id = 'vbot-release-notice';
		listItem.className = 'notification-item';
		var link = document.createElement('a');
		link.href = 'Update.php';
		link.className = 'd-flex text-decoration-none';
		var icon = document.createElement('div');
		icon.innerHTML = '<i class="bi bi-box-arrow-in-up text-success"></i>';
		var content = document.createElement('div');
		var heading = document.createElement('h4');
		heading.className = 'text-success';
		heading.textContent = 'Cập nhật chương trình VBot';
		var message = document.createElement('p');
		message.className = 'text-primary';
		renderVersions(message, updates);
		var checkText = document.createElement('span');
		checkText.className = 'text-danger';
		checkText.textContent = 'Kiểm tra';
		content.appendChild(heading);
		content.appendChild(message);
		content.appendChild(checkText);
		link.appendChild(icon);
		link.appendChild(content);
		listItem.appendChild(link);
		notificationList.appendChild(listItem);
		var count = document.getElementById('number_notification');
		var countText = document.getElementById('number_notification_1');
		if (count) {
			count.textContent = String((parseInt(count.textContent, 10) || 0) + 1);
		}
		if (countText) {
			var current = parseInt(countText.textContent.replace(/[^0-9]/g, ''), 10) || 0;
			countText.innerHTML = 'Bạn có <b>' + (current + 1) + '</b> thông báo mới';
		}
	}

    function display(key, remote, state, release = null, changed = false) {
        const cell = document.getElementById('remote_' + key);
        const status = document.getElementById('state_' + key);
        if (cell) cell.textContent = remote;
        if (status) {
            status.textContent = state;
            status.classList.toggle('text-success', changed);
            status.classList.toggle('fw-bold', changed);
        }
        const row = document.getElementById('notes_' + key);
        if (!row) return;
        const notes = row.cells[0];
        notes.replaceChildren();
        const description = release && typeof release.description === 'string' ? release.description.trim() : '';
        if (description) {
            const summary = document.createElement('div');
            summary.style.whiteSpace = 'pre-line';
            summary.textContent = description;
            notes.append(summary);
        }
        const changes = release && Array.isArray(release.changes) ? release.changes : [];
        const list = document.createElement('ul');
        list.className = 'mb-0';
        for (const change of changes) {
            const text = typeof change === 'string' ? change : change?.description;
            if (typeof text !== 'string' || !text.trim() || text.trim() === description) continue;
            const item = document.createElement('li');
            item.textContent = text.trim();
            list.append(item);
        }
        if (list.childElementCount) notes.append(list);
        row.hidden = !notes.childElementCount;
    }

    async function checkOne(item) {
        const key = item.label === 'WebUI' ? 'interface' : 'program';
        display(key, '—', 'Đang kiểm tra…');
        try {
            let [local, remote] = await Promise.all([readLocalVersion(item.localUrl), readGithubVersion(item.remoteUrl)]);
            if (typeof local === 'string') local = JSON.parse(local);
            if (!local || !remote || !local.version || !remote.version) throw new Error('Thiếu phiên bản');
            const normalize = value => String(value).trim().replace(/^v(?=\d)/i, '');
            const changed = normalize(local.version) !== normalize(remote.version) ||
                !!(local.releaseDate && remote.releaseDate && local.releaseDate !== remote.releaseDate);
            const version = [remote.version, remote.releaseDate].filter(Boolean).join(' · ');
            display(key, version, changed ? 'Có bản cập nhật mới' : 'Đã cập nhật', remote, changed);
            return {label: item.label, version, changed};
        } catch (error) {
            display(key, '—', 'Không kiểm tra được');
            return {error: item.label};
        }
    }

    let pending;
    function checkAllUpdates() {
        if (pending) return pending;
        if (!Array.isArray(config.items)) return Promise.resolve();
        pending = Promise.all(config.items.map(checkOne)).then(rows => {
            const failures = rows.filter(r => r.error);
            const updates = rows.filter(r => r.changed);
            const old = document.getElementById('vbot-release-notice');
            if (updates.length && config.auto !== false) {
                if (old) renderVersions(old.querySelector('p'), updates);
                else addUpdateNotification(updates);
            } else if (old && !failures.length) {
                old.remove();
                const count = document.getElementById('number_notification');
                const summary = document.getElementById('number_notification_1');
                const n = Math.max(0, Number.parseInt(count ? count.textContent : '1', 10) - 1);
                if (count) count.textContent = String(n);
                if (summary) summary.innerHTML = 'Bạn có <b>' + n + '</b> thông báo mới';
            }
            if (failures.length && typeof showMessagePHP === 'function')
                showMessagePHP('Không kiểm tra được ' + failures.map(r => r.error).join(', '), 4);
            return rows;
        }).finally(() => { pending = null; });
        return pending;
    }
    window.checkAllWebuiUpdates = checkAllUpdates;
    if (config.auto !== false) checkAllUpdates();
})();
