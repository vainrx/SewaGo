/**
 * shows input values in book summary
 */

// betulkan date
function cleanBrowserDateFormat(dateStr) {
    if (!dateStr || !dateStr.includes("-")) return dateStr;
    const parts = dateStr.split("-");
    if (parts.length === 3) {
        // Rearranges YYYY-MM-DD into a clean DD/MM/YYYY view format
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return dateStr;
}

(() => {
    const VAULT_KEY = "sewago_secure_booking_data";

    // yoink and clean form input values
    function saveAllFormValues() {
        const dataPayload = {};
        
        // Find all interactive input fields across the page layout
        const allFields = document.querySelectorAll('input:not([readonly]), select, textarea');
        
        allFields.forEach(field => {
            // Find the parent block text wrapper to figure out what field this is
            const container = field.closest('p') || field.closest('div');
            if (!container) return;

            // Extract the plain text label sitting inside the box (e.g., "Start Date:")
            let textLabel = container.textContent.split(':')[0] || "";
            textLabel = textLabel.trim().toLowerCase();

            if (textLabel) {
                if (field.type === "radio") {
                    // Capture only the checked vehicle type button string value
                    const checkedRadio = container.querySelector('input[type="radio"]:checked');
                    if (checkedRadio) {
                        const optionLabel = checkedRadio.nextSibling?.textContent?.trim() || 
                                            checkedRadio.parentElement?.textContent?.trim() || 
                                            checkedRadio.value;
                        dataPayload[textLabel] = optionLabel;
                    }
                } else {
                    // Capture text values, dates, and select options seamlessly
                    dataPayload[textLabel] = field.value;
                }
            }
        });

        // Backup safety handler: If user came from a catalog card click shortcut
        const plainTextFields = document.querySelectorAll('input:not([readonly])');
        plainTextFields.forEach(input => {
            const placeholder = input.placeholder?.toLowerCase() || "";
            if ((placeholder.includes("model") || placeholder.includes("vehicle")) && input.value) {
                dataPayload["vehicle type"] = input.value;
            }
        });

        // Save cleanly packed configuration to temporary session vaults
        if (Object.keys(dataPayload).length > 0) {
            sessionStorage.setItem(VAULT_KEY, JSON.stringify(dataPayload));
        }
    }

    // =========================================================================
    // SYSTEM B: INJECT VALUES INTO READONLY BOXES (Runs on Summary Page)
    // =========================================================================
    function injectValuesIntoSummary() {
        const serializedVaultData = sessionStorage.getItem(VAULT_KEY);
        if (!serializedVaultData) return; // Exit if no input data package has been registered yet

        const activeVaultData = JSON.parse(serializedVaultData);

        // Scan all block elements containing a read-only field (Exactly like your screenshot)
        const summaryParagraphs = document.querySelectorAll('p, div');
        
        summaryParagraphs.forEach(container => {
            const summaryField = container.querySelector('input[readonly]');
            if (!summaryField) return;

            // Read the label text on the left hand side of the box image
            let currentLabel = container.textContent.split(':')[0] || "";
            currentLabel = currentLabel.trim().toLowerCase();

            if (currentLabel) {
                // Loop through keys to pair exact layout fields together perfectly
                Object.keys(activeVaultData).forEach(savedKey => {
                    if (savedKey.includes(currentLabel) || currentLabel.includes(savedKey)) {
                        summaryField.value = activeVaultData[savedKey];
                    }
                });
            }
        });
    }

    // =========================================================================
    // SYSTEM C: DIRECT CATALOGUE "BOOK NOW" COMPATIBILITY
    // =========================================================================
    document.addEventListener("click", (event) => {
        const clickLink = event.target.closest("a, button");
        if (!clickLink || !clickLink.textContent.toLowerCase().includes("book")) return;

        const vehicleCard = clickLink.closest(".vehicle");
        if (vehicleCard) {
            const nameString = vehicleCard.querySelector("h3")?.textContent.trim() || "";
            
            // Instantly sync catalog text strings into the storage engine data array
            const structuralData = JSON.parse(sessionStorage.getItem(VAULT_KEY) || "{}");
            structuralData["vehicle type"] = nameString;
            
            sessionStorage.setItem(VAULT_KEY, JSON.stringify(structuralData));
            injectValuesIntoSummary();
        }
    });

    // =========================================================================
    // EVENT HOOK RUNTIME LIFE CYCLES
    // =========================================================================
    document.addEventListener("DOMContentLoaded", () => {
        // Run injection immediately on page load initialization
        injectValuesIntoSummary();

        // Listen for user interaction events dynamically across input sheets
        document.body.addEventListener("input", saveAllFormValues);
        document.body.addEventListener("change", saveAllFormValues);
    });
})();