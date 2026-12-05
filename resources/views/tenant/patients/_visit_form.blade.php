<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Visit date <span class="text-danger">*</span></label>
        <input type="text" name="visit_date" class="form-control js-datepicker" value="{{ sehat_date_input() }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
    </div>
    <div class="col-12">
        <label class="form-label">Diagnosis</label>
        <input name="diagnosis" class="form-control" maxlength="255">
    </div>
    <div class="col-12">
        <label class="form-label">Treatment / medical notes</label>
        <textarea name="treatment_details" class="form-control" rows="3"></textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Allergies noted</label>
        <textarea name="allergies" class="form-control" rows="2">{{ $patient->allergies }}</textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2"></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Upload report</label>
        <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
    </div>
    <div class="col-md-6">
        <label class="form-label">Document title</label>
        <input name="document_title" class="form-control" maxlength="255" placeholder="Medical Report">
    </div>
</div>
