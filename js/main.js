/* =====================================================================
   SN1325 — scripts du site public
   (à l'origine : template Mediplus ; les modules inutilisés ont été retirés)
   ===================================================================== */
(function($) {
	"use strict";

	/* Animation des chiffres clés (remplace counterUp + waypoints) */
	function animateCounter(el) {
		var target = parseFloat(String(el.textContent).replace(',', '.'));
		if (isNaN(target)) return;
		var decimals = (String(el.textContent).split(/[.,]/)[1] || '').length;
		var duration = 1600, start = null;
		function step(ts) {
			if (start === null) start = ts;
			var progress = Math.min((ts - start) / duration, 1);
			var eased = 1 - Math.pow(1 - progress, 3);
			el.textContent = (target * eased).toFixed(decimals);
			if (progress < 1) window.requestAnimationFrame(step);
		}
		window.requestAnimationFrame(step);
	}

	function initCounters() {
		var counters = document.querySelectorAll('.counter');
		if (!counters.length) return;
		var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (reduceMotion || !('IntersectionObserver' in window)) return; // les valeurs finales restent affichées
		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					animateCounter(entry.target);
					observer.unobserve(entry.target);
				}
			});
		}, { threshold: 0.4 });
		counters.forEach(function(el) { observer.observe(el); });
	}

	$(function() {

		/* En-tête collant */
		$(window).on('scroll', function() {
			$('.header').toggleClass('sticky', $(this).scrollTop() > 100);
		});

		/* Menu mobile : panneau plein écran (balisage dans headerPage.php) */
		(function() {
			var toggle = document.querySelector('.mobile-menu-toggle');
			var panel = document.getElementById('mobile-menu');
			var backdrop = document.querySelector('.mobile-menu-backdrop');
			if (!toggle || !panel) { return; }

			function focusables() {
				return Array.prototype.filter.call(
					panel.querySelectorAll('a[href], button:not([disabled])'),
					function(el) { return el.offsetParent !== null; }
				);
			}

			function openMenu() {
				panel.hidden = false;
				if (backdrop) { backdrop.hidden = false; }
				document.documentElement.classList.add('mobile-menu-open');
				toggle.setAttribute('aria-expanded', 'true');
				window.requestAnimationFrame(function() { panel.classList.add('is-open'); });
				var first = panel.querySelector('.mobile-menu-close');
				if (first) { first.focus(); }
			}

			function closeMenu(restoreFocus) {
				panel.classList.remove('is-open');
				document.documentElement.classList.remove('mobile-menu-open');
				toggle.setAttribute('aria-expanded', 'false');
				panel.hidden = true;
				if (backdrop) { backdrop.hidden = true; }
				if (restoreFocus !== false) { toggle.focus(); }
			}

			toggle.addEventListener('click', openMenu);

			Array.prototype.forEach.call(document.querySelectorAll('[data-mobile-menu-close]'), function(el) {
				el.addEventListener('click', function() { closeMenu(); });
			});

			// Sous-menus en accordéon
			Array.prototype.forEach.call(panel.querySelectorAll('.mobile-menu-expand'), function(btn) {
				btn.addEventListener('click', function() {
					var sub = document.getElementById(btn.getAttribute('aria-controls'));
					var open = btn.getAttribute('aria-expanded') === 'true';
					btn.setAttribute('aria-expanded', open ? 'false' : 'true');
					if (sub) { sub.hidden = open; }
				});
			});

			// Échap pour fermer, Tab reste dans le panneau
			document.addEventListener('keydown', function(e) {
				if (panel.hidden) { return; }
				if (e.key === 'Escape') { closeMenu(); return; }
				if (e.key === 'Tab') {
					var items = focusables();
					if (!items.length) { return; }
					var first = items[0], last = items[items.length - 1];
					if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
					else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
				}
			});

			// Repasser en grand écran ferme le panneau
			window.addEventListener('resize', function() {
				if (!panel.hidden && window.innerWidth >= 992) { closeMenu(false); }
			});
		})();

		/* Carrousels */
		if (typeof $.fn.owlCarousel === 'function') {
			var arrows = ['<i class="fa fa-angle-left" aria-hidden="true"></i>', '<i class="fa fa-angle-right" aria-hidden="true"></i>'];

			// Diaporama d'accueil
			$('.hero-slider').owlCarousel({
				loop: true,
				autoplay: true,
				smartSpeed: 600,
				autoplayTimeout: 4500,
				autoplayHoverPause: true,
				items: 1,
				nav: true,
				navText: arrows,
				dots: false,
				autoHeight: true
			});

			// Galerie photos (accueil)
			$('.portfolio-slider').owlCarousel({
				autoplay: true,
				autoplayTimeout: 4000,
				margin: 15,
				smartSpeed: 300,
				autoplayHoverPause: true,
				loop: true,
				nav: true,
				dots: false,
				responsive: { 300: { items: 1 }, 480: { items: 2 }, 768: { items: 2 }, 1170: { items: 4 } }
			});

			// Galerie d'images d'un article
			$('.image-gallery-carousel').owlCarousel({
				items: 1,
				loop: true,
				margin: 0,
				autoplay: false,
				smartSpeed: 600,
				animateIn: 'fadeIn',
				animateOut: 'fadeOut',
				nav: true,
				dots: true,
				navText: arrows
			});

			// Bandeau des partenaires
			$('.partners-slider').owlCarousel({
				items: 6,
				autoplay: true,
				autoplayTimeout: 2500,
				margin: 10,
				smartSpeed: 600,
				autoplayHoverPause: true,
				loop: true,
				nav: false,
				dots: false,
				responsive: { 300: { items: 2 }, 480: { items: 3 }, 768: { items: 4 }, 1170: { items: 6 } }
			});

			// Diaporama de la page Secrétariat
			$('.pf-details-slider').owlCarousel({
				items: 1,
				autoplay: false,
				smartSpeed: 400,
				loop: true,
				nav: true,
				dots: false,
				navText: ['<i class="icofont-rounded-left"></i>', '<i class="icofont-rounded-right"></i>']
			});
		}

		/* Visionneuse d'images des galeries d'articles */
		if (typeof $.fn.magnificPopup === 'function') {
			$('.image-gallery-carousel').magnificPopup({
				delegate: 'a.gallery-link',
				type: 'image',
				gallery: { enabled: true },
				image: { titleSrc: function(item) { return item.el.attr('title') || ''; } }
			});
		}

		initCounters();

		/* Bouton « remonter en haut » */
		if (typeof $.scrollUp === 'function') {
			$.scrollUp({
				scrollText: '<span><i class="fa fa-angle-up"></i></span>',
				scrollTitle: 'Remonter en haut de la page',
				easingType: 'swing',
				scrollSpeed: 600,
				animation: 'fade'
			});
		}
	});

})(jQuery);

