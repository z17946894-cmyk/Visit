let deferredPrompt;

window.addEventListener("beforeinstallprompt", (e) => {
  e.preventDefault();

  deferredPrompt = e;

  document.getElementById("installBtn").style.display = "block";
});

function installPWA() {
  deferredPrompt.prompt();

  deferredPrompt.userChoice.then((choiceResult) => {
    deferredPrompt = null;
  });
}
