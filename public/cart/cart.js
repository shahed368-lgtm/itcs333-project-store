'use strict';

// Display cart items
async function loadCart() {
    hideBanner();

    const res = await apiFetch('/api/cart');

    if (!res) return;

    const body = await res.json();

    if (!res.ok) {
        showBanner(body.error);
        return;
    }

    const items = document.getElementById('cart-items');
    items.innerHTML = '';

    body.data.forEach(item => {
        items.innerHTML += `
            <tr>
                <td>${item.product_id}</td>
                <td>
                    <input type="number" id="qty-${item.id}"
                           value="${item.qty}" min="1">
                </td>
                <td>$${item.unit_price.toFixed(2)}</td>
                <td>$${item.subtotal.toFixed(2)}</td>
                <td>
                    <button onclick="updateQuantity(${item.id})">
                        Update
                    </button>
                    <button onclick="removeProduct(${item.id})">
                        Remove
                    </button>
                </td>
            </tr>
        `;
    });

    document.getElementById('cart-total').textContent =
        body.total.toFixed(2);
}

document.addEventListener('DOMContentLoaded', loadCart);
// Add a product to the cart
async function addProduct(event) {
    event.preventDefault();
    hideBanner();

    const product_id = Number(
        document.getElementById('product-id').value
    );

    const qty = Number(
        document.getElementById('qty').value
    );

    const res = await apiFetch('/api/cart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            product_id: product_id,
            qty: qty
        })
    });

    if (!res) return;

    const body = await res.json();

    if (!res.ok) {
        showBanner(body.error);
        return;
    }

    document.getElementById('add-form').reset();

    loadCart();
}

document.getElementById('add-form')
    .addEventListener('submit', addProduct);
    // Update product quantity
async function updateQuantity(id) {
    hideBanner();

    const qty = Number(
        document.getElementById(`qty-${id}`).value
    );

    if (!Number.isInteger(qty) || qty < 1) {
        showBanner('Quantity must be at least 1.');
        return;
    }

    const res = await apiFetch(`/api/cart/${id}`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            qty: qty
        })
    });

    if (!res) return;

    const body = await res.json();

    if (!res.ok) {
        showBanner(body.error);
        return;
    }

    loadCart();
}
// Remove a product from the cart
async function removeProduct(id) {
    hideBanner();

    const res = await apiFetch(`/api/cart/${id}`, {
        method: 'DELETE'
    });

    if (!res) return;

    const body = await res.json();

    if (!res.ok) {
        showBanner(body.error);
        return;
    }

    loadCart();
}