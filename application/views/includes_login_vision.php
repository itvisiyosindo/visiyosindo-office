<!-- VISION mengintip di balik kartu login (hiasan saja, tidak membaca isi input) -->
<style>
	.vision-intip-wrap { position: relative; width: 100%; max-width: 440px; margin-top: 104px; z-index: 2; }
	.vision-intip { position: absolute; left: 50%; bottom: calc(100% - 34px); width: 220px; height: 170px; margin-left: -110px; overflow: hidden; z-index: 1; cursor: pointer; }
	.vision-intip canvas { display: block; width: 100%; height: 100%; transform: translateY(100%); }
	@media (max-width: 991.98px) { .vision-intip-wrap { margin-top: 84px; } }
</style>
<script type="importmap">
{ "imports": { "three": "https://unpkg.com/three@0.160.0/build/three.module.js", "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/" } }
</script>
<script type="module">
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const card = document.querySelector('.auth-form-card');
if (card) {
	const wrap = document.createElement('div');
	wrap.className = 'vision-intip-wrap';
	card.parentNode.insertBefore(wrap, card);
	const box = document.createElement('div');
	box.className = 'vision-intip';
	box.setAttribute('aria-hidden', 'true');
	wrap.appendChild(box);
	wrap.appendChild(card);

	const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
	renderer.setSize(220, 170, false);
	box.appendChild(renderer.domElement);

	const scene = new THREE.Scene();
	const camera = new THREE.PerspectiveCamera(30, 220 / 170, 0.1, 100);
	scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.8));
	const dir = new THREE.DirectionalLight(0xffffff, 2.0);
	dir.position.set(3, 5, 4);
	scene.add(dir);

	const email = document.getElementById('email');
	const pass = document.getElementById('login_password');
	const submit = document.getElementById('btn-submit');
	const part = {}, mata = {};
	const clock = new THREE.Clock();
	// naik: 0 = sembunyi di balik kartu, 1 = muncul penuh
	const s = { naik: 0, geser: 0, miring: 0, hx: 0, hy: 0 };
	const kursor = { x: 0, y: 0 };
	let t = 0, sapa = 0, gagal = 0, sibuk = false;

	window.addEventListener('pointermove', (e) => {
		const r = box.getBoundingClientRect();
		kursor.x = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / 400));
		kursor.y = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / 400));
	});
	box.addEventListener('click', () => { sapa = t + 2; });
	if (submit) {
		new MutationObserver(() => {
			if (sibuk && !submit.disabled) gagal = t + 2.5;
			sibuk = submit.disabled;
		}).observe(submit, { attributes: true, attributeFilter: ['disabled'] });
	}

	function update(dt) {
		t += dt;
		const fokus = document.activeElement;
		let naik = 0.86, geser = 0, miring = 0, hx = kursor.y * 0.18, hy = kursor.x * 0.4, wajah = 'normal';
		let lenganKa = 0, lenganKi = 0;

		// idle: sesekali sembunyi lalu mengintip dari sisi lain
		const c = t % 14;
		if (c > 7 && c < 8) naik = 0.25;
		if (c >= 8 && c < 11) { geser = -70; miring = 9; naik = 0.8; }
		if (c >= 11 && c < 12) naik = 0.25;

		if (fokus === email) {
			// membaca ketikan email
			naik = 0.92; geser = 0; miring = 0; wajah = 'senang';
			if (email.value) wajah = 'normal';
			hx = 0.3; hy = -0.3 + Math.min(email.value.length, 30) / 50;
		} else if (fokus === pass && pass.type === 'password') {
			// password tersembunyi: merem dan memalingkan wajah
			naik = 0.62; geser = 0; miring = -6; wajah = 'tidur'; hx = -0.1; hy = 0.7;
		} else if (pass && pass.type === 'text') {
			// password ditampilkan: ikut mengintip
			naik = 0.95; geser = 0; miring = 0; wajah = 'kaget'; hx = 0.32; hy = 0;
		}
		if (sibuk) { naik = 0.9; geser = 0; miring = 7; wajah = 'pikir'; }
		if (t < gagal) { naik = 1; geser = Math.sin(t * 22) * 7; wajah = 'kaget'; }
		if (t < sapa) { naik = 1; geser = 0; wajah = 'hati'; lenganKa = -80 + Math.sin(t * 14) * 20; }
		if (t < 0.8) naik = 0;

		const k = 1 - Math.pow(0.002, dt);
		s.naik += (naik - s.naik) * k;
		s.geser += (geser - s.geser) * k;
		s.miring += (miring - s.miring) * k;
		s.hx += (hx - s.hx) * k;
		s.hy += (hy - s.hy) * k;

		renderer.domElement.style.transform =
			'translate(' + s.geser + 'px,' + ((1 - s.naik) * 100 + Math.sin(t * 2.2) * 1.5) + '%) rotate(' + s.miring + 'deg)';

		if (part.kepala_grup) part.kepala_grup.rotation.set(s.hx, s.hy, 0);
		if (part.bahu_kanan) part.bahu_kanan.rotation.z = lenganKa * Math.PI / 180;
		if (part.bahu_kiri) part.bahu_kiri.rotation.z = lenganKi * Math.PI / 180;
		for (const n in mata) mata[n].visible = (n === wajah);
		if (part.mata_kedip) part.mata_kedip.scale.y = (wajah === 'normal' && t % 3.7 < 0.16) ? 0.1 : 1;
	}

	new GLTFLoader().load('<?= base_url("assets/img/VYRA.glb") ?>?v=7', (gltf) => {
		const model = gltf.scene;
		scene.add(model);
		['kepala_grup', 'mata_kedip', 'bahu_kanan', 'bahu_kiri'].forEach((n) => { part[n] = model.getObjectByName(n); });
		['normal', 'senang', 'hati', 'kedip', 'pikir', 'kaget', 'tidur'].forEach((n) => {
			const o = model.getObjectByName('eks_' + n);
			if (o) mata[n] = o;
		});
		// bingkai kamera ke kepala dan bahu
		const kepala = new THREE.Box3().setFromObject(part.kepala_grup || model);
		const c = kepala.getCenter(new THREE.Vector3());
		const tinggi = kepala.getSize(new THREE.Vector3()).y * 1.45;
		const jarak = tinggi / 2 / Math.tan(15 * Math.PI / 180);
		camera.position.set(c.x, c.y - tinggi * 0.12, c.z + jarak);
		camera.lookAt(c.x, c.y - tinggi * 0.12, c.z);
		(function animate() {
			requestAnimationFrame(animate);
			update(Math.min(clock.getDelta(), 0.05));
			renderer.render(scene, camera);
		})();
	});
}
</script>
