/********** Template JS **********/
document.addEventListener("DOMContentLoaded", () => {
  const preloader = document.getElementById("preloader");
  window.addEventListener("load", () => setTimeout(() => preloader?.classList.add("loaded"), 250));

  // Mobile menu
  document.querySelectorAll('.navbar .nav-link[href*="#"]').forEach(link => {
    link.addEventListener("click", () => {
      const nav = document.getElementById("mainNav");
      if (nav?.classList.contains("show")) bootstrap.Collapse.getOrCreateInstance(nav).hide();
    });
  });

  // Back-to-top
  const backTop = document.getElementById("backToTop");
  const toggleBackTop = () => backTop?.classList.toggle("show", window.scrollY > 500);
  window.addEventListener("scroll", toggleBackTop, { passive: true });
  toggleBackTop();
  backTop?.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));

  // Reveal sections
  const reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: .12 });
    reveals.forEach(el => observer.observe(el));
  } else {
    reveals.forEach(el => el.classList.add("visible"));
  }

  // Animated statistics counter
  const counters = document.querySelectorAll(".counter");
  const animateCounter = el => {
    const target = Number(el.dataset.target || 0);
    const duration = 1200;
    const start = performance.now();
    const step = now => {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.floor(target * eased).toLocaleString();
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if ("IntersectionObserver" in window && counters.length) {
    const counterObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting && !entry.target.dataset.done) {
          entry.target.dataset.done = "true";
          animateCounter(entry.target);
        }
      });
    }, { threshold: .6 });
    counters.forEach(el => counterObserver.observe(el));
  }

  // Newsletter validation
  document.querySelectorAll(".newsletter-form").forEach(form => {
    form.addEventListener("submit", e => {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        return;
      }
      const button = form.querySelector("button");
      if (button) {
        button.textContent = "Subscribed ✓";
        button.disabled = true;
      }
      const input = form.querySelector("input");
      if (input) input.value = "";
    });
  });

  // Contact form validation
  const contactForm = document.getElementById("contactForm");
  contactForm?.addEventListener("submit", e => {
    e.preventDefault();
    if (!contactForm.checkValidity()) {
      contactForm.classList.add("was-validated");
      return;
    }
    document.getElementById("formSuccess")?.classList.add("show");
    contactForm.reset();
    contactForm.classList.remove("was-validated");
  });

  // Wishlist micro-interaction
  document.querySelectorAll(".heart-btn").forEach(button => {
    button.addEventListener("click", () => {
      const icon = button.querySelector("i");
      icon.classList.toggle("fa-regular");
      icon.classList.toggle("fa-solid");
      button.setAttribute("aria-label", icon.classList.contains("fa-solid") ? "Remove from wishlist" : "Add to wishlist");
    });
  });

  // Custom cursor
  if (window.matchMedia("(pointer:fine)").matches) {
    document.body.classList.add("cursor-ready");
    const dot = document.querySelector(".cursor-dot");
    const ring = document.querySelector(".cursor-ring");
    let mouseX = 0, mouseY = 0, ringX = 0, ringY = 0;

    window.addEventListener("mousemove", e => {
      mouseX = e.clientX; mouseY = e.clientY;
      if (dot) { dot.style.left = `${mouseX}px`; dot.style.top = `${mouseY}px`; }
    }, { passive: true });

    const renderCursor = () => {
      ringX += (mouseX - ringX) * .18;
      ringY += (mouseY - ringY) * .18;
      if (ring) { ring.style.left = `${ringX}px`; ring.style.top = `${ringY}px`; }
      requestAnimationFrame(renderCursor);
    };
    renderCursor();

    document.querySelectorAll("a, button, input, select, textarea").forEach(el => {
      el.addEventListener("mouseenter", () => document.body.classList.add("cursor-hover"));
      el.addEventListener("mouseleave", () => document.body.classList.remove("cursor-hover"));
    });
  }
});

