// ============================================
// EXCEED — Smooth & Lightweight JS
// ============================================

(function() {

  // Nav scroll effect
  const nav = document.getElementById('mainNav');
  if (nav) {
    let ticking = false;
    window.addEventListener('scroll', function() {
      if (!ticking) {
        requestAnimationFrame(function() {
          nav.classList.toggle('scrolled', window.scrollY > 40);
          ticking = false;
        });
        ticking = true;
      }
    });
  }

  // Mobile menu toggle
  const burger = document.getElementById('navBurger');
  const mobileMenu = document.getElementById('mobileMenu');
  if (burger && mobileMenu) {
    burger.addEventListener('click', function(e) {
      e.stopPropagation();
      const isOpen = mobileMenu.classList.toggle('open');
      const spans = burger.querySelectorAll('span');
      if (isOpen) {
        spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
        spans[1].style.opacity = '0';
        spans[2].style.transform = 'rotate(-45deg) translate(5px, -5px)';
        document.body.style.overflow = 'hidden';
      } else {
        spans.forEach(s => { s.style.transform = ''; s.style.opacity = ''; });
        document.body.style.overflow = '';
      }
    });
    
    document.querySelectorAll('.mobile-link').forEach(link => {
      link.addEventListener('click', function() {
        mobileMenu.classList.remove('open');
        const spans = burger.querySelectorAll('span');
        spans.forEach(s => { s.style.transform = ''; s.style.opacity = ''; });
        document.body.style.overflow = '';
      });
    });
  }

  // Roster Slider Factory
  function initRosterSlider(wrapperId, prevBtnClass, nextBtnClass, scrollbarId) {
    const wrapper = document.getElementById(wrapperId);
    const prevBtn = document.querySelector(prevBtnClass);
    const nextBtn = document.querySelector(nextBtnClass);
    const scrollbar = document.getElementById(scrollbarId);
    
    if (!wrapper) return;
    
    let isDragging = false;
    let startX = 0;
    let scrollStart = 0;
    let touchStartX = 0;
    let touchScrollStart = 0;
    let isDraggingTouch = false;
    
    // Mouse drag events
    wrapper.addEventListener('mousedown', (e) => {
      isDragging = true;
      startX = e.pageX - wrapper.offsetLeft;
      scrollStart = wrapper.scrollLeft;
      wrapper.style.cursor = 'grabbing';
      wrapper.style.userSelect = 'none';
    });
    
    window.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
      e.preventDefault();
      const x = e.pageX - wrapper.offsetLeft;
      const walk = (x - startX) * 1.5;
      wrapper.scrollLeft = scrollStart - walk;
    });
    
    window.addEventListener('mouseup', () => {
      isDragging = false;
      wrapper.style.cursor = 'grab';
      wrapper.style.userSelect = '';
    });
    
    // Touch events for mobile
    wrapper.addEventListener('touchstart', (e) => {
      isDraggingTouch = true;
      touchStartX = e.touches[0].clientX;
      touchScrollStart = wrapper.scrollLeft;
      wrapper.style.cursor = 'grabbing';
    }, { passive: false });
    
    wrapper.addEventListener('touchmove', (e) => {
      if (!isDraggingTouch) return;
      e.preventDefault();
      const touchX = e.touches[0].clientX;
      const walk = (touchX - touchStartX) * 1.5;
      wrapper.scrollLeft = touchScrollStart - walk;
    }, { passive: false });
    
    wrapper.addEventListener('touchend', () => {
      isDraggingTouch = false;
      wrapper.style.cursor = 'grab';
    });
    
    // Arrow buttons
    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        wrapper.scrollBy({ left: -300, behavior: 'smooth' });
      });
    }
    
    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        wrapper.scrollBy({ left: 300, behavior: 'smooth' });
      });
    }
    
    // Update dots
    function updateDots() {
      const slides = wrapper.querySelectorAll('.roster-slide');
      const scrollLeft = wrapper.scrollLeft;
      const scrollWidth = wrapper.scrollWidth - wrapper.clientWidth;
      if (scrollWidth <= 0 || slides.length === 0) return;
      const activeIndex = Math.round((scrollLeft / scrollWidth) * (slides.length - 1));
      
      if (scrollbar) {
        const dots = scrollbar.querySelectorAll('.slider-dot');
        dots.forEach((dot, i) => {
          dot.classList.toggle('active', i === activeIndex);
        });
      }
    }
    
    function createDots() {
      const slides = wrapper.querySelectorAll('.roster-slide');
      if (!scrollbar || slides.length === 0) return;
      scrollbar.innerHTML = '';
      for (let i = 0; i < slides.length; i++) {
        const dot = document.createElement('div');
        dot.classList.add('slider-dot');
        if (i === 0) dot.classList.add('active');
        dot.addEventListener('click', function() {
          const slide = slides[i];
          wrapper.scrollTo({ left: slide.offsetLeft, behavior: 'smooth' });
        });
        scrollbar.appendChild(dot);
      }
    }
    
    wrapper.addEventListener('scroll', function() {
      requestAnimationFrame(updateDots);
    });
    
    createDots();
    wrapper.style.cursor = 'grab';
  }

  // Section reveal
  function initSectionReveal() {
    const sections = document.querySelectorAll('.section');
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
    
    sections.forEach(section => observer.observe(section));
  }

  // Smooth scroll
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      const targetId = this.getAttribute('href');
      if (targetId === '#') return;
      const target = document.querySelector(targetId);
      if (target) {
        e.preventDefault();
        const navHeight = 72;
        const targetPos = target.getBoundingClientRect().top + window.scrollY - navHeight;
        window.scrollTo({ top: targetPos, behavior: 'smooth' });
        
        const mobileMenuEl = document.getElementById('mobileMenu');
        const burgerBtn = document.getElementById('navBurger');
        if (mobileMenuEl && mobileMenuEl.classList.contains('open')) {
          mobileMenuEl.classList.remove('open');
          if (burgerBtn) {
            burgerBtn.querySelectorAll('span').forEach(s => { s.style.transform = ''; s.style.opacity = ''; });
          }
          document.body.style.overflow = '';
        }
      }
    });
  });

  // Active nav link
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-link');
  
  if (sections.length && navLinks.length) {
    let tickingNav = false;
    window.addEventListener('scroll', function() {
      if (!tickingNav) {
        requestAnimationFrame(function() {
          let current = '';
          const scrollPos = window.scrollY + 120;
          sections.forEach(section => {
            const offsetTop = section.offsetTop;
            const offsetBottom = offsetTop + section.offsetHeight;
            if (scrollPos >= offsetTop && scrollPos < offsetBottom) {
              current = section.id;
            }
          });
          navLinks.forEach(link => {
            const href = link.getAttribute('href');
            link.style.color = href === '#' + current ? 'var(--white)' : '';
          });
          tickingNav = false;
        });
        tickingNav = true;
      }
    });
  }

  // Tab switching
  function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
      btn.addEventListener('click', function() {
        const tabId = this.getAttribute('data-tab');
        tabBtns.forEach(b => b.classList.remove('active'));
        tabContents.forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const activeTab = document.getElementById(`tab-${tabId}`);
        if (activeTab) activeTab.classList.add('active');
        
        // Reinitialize sliders after tab change with delay
        setTimeout(() => {
          // Reinitialize all sliders to fix any layout issues
          if (document.getElementById('rosterSliderWrapperWarfare')) {
            initRosterSlider('rosterSliderWrapperWarfare', '.slider-prev-warfare', '.slider-next-warfare', 'sliderScrollbarWarfare');
          }
          if (document.getElementById('rosterSliderWrapperOperation')) {
            initRosterSlider('rosterSliderWrapperOperation', '.slider-prev-operation', '.slider-next-operation', 'sliderScrollbarOperation');
          }
          if (document.getElementById('rosterSliderWrapperStaff')) {
            initRosterSlider('rosterSliderWrapperStaff', '.slider-prev-staff', '.slider-next-staff', 'sliderScrollbarStaff');
          }
          // Trigger resize to fix any layout issues
          window.dispatchEvent(new Event('resize'));
        }, 150);
      });
    });
  }

  // Initialize all sliders
  function initAllSliders() {
    // Warfare slider
    if (document.getElementById('rosterSliderWrapperWarfare')) {
      initRosterSlider('rosterSliderWrapperWarfare', '.slider-prev-warfare', '.slider-next-warfare', 'sliderScrollbarWarfare');
    }
    // Operation slider
    if (document.getElementById('rosterSliderWrapperOperation')) {
      initRosterSlider('rosterSliderWrapperOperation', '.slider-prev-operation', '.slider-next-operation', 'sliderScrollbarOperation');
    }
    // Staff slider
    if (document.getElementById('rosterSliderWrapperStaff')) {
      initRosterSlider('rosterSliderWrapperStaff', '.slider-prev-staff', '.slider-next-staff', 'sliderScrollbarStaff');
    }
  }

  // Initialize
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      initAllSliders();
      initSectionReveal();
      initTabs();
    });
  } else {
    initAllSliders();
    initSectionReveal();
    initTabs();
  }

})();