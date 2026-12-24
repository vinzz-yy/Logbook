<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header modal-header-dmw">
                <h5 class="modal-title" id="confirmModalLabel" data-confirm-title>Please confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" data-confirm-text>Continue with this action?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-dmw" data-confirm-accept>Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="validationModal" tabindex="-1" aria-labelledby="validationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header modal-header-dmw">
                <h5 class="modal-title" id="validationModalLabel">Invalid contact number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-danger mt-1"></i>
                    <p class="mb-0" id="validationModalMessage">The contact number is invalid. It must not exceed 11 digits.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dmw" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>
