// SewaGo - send a catalogue vehicle into the booking form
// Add <script src="book-now.js"></script> to BOTH the home page (catalogue) and the contact (booking form) page.
//
// Home side:      clicking "Book Now" on a vehicle opens the booking form with that vehicle's data filled in.
// Form side:      every data-* value on the vehicle goes into the form field with the matching name:
//                 data-model -> vehicleModel, data-type -> vehicleType, data-price -> vehiclePrice (if the field exists)

(function () {
    var BOOKING_PAGE = "lr1 - contact html.html"; // page that holds the booking form

    function isBookNow(el) {
        return el && (el.value || el.textContent || "").trim().toLowerCase() === "book now";
    }

    // finds the form field for a data key: "model" -> name="model" or name="vehicleModel"
    function findField(form, key) {
        var alt = "vehicle" + key.charAt(0).toUpperCase() + key.slice(1);
        return form.querySelector('[name="' + key + '"]') || form.querySelector('[name="' + alt + '"]');
    }

    // ---- catalogue side ----
    document.addEventListener("click", function (e) {
        var btn = e.target.closest('input[type="submit"], input[type="button"], button');
        if (!isBookNow(btn) || btn.form) return;      // buttons inside a form (the booking form itself) are left alone
        var card = btn.closest("article");
        if (!card) return;
        e.preventDefault();

        // only data-* values that actually exist are sent; empty ones are skipped
        var data = {};
        Object.keys(card.dataset).forEach(function (k) {
            if (card.dataset[k].trim() !== "") data[k] = card.dataset[k].trim();
        });

        window.location.href = BOOKING_PAGE + "?" + new URLSearchParams(data).toString();
    });

    // ---- booking form side ----
    function fillForm() {
        var params = new URLSearchParams(window.location.search);
        var form = document.querySelector("#contactform form") || document.querySelector("form");
        if (!form) return;
        var arrived = false; // true when the visitor came from a Book Now button

        params.forEach(function (value, key) {
            arrived = true;
            var field = findField(form, key);
            if (!value.trim() || !field || field.type === "submit") return; // no value = leave the field alone
            if (field.tagName === "SELECT") {
                // only pick an option that actually exists
                for (var i = 0; i < field.options.length; i++) {
                    if (field.options[i].value === value) { field.value = value; break; }
                }
            } else {
                field.value = value;
            }
        });

        // glide down to the booking form once the page has fully loaded
        if (arrived) {
            window.addEventListener("load", function () {
                var section = document.getElementById("contactform") || form;
                section.scrollIntoView({ behavior: "smooth", block: "start" });
                // put the cursor in the first empty field so the visitor can keep typing
                var empty = Array.prototype.find.call(form.elements, function (el) {
                    return el.type !== "submit" && el.type !== "hidden" && el.tagName !== "SELECT" && !el.value;
                });
                if (empty) empty.focus({ preventScroll: true });
            });
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", fillForm);
    } else {
        fillForm();
    }
})();
