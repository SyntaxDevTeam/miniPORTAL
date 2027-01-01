(() => {
  const textToHtml = (text) => {
    const paragraph = document.createElement("p");
    return text.trim().split(/\n{2,}/).map((block) => {
      paragraph.textContent = block;
      return `<p>${paragraph.innerHTML.replaceAll("\n", "<br>")}</p>`;
    }).join("\n");
  };

  document.querySelectorAll("[data-richtext-file-import]").forEach((control) => {
    const editor = control.closest("[data-richtext]");
    if (!control.hidden || typeof editor?.refreshRichtext !== "function") return;

    const button = control.querySelector("[data-import-button]");
    const picker = control.querySelector("[data-import-file]");
    const status = control.querySelector("[data-import-status]");
    const input = editor.querySelector("[data-richtext-input]");
    const format = editor.querySelector("[data-richtext-format-input]");

    control.hidden = false;
    button.addEventListener("click", () => picker.click());
    picker.addEventListener("change", async () => {
      const file = picker.files[0];
      picker.value = "";
      if (!file) return;

      const extension = file.name.match(/\.(md|markdown|html?|txt)$/i)?.[1].toLowerCase();
      if (!extension) {
        status.textContent = "Wybierz plik Markdown, HTML lub TXT.";
        return;
      }
      // Leave room for HTML escaping and URL encoding within the normal POST body limit.
      if (file.size > 96 * 1024) {
        status.textContent = "Plik przekracza limit 96 KiB.";
        return;
      }

      button.disabled = true;
      status.textContent = "Odczytywanie pliku…";
      try {
        const bytes = await file.arrayBuffer();
        let text;
        try {
          text = new TextDecoder("utf-8", { fatal: true }).decode(bytes).replace(/\r\n?/g, "\n");
        } catch {
          status.textContent = "Zapisz plik w kodowaniu UTF-8 i spróbuj ponownie.";
          return;
        }
        if (!text.trim() || /[\x00-\x08\x0B\x0C\x0E-\x1F]/.test(text)) {
          status.textContent = "Plik jest pusty lub zawiera znaki binarne.";
          return;
        }
        if (input.value.trim() && !window.confirm("Zastąpić obecną treść artykułu treścią z pliku?")) {
          status.textContent = "Anulowano import.";
          return;
        }

        format.value = extension === "md" || extension === "markdown" ? "markdown" : "html";
        input.value = extension === "txt" ? textToHtml(text) : text;
        editor.refreshRichtext();
        input.dispatchEvent(new Event("input", { bubbles: true }));
        status.textContent = `Wczytano plik „${file.name}”. Sprawdź treść przed zapisaniem artykułu.`;
      } catch {
        status.textContent = "Nie udało się odczytać pliku.";
      } finally {
        button.disabled = false;
      }
    });
  });
})();
