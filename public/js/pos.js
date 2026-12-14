function normalizeCartItem(item) {
    const stock = Math.max(0, parseInt(item.stock, 10) || 0);
    const productId = Number(item.id);
    const isFree = Boolean(item.is_free);
    const productSetId = item.product_set_id ? Number(item.product_set_id) : null;

    return {
        ...item,
        id: productId,
        product_set_id: productSetId,
        quantity: Math.max(1, parseInt(item.quantity, 10) || 1),
        stock,
        is_free: isFree,
        category_id: Number(item.category_id) || null,
        condition: item.condition || '',
        inspection: item.inspection || null,
        key: item.key || (productSetId ? `set:${productSetId}` : `${isFree ? 'free' : 'product'}:${productId}`),
        components: Array.isArray(item.components) && item.components.length
            ? item.components
            : [{ id: productId, name: item.name, quantity: 1, stock }]
    };
}

let cart = (JSON.parse(sessionStorage.getItem('pos_cart')) || []).map(normalizeCartItem);

const posFilterForm = document.getElementById('posFilterForm');
const posSearchInput = posFilterForm?.querySelector('input[name="search"]');
let posSearchTimeout;

posSearchInput?.addEventListener('input', function () {
    window.clearTimeout(posSearchTimeout);
    posSearchTimeout = window.setTimeout(() => posFilterForm.requestSubmit(), 350);
});

posFilterForm?.querySelectorAll('[data-category-id]').forEach(button => {
    button.addEventListener('click', function () {
        const categoryInput = posFilterForm.querySelector('input[name="category_id"]');
        if (!categoryInput) return;

        categoryInput.value = this.dataset.categoryId ?? '';
        posFilterForm.requestSubmit();
    });
});

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[character]);
}

function getProductInspection(button) {
    const trigger = button.closest('.pos-product')?.querySelector('[data-image-inspection-trigger]');
    if (!trigger) return null;

    return {
        title: trigger.dataset.imageInspectionTitle || '',
        condition: trigger.dataset.imageInspectionCondition || '',
        remarks: trigger.dataset.imageInspectionRemarks || '',
        images: JSON.parse(trigger.dataset.imageInspectionImages || '[]')
    };
}

function renderCartInspectionPreview(item, safeName) {
    if (!item.inspection?.images?.length) return '';

    const inspection = item.inspection;
    return `
        <button
            type="button"
            class="pos-cart-image-inspection"
            data-image-inspection-trigger
            data-image-inspection-title="${escapeHtml(inspection.title)}"
            data-image-inspection-condition="${escapeHtml(inspection.condition)}"
            data-image-inspection-remarks="${escapeHtml(inspection.remarks)}"
            data-image-inspection-images="${escapeHtml(JSON.stringify(inspection.images))}"
            data-bs-toggle="modal"
            data-bs-target="#imageInspectionModal"
            aria-label="Inspect photo of ${safeName}"
        >
            <img src="${escapeHtml(inspection.images[0])}" alt="">
            <span class="image-inspection-indicator" aria-hidden="true"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
        </button>
    `;
}

function getComponentUsage(productId) {
    return cart.reduce((total, item) => {
        const component = item.components.find(entry => Number(entry.id) === Number(productId));
        return total + (component ? Number(component.quantity) * item.quantity : 0);
    }, 0);
}

function availableSetQuantity(components) {
    if (!Array.isArray(components) || !components.length) return 0;
    return Math.min(...components.map(component => {
        const remainingStock = Number(component.stock) - getComponentUsage(component.id);
        return Math.floor(Math.max(0, remainingStock) / Number(component.quantity));
    }));
}

function canAddCartItem(candidate, quantity = 1) {
    return candidate.components.every(component => {
        const remainingStock = Number(component.stock) - getComponentUsage(component.id);
        return remainingStock >= Number(component.quantity) * quantity;
    });
}

function addCartItem(candidate) {
    if (availableSetQuantity(candidate.components) <= 0) {
        alert('There is not enough stock available for this item or set.');
        return false;
    }

    const existingItem = cart.find(item => item.key === candidate.key);
    if (existingItem) {
        existingItem.quantity += 1;
        existingItem.inspection = existingItem.inspection || candidate.inspection;
    } else {
        cart.push(candidate);
    }

    updateCartUI();
    return true;
}

