<div class="col-md-4">
    <div class="form-group">
        {!! Form::label('bill_signatory_id', 'Company Signatory:') !!}
        {{-- Lets the controller tell "cleared" apart from "field not on this form". --}}
        <input type="hidden" name="bill_signatory_submitted" value="1">
        {!! Form::select('bill_signatory_id', $signatory_users ?? [], old('bill_signatory_id', $transaction->bill_signatory_id ?? null), ['class' => 'form-control select2', 'placeholder' => 'Signed-in user (default)', 'style' => 'width:100%']) !!}
        <p class="help-block">Printed under "Best Regards". Leave empty to use the user who creates the sale.</p>
    </div>
</div>
