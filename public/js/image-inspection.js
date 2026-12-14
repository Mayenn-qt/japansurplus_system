(() => {
    const modal = document.getElementById('imageInspectionModal');
    if (!modal) return;

    const viewport = modal.querySelector('[data-image-inspection-viewport]');
    const image = modal.querySelector('[data-image-inspection-image]');
    const title = modal.querySelector('#imageInspectionTitle');
    const condition = modal.querySelector('[data-image-inspection-condition]');
    const remarks = modal.querySelector('[data-image-inspection-remarks]');
    const counter = modal.querySelector('[data-image-inspection-counter]');
    const previousButton = modal.querySelector('[data-image-inspection-prev]');
    const nextButton = modal.querySelector('[data-image-inspection-next]');
    const minZoom = 1;
    const maxZoom = 4;
    const zoomStep = 1.25;
    const state = {
        images: [],
        index: 0,
        scale: minZoom,
        x: 0,
        y: 0,
        dragging: false,
        moved: false,
        pointerId: null,
        startX: 0,
        startY: 0,
        startPanX: 0,
        startPanY: 0,
        lastTap: null,
        lastTouchToggleAt: 0
    };

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const bounds = () => {
        const rect = viewport.getBoundingClientRect();
        const naturalWidth = image.naturalWidth || rect.width || 1;
        const naturalHeight = image.naturalHeight || rect.height || 1;
        const fit = rect.width && rect.height
            ? Math.min(rect.width / naturalWidth, rect.height / naturalHeight)
            : 0;

        return {
            width: naturalWidth * fit,
            height: naturalHeight * fit,
            viewportWidth: rect.width,
            viewportHeight: rect.height
        };
    };

    const render = () => {
        if (state.scale === minZoom) {
            state.x = 0;
            state.y = 0;
        } else {
            const size = bounds();
            const maxX = Math.max(0, (size.width * state.scale - size.viewportWidth) / 2);
            const maxY = Math.max(0, (size.height * state.scale - size.viewportHeight) / 2);
            state.x = clamp(state.x, -maxX, maxX);
            state.y = clamp(state.y, -maxY, maxY);
        }

        image.style.transform = `translate3d(${state.x}px, ${state.y}px, 0) scale(${state.scale})`;
        viewport.style.cursor = state.dragging ? 'grabbing' : (state.scale > minZoom ? 'grab' : 'zoom-in');
    };

    const reset = () => {
        if (state.pointerId !== null && viewport.hasPointerCapture(state.pointerId)) {
            viewport.releasePointerCapture(state.pointerId);
        }
        state.scale = minZoom;
        state.x = 0;
        state.y = 0;
        state.dragging = false;
        state.pointerId = null;
        state.moved = false;
        state.lastTap = null;
        image.style.transition = 'transform .14s ease';
        render();
    };

    const zoomTo = (scale, anchorX, anchorY) => {
        const nextScale = clamp(scale, minZoom, maxZoom);
        if (nextScale === minZoom) {
            reset();
            return;
        }

        const ratio = nextScale / state.scale;
        state.x = anchorX - (anchorX - state.x) * ratio;
        state.y = anchorY - (anchorY - state.y) * ratio;
        state.scale = nextScale;
        render();
    };

    const zoomAtPointer = (scale, clientX, clientY) => {
        const rect = viewport.getBoundingClientRect();
        zoomTo(
            scale,
            clientX - rect.left - rect.width / 2,
            clientY - rect.top - rect.height / 2
        );
    };

    const displayImage = () => {
        reset();
        image.src = state.images[state.index];
        image.alt = `${title.textContent} photo ${state.index + 1}`;
        counter.textContent = `${state.index + 1} of ${state.images.length}`;
        const multipleImages = state.images.length > 1;
        previousButton.hidden = !multipleImages;
        nextButton.hidden = !multipleImages;
        counter.hidden = !multipleImages;
    };

    const setInspection = trigger => {
        state.images = JSON.parse(trigger.dataset.imageInspectionImages || '[]').filter(Boolean);
        state.index = 0;
        title.textContent = trigger.dataset.imageInspectionTitle || 'Product inspection';
        condition.textContent = trigger.dataset.imageInspectionCondition || 'Not specified';
        remarks.textContent = trigger.dataset.imageInspectionRemarks || 'No additional notes.';
        displayImage();
    };

    const movePhoto = direction => {
        if (state.images.length < 2) return;
        state.index = (state.index + direction + state.images.length) % state.images.length;
        displayImage();
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-image-inspection-trigger]');
        if (!trigger) return;

        setInspection(trigger);
        const sourceModal = trigger.closest('.modal.show');
        if (!sourceModal || sourceModal === modal) return;

        event.preventDefault();
        sourceModal.addEventListener('hidden.bs.modal', () => {
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }, { once: true });
        bootstrap.Modal.getOrCreateInstance(sourceModal).hide();
    });

    previousButton.addEventListener('click', () => movePhoto(-1));
    nextButton.addEventListener('click', () => movePhoto(1));

    modal.querySelectorAll('[data-image-inspection-zoom]').forEach(button => {
        button.addEventListener('click', () => {
            const direction = button.dataset.imageInspectionZoom === 'in' ? zoomStep : 1 / zoomStep;
            zoomTo(state.scale * direction, 0, 0);
        });
    });
    modal.querySelector('[data-image-inspection-reset]').addEventListener('click', reset);

    viewport.addEventListener('pointerdown', event => {
        state.moved = false;
        if (event.target.closest('button') || state.scale <= minZoom || event.button !== 0) return;

        state.dragging = true;
        state.pointerId = event.pointerId;
        state.startX = event.clientX;
        state.startY = event.clientY;
        state.startPanX = state.x;
        state.startPanY = state.y;
        image.style.transition = 'none';
        viewport.setPointerCapture(event.pointerId);
        event.preventDefault();
        event.stopPropagation();
        render();
    });

    viewport.addEventListener('pointermove', event => {
        if (!state.dragging || event.pointerId !== state.pointerId) return;
        const deltaX = event.clientX - state.startX;
        const deltaY = event.clientY - state.startY;
        if (Math.abs(deltaX) > 3 || Math.abs(deltaY) > 3) {
            state.moved = true;
            state.lastTap = null;
        }
        state.x = state.startPanX + deltaX;
        state.y = state.startPanY + deltaY;
        event.preventDefault();
        render();
    });

    const finishDrag = event => {
        if (!state.dragging || event.pointerId !== state.pointerId) return;
        state.dragging = false;
        state.pointerId = null;
        image.style.transition = 'transform .14s ease';
        render();
    };

    viewport.addEventListener('pointerup', event => {
        finishDrag(event);
        if (event.pointerType !== 'touch' || state.moved || event.target.closest('button')) return;

        const now = Date.now();
        const lastTap = state.lastTap;
        const closeEnough = lastTap
            && now - lastTap.time < 350
            && Math.hypot(event.clientX - lastTap.x, event.clientY - lastTap.y) < 30;

        if (closeEnough) {
            state.lastTouchToggleAt = now;
            zoomAtPointer(state.scale === minZoom ? 2 : minZoom, event.clientX, event.clientY);
            state.lastTap = null;
        } else {
            state.lastTap = { time: now, x: event.clientX, y: event.clientY };
        }
    });
    viewport.addEventListener('pointercancel', finishDrag);
    viewport.addEventListener('lostpointercapture', finishDrag);

    viewport.addEventListener('dblclick', event => {
        if (event.target.closest('button')) return;
        event.preventDefault();
        if (Date.now() - state.lastTouchToggleAt < 400) return;
        zoomAtPointer(state.scale === minZoom ? 2 : minZoom, event.clientX, event.clientY);
    });
    viewport.addEventListener('wheel', event => {
        event.preventDefault();
        event.stopPropagation();
        zoomAtPointer(state.scale * Math.exp(-event.deltaY * 0.0015), event.clientX, event.clientY);
    }, { passive: false });

    image.addEventListener('keydown', event => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        zoomTo(state.scale === minZoom ? 2 : minZoom, 0, 0);
    });

    modal.addEventListener('shown.bs.modal', render);
    modal.addEventListener('hidden.bs.modal', () => {
        reset();
        image.removeAttribute('src');
        image.alt = '';
        state.images = [];
        state.index = 0;
        title.textContent = 'Product inspection';
        condition.textContent = '';
        remarks.textContent = '';
        counter.textContent = '';
        counter.hidden = true;
    });

    window.addEventListener('resize', render);
})();
