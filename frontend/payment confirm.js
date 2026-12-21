// SewaGo - payment confirmation popup + booking notification
// Usage: <script src="payment-confirm.js"></script> (head or end of body, both work)
// Triggers on any button/submit labeled "Proceed to Payment".

(function () {
    var LABEL = "proceed to payment";

    function init() {
        // ---- styles (injected, so no CSS file needed) ----
        var style = document.createElement("style");
        style.textContent =
            "#pcOverlay{position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;z-index:9998}" +
            "#pcOverlay[hidden]{display:none}" +
            "#pcBox{background:#fff;color:#222;padding:24px;border-radius:8px;width:90%;max-width:380px;font-family:sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.3)}" +
            "#pcBox h3{margin:0 0 12px}" +
            "#pcBox p{margin:6px 0}" +
            "#pcBox .pcActions{margin-top:18px;display:flex;gap:10px;justify-content:flex-end}" +
            "#pcBox button{padding:8px 16px;border:0;border-radius:4px;cursor:pointer;font-size:14px}" +
            "#pcProceed{background:#1a7f37;color:#fff}" +
            "#pcCancel{background:#ddd}" +
            "#pcToast{position:fixed;top:20px;right:20px;background:#1a7f37;color:#fff;padding:14px 20px;border-radius:6px;font-family:sans-serif;box-shadow:0 4px 16px rgba(0,0,0,.3);z-index:9999;opacity:0;transform:translateY(-10px);transition:opacity .25s,transform .25s;pointer-events:none}" +
            "#pcToast.err{background:#c0392b}" +
            "#pcToast.show{opacity:1;transform:translateY(0)}";
        document.head.appendChild(style);

        // ---- popup ----
        var overlay = document.createElement("div");
        overlay.id = "pcOverlay";
        overlay.hidden = true;
        overlay.innerHTML =
            '<div id="pcBox" role="dialog" aria-modal="true" aria-labelledby="pcTitle">' +
                '<h3 id="pcTitle">Confirm Payment</h3>' +
                '<div id="pcSummary"></div>' +
                '<p>Do you want to proceed with this payment?</p>' +
                '<div class="pcActions">' +
                    '<button type="button" id="pcCancel">Cancel</button>' +
                    '<button type="button" id="pcProceed">Proceed</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);

        // ---- toast notification ----
        var toast = document.createElement("div");
        toast.id = "pcToast";
        toast.setAttribute("role", "status");
        document.body.appendChild(toast);

        var toastTimer;
        function notify(message, isError) {
            toast.textContent = message;
            toast.className = (isError ? "err " : "") + "show";
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toast.classList.remove("show"); }, 4000);
        }

        function closePopup() { overlay.hidden = true; }

        // ---- read a value from the form field (by name) or the page input (by id) ----
        function val(form, name, id) {
            var el = (form && form.elements[name]) || document.getElementById(id);
            return el && el.value ? el.value.trim() : "";
        }

        function selectedBank() {
            var el = document.querySelector('input[name="bank"]:checked');
            return el ? el.value : "";
        }

        function showSummary(form) {
            var box = document.getElementById("pcSummary");
            box.textContent = "";
            var vehicle = val(form, "vehicleModel", "Vehicle Model");
            var type = val(form, "vehicleType", "Vehicle Type");
            var start = val(form, "startDate", "Start Date");
            var end = val(form, "endDate", "End Date");
            var rows = [
                ["Name", val(form, "fullName", "Full Name")],
                ["Vehicle", vehicle && type ? vehicle + " (" + type + ")" : (vehicle || type)],
                ["Dates", start && end ? start + " to " + end : ""],
                ["Location", val(form, "location", "Location")],
                ["Payment", selectedBank()]
            ];
            rows.forEach(function (r) {
                if (!r[1]) return;
                var p = document.createElement("p");
                p.appendChild(document.createTextNode(r[0] + ": "));
                var s = document.createElement("strong");
                s.textContent = r[1];
                p.appendChild(s);
                box.appendChild(p);
            });
        }

        // returns true if the popup was opened
        function openPopup(form) {
            // a bank must be chosen first (only when the page has bank options)
            if (document.querySelector('input[name="bank"]') && !selectedBank()) {
                notify("Please select a payment method.", true);
                return;
            }
            showSummary(form);
            overlay.hidden = false;
            document.getElementById("pcProceed").focus();
        }

        function isPayBtn(el) {
            return el && ((el.value || el.textContent || "").trim().toLowerCase() === LABEL);
        }

        // ---- wiring ----
        // Inside a form: hook submit, so required-field validation runs first.
        document.addEventListener("submit", function (e) {
            var form = e.target;
            var btn = e.submitter || form.querySelector('[type="submit"]');
            if (!isPayBtn(btn)) return;
            e.preventDefault();
            openPopup(form);
        });

        // Outside a form: hook the click directly.
        document.addEventListener("click", function (e) {
            var btn = e.target.closest('input[type="submit"], input[type="button"], button');
            if (!isPayBtn(btn) || btn.form) return;
            e.preventDefault();
            openPopup(null);
        });

        document.getElementById("pcProceed").addEventListener("click", function () {
            closePopup();
            notify("Booking confirmed!");
        });

        document.getElementById("pcCancel").addEventListener("click", closePopup);

        overlay.addEventListener("click", function (e) {
            if (e.target === overlay) closePopup(); // click outside the box
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && !overlay.hidden) closePopup();
        });
    }

    // works whether the script tag is in <head> or at the end of <body>
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();