// Progressive reveal for 'Charger plus' in actualites sidebar
(function(){
	'use strict';
	function initLoadMore() {
		var btn = document.getElementById('loadMoreNews');
		if (!btn) return;
		var batch = parseInt(btn.dataset.batch || '5', 10);
		btn.addEventListener('click', function(){
			var hidden = document.querySelectorAll('.extra-news.d-none');
			for (var i=0;i<batch && i<hidden.length;i++){
				hidden[i].classList.remove('d-none');
			}
			if (document.querySelectorAll('.extra-news.d-none').length === 0) btn.style.display = 'none';
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initLoadMore);
	else initLoadMore();
})();

// Magnific Popup: documentation thumbnails lightbox
(function(){
	'use strict';
	function initDocLightbox(){
		if (typeof jQuery === 'undefined' || typeof jQuery.fn.magnificPopup === 'undefined') return;
		jQuery(document).ready(function($){
			$('.doc-thumb-link').magnificPopup({
				type: 'image',
				gallery: { enabled: true },
				image: { titleSrc: 'title' }
			});
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initDocLightbox);
	else initDocLightbox();
})();

// Transforme les sections longues en cartes / aperçus cliquables
(function(){
	'use strict';
	function makeExcerpt(text, wordLimit){
		var words = text.replace(/\s+/g,' ').trim().split(' ');
		if (words.length <= wordLimit) return text.trim();
		return words.slice(0, wordLimit).join(' ') + '…';
	}

	function initPreviewCards(){
		// For document sections marked with data-doc-section
		document.querySelectorAll('[data-doc-section]').forEach(function(section){
			// skip if already transformed
			if (section.dataset.previewAttached) return;
			var titleEl = section.querySelector('.doc-section-title');
			var para = section.querySelector('.doc-paragraph');
			if (!titleEl || !para) return;
			var excerptText = makeExcerpt(para.textContent || '', 40);

			var card = document.createElement('div');
			card.className = 'preview-card doc-preview-card';
			card.innerHTML = '<h3 class="preview-title">' + titleEl.textContent.trim() + '</h3>' +
											 '<p class="preview-excerpt">' + excerptText + '</p>' +
											 '<div class="preview-cta"><button class="btn btn-primary">Lire la suite</button></div>';

			section.parentNode.insertBefore(card, section);
			// hide original content initially
			section.style.display = 'none';
			section.dataset.previewAttached = '1';

			function openSection(){
				card.style.display = 'none';
				section.style.display = '';
				// add a small collapse control if not present
				if (!section.querySelector('.preview-collapse')){
					var cbtn = document.createElement('div');
					cbtn.className = 'preview-collapse text-right';
					cbtn.innerHTML = '<button class="btn btn-outline-primary">Réduire</button>';
					cbtn.addEventListener('click', function(e){ e.preventDefault(); section.style.display = 'none'; card.style.display = ''; window.scrollTo({top: card.getBoundingClientRect().top + window.pageYOffset - 120, behavior:'smooth'}); });
					section.insertBefore(cbtn, section.firstChild);
				}
				// scroll into view
				section.scrollIntoView({behavior:'smooth', block:'start'});
			}

			card.addEventListener('click', openSection);
			var btn = card.querySelector('button');
			if (btn) btn.addEventListener('click', function(e){ e.preventDefault(); openSection(); });
		});

		// For news article excerpts (.news-excerpt) — create inline preview if long
		document.querySelectorAll('.news-card .news-excerpt').forEach(function(excerpt){
			if (excerpt.dataset.previewAttached) return;
			// count words roughly
			var text = excerpt.textContent || '';
			var words = text.trim().split(/\s+/).filter(Boolean);
			if (words.length <= 40) return; // not long
			var excerptText = makeExcerpt(text, 50);
			var card = document.createElement('div');
			card.className = 'preview-card news-preview-card';
			card.innerHTML = '<p class="preview-excerpt">' + excerptText + '</p>' +
											 '<div class="preview-cta"><button class="btn btn-primary">Lire la suite</button></div>';

			excerpt.parentNode.insertBefore(card, excerpt);
			excerpt.style.display = 'none';
			excerpt.dataset.previewAttached = '1';

			var btn = card.querySelector('button');
			btn.addEventListener('click', function(e){
				e.preventDefault();
				card.style.display = 'none';
				excerpt.style.display = '';
				excerpt.scrollIntoView({behavior:'smooth', block:'start'});
			});

			// For generic content blocks often used on portfolio/secretariat pages
			document.querySelectorAll('.body-text').forEach(function(block){
				if (block.dataset.previewAttached) return;
				// build a title from the first heading inside, or fallback
				var titleEl = block.querySelector('h3, h2, h4, h5');
				var titleText = titleEl ? titleEl.textContent.trim() : 'Présentation';
				// find first paragraph or list to build an excerpt
				var para = block.querySelector('p');
				var text = para ? (para.textContent || '') : (block.textContent || '');
				var words = (text || '').trim().split(/\s+/).filter(Boolean);
				if (words.length <= 30) continueBlock();

				var excerptText = makeExcerpt(text, 45);
				var card = document.createElement('div');
				card.className = 'preview-card body-preview-card';
				card.innerHTML = '<h3 class="preview-title">' + titleText + '</h3>' +
												 '<p class="preview-excerpt">' + excerptText + '</p>' +
												 '<div class="preview-cta"><button class="btn btn-primary">Lire la suite</button></div>';

				block.parentNode.insertBefore(card, block);
				block.style.display = 'none';
				block.dataset.previewAttached = '1';

				function openBlock(){
					card.style.display = 'none';
					block.style.display = '';
					if (!block.querySelector('.preview-collapse')){
						var cbtn = document.createElement('div');
						cbtn.className = 'preview-collapse text-right';
						cbtn.innerHTML = '<button class="btn btn-outline-primary">Réduire</button>';
						cbtn.addEventListener('click', function(e){ e.preventDefault(); block.style.display = 'none'; card.style.display = ''; window.scrollTo({top: card.getBoundingClientRect().top + window.pageYOffset - 120, behavior:'smooth'}); });
						block.insertBefore(cbtn, block.firstChild);
					}
					block.scrollIntoView({behavior:'smooth', block:'start'});
				}

				card.addEventListener('click', openBlock);
				var btn = card.querySelector('button');
				if (btn) btn.addEventListener('click', function(e){ e.preventDefault(); openBlock(); });

				function continueBlock(){
					// do nothing if not long enough — leave original block visible
					block.style.display = '';
					block.dataset.previewAttached = '0';
					if (card && card.parentNode) card.parentNode.removeChild(card);
				}
			});
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPreviewCards);
	else initPreviewCards();

})();

/* Sections repliables sur mobile ([data-accordion-mobile]) */
(function(){
	var sections = document.querySelectorAll('[data-accordion-mobile]');
	if (!sections.length || !window.matchMedia) return;
	var mq = window.matchMedia('(max-width: 767px)');

	Array.prototype.forEach.call(sections, function(section, i){
		var heading = section.querySelector('.section-heading');
		var title = heading && heading.querySelector('h3');
		if (!title) return;

		var body = document.createElement('div');
		body.className = 'section-collapse';
		body.id = (section.id || 'section-' + i) + '-contenu';
		while (heading.nextSibling) body.appendChild(heading.nextSibling);
		section.appendChild(body);

		var label = title.innerHTML;
		var button = null;

		function setOpen(open){
			section.classList.toggle('is-open', open);
			if (button) button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		function enable(){
			if (button) return;
			button = document.createElement('button');
			button.type = 'button';
			button.className = 'section-toggle';
			button.setAttribute('aria-controls', body.id);
			button.innerHTML = '<span>' + label + '</span><i class="fa fa-chevron-down" aria-hidden="true"></i>';
			title.innerHTML = '';
			title.appendChild(button);
			button.addEventListener('click', function(){
				setOpen(!section.classList.contains('is-open'));
			});
			setOpen(location.hash === '#' + section.id);
		}

		function disable(){
			if (!button) return;
			title.innerHTML = label;
			button = null;
			section.classList.remove('is-open');
		}

		function sync(){ mq.matches ? enable() : disable(); }
		sync();
		if (mq.addEventListener) mq.addEventListener('change', sync);
		else if (mq.addListener) mq.addListener(sync);

		window.addEventListener('hashchange', function(){
			if (button && location.hash === '#' + section.id) setOpen(true);
		});
	});
})();