function openProductChoice(button, setOptions) {
    const productName = button.dataset.productName;
    const productId = Number(button.dataset.productId);
    const productPrice = Number(button.dataset.productPrice);
    const productStock = Number(button.dataset.productStock);
    const categoryId = Number(button.dataset.productCategoryId) || null;
    const condition = button.dataset.productCondition || '';
    const inspection = getProductInspection(button);
    const components = [{ id: productId, name: productName, quantity: 1, stock: productStock }];
    const choiceList = document.getElementById('productChoiceList');
    const productNameLabel = document.getElementById('productChoiceProductName');
    if (!choiceList || !productNameLabel) return;

    productNameLabel.textContent = productName;
    choiceList.replaceChildren();

    const choices = [{
        key: `product:${productId}`,
        id: productId,
        name: productName,
        description: '',
        price: productPrice,
        quantity: 1,
        stock: productStock,
        category_id: categoryId,
        condition,
        inspection,
        is_free: false,
        components
    }, ...setOptions.map(set => ({
        key: `set:${set.id}`,
        id: productId,
        name: set.name,
        description: set.description || '',
        set_name: set.name,
        product_set_id: Number(set.id),
        price: Number(set.price),
        quantity: 1,
        stock: availableSetQuantity(set.components),
        category_id: categoryId,
        condition,
        inspection,
        is_free: false,
        components: set.components
    }))];

    choices.forEach((choice, index) => {
        const buttonElement = document.createElement('button');
        const capacity = availableSetQuantity(choice.components);
        buttonElement.type = 'button';
        buttonElement.className = 'btn btn-outline-secondary text-start p-3';
        buttonElement.disabled = capacity <= 0;

        const title = document.createElement('span');
        title.className = 'fw-semibold d-block';
        title.textContent = index === 0
            ? `Buy as Single Item — ${choice.name}`
            : `Buy as Bundle — ${choice.name}`;
        const price = document.createElement('span');
        price.className = 'text-danger fw-bold d-block mt-1';
        price.textContent = `₱${Number(choice.price).toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
        const availability = document.createElement('small');
        availability.className = 'text-muted d-block mt-1';
        availability.textContent = capacity > 0 ? `Available: ${capacity}` : 'Insufficient component stock';
        buttonElement.append(title, price, availability);
        if (choice.description) {
            const description = document.createElement('small');
            description.className = 'text-muted d-block mt-1';
            description.textContent = choice.description;
            buttonElement.append(description);
        }

        buttonElement.addEventListener('click', () => {
            if (addCartItem(choice)) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('productChoiceModal')).hide();
            }
        });
        choiceList.append(buttonElement);
    });

    bootstrap.Modal.getOrCreateInstance(document.getElementById('productChoiceModal')).show();
}

document.querySelectorAll('[data-add-product]').forEach(button => {
    button.addEventListener('click', () => {
        const setOptions = JSON.parse(button.dataset.productSets || '[]');
        if (setOptions.length) {
            openProductChoice(button, setOptions);
            return;
        }

        const productId = Number(button.dataset.productId);
        const productName = button.dataset.productName;
        const stock = Number(button.dataset.productStock);
        addCartItem({
            key: `product:${productId}`,
            id: productId,
            name: productName,
            price: Number(button.dataset.productPrice),
            quantity: 1,
            stock,
            category_id: Number(button.dataset.productCategoryId) || null,
            condition: button.dataset.productCondition || '',
            inspection: getProductInspection(button),
            is_free: false,
            components: [{ id: productId, name: productName, quantity: 1, stock }]
        });
    });
});

document.querySelectorAll('[data-add-free-product]').forEach(button => {
    button.addEventListener('click', () => {
        const productId = Number(button.dataset.productId);
        const productName = button.dataset.productName;
        const stock = Number(button.dataset.productStock);
        addCartItem({
            key: `free:${productId}`,
            id: productId,
            name: productName,
            price: 0,
            quantity: 1,
            stock,
            category_id: Number(button.dataset.productCategoryId) || null,
            condition: button.dataset.productCondition || '',
            inspection: getProductInspection(button),
            is_free: true,
            components: [{ id: productId, name: productName, quantity: 1, stock }]
        });
    });
});

function updateCartUI() {
    const cartContainer = document.querySelector('.cart-items');
    sessionStorage.setItem('pos_cart', JSON.stringify(cart));

    if (!cartContainer) return;

    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <div class="py-4 text-center d-flex flex-column justify-content-center align-items-center">
                <div class="text-muted opacity-50 mb-2" style="font-size: 28px;"><i class="fa-solid fa-basket-shopping"></i></div>
                <span class="text-muted small">No items added yet.</span>
            </div>
        `;
        document.getElementById('posSubtotal')?.replaceChildren('₱0.00');
        document.getElementById('posGrandTotal')?.replaceChildren('₱0.00');
        document.getElementById('posCartCount')?.replaceChildren('0 items');
        return;
    }

    let subtotal = 0;
    const html = cart.map((item, index) => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        const safeName = escapeHtml(item.name);
        const priceLabel = item.is_free
            ? 'FREE ITEM'
            : `${item.set_name ? 'SET · ' : ''}₱${Number(item.price).toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
        const inspectionPreview = renderCartInspectionPreview(item, safeName);

        return `
            <div class="pos-line-item">
                <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                    ${inspectionPreview}
                    <div>
                        <span class="pos-line-item-name">${safeName}</span>
                        <span class="pos-line-item-price">${priceLabel}</span>
                    </div>
                </div>
                <div class="pos-line-controls">
                    <button type="button" onclick="changeItemQuantity(${index}, -1)" aria-label="Decrease ${safeName} quantity"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                    <span class="pos-line-quantity">${item.quantity}</span>
                    <button type="button" onclick="changeItemQuantity(${index}, 1)" aria-label="Increase ${safeName} quantity"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    <button type="button" onclick="removeItem(${index})" class="pos-line-remove" aria-label="Remove ${safeName}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
            </div>
        `;
    }).join('');

    cartContainer.innerHTML = html;
    const itemCount = cart.reduce((count, item) => count + item.quantity, 0);
    const formattedSubtotal = '₱' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('posSubtotal')?.replaceChildren(formattedSubtotal);
    document.getElementById('posGrandTotal')?.replaceChildren(formattedSubtotal);
    document.getElementById('posCartCount')?.replaceChildren(`${itemCount} ${itemCount === 1 ? 'item' : 'items'}`);
}

function removeItem(index) {
    cart.splice(index, 1);
    updateCartUI();
}

function changeItemQuantity(index, change) {
    const item = cart[index];
    if (!item) return;

    if (change > 0 && !canAddCartItem(item)) {
        alert('There is not enough stock available for this item or set.');
        return;
    }

    item.quantity += change;
    if (item.quantity <= 0) {
        removeItem(index);
        return;
    }
    updateCartUI();
}

function clearCart() {
    cart = [];
    sessionStorage.removeItem('pos_cart');
    updateCartUI();
}

function proceedToCheckout() {
    if (!cart.length) {
        alert('Wala pang nakalagay sa Order mo. Pumili muna ng produkto.');
        return;
    }

    renderCheckoutModal();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('checkoutModal')).show();
}

function renderCheckoutModal() {
    const container = document.getElementById('checkoutModalItems');
    if (!container) return;

    container.innerHTML = cart.map(item => `
        <div class="d-flex justify-content-between border-bottom py-2">
            <span>${escapeHtml(item.name)} <small class="text-muted">x${item.quantity}</small></span>
            <strong>${item.is_free ? 'FREE' : '₱' + (item.price * item.quantity).toLocaleString('en-US', { minimumFractionDigits: 2 })}</strong>
        </div>
    `).join('');
    updateCheckoutTotals();
}

function updateCheckoutTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const ruleSelect = document.getElementById('discountRule');
    const selectedRule = ruleSelect?.selectedOptions[0];
    const manualDiscount = parseFloat(document.getElementById('manualDiscount')?.value) || 0;
    let discount = manualDiscount;

    if (selectedRule?.value) {
        const categoryId = Number(selectedRule.dataset.category) || null;
        const condition = (selectedRule.dataset.condition || '').trim().toLowerCase();
        const eligibleSubtotal = cart.reduce((sum, item) => {
            const matchesCategory = !categoryId || Number(item.category_id) === categoryId;
            const matchesCondition = !condition || String(item.condition || '').trim().toLowerCase() === condition;
            return sum + (matchesCategory && matchesCondition ? item.price * item.quantity : 0);
        }, 0);
        if (subtotal >= (Number(selectedRule.dataset.minimum) || 0) && eligibleSubtotal > 0) {
            const value = Number(selectedRule.dataset.value) || 0;
            discount = selectedRule.dataset.type === 'percentage' ? eligibleSubtotal * value / 100 : value;
            discount = Math.min(discount, eligibleSubtotal);
        } else {
            discount = 0;
        }
    }
    discount = Math.min(discount, subtotal);
    const due = Math.max(0, subtotal - discount);
    const cash = parseFloat(document.getElementById('cashTendered')?.value) || 0;
    const change = cash - due;
    const configuredLimit = Number(document.getElementById('manualDiscount')?.dataset.discountLimit);
    const limitPercent = Number.isFinite(configuredLimit) && configuredLimit >= 0 ? configuredLimit : 10;
    const authFields = document.getElementById('discountAuthorizationFields');
    if (authFields) {
        authFields.hidden = Boolean(selectedRule?.value) || manualDiscount <= subtotal * limitPercent / 100;
    }

    document.getElementById('checkoutTotal').innerText = '₱' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('checkoutDue').innerText = '₱' + due.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('checkoutChange').innerText = change >= 0 ? '₱' + change.toLocaleString('en-US', { minimumFractionDigits: 2 }) : 'Insufficient Cash';
    document.getElementById('checkoutChange').className = change >= 0 ? 'text-success' : 'text-danger';
}

function prepareCheckoutData() {
    document.getElementById('cartDataInput').value = JSON.stringify(cart.map(item => ({
        id: item.id,
        quantity: item.quantity,
        is_free: item.is_free,
        product_set_id: item.product_set_id
    })));
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const manualDiscount = parseFloat(document.getElementById('manualDiscount').value) || 0;
    const selectedRule = document.getElementById('discountRule')?.selectedOptions[0];
    let discount = manualDiscount;
    if (selectedRule?.value) {
        const categoryId = Number(selectedRule.dataset.category) || null;
        const condition = (selectedRule.dataset.condition || '').trim().toLowerCase();
        const eligibleSubtotal = cart.reduce((sum, item) => {
            const matchesCategory = !categoryId || Number(item.category_id) === categoryId;
            const matchesCondition = !condition || String(item.condition || '').trim().toLowerCase() === condition;
            return sum + (matchesCategory && matchesCondition ? item.price * item.quantity : 0);
        }, 0);
        const value = Number(selectedRule.dataset.value) || 0;
        discount = subtotal >= (Number(selectedRule.dataset.minimum) || 0)
            ? Math.min(selectedRule.dataset.type === 'percentage' ? eligibleSubtotal * value / 100 : value, eligibleSubtotal)
            : 0;
    }
    const cash = parseFloat(document.getElementById('cashTendered').value) || 0;
    if ((!selectedRule?.value && manualDiscount > subtotal) || cash < subtotal - discount) {
        alert('Please check the discount and cash tendered amount.');
        return false;
    }
    return cart.length > 0;
}

document.getElementById('manualDiscount')?.addEventListener('input', event => {
    if (Number(event.target.value) > 0) {
        document.getElementById('discountRule').value = '';
    }
    updateCheckoutTotals();
});

document.getElementById('discountRule')?.addEventListener('change', event => {
    if (event.target.value) {
        document.getElementById('manualDiscount').value = '0';
    }
    updateCheckoutTotals();
});

window.onload = function () {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('clear_cart') === 'true') {
        clearCart();
        window.history.replaceState({}, document.title, window.location.pathname);
    } else {
        updateCartUI();
    }
};
