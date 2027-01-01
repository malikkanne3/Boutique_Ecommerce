{{-- Zone d'écriture façon WhatsApp : $action --}}
<form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="wa-compose" id="wa-form" data-no-loading>
    @csrf
    <div id="wa-chip" class="wa-chip d-none"><i class="bi bi-paperclip"></i><span id="wa-chip-text"></span><button type="button" id="wa-chip-x" aria-label="Retirer la pièce jointe">&times;</button></div>
    <div id="wa-err" class="wa-err d-none" role="alert"></div>
    <div id="wa-emoji" class="wa-emoji d-none" role="listbox" aria-label="Émojis"></div>
    <div id="wa-attach-menu" class="wa-attach-menu d-none">
        <button type="button" data-pick="file"><span style="--c:#7c3aed"><i class="bi bi-file-earmark-text"></i></span>Document</button>
        <button type="button" data-pick="photo"><span style="--c:#ef4444"><i class="bi bi-camera-fill"></i></span>Photo</button>
        <button type="button" data-pick="geo"><span style="--c:#10b981"><i class="bi bi-geo-alt-fill"></i></span>Position</button>
    </div>
    <div class="wa-row">
        <input type="file" name="file" id="wa-file" class="d-none" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,image/*">
        <input type="hidden" name="lat" id="wa-lat"><input type="hidden" name="lng" id="wa-lng">
        <button type="button" class="wa-ico" id="wa-btn-attach" title="Joindre" aria-label="Joindre un fichier, une photo ou une position" data-no-loading><i class="bi bi-plus-lg"></i></button>
        <div class="wa-input">
            <button type="button" class="wa-ico sm" id="wa-btn-emoji" title="Émojis" aria-label="Émojis" data-no-loading><i class="bi bi-emoji-smile"></i></button>
            <textarea name="body" id="wa-body-input" rows="1" maxlength="2000" placeholder="Écrire un message" aria-label="Votre message" autocomplete="off"></textarea>
        </div>
        <button type="submit" class="wa-send" id="wa-send" title="Envoyer" aria-label="Envoyer"><i class="bi bi-send-fill"></i></button>
    </div>
</form>
