<dialog id="build-download-dialog" class="build-download-dialog" aria-labelledby="build-download-title">
    <div class="build-download-dialog__body">
        <div class="build-download-dialog__header">
            <h2 id="build-download-title">Download build</h2>
            <button type="button" class="build-download-dialog__close" data-build-download-close aria-label="Close">×</button>
        </div>
        <p class="build-download-dialog__hint" data-build-download-hint hidden>Choose a Minecraft version and engine to find the newest release that supports both.</p>
        <div class="build-download-dialog__field" data-build-download-game-wrap>
            <label for="build-download-game">Minecraft version</label>
            <select id="build-download-game" disabled><option value="">Choose</option></select>
        </div>
        <div class="build-download-dialog__field">
            <label for="build-download-platform" data-build-download-platform-label>Platform</label>
            <select id="build-download-platform" disabled><option value="">Choose</option></select>
        </div>
        <div class="build-download-dialog__field" data-build-download-channel-wrap>
            <label for="build-download-channel">Release channel</label>
            <select id="build-download-channel" disabled><option value="">Choose</option></select>
        </div>
        <p class="build-download-dialog__status" data-build-download-status aria-live="polite"></p>
        <p class="build-download-dialog__filename" data-build-download-filename hidden></p>
        <div class="build-download-dialog__files" data-build-download-files aria-live="polite"></div>
        <div class="build-download-dialog__actions" data-build-download-actions>
            <a class="btn btn-primary" href="#" data-build-download aria-disabled="true" tabindex="-1">Download</a>
        </div>
    </div>
</dialog>
