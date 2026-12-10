document.addEventListener("livewire:init", () => {
    Livewire.on("invalidAuthToken", () => {
        localStorage.removeItem("authToken");
        hidePreloader();
    });
});

// Livewire siap digunakan
document.addEventListener("livewire:initialized", () => {
    let components = Livewire.all();
    if (components.length === 0) {
        return;
    }
    let livewire = components[0].$wire;

    const authToken = localStorage.getItem("authToken");
    if (authToken) {
        livewire.setup(authToken);
    } else {
        hidePreloader();
    }
});
