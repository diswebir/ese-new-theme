(() => {
  'use strict';

  const initializeNavigation = () => {
    const toggle = document.querySelector('[data-es-menu-toggle]');
    const navigation = document.querySelector('[data-es-navigation]');
    if (!toggle || !navigation) return;

    document.documentElement.classList.add('js');
    const mobileQuery = window.matchMedia('(max-width: 767px)');

    const setExpanded = (expanded) => {
      navigation.dataset.open = expanded ? 'true' : 'false';
      toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    };

    setExpanded(false);
    toggle.addEventListener('click', () => {
      setExpanded(navigation.dataset.open !== 'true');
    });

    navigation.addEventListener('click', (event) => {
      if (event.target instanceof Element && event.target.closest('a') && mobileQuery.matches) {
        setExpanded(false);
      }
    });

    document.addEventListener('click', (event) => {
      if (
        mobileQuery.matches
        && navigation.dataset.open === 'true'
        && event.target instanceof Node
        && !navigation.contains(event.target)
        && !toggle.contains(event.target)
      ) {
        setExpanded(false);
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && navigation.dataset.open === 'true') {
        setExpanded(false);
        toggle.focus();
      }
    });

    const handleBreakpointChange = (event) => {
      if (!event.matches) setExpanded(false);
    };
    if (typeof mobileQuery.addEventListener === 'function') {
      mobileQuery.addEventListener('change', handleBreakpointChange);
    } else if (typeof mobileQuery.addListener === 'function') {
      mobileQuery.addListener(handleBreakpointChange);
    }
  };

  const initializeSwipers = () => {
    if (!window.Swiper) return;

    document.querySelectorAll('[data-es-swiper]').forEach((element) => {
      if (element.dataset.swiperInitialized === 'true') return;

      const kind = element.dataset.swiperKind || 'projects';
      const controlRoot = element.closest('section') || element.parentElement;
      const nextButton = element.querySelector('[data-swiper-next]') || controlRoot?.querySelector('[data-swiper-next], [data-project-next]');
      const previousButton = element.querySelector('[data-swiper-prev]') || controlRoot?.querySelector('[data-swiper-prev], [data-project-prev]');
      const pagination = element.querySelector('[data-swiper-pagination]');

      const options = {
        direction: 'horizontal',
        slidesPerView: 1.08,
        spaceBetween: 16,
        speed: 600,
        watchOverflow: true,
        grabCursor: true,
        breakpoints: {
          540: { slidesPerView: 1.4, spaceBetween: 18 },
          768: { slidesPerView: 2, spaceBetween: 22 },
          1024: { slidesPerView: 3, spaceBetween: 26 },
        },
      };

      if (nextButton && previousButton) {
        options.navigation = {
          nextEl: nextButton,
          prevEl: previousButton,
        };
      }
      if (pagination) {
        options.pagination = {
          el: pagination,
          clickable: true,
        };
      }

      if (kind === 'products') {
        options.breakpoints = {
          480: { slidesPerView: 1.5, spaceBetween: 16 },
          700: { slidesPerView: 2.3, spaceBetween: 18 },
          960: { slidesPerView: 3, spaceBetween: 22 },
          1200: { slidesPerView: 4, spaceBetween: 24 },
        };
      } else if (kind === 'gallery') {
        options.slidesPerView = 1;
        options.spaceBetween = 12;
        options.breakpoints = {
          640: { slidesPerView: 1, spaceBetween: 16 },
          900: { slidesPerView: 1, spaceBetween: 20 },
        };
      }

      try {
        new window.Swiper(element, options);
        element.dataset.swiperInitialized = 'true';
      } catch (error) {
        delete element.dataset.swiperInitialized;
        console.error('ErfanSanat: could not initialize a content slider.', error);
      }
    });
  };

  const initialize = () => {
    initializeNavigation();
    initializeSwipers();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
