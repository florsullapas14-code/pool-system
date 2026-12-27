document.addEventListener("DOMContentLoaded", function () {
    const checkInInput = document.getElementById("in");
    const checkOutInput = document.getElementById("out");
    const roomSelect = document.getElementById("r");
    const displayTotal = document.getElementById("displayTotalPrice");
    const nightsCount = document.getElementById("nightsCount");
    const totalPriceInput = document.getElementById("totalPriceInput");

    const roomPrices = {
        "Standard": 1500,
        "Deluxe": 2500,
        "Family Suite": 4000,
        "Cottage": 500
    };

    function updatePrice() {
        const room = roomSelect.value;
        const rate = roomPrices[room] || 0;

        if (checkInInput.value && checkOutInput.value) {
            const d1 = new Date(checkInInput.value);
            const d2 = new Date(checkOutInput.value);
            const diffTime = d2 - d1;
            const days = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (days > 0) {
                const total = days * rate;
                nightsCount.textContent = days;
                displayTotal.textContent = "₱" + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                totalPriceInput.value = total;
            } else if (days === 0 && room === "Cottage") {
                // Kung Cottage ug parehong adlaw ang check-in/out (day use)
                nightsCount.textContent = "1 (Day Use)";
                displayTotal.textContent = "₱" + rate.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                totalPriceInput.value = rate;
            } else {
                nightsCount.textContent = "0";
                displayTotal.textContent = "Invalid Dates";
                totalPriceInput.value = 0;
            }
        } else {
            nightsCount.textContent = "0";
            displayTotal.textContent = "₱0.00";
            totalPriceInput.value = 0;
        }
    }

    if (checkInInput && checkOutInput && roomSelect) {
        checkInInput.addEventListener("change", updatePrice);
        checkOutInput.addEventListener("change", updatePrice);
        roomSelect.addEventListener("change", updatePrice);
    }
});