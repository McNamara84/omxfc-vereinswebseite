<dialog data-country-dialog class="modal" aria-labelledby="country-title" aria-describedby="country-balance">
    <div class="modal-box">
        <h2 class="font-display text-xl font-bold" id="country-title"></h2>
        <div data-country-list class="mt-4 flex flex-col gap-2" hidden></div>
        <p id="country-balance" class="mt-3"></p>
        <p data-country-error role="alert" class="mt-2 text-error"></p>
        <div class="modal-action flex-wrap gap-2">
            <button type="button" class="btn btn-ghost" data-country-dismiss>Abbrechen</button>
            <button type="button" class="btn btn-primary" data-country-confirm></button>
        </div>
    </div>
</dialog>
