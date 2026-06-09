/**
 * Theme Switcher - Optimized for High Contrast and Readability
 */

class ThemeSwitcher {
    constructor() {
        this.themes = {
            light: {
                name: 'Light',
                icon: '☀️',
                colors: {
                    // Backgrounds
                    '--bg-main': '#f8fafc',
                    '--panel-white': '#ffffff',
                    '--navbar-bg': 'rgba(255, 255, 255, 0.9)',
                    
                    // Main Palette
                    '--primary': '#2563eb',
                    '--primary-dark': '#1e40af',
                    '--primary-light': '#eff6ff',
                    
                    // Text Colors
                    '--text-main': '#0f172a',    // Very Dark Blue (High Contrast)
                    '--text-muted': '#475569',   // Slate Gray
                    
                    // Borders & Shadows
                    '--border-color': '#e2e8f0',
                    '--shadow-sm': '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
                    '--shadow-lg': '0 10px 15px -3px rgba(0, 0, 0, 0.1)',
                    
                    // Status Badges
                    '--status-avail-bg': '#f0fdf4',
                    '--status-avail-text': '#166534',
                    '--status-borrow-bg': '#fef2f2',
                    '--status-borrow-text': '#991b1b'
                }
            },
            dark: {
                name: 'Space',
                icon: '🌌',
                colors: {
                    // Backgrounds
                    '--bg-main': '#0a0e27',      // Deep Space Blue
                    '--panel-white': '#161b33',  // Solid Darker Navy
                    '--navbar-bg': 'rgba(10, 14, 39, 0.8)',
                    
                    // Main Palette
                    '--primary': '#00d9ff',      // Neon Cyan
                    '--primary-dark': '#00b4d8',
                    '--primary-light': 'rgba(0, 217, 255, 0.15)',
                    
                    // Text Colors
                    '--text-main': '#ffffff',    // Pure White (High Contrast)
                    '--text-muted': '#94a3b8',   // Light Slate
                    
                    // Borders & Shadows
                    '--border-color': '#2d3748',
                    '--shadow-sm': '0 1px 2px 0 rgba(0, 0, 0, 0.5)',
                    '--shadow-lg': '0 20px 25px -5px rgba(0, 0, 0, 0.4)',
                    
                    // Status Badges (High Vibrancy for Dark Mode)
                    '--status-avail-bg': '#064e3b',
                    '--status-avail-text': '#34d399',
                    '--status-borrow-bg': '#7f1d1d',
                    '--status-borrow-text': '#fca5a5'
                }
            }
        };

        this.currentTheme = this.loadTheme();
        this.init();
    }

    init() {
        this.applyTheme(this.currentTheme);
    }

    applyTheme(themeName) {
        if (!this.themes[themeName]) return;

        const theme = this.themes[themeName];
        const root = document.documentElement;

        // Apply all colors via CSS variables
        Object.entries(theme.colors).forEach(([key, value]) => {
            root.style.setProperty(key, value);
        });

        localStorage.setItem('selectedTheme', themeName);
        this.currentTheme = themeName;

        this.updateButtonState();

        if (themeName === 'dark') {
            this.addSpaceEffects();
        } else {
            this.removeSpaceEffects();
        }
    }

    addSpaceEffects() {
        this.removeSpaceEffects();

        const starContainer = document.createElement('div');
        starContainer.id = 'space-stars';
        starContainer.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            background: radial-gradient(circle at 50% 50%, rgba(0, 217, 255, 0.05) 0%, transparent 80%);
            overflow: hidden;
        `;

        starContainer.innerHTML = this.generateStars(200);
        document.body.insertBefore(starContainer, document.body.firstChild);
    }

    removeSpaceEffects() {
        const starContainer = document.getElementById('space-stars');
        if (starContainer) starContainer.remove();
    }

    generateStars(count) {
        let starsHTML = '';
        for (let i = 0; i < count; i++) {
            const x = Math.random() * 100;
            const y = Math.random() * 100;
            const size = Math.random() * 2 + 0.5;
            const delay = Math.random() * 5;
            const duration = Math.random() * 3 + 2;
            const opacity = Math.random() * 0.7 + 0.3;
            
            // เพิ่มเงาฟุ้งให้กับดาวบางดวง (Glow effect)
            const glow = Math.random() > 0.8 ? `box-shadow: 0 0 ${size * 2}px white;` : '';
            
            starsHTML += `<div style="
                position: absolute; 
                left: ${x}%; 
                top: ${y}%; 
                width: ${size}px; 
                height: ${size}px; 
                background: white; 
                border-radius: 50%; 
                opacity: ${opacity};
                animation: twinkle ${duration}s infinite ease-in-out ${delay}s;
                ${glow}
            "></div>`;
        }
        return starsHTML;
    }

    loadTheme() {
        const saved = localStorage.getItem('selectedTheme');
        return (saved && this.themes[saved]) ? saved : 'light';
    }

    updateButtonState() {
        const buttons = document.querySelectorAll('[data-theme-btn]');
        buttons.forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-theme') === this.currentTheme);
        });
    }
}

const themeManager = new ThemeSwitcher();
function changeTheme(themeName) {
    themeManager.applyTheme(themeName);
}