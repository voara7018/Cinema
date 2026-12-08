(() => {
    const form = document.querySelector('#reservation-form');
    if (!form) {
        return;
    }

    const quantityInputs = [...form.querySelectorAll('[data-ticket-quantity]')];
    const seatInputs = [...form.querySelectorAll('[data-seat-checkbox]')];
    const ticketCount = document.querySelector('#ticket-count');
    const total = document.querySelector('#reservation-total');
    const selectionStatus = document.querySelector('#seat-selection-status');
    const selectedSeatList = document.querySelector('#selected-seat-list');
    const money = new Intl.NumberFormat('fr-MA', {
        maximumFractionDigits: 2,
        style: 'currency',
        currency: 'MAD'
    });

    const update = () => {
        const categories = [];
        let count = 0;
        let amount = 0;

        quantityInputs.forEach((input) => {
            const quantity = Math.max(0, Number.parseInt(input.value, 10) || 0);
            const price = Number(input.dataset.price) || 0;
            count += quantity;
            amount += quantity * price;
            for (let i = 0; i < quantity; i += 1) {
                categories.push(input.dataset.categoryName);
            }
        });

        const selected = seatInputs.filter((input) => input.checked);
        ticketCount.textContent = String(count);
        total.textContent = money.format(amount);
        selectionStatus.textContent = count === selected.length
            ? `${selected.length} place(s) sélectionnée(s).`
            : `${selected.length} place(s) sélectionnée(s) sur ${count} billet(s).`;

        selectedSeatList.replaceChildren();
        selected.forEach((seat, index) => {
            const item = document.createElement('li');
            item.textContent = `${seat.dataset.seatLabel} — ${categories[index] ?? 'Catégorie à ajuster'}`;
            selectedSeatList.append(item);
        });

    };

    quantityInputs.forEach((input) => input.addEventListener('input', update));
    seatInputs.forEach((input) => input.addEventListener('change', () => {
        const count = quantityInputs.reduce(
            (sum, quantity) => sum + Math.max(0, Number.parseInt(quantity.value, 10) || 0),
            0
        );
        if (input.checked && seatInputs.filter((seat) => seat.checked).length > count) {
            input.checked = false;
            selectionStatus.textContent = `Tu as déjà choisi le nombre de sièges nécessaire (${count}).`;
            return;
        }
        update();
    }));
    form.addEventListener('submit', (event) => {
        const count = quantityInputs.reduce(
            (sum, input) => sum + Math.max(0, Number.parseInt(input.value, 10) || 0),
            0
        );
        const selectedCount = seatInputs.filter((input) => input.checked).length;
        if (count < 1 || selectedCount !== count) {
            event.preventDefault();
            selectionStatus.textContent = count < 1
                ? 'Choisis au moins un billet.'
                : `Sélectionne exactement ${count} siège(s) pour tes billets.`;
        }
    });

    update();
})();
