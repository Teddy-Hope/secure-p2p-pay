document.addEventListener('DOMContentLoaded', () => {
    // 1. Dark Mode Toggle
    const themeBtn = document.getElementById('theme-toggle');
    const body = document.body;
    
    // የተቀመጠ theme ካለ ማረጋገጥ
    if(localStorage.getItem('theme') === 'dark') {
        body.classList.add('dark-theme');
        themeBtn.textContent = '☀️ Light';
    }

    themeBtn.addEventListener('click', () => {
        body.classList.toggle('dark-theme');
        if (body.classList.contains('dark-theme')) {
            localStorage.setItem('theme', 'dark');
            themeBtn.textContent = '☀️ Light';
        } else {
            localStorage.setItem('theme', 'light');
            themeBtn.textContent = '🌙 Dark';
        }
    });

    // 2. Language Toggle
    const langBtn = document.getElementById('lang-toggle');
    const elementsToTranslate = document.querySelectorAll('[data-en]');
    let currentLang = localStorage.getItem('lang') || 'en';

    function setLanguage(lang) {
        elementsToTranslate.forEach(el => {
            el.textContent = el.getAttribute(`data-${lang}`);
        });
        langBtn.textContent = lang === 'en' ? '🇪🇹 አማ' : '🇬🇧 EN';
        localStorage.setItem('lang', lang);
    }

    // መጀመሪያ ሲከፈት ቋንቋውን ማስተካከል
    setLanguage(currentLang);

    langBtn.addEventListener('click', () => {
        currentLang = currentLang === 'en' ? 'am' : 'en';
        setLanguage(currentLang);
    });
});