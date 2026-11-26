const marker = document.getElementById('session-timeout');
const logoutForm = document.getElementById('idle-logout-form');

if (marker && logoutForm) {
	const idleMs = Math.max(1, Number(marker.dataset.minutes) || 5) * 60 * 1000;
	const pingEveryMs = Math.min(60 * 1000, idleMs / 3);
	const checkEveryMs = 5 * 1000;
	const writeThrottleMs = 1000;
	const keepAliveUrl = marker.dataset.keepaliveUrl;

	const ACTIVITY_KEY = 'sponsorconnect:last-activity';
	const PING_KEY = 'sponsorconnect:last-ping';

	const memory = {};
	const read = key => {
		try {
			return Number(window.localStorage.getItem(key)) || 0;
		} catch {
			return memory[key] || 0;
		}
	};
	const write = (key, value) => {
		memory[key] = value;
		try {
			window.localStorage.setItem(key, String(value));
		} catch {
			// abaikan
		}
	};

	let expired = false;
	let lastWrite = 0;

	write(ACTIVITY_KEY, Date.now());
	write(PING_KEY, Date.now());

	const expire = () => {
		if (expired) {
			return;
		}
		expired = true;
		logoutForm.submit();
	};

	const markActive = () => {
		const now = Date.now();
		if (now - lastWrite < writeThrottleMs) {
			return;
		}
		lastWrite = now;

		if (now - read(ACTIVITY_KEY) >= idleMs) {
			expire();
			return;
		}

		write(ACTIVITY_KEY, now);
	};

	['mousemove', 'mousedown', 'keydown', 'scroll', 'wheel', 'touchstart', 'click', 'input']
		.forEach(name => window.addEventListener(name, markActive, { passive: true, capture: true }));

	const keepAlive = async () => {
		write(PING_KEY, Date.now());
		try {
			const response = await fetch(keepAliveUrl, {
				credentials: 'same-origin',
				headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
			});

			if (response.status === 401) {
				expire();
			}
		} catch {

		}
	};

	const check = () => {
		if (expired) {
			return;
		}

		const now = Date.now();
		const lastActivity = read(ACTIVITY_KEY);

		if (now - lastActivity >= idleMs) {
			expire();
			return;
		}

		if (lastActivity > read(PING_KEY) && now - read(PING_KEY) >= pingEveryMs) {
			keepAlive();
		}
	};

	window.setInterval(check, checkEveryMs);

	document.addEventListener('visibilitychange', () => {
		if (document.visibilityState === 'visible') {
			check();
		}
	});
	window.addEventListener('focus', check);
}