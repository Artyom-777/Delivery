export default function initCart() {
    const cartItems = document.querySelectorAll('.cart-item');

    const formatPrice = (price) => {
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(price) + ' ֏';
    };

    async function updateCart(form, quantity) {
        const card = form.closest('.cart-item');
        const input = form.querySelector('input[name="quantity"]');

        if (!card || quantity < 1 || quantity > 99) return;

        const csrfToken = form.querySelector(
            'input[name="_token"]'
        ).value;

        const submitButtons = form.querySelectorAll('button');
        submitButtons.forEach(button => button.disabled = true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-HTTP-Method-Override': 'PUT',
                },
                body: JSON.stringify({
                    quantity: quantity,
                    _method: 'PUT',
                }),
            });

            if (!response.ok) {
                throw new Error('Cart update failed');
            }

            const data = await response.json();

            input.value = data.quantity;

            card.querySelector('.item-total').textContent =
                formatPrice(data.item_total);

            document.querySelector('#total-items').textContent =
                data.total_quantity;

            document.querySelector('#total-price').textContent =
                formatPrice(data.total_price);

        } catch (error) {
            alert('Could not update cart. Please try again.');
            console.error(error);
        } finally {
            submitButtons.forEach(button => button.disabled = false);
        }
    }

    cartItems.forEach(card => {
        const form = card.querySelector('.quantity-form');
        if (!form) return;

        const input = form.querySelector('input[name="quantity"]');
        const minus = form.querySelector('.quantity-minus');
        const plus = form.querySelector('.quantity-plus');

        minus.addEventListener('click', () => {
            const quantity = Number(input.value);

            if (quantity > 1) {
                updateCart(form, quantity - 1);
            }
        });

        plus.addEventListener('click', () => {
            const quantity = Number(input.value);

            if (quantity < 99) {
                updateCart(form, quantity + 1);
            }
        });
    });
}
