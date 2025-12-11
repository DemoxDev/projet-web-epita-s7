document.addEventListener('DOMContentLoaded', () => {
    const flash = document.querySelector('[data-flash]');
    if (flash) {
        // Don't auto-hide messages that contain verification links (they need to stay visible)
        const hasVerificationLink = flash.textContent.includes('Lien de vérification') || 
                                     flash.innerHTML.includes('verify.php?token=');
        
        if (!hasVerificationLink) {
            setTimeout(() => flash.remove(), 5000);
        }
    }
});