// Furnora cart + product interactions
// Demo storefront uses localStorage so the pages work together
// without requiring a backend
(function () {
  const CART_KEY = "furnoraCart";
  const getCart = () => JSON.parse(localStorage.getItem(CART_KEY) || "[]");
  const saveCart = cart => localStorage.setItem(CART_KEY, JSON.stringify(cart));
  const money = value => `$${Number(value).toFixed(2)}`;

  function updateCartCount() {
    const count = getCart().reduce((sum, item) => sum + item.qty, 0);
    document.querySelectorAll(".cart-count-js").forEach(el => el.textContent = count);
  }

  function addItem(item) {
    const cart = getCart();
    const existing = cart.find(product => product.id === item.id);
    if (existing) existing.qty += item.qty;
    else cart.push(item);
    saveCart(cart);
    updateCartCount();
    const button = document.querySelector(`.add-to-cart[data-id="${item.id}"]`);
    if (button) {
      const original = button.innerHTML;
      button.innerHTML = '<i class="fa-solid fa-check me-2"></i>Added to cart';
      button.disabled = true;
      setTimeout(() => { button.innerHTML = original; button.disabled = false; }, 1300);
    }
  }

  document.addEventListener("click", function (event) {
    const addButton = event.target.closest(".add-to-cart");
    if (addButton) {
      const qty = Math.max(1, parseInt(document.getElementById("productQty")?.value || "1", 10));
      addItem({ id: addButton.dataset.id, name: addButton.dataset.name, price: Number(addButton.dataset.price), image: addButton.dataset.image, qty });
    }

    const minus = event.target.closest(".qty-minus");
    const plus = event.target.closest(".qty-plus");
    const qtyInput = document.getElementById("productQty");
    if (minus && qtyInput) qtyInput.value = Math.max(1, Number(qtyInput.value || 1) - 1);
    if (plus && qtyInput) qtyInput.value = Number(qtyInput.value || 1) + 1;

    const thumb = event.target.closest(".product-thumb");
    if (thumb) {
      const image = document.getElementById("mainProductImage");
      if (image) image.src = thumb.dataset.image;
      document.querySelectorAll(".product-thumb").forEach(el => el.classList.remove("active"));
      thumb.classList.add("active");
    }
  });

  function renderCartPage() {
    const wrap = document.getElementById("cartTableWrap");
    if (!wrap) return;
    const cart = getCart();
    if (!cart.length) {
      wrap.innerHTML = '<div class="empty-cart"><i class="fa-solid fa-bag-shopping"></i><h3>Your cart is empty</h3><p>Find something beautiful for your space and it will appear here.</p><a href="shop.html" class="btn btn-primary-custom">Explore the collection</a></div>';
      ["cartSubtotal", "cartTotal"].forEach(id => { const el = document.getElementById(id); if (el) el.textContent = money(0); });
      const delivery = document.getElementById("cartDelivery"); if (delivery) delivery.textContent = money(0);
      const checkout = document.getElementById("checkoutLink"); if (checkout) checkout.classList.add("disabled");
      return;
    }
    wrap.innerHTML = `<div class="table-responsive"><table class="table cart-table"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead><tbody>${cart.map(item => `<tr><td><div class="cart-product"><img src="${item.image}" alt="${item.name}"><div><small>Furnora collection</small><strong>${item.name}</strong></div></div></td><td>${money(item.price)}</td><td><div class="qty-control"><button type="button" data-cart-minus="${item.id}">−</button><input value="${item.qty}" data-cart-qty="${item.id}" aria-label="Quantity"><button type="button" data-cart-plus="${item.id}">+</button></div></td><td><strong>${money(item.price * item.qty)}</strong></td><td><button class="remove-item" type="button" data-remove-cart="${item.id}" aria-label="Remove ${item.name}"><i class="fa-solid fa-xmark"></i></button></td></tr>`).join("")}</tbody></table></div>`;
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
    const delivery = subtotal ? 0 : 0;
    document.getElementById("cartSubtotal").textContent = money(subtotal);
    document.getElementById("cartDelivery").textContent = delivery ? money(delivery) : "Free";
    document.getElementById("cartTotal").textContent = money(subtotal + delivery);
  }

  document.addEventListener("click", function (event) {
    const remove = event.target.closest("[data-remove-cart]");
    const minus = event.target.closest("[data-cart-minus]");
    const plus = event.target.closest("[data-cart-plus]");
    if (!remove && !minus && !plus) return;
    const id = (remove || minus || plus).dataset.removeCart || (minus || plus).dataset.cartMinus || (minus || plus).dataset.cartPlus;
    const cart = getCart();
    const item = cart.find(product => product.id === id);
    if (!item) return;
    if (remove) item.qty = 0;
    else if (minus) item.qty = Math.max(1, item.qty - 1);
    else item.qty += 1;
    saveCart(cart.filter(product => product.qty > 0));
    renderCartPage();
    updateCartCount();
  });

  function renderCheckout() {
    const itemsWrap = document.getElementById("checkoutItems");
    if (!itemsWrap) return;
    const cart = getCart();
    if (!cart.length) {
      itemsWrap.innerHTML = '<p class="text-muted mb-0">Your cart is empty. <a href="shop.html" class="text-link">Return to shop.</a></p>';
      document.getElementById("placeOrder")?.setAttribute("disabled", "disabled");
      return;
    }
    itemsWrap.innerHTML = cart.map(item => `<div class="checkout-item"><img src="${item.image}" alt="${item.name}"><div class="checkout-item-info"><strong>${item.name}</strong><span>Qty ${item.qty}</span></div><div class="checkout-item-price">${money(item.price * item.qty)}</div></div>`).join("");
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
    document.getElementById("checkoutSubtotal").textContent = money(subtotal);
    document.getElementById("checkoutDelivery").textContent = "Free";
    document.getElementById("checkoutTotal").textContent = money(subtotal);
  }

  document.getElementById("placeOrder")?.addEventListener("click", function () {
    if (!getCart().length) return;
    localStorage.removeItem(CART_KEY);
    document.getElementById("checkoutContent")?.classList.add("d-none");
    document.getElementById("orderSuccess")?.classList.add("show");
    updateCartCount();
  });

  document.querySelectorAll(".newsletter-form").forEach(form => {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      const button = form.querySelector("button");
      if (button) { button.textContent = "Joined ✓"; button.disabled = true; }
    });
  });

  updateCartCount();
  renderCartPage();
  renderCheckout();
})();
