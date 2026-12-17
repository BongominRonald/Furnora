(function () {
    "use strict";

    var ENDPOINT = "php/contact.php";
    var CART_KEY = "furnoraCart";

    function getCart() {
        try {
            return JSON.parse(localStorage.getItem(CART_KEY) || "[]");
        } catch (error) {
            return [];
        }
    }

    function showMessage(el, type, text) {
        if (!el) {
            return;
        }
        el.textContent = text;
        el.classList.toggle("error", type === "error");
        el.classList.add("show");
    }

    function hideMessage(el) {
        if (!el) {
            return;
        }
        el.textContent = "";
        el.classList.remove("show", "error");
    }

    function setLoading(button, loading, loadingText) {
        if (!button) {
            return;
        }
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (loadingText || "Sending...");
        } else {
            button.disabled = false;
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
            }
        }
    }

    function post(formData) {
        return fetch(ENDPOINT, {
            method: "POST",
            body: formData,
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Accept": "application/json"
            }
        }).then(function (response) {
            return response.json().catch(function () {
                throw new Error("Unexpected server response. Make sure the site is running on a PHP server and php/config.php is configured.");
            });
        });
    }

    function appendHidden(form, name, value) {
        if (form.querySelector('input[name="' + name + '"]')) {
            return;
        }
        var input = document.createElement("input");
        input.type = "hidden";
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    // Contact form
    var contactForm = document.getElementById("contactForm");
    if (contactForm) {
        contactForm.setAttribute("action", ENDPOINT);
        contactForm.setAttribute("method", "post");
        appendHidden(contactForm, "form_type", "contact");
        appendHidden(contactForm, "website", "");

        var contactMessage = document.getElementById("formSuccess");

        contactForm.addEventListener("submit", function (event) {
            event.preventDefault();
            hideMessage(contactMessage);

            if (!contactForm.checkValidity()) {
                contactForm.classList.add("was-validated");
                return;
            }

            var button = contactForm.querySelector('[type="submit"]');
            setLoading(button, true);
            var data = new FormData(contactForm);

            post(data)
                .then(function (result) {
                    if (result.status === "success") {
                        showMessage(contactMessage, "success", result.message);
                        contactForm.reset();
                        contactForm.classList.remove("was-validated");
                    } else {
                        showMessage(contactMessage, "error", result.message || "Something went wrong. Please try again.");
                    }
                })
                .catch(function (error) {
                    showMessage(contactMessage, "error", error.message || "Unable to send your message right now.");
                })
                .then(function () {
                    setLoading(button, false);
                });
        });
    }

    // Newsletter forms (mid page and footer)
    var newsletterForms = document.querySelectorAll(".newsletter-form");
    for (var i = 0; i < newsletterForms.length; i++) {
        (function (form) {
            var input = form.querySelector('input[type="email"]');
            if (input && !input.name) {
                input.name = "email";
            }
            appendHidden(form, "form_type", "newsletter");
            appendHidden(form, "website", "");

            var message = document.createElement("div");
            message.className = "form-success mt-2";
            message.setAttribute("role", "status");
            form.appendChild(message);

            form.addEventListener("submit", function (event) {
                event.preventDefault();
                hideMessage(message);

                if (!input || !input.value || !input.checkValidity()) {
                    showMessage(message, "error", "Please enter a valid email address.");
                    return;
                }

                var button = form.querySelector('[type="submit"]');
                setLoading(button, true, "Joining...");
                var data = new FormData(form);
                data.set("email", input.value);

                post(data)
                    .then(function (result) {
                        if (result.status === "success") {
                            showMessage(message, "success", result.message);
                            form.reset();
                        } else {
                            showMessage(message, "error", result.message || "Something went wrong. Please try again.");
                        }
                    })
                    .catch(function (error) {
                        showMessage(message, "error", error.message || "Unable to subscribe right now.");
                    })
                    .then(function () {
                        setLoading(button, false);
                    });
            });
        })(newsletterForms[i]);
    }

    // Checkout order
    var placeOrder = document.getElementById("placeOrder");
    if (placeOrder) {
        var orderMessage = document.createElement("div");
        orderMessage.className = "form-success mt-3";
        orderMessage.id = "orderMessage";
        orderMessage.setAttribute("role", "status");
        placeOrder.insertAdjacentElement("afterend", orderMessage);

        placeOrder.addEventListener("click", function () {
            hideMessage(orderMessage);
            var cart = getCart();

            if (!cart.length) {
                showMessage(orderMessage, "error", "Your cart is empty. Please add a product before checking out.");
                return;
            }

            var fields = {
                first_name: document.getElementById("checkoutFirstName"),
                last_name: document.getElementById("checkoutLastName"),
                email: document.getElementById("checkoutEmail"),
                phone: document.getElementById("checkoutPhone"),
                address: document.getElementById("checkoutAddress"),
                city: document.getElementById("checkoutCity"),
                postcode: document.getElementById("checkoutPostcode"),
                note: document.getElementById("checkoutNote")
            };

            var missing = false;
            Object.keys(fields).forEach(function (key) {
                var input = fields[key];
                if (!input) {
                    return;
                }
                if (key !== "note" && !input.value.trim()) {
                    input.classList.add("is-invalid");
                    missing = true;
                } else {
                    input.classList.remove("is-invalid");
                }
            });

            var email = fields.email;
            if (email && email.value && !email.checkValidity()) {
                email.classList.add("is-invalid");
                missing = true;
            }

            if (missing) {
                showMessage(orderMessage, "error", "Please complete the required delivery details.");
                return;
            }

            var payment = document.querySelector('input[name="payment"]:checked');
            var data = new FormData();
            data.set("form_type", "order");
            data.set("website", "");
            data.set("first_name", fields.first_name.value.trim());
            data.set("last_name", fields.last_name.value.trim());
            data.set("email", fields.email.value.trim());
            data.set("phone", fields.phone.value.trim());
            data.set("address", fields.address.value.trim());
            data.set("city", fields.city.value.trim());
            data.set("postcode", fields.postcode.value.trim());
            data.set("note", fields.note ? fields.note.value.trim() : "");
            data.set("payment", payment ? payment.value : "");
            data.set("items", JSON.stringify(cart.map(function (item) {
                return { name: item.name, price: item.price, qty: item.qty };
            })));

            setLoading(placeOrder, true, "Placing order...");

            post(data)
                .then(function (result) {
                    if (result.status === "success") {
                        localStorage.removeItem(CART_KEY);
                        document.querySelectorAll(".cart-count-js, .cart-count").forEach(function (el) {
                            el.textContent = "0";
                        });
                        document.getElementById("checkoutContent")?.classList.add("d-none");
                        var success = document.getElementById("orderSuccess");
                        if (success) {
                            var message = document.getElementById("orderSuccessMessage");
                            if (message) {
                                message.textContent = result.message + (result.order_number ? " Your order number is " + result.order_number + "." : "");
                            }
                            success.classList.add("show");
                        }
                    } else {
                        showMessage(orderMessage, "error", result.message || "Something went wrong. Please try again.");
                    }
                })
                .catch(function (error) {
                    showMessage(orderMessage, "error", error.message || "Unable to place your order right now.");
                })
                .then(function () {
                    setLoading(placeOrder, false);
                });
        });
    }
})();
