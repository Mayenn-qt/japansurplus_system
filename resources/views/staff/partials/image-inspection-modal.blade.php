<link rel="stylesheet" href="{{ asset('css/image-inspection.css') }}">

<div class="modal fade" id="imageInspectionModal" tabindex="-1" aria-labelledby="imageInspectionTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="imageInspectionTitle">Product inspection</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close inspection"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-8">
                        <div class="image-inspection-viewport" data-image-inspection-viewport>
                            <img src="" alt="" data-image-inspection-image draggable="false" tabindex="0" role="button" aria-label="Product photo. Double-click or double-tap to zoom.">
                            <button type="button" class="image-inspection-nav image-inspection-nav-prev" data-image-inspection-prev aria-label="Previous photo" hidden>
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="image-inspection-nav image-inspection-nav-next" data-image-inspection-next aria-label="Next photo" hidden>
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span class="small text-muted" data-image-inspection-counter aria-live="polite"></span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Image zoom controls">
                                <button type="button" class="btn btn-outline-secondary" data-image-inspection-zoom="out" aria-label="Zoom out" title="Zoom out">
                                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" data-image-inspection-zoom="in" aria-label="Zoom in" title="Zoom in">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" data-image-inspection-reset>
                                    Reset View
                                </button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <h3 class="h6 fw-bold">Condition</h3>
                        <p class="text-muted" data-image-inspection-condition></p>
                        <h3 class="h6 fw-bold mt-4">Remarks</h3>
                        <p class="text-muted mb-0" data-image-inspection-remarks></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